<?php

namespace Tests\Feature;

use App\Exceptions\BookingPriceUnresolvedException;
use App\Models\Booking;
use App\Models\BookingPriceReview;
use App\Models\Course;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\BookingPriceBackfillService;
use App\Services\BookingService;
use App\Services\CourseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 预约与课程容量数据一致性回归测试
 *
 * 使用独立的内存 SQLite 测试库（见 phpunit.xml），配合 RefreshDatabase，
 * 每个用例都会重建 schema，绝不清空或依赖开发/生产数据库。
 */
class BookingConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $bookingService;
    private CourseService $courseService;
    private BookingPriceBackfillService $backfill;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bookingService = app(BookingService::class);
        $this->courseService = app(CourseService::class);
        $this->backfill = app(BookingPriceBackfillService::class);
    }

    private function createMember(float $balance = 1000.0): Member
    {
        return Member::create([
            'name' => '测试会员',
            'phone' => '138' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'email' => 'm' . random_int(1000, 999999) . '@example.com',
            'gender' => 'male',
            'balance' => $balance,
            'status' => 1,
        ]);
    }

    private function createCourse(float $price = 100.0, int $capacity = 5, string $name = '测试课程'): Course
    {
        return Course::create([
            'name' => $name,
            'instructor' => '教练',
            'capacity' => $capacity,
            'price' => $price,
            'schedule_time' => now()->addDay(),
            'duration' => 60,
        ]);
    }

    /** 场景一：缩容至低于已确认预约人数应失败，且课程数据保持不变 */
    public function test_shrinking_capacity_below_confirmed_bookings_fails_and_leaves_course_unchanged(): void
    {
        $course = $this->createCourse(price: 100, capacity: 5);
        // 造 3 个已确认预约
        for ($i = 0; $i < 3; $i++) {
            $this->bookingService->createBooking($this->createMember()->id, $course->id);
        }
        $this->assertSame(3, $course->fresh()->getConfirmedBookingsCount());

        $originalCapacity = $course->capacity;

        // 缩容到 2（< 3）应抛异常
        try {
            $this->courseService->updateCourse($course->id, ['capacity' => 2]);
            $this->fail('缩容至低于已确认人数时应抛出异常');
        } catch (\Exception $e) {
            $this->assertStringContainsString('容量不能小于', $e->getMessage());
        }

        // 课程数据必须保持不变（事务回滚）
        $fresh = $course->fresh();
        $this->assertSame($originalCapacity, $fresh->capacity, '缩容失败后课程容量必须保持不变');

        // 边界：缩容到恰好等于已确认人数（3）应成功
        $updated = $this->courseService->updateCourse($course->id, ['capacity' => 3]);
        $this->assertSame(3, $updated->capacity);
    }

    /** 场景二：会员预约后课程调价，取消预约必须按成交价退款 */
    public function test_refund_uses_deal_price_even_after_course_price_changes(): void
    {
        $member = $this->createMember(balance: 1000);
        $course = $this->createCourse(price: 120, capacity: 5);

        $booking = $this->bookingService->createBooking($member->id, $course->id);

        // 预约保存了成交价，且余额扣减成交价
        $this->assertEquals(120.00, (float) $booking->price);
        $this->assertEquals(880.00, (float) $member->fresh()->balance);

        // 消费交易被可追溯地关联到该预约
        $consume = Transaction::where('booking_id', $booking->id)->where('type', 'consume')->first();
        $this->assertNotNull($consume, '消费交易应关联到预约');
        $this->assertEquals(120.00, (float) $consume->amount);

        // 课程调价（涨到 170）
        $this->courseService->updateCourse($course->id, ['price' => 170]);
        $this->assertEquals(170.00, (float) $course->fresh()->price);

        // 取消预约：退款应为成交价 120，而非当前价 170
        $this->bookingService->cancelBooking($booking->id);

        $refund = Transaction::where('booking_id', $booking->id)->where('type', 'recharge')->first();
        $this->assertNotNull($refund, '退款交易应关联到预约');
        $this->assertEquals(120.00, (float) $refund->amount, '退款金额必须等于成交价，而非调整后的课程价格');

        // 余额还原到预约前
        $this->assertEquals(1000.00, (float) $member->fresh()->balance);
    }

    /** 场景三：会员余额始终等于其交易流水净额（Σrecharge - Σconsume） */
    public function test_member_balance_equals_net_transaction_flow(): void
    {
        // 初始余额从一笔充值交易建立，保证净额口径一致
        $member = $this->createMember(balance: 0);
        $member->balance = 500;
        $member->save();
        $member->transactions()->create([
            'type' => 'recharge',
            'amount' => 500,
            'description' => '初始充值',
        ]);

        $courseA = $this->createCourse(price: 120, capacity: 5);
        $courseB = $this->createCourse(price: 90, capacity: 5);

        $bookingA = $this->bookingService->createBooking($member->id, $courseA->id);
        $this->bookingService->createBooking($member->id, $courseB->id);
        // 取消 A，产生一笔退款
        $this->bookingService->cancelBooking($bookingA->id);

        $member->refresh();
        $recharge = (float) Transaction::where('member_id', $member->id)->where('type', 'recharge')->sum('amount');
        $consume = (float) Transaction::where('member_id', $member->id)->where('type', 'consume')->sum('amount');

        // 余额 == Σ充值 - Σ消费
        $this->assertEqualsWithDelta($recharge - $consume, (float) $member->balance, 0.001,
            '会员余额必须等于交易流水净额');
        // 具体数值：500 + 120(退) - 120 - 90 = 410
        $this->assertEquals(410.00, (float) $member->balance);
    }

    /** 回填：时间窗口内唯一命中才回填，用历史扣款额而非课程当前价 */
    public function test_backfill_fills_price_from_stable_association_in_time_window(): void
    {
        $member = $this->createMember(balance: 1000);
        $course = $this->createCourse(price: 999, capacity: 5, name: '历史课程');

        $bookedAt = now()->subMonth();
        $booking = $this->makeLegacyBooking($member, $course, $bookedAt);
        // 同一时间窗口内、描述精确匹配的唯一消费交易（真实扣款 88，异于当前价 999）
        $this->makeLegacyConsume($member, $course, 88.00, $bookedAt->copy()->addSeconds(1));

        $result = $this->backfill->resolveBooking($booking);

        $this->assertSame('filled', $result);
        $this->assertEquals(88.00, (float) $booking->fresh()->price);
        // 该消费交易被占用（建立可追溯关联）
        $tx = Transaction::where('booking_id', $booking->id)->where('type', 'consume')->first();
        $this->assertNotNull($tx);
        $this->assertEquals(88.00, (float) $tx->amount);
    }

    /** 回填：后续同名课程的消费在时间窗口外，绝不被误归属给旧预约 */
    public function test_backfill_does_not_misattribute_later_same_named_course_consume(): void
    {
        $member = $this->createMember(balance: 2000);
        $course = $this->createCourse(price: 100, capacity: 5, name: '同名课程');

        // 旧预约（一年前），但其对应消费流水缺失
        $oldBookedAt = now()->subYear();
        $oldBooking = $this->makeLegacyBooking($member, $course, $oldBookedAt);

        // 后续同名课程的另一笔预约消费（就在最近），描述相同但时间相差很远
        $this->makeLegacyConsume($member, $course, 130.00, now()->subMinutes(5));

        $result = $this->backfill->resolveBooking($oldBooking);

        // 时间窗口外 -> 视为无匹配，登记待人工处理，绝不把 130 误归给旧预约
        $this->assertSame('pending', $result);
        $this->assertNull($oldBooking->fresh()->price, '不得把后续同名课程消费误归旧预约');
        $review = BookingPriceReview::where('booking_id', $oldBooking->id)->first();
        $this->assertNotNull($review);
        $this->assertSame(BookingPriceReview::REASON_NO_MATCH, $review->reason);
        // 后续消费未被占用
        $later = Transaction::where('amount', 130.00)->first();
        $this->assertNull($later->booking_id);
    }

    /** 回填：窗口内多条候选（歧义）时登记待人工处理，记录候选交易，不写近似值 */
    public function test_backfill_records_review_when_ambiguous(): void
    {
        $member = $this->createMember(balance: 2000);
        $course = $this->createCourse(price: 100, capacity: 5, name: '歧义课程');

        $bookedAt = now()->subDay();
        $booking = $this->makeLegacyBooking($member, $course, $bookedAt);
        // 窗口内两条同描述消费 -> 无法唯一确认
        $t1 = $this->makeLegacyConsume($member, $course, 70.00, $bookedAt->copy()->addSeconds(2));
        $t2 = $this->makeLegacyConsume($member, $course, 75.00, $bookedAt->copy()->addSeconds(3));

        $result = $this->backfill->resolveBooking($booking);

        $this->assertSame('pending', $result);
        $this->assertNull($booking->fresh()->price);
        $review = BookingPriceReview::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(BookingPriceReview::REASON_AMBIGUOUS, $review->reason);
        $this->assertEqualsCanonicalizing([$t1->id, $t2->id], $review->candidate_transaction_ids);
    }

    /** 取消：无法自动确认成交价时不静默阻塞，抛出携带待办的异常 */
    public function test_cancel_unresolved_booking_throws_actionable_exception(): void
    {
        $member = $this->createMember(balance: 500);
        $course = $this->createCourse(price: 100, capacity: 5, name: '待补录课程');
        $booking = $this->makeLegacyBooking($member, $course, now()->subYear());

        try {
            $this->bookingService->cancelBooking($booking->id);
            $this->fail('应抛出 BookingPriceUnresolvedException');
        } catch (BookingPriceUnresolvedException $e) {
            $this->assertSame($booking->id, $e->review->booking_id);
            $this->assertTrue($e->review->isPending());
        }

        // 未退款、状态未变、余额未动
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertEquals(500.00, (float) $member->fresh()->balance);
    }

    /** 人工补录成交价后，在事务内完成退款、写退款交易、更新状态、关闭待办 */
    public function test_resolve_price_and_cancel_completes_refund(): void
    {
        $member = $this->createMember(balance: 500);
        $course = $this->createCourse(price: 999, capacity: 5, name: '人工补录课程');
        $booking = $this->makeLegacyBooking($member, $course, now()->subYear());

        // 先触发一次取消，生成待办
        try {
            $this->bookingService->cancelBooking($booking->id);
        } catch (BookingPriceUnresolvedException $e) {
            // expected
        }
        $this->assertDatabaseHas('booking_price_reviews', [
            'booking_id' => $booking->id,
            'status' => BookingPriceReview::STATUS_PENDING,
        ]);

        // 人工确认成交价 120（按真实成交价，而非课程当前价 999）
        $result = $this->bookingService->resolvePriceAndCancel($booking->id, 120.00, '运营小王');

        $this->assertSame('cancelled', $result->status);
        $this->assertEquals(120.00, (float) $booking->fresh()->price);
        // 退款到账
        $this->assertEquals(620.00, (float) $member->fresh()->balance);
        // 退款交易按确认成交价写入并关联预约
        $refund = Transaction::where('booking_id', $booking->id)->where('type', 'recharge')->first();
        $this->assertNotNull($refund);
        $this->assertEquals(120.00, (float) $refund->amount);
        // 待办已关闭
        $review = BookingPriceReview::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(BookingPriceReview::STATUS_RESOLVED, $review->status);
        $this->assertEquals(120.00, (float) $review->resolved_price);
        $this->assertSame('运营小王', $review->resolved_by);
    }

    /** 取消：历史预约成交价可自动回填时，直接完成退款（无需人工介入） */
    public function test_cancel_auto_backfills_then_refunds(): void
    {
        $member = $this->createMember(balance: 500);
        $course = $this->createCourse(price: 999, capacity: 5, name: '可自动确认课程');
        $bookedAt = now()->subMonth();
        $booking = $this->makeLegacyBooking($member, $course, $bookedAt);
        $this->makeLegacyConsume($member, $course, 95.00, $bookedAt->copy()->addSeconds(1));

        $result = $this->bookingService->cancelBooking($booking->id);

        $this->assertSame('cancelled', $result->status);
        // 自动回填成交价 95 并退款
        $this->assertEquals(95.00, (float) $booking->fresh()->price);
        $this->assertEquals(595.00, (float) $member->fresh()->balance);
    }

    /**
     * 构造“历史”预约：price 缺失（NULL），指定预约时间。
     */
    private function makeLegacyBooking(Member $member, Course $course, \DateTimeInterface $bookedAt): Booking
    {
        $booking = new Booking([
            'member_id' => $member->id,
            'course_id' => $course->id,
            'price' => null,
            'status' => 'confirmed',
            'booked_at' => $bookedAt,
        ]);
        // 时间戳非 fillable，显式赋值以模拟历史数据
        $booking->created_at = $bookedAt;
        $booking->updated_at = $bookedAt;
        $booking->save();

        return $booking;
    }

    /**
     * 构造“历史”消费交易：描述携带课程名，指定交易时间，未关联预约。
     */
    private function makeLegacyConsume(Member $member, Course $course, float $amount, \DateTimeInterface $at): Transaction
    {
        $tx = new Transaction([
            'member_id' => $member->id,
            'type' => 'consume',
            'amount' => $amount,
            'description' => "预约课程：{$course->name}",
        ]);
        $tx->created_at = $at;
        $tx->updated_at = $at;
        $tx->save();

        return $tx;
    }
}
