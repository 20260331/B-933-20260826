<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Course;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\BookingService;
use App\Services\CourseService;
use App\Services\MemberService;
use Tests\TestCase;

/**
 * 预约成交价与退款一致性测试
 */
class BookingDealPriceTest extends TestCase
{

    private function makeMember(float $balance = 1000.0): Member
    {
        return Member::create([
            'name' => '测试会员',
            'phone' => '139' . random_int(10000000, 99999999),
            'email' => 'test' . random_int(100000, 999999) . '@example.com',
            'gender' => 'male',
            'balance' => $balance,
            'status' => 1,
        ]);
    }

    private function makeCourse(float $price = 100.0, int $capacity = 10): Course
    {
        return Course::create([
            'name' => '测试课程',
            'instructor' => '测试教练',
            'capacity' => $capacity,
            'price' => $price,
            'schedule_time' => now()->addWeek(),
            'duration' => 60,
        ]);
    }

    /**
     * 预约时必须保存成交价快照，且该快照不受后续课程调价影响（不可变）
     */
    public function test_booking_persists_immutable_deal_price_snapshot(): void
    {
        $member = $this->makeMember(1000);
        $course = $this->makeCourse(100.0);

        $booking = app(BookingService::class)->createBooking($member->id, $course->id);

        $this->assertSame('100.00', (string) Booking::find($booking->id)->price, '预约必须保存成交价');

        // 后续课程调价（100 -> 500）
        app(CourseService::class)->updateCourse($course->id, ['price' => 500.0]);

        $this->assertSame('500.00', (string) Course::find($course->id)->price);
        $this->assertSame('100.00', (string) Booking::find($booking->id)->price, '课程调价后历史预约成交价必须保持不变');
    }

    /**
     * 核心场景：课程调价后取消预约，仍按原成交价退款，而不是按现价退款
     */
    public function test_cancel_after_price_change_refunds_original_deal_price(): void
    {
        $member = $this->makeMember(1000);
        $course = $this->makeCourse(100.0);
        $bookingService = app(BookingService::class);

        $booking = $bookingService->createBooking($member->id, $course->id);

        // 预约后课程调价 100 -> 500
        app(CourseService::class)->updateCourse($course->id, ['price' => 500.0]);

        // 取消预约
        $bookingService->cancelBooking($booking->id);

        // 退款交易必须为 refund 类型、金额=原成交价100、关联原预约
        $refund = Transaction::where('member_id', $member->id)
            ->where('type', 'refund')
            ->first();

        $this->assertNotNull($refund, '取消预约必须生成退款交易');
        $this->assertSame('refund', $refund->type, '退款必须记录为 refund 类型');
        $this->assertSame('100.00', (string) $refund->amount, '退款金额必须为原成交价 100.00，而非课程现价 500.00');
        $this->assertSame($booking->id, (int) $refund->booking_id, '退款交易必须关联对应预约');

        // 不存在任何按现价 500 产生的交易
        $this->assertSame(0, Transaction::where('member_id', $member->id)->where('amount', 500)->count());

        // 预约成交价快照与状态
        $this->assertSame('100.00', (string) Booking::find($booking->id)->price);
        $this->assertSame('cancelled', Booking::find($booking->id)->status);
    }

