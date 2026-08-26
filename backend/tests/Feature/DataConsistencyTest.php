<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Transaction;
use App\Services\BookingService;
use App\Services\CourseService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 预约与课程容量数据一致性测试
 */
class DataConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private CourseService $courseService;
    private BookingService $bookingService;
    private int $memberSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->courseService = $this->app->make(CourseService::class);
        $this->bookingService = $this->app->make(BookingService::class);
    }

    private function createMember(float $balance = 500): Member
    {
        $this->memberSeq++;

        return Member::create([
            'name' => "测试会员{$this->memberSeq}",
            'phone' => '138' . str_pad((string) $this->memberSeq, 8, '0', STR_PAD_LEFT),
            'email' => "member{$this->memberSeq}@test.com",
            'gender' => 'male',
            'balance' => $balance,
            'status' => 1,
        ]);
    }

    private function createCourse(array $overrides = [])
    {
        return $this->courseService->createCourse(array_merge([
            'name' => '瑜伽课',
            'instructor' => '张教练',
            'capacity' => 2,
            'price' => 100,
            'schedule_time' => '2026-09-01 10:00:00',
            'duration' => 60,
        ], $overrides));
    }

    /**
     * 场景一：缩容低于已确认预约数时更新失败，且课程数据完全不变
     */
    public function test_capacity_cannot_be_reduced_below_confirmed_bookings(): void
    {
        $course = $this->createCourse(['capacity' => 2, 'price' => 100]);
        $m1 = $this->createMember();
        $m2 = $this->createMember();
        $this->bookingService->createBooking($m1->id, $course->id);
        $this->bookingService->createBooking($m2->id, $course->id);

        // 缩容到 1（低于已确认 2 人），同时携带名称和价格，验证整体回滚
        $response = $this->putJson("/api/courses/{$course->id}", [
            'capacity' => 1,
            'name' => '被改名的课',
            'price' => 999,
        ]);

        $response->assertStatus(400)->assertJson(['success' => false]);

        // 课程数据必须保持不变
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'capacity' => 2,
            'name' => '瑜伽课',
            'price' => 100,
        ]);

        // 边界：容量改为等于已确认预约数时允许更新
        $this->putJson("/api/courses/{$course->id}", ['capacity' => 2])->assertStatus(200);
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'capacity' => 2]);
    }

    /**
     * 场景二：预约后调价再取消，退款金额仍为原成交价
     */
    public function test_refund_uses_booking_price_after_course_price_change(): void
    {
        $course = $this->createCourse(['price' => 100]);
        $member = $this->createMember(500);

        $booking = $this->bookingService->createBooking($member->id, $course->id);
        $this->assertEquals('100.00', $booking->price, '预约时必须保存成交价格');
        $this->assertEquals(400.0, (float) $member->fresh()->balance);

        // 预约后调价 100 -> 150
        $this->courseService->updateCourse($course->id, ['price' => 150]);

        // 取消预约
        $this->deleteJson("/api/bookings/{$booking->id}")
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // 余额精确恢复：退款=成交价100，而非现价150
        $this->assertEquals(500.0, (float) $member->fresh()->balance);

        // 退款交易金额严格等于成交价
        $refund = Transaction::where('member_id', $member->id)->where('type', 'recharge')->sole();
        $this->assertEquals('100.00', $refund->amount);
        $this->assertStringContainsString('取消预约退款', (string) $refund->description);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
            'price' => 100,
        ]);
    }

    /**
     * 场景三：退款后余额与交易流水严格一致
     */
    public function test_balance_matches_transaction_ledger(): void
    {
        $course = $this->createCourse(['price' => 100]);
        $m1 = $this->createMember(500);
        $m2 = $this->createMember(300);

        $b1 = $this->bookingService->createBooking($m1->id, $course->id);
        $this->bookingService->createBooking($m2->id, $course->id);

        $this->courseService->updateCourse($course->id, ['price' => 150]);
        $this->bookingService->cancelBooking($b1->id);

        // 会员1: 500 - 100 + 100 = 500；会员2: 300 - 100 = 200
        $this->assertLedgerConsistent($m1->id, 500);
        $this->assertLedgerConsistent($m2->id, 300);

        // 会员1取消后再次预约，按新价150成交
        $b3 = $this->bookingService->createBooking($m1->id, $course->id);
        $this->assertEquals('150.00', $b3->price);
        $this->assertLedgerConsistent($m1->id, 500);
    }

    /**
     * 成交价字段在数据库层不可为空
     */
    public function test_booking_price_is_not_nullable(): void
    {
        $course = $this->createCourse();
        $member = $this->createMember();

        $this->expectException(QueryException::class);
        DB::table('bookings')->insert([
            'member_id' => $member->id,
            'course_id' => $course->id,
            'status' => 'confirmed',
            'price' => null,
            'booked_at' => now(),
        ]);
    }

    private function assertLedgerConsistent(int $memberId, float $initialBalance): void
    {
        $ledger = $initialBalance;
        foreach (Transaction::where('member_id', $memberId)->get() as $tx) {
            $ledger += $tx->type === 'recharge' ? (float) $tx->amount : -(float) $tx->amount;
        }

        $actual = (float) Member::find($memberId)->balance;
        $this->assertEqualsWithDelta($ledger, $actual, 0.001, "会员{$memberId}余额与交易流水不一致");
    }
}
