<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Course;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\BookingService;
use App\Services\CourseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private CourseService $courseService;
    private BookingService $bookingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->courseService = new CourseService();
        $this->bookingService = new BookingService();
    }

    private function createMember(float $balance = 1000.00): Member
    {
        return Member::create([
            'name' => '测试会员',
            'phone' => '138' . rand(10000000, 99999999),
            'email' => 'test' . rand(1, 99999) . '@example.com',
            'gender' => 'male',
            'balance' => $balance,
            'status' => 1,
        ]);
    }

    private function createCourse(int $capacity = 10, float $price = 100.00): Course
    {
        return Course::create([
            'name' => '瑜伽基础课',
            'instructor' => '张教练',
            'capacity' => $capacity,
            'price' => $price,
            'schedule_time' => now()->addDays(3),
            'duration' => 60,
        ]);
    }

    public function test_capacity_cannot_be_reduced_below_confirmed_bookings_count(): void
    {
        $course = $this->createCourse(capacity: 5, price: 50.00);
        $member1 = $this->createMember(500);
        $member2 = $this->createMember(500);
        $member3 = $this->createMember(500);

        $this->bookingService->createBooking($member1->id, $course->id);
        $this->bookingService->createBooking($member2->id, $course->id);
        $this->bookingService->createBooking($member3->id, $course->id);

        $course->refresh();
        $this->assertEquals(3, $course->getConfirmedBookingsCount());
        $originalCapacity = $course->capacity;
        $originalPrice = $course->price;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/容量不能低于已确认预约人数/');

        try {
            $this->courseService->updateCourse($course->id, ['capacity' => 2]);
        } catch (\Exception $e) {
            $course->refresh();
            $this->assertEquals($originalCapacity, $course->capacity, '缩容失败后课程容量应保持不变');
            $this->assertEquals($originalPrice, $course->price, '缩容失败后课程价格应保持不变');
            $this->assertEquals(5, $course->capacity);
            throw $e;
        }
    }

    public function test_capacity_can_be_increased_even_with_confirmed_bookings(): void
    {
        $course = $this->createCourse(capacity: 5, price: 50.00);
        $member = $this->createMember(500);
        $this->bookingService->createBooking($member->id, $course->id);

        $updated = $this->courseService->updateCourse($course->id, ['capacity' => 20]);
        $this->assertEquals(20, $updated->capacity);
    }

    public function test_capacity_can_be_set_equal_to_confirmed_count(): void
    {
        $course = $this->createCourse(capacity: 10, price: 50.00);
        $member1 = $this->createMember(500);
        $member2 = $this->createMember(500);

        $this->bookingService->createBooking($member1->id, $course->id);
        $this->bookingService->createBooking($member2->id, $course->id);

        $updated = $this->courseService->updateCourse($course->id, ['capacity' => 2]);
        $this->assertEquals(2, $updated->capacity);
    }

    public function test_booking_saves_actual_price_paid(): void
    {
        $course = $this->createCourse(capacity: 5, price: 150.00);
        $member = $this->createMember(1000);

        $booking = $this->bookingService->createBooking($member->id, $course->id);

        $this->assertEquals(150.00, (float) $booking->price_paid);
        $this->assertNotEquals(0, (float) $booking->price_paid);
    }

    public function test_cancel_booking_refunds_at_original_price_after_course_price_changed(): void
    {
        $originalPrice = 100.00;
        $newPrice = 300.00;

        $course = $this->createCourse(capacity: 5, price: $originalPrice);
        $member = $this->createMember(1000);

        $initialBalance = (float) $member->balance;

        $booking = $this->bookingService->createBooking($member->id, $course->id);
        $member->refresh();
        $balanceAfterBooking = (float) $member->balance;
        $this->assertEquals($initialBalance - $originalPrice, $balanceAfterBooking);

        $this->courseService->updateCourse($course->id, ['price' => $newPrice]);

        $cancelledBooking = $this->bookingService->cancelBooking($booking->id);
        $member->refresh();

        $finalBalance = (float) $member->balance;
        $this->assertEquals(
            $initialBalance,
            $finalBalance,
            '取消预约后余额应恢复到预约前金额（按原价退款）'
        );

        $this->assertEquals(100.00, (float) $cancelledBooking->price_paid);

        $course->refresh();
        $this->assertEquals(300.00, (float) $course->price, '课程价格应已更新为新价格');
    }

    public function test_cancel_booking_records_refund_transaction(): void
    {
        $course = $this->createCourse(capacity: 5, price: 120.00);
        $member = $this->createMember(1000);

        $booking = $this->bookingService->createBooking($member->id, $course->id);

        $consumeTxns = Transaction::where('member_id', $member->id)
            ->where('type', 'consume')
            ->get();
        $this->assertCount(1, $consumeTxns);
        $this->assertEquals(120.00, (float) $consumeTxns->first()->amount);

        $this->bookingService->cancelBooking($booking->id);

        $refundTxns = Transaction::where('member_id', $member->id)
            ->where('type', 'refund')
            ->get();
        $this->assertCount(1, $refundTxns, '应存在一条退款交易记录');
        $this->assertEquals(120.00, (float) $refundTxns->first()->amount);
        $this->assertStringContainsString('取消预约退款', $refundTxns->first()->description);
    }

    public function test_balance_and_transaction_records_are_consistent(): void
    {
        $course = $this->createCourse(capacity: 5, price: 80.00);
        $member = $this->createMember(500);

        $initialBalance = (float) $member->balance;

        $booking = $this->bookingService->createBooking($member->id, $course->id);
        $member->refresh();

        $this->assertEquals($initialBalance - 80.00, (float) $member->balance);

        $totalConsume = (float) Transaction::where('member_id', $member->id)
            ->where('type', 'consume')
            ->sum('amount');
        $this->assertEquals(80.00, $totalConsume);

        $this->bookingService->cancelBooking($booking->id);
        $member->refresh();

        $this->assertEquals($initialBalance, (float) $member->balance, '取消后余额应完全恢复');

        $totalRefund = (float) Transaction::where('member_id', $member->id)
            ->where('type', 'refund')
            ->sum('amount');
        $this->assertEquals(80.00, $totalRefund, '退款总额应等于消费金额');

        $netAmount = $initialBalance - $totalConsume + $totalRefund;
        $this->assertEquals(
            (float) $member->balance,
            $netAmount,
            '余额 = 初始余额 - 消费总额 + 退款总额，应保持一致'
        );
    }

    public function test_price_change_does_not_affect_existing_booking_refund(): void
    {
        $course = $this->createCourse(capacity: 10, price: 200.00);
        $member1 = $this->createMember(1000);
        $member2 = $this->createMember(1000);

        $booking1 = $this->bookingService->createBooking($member1->id, $course->id);

        $this->courseService->updateCourse($course->id, ['price' => 50.00]);

        $booking2 = $this->bookingService->createBooking($member2->id, $course->id);

        $this->assertEquals(200.00, (float) $booking1->price_paid, '第一个预约应保留原价 200');
        $this->assertEquals(50.00, (float) $booking2->price_paid, '第二个预约应使用新价 50');

        $this->bookingService->cancelBooking($booking1->id);
        $member1->refresh();
        $this->assertEquals(1000.00, (float) $member1->balance, '会员1应按 200 退款，余额恢复至 1000');

        $refundTxn1 = Transaction::where('member_id', $member1->id)
            ->where('type', 'refund')
            ->first();
        $this->assertEquals(200.00, (float) $refundTxn1->amount);

        $this->bookingService->cancelBooking($booking2->id);
        $member2->refresh();
        $this->assertEquals(1000.00, (float) $member2->balance, '会员2应按 50 退款，余额恢复至 1000');

        $refundTxn2 = Transaction::where('member_id', $member2->id)
            ->where('type', 'refund')
            ->first();
        $this->assertEquals(50.00, (float) $refundTxn2->amount);
    }

    public function test_failed_capacity_update_preserves_all_course_fields(): void
    {
        $course = $this->createCourse(capacity: 10, price: 100.00);
        $member = $this->createMember(500);

        $this->bookingService->createBooking($member->id, $course->id);

        $originalData = [
            'name' => $course->name,
            'instructor' => $course->instructor,
            'capacity' => $course->capacity,
            'price' => (float) $course->price,
            'duration' => $course->duration,
        ];

        try {
            $this->courseService->updateCourse($course->id, [
                'capacity' => 0,
                'name' => '被篡改的名称',
                'price' => 999.00,
            ]);
            $this->fail('缩容到 0 应当抛出异常');
        } catch (\Exception $e) {
            $course->refresh();
            $this->assertEquals($originalData['name'], $course->name);
            $this->assertEquals($originalData['instructor'], $course->instructor);
            $this->assertEquals($originalData['capacity'], $course->capacity);
            $this->assertEquals($originalData['price'], (float) $course->price);
            $this->assertEquals($originalData['duration'], $course->duration);
        }
    }

    public function test_cancel_booking_with_zero_price_paid_is_refused(): void
    {
        $course = $this->createCourse(capacity: 5, price: 100.00);
        $member = $this->createMember(500);

        $booking = $this->bookingService->createBooking($member->id, $course->id);

        DB::table('bookings')
            ->where('id', $booking->id)
            ->update(['price_paid' => 0]);

        $booking->refresh();
        $member->refresh();
        $balanceBefore = (float) $member->balance;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('成交价格缺失或异常');

        try {
            $this->bookingService->cancelBooking($booking->id);
        } catch (\Exception $e) {
            $booking->refresh();
            $member->refresh();

            $this->assertEquals(
                'confirmed',
                $booking->status,
                '退款失败后预约状态应保持 confirmed'
            );
            $this->assertEquals(
                $balanceBefore,
                (float) $member->balance,
                '退款失败后会员余额应保持不变'
            );
            $this->assertEquals(
                0,
                Transaction::where('member_id', $member->id)->where('type', 'refund')->count(),
                '退款失败不应产生退款交易记录'
            );
            throw $e;
        }
    }
}