    /**
     * 会员余额必须与充值/消费/退款交易的金额合计完全一致
     */
    public function test_balance_and_transaction_amounts_are_fully_consistent(): void
    {
        $member = $this->makeMember(0);
        $courseA = $this->makeCourse(100.0);
        $courseB = $this->makeCourse(200.0);
        $bookingService = app(BookingService::class);

        // 充值 1000
        app(MemberService::class)->recharge($member->id, 1000.0);
        $this->assertSame('1000.00', (string) Member::find($member->id)->balance);

        // 预约课程A(100)、课程B(200)
        $bookingA = $bookingService->createBooking($member->id, $courseA->id);
        $bookingService->createBooking($member->id, $courseB->id);
        $this->assertSame('700.00', (string) Member::find($member->id)->balance, '两笔消费后余额应为 700.00');

        // 课程A调价到 500 后取消（退款仍应是成交价 100）
        app(CourseService::class)->updateCourse($courseA->id, ['price' => 500.0]);
        $bookingService->cancelBooking($bookingA->id);

        // 1) 余额核对：1000 - 100 - 200 + 100 = 800
        $this->assertSame('800.00', (string) Member::find($member->id)->balance, '取消退款后余额应为 800.00');

        $txs = Transaction::where('member_id', $member->id)->get();
        $rechargeTotal = (float) $txs->where('type', 'recharge')->sum('amount');
        $consumeTotal = (float) $txs->where('type', 'consume')->sum('amount');
        $refundTotal = (float) $txs->where('type', 'refund')->sum('amount');

        // 2) 交易合计核对：充值 + 退款 - 消费 = 余额
        $computed = $rechargeTotal + $refundTotal - $consumeTotal;
        $this->assertEqualsWithDelta(800.0, $computed, 0.001, '交易合计必须与余额一致');

        $this->assertEqualsWithDelta(1000.0, $rechargeTotal, 0.001);
        $this->assertEqualsWithDelta(300.0, $consumeTotal, 0.001, '消费合计应为 100+200=300');
        $this->assertEqualsWithDelta(100.0, $refundTotal, 0.001, '退款合计应为成交价 100（不是现价500）');

        // 3) 所有消费/退款交易都必须关联预约（可审计）
        $this->assertTrue(
            $txs->whereIn('type', ['consume', 'refund'])->every(fn ($t) => $t->booking_id !== null),
            '消费和退款交易都必须关联预约ID'
        );

        // 4) 没有把退款错记为充值类型
        $this->assertSame(
            1,
            Transaction::where('member_id', $member->id)->where('type', 'recharge')->count(),
            '充值交易只能有 1 条（退款不得记为 recharge）'
        );
    }

    /**
     * 历史预约（成交价缺失，待人工核实）禁止自动退款，且不得产生任何副作用
     */
    public function test_legacy_booking_without_deal_price_cannot_auto_refund(): void
    {
        $member = $this->makeMember(1000);
        $course = $this->makeCourse(100.0);

        // 模拟历史遗留预约：成交价为 NULL（不做猜测性回填）
        $booking = Booking::create([
            'member_id' => $member->id,
            'course_id' => $course->id,
            'price' => null,
            'status' => 'confirmed',
            'booked_at' => now(),
        ]);

        // 即使课程现价调整为 500，也禁止按现价等错误金额自动退款
        app(CourseService::class)->updateCourse($course->id, ['price' => 500.0]);

        $threw = false;
        try {
            app(BookingService::class)->cancelBooking($booking->id);
        } catch (\Exception $e) {
            $threw = true;
            $this->assertStringContainsString('人工', $e->getMessage(), '异常应提示人工处理');
        }
        $this->assertTrue($threw, '缺少成交价的历史预约必须拒绝自动退款');

        // 无任何副作用：余额不变、交易记录未增加、预约仍为已确认、价格仍为 NULL
        $this->assertSame('1000.00', (string) Member::find($member->id)->balance, '退款被拒绝后余额不得变动');
        $this->assertSame(0, Transaction::where('member_id', $member->id)->count(), '不得产生任何交易记录');
        $fresh = Booking::find($booking->id);
        $this->assertSame('confirmed', $fresh->status, '预约状态必须保持 confirmed');
        $this->assertNull($fresh->price, '成交价仍为待人工核实(NULL)');
    }

    /**
     * 重复取消必须被拒绝，且不得产生第二条退款交易
     */
    public function test_repeated_cancel_is_blocked_without_duplicate_refund(): void
    {
        $member = $this->makeMember(1000);
        $course = $this->makeCourse(100.0);
        $bookingService = app(BookingService::class);

        $booking = $bookingService->createBooking($member->id, $course->id);
        $bookingService->cancelBooking($booking->id);

        $threw = false;
        try {
            $bookingService->cancelBooking($booking->id);
        } catch (\Exception $e) {
            $threw = true;
        }
        $this->assertTrue($threw, '重复取消必须抛异常');

        $this->assertSame(
            1,
            Transaction::where('member_id', $member->id)->where('type', 'refund')->count(),
            '退款交易只能有 1 条'
        );
        $this->assertSame('1000.00', (string) Member::find($member->id)->balance);
    }
}
