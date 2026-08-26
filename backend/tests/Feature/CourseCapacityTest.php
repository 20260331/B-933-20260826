<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Models\Course;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\BookingService;
use App\Services\CourseService;
use Tests\TestCase;

/**
 * 课程容量缩容保护测试
 */
class CourseCapacityTest extends TestCase
{

    private function makeMember(float $balance = 1000.0): Member
    {
        return Member::create([
            'name' => '容量测试会员',
            'phone' => '138' . random_int(10000000, 99999999),
            'gender' => 'male',
            'balance' => $balance,
            'status' => 1,
        ]);
    }

    private function makeCourse(int $capacity = 10, float $price = 100.0): Course
    {
        return Course::create([
            'name' => '容量测试课程',
            'instructor' => '测试教练',
            'capacity' => $capacity,
            'price' => $price,
            'schedule_time' => now()->addWeek(),
            'duration' => 60,
        ]);
    }

    /**
     * 已有已确认预约时，禁止把容量缩到低于已确认预约人数，
     * 失败后课程数据必须完全保持不变（事务回滚）
     */
    public function test_capacity_cannot_shrink_below_confirmed_bookings(): void
    {
        $course = $this->makeCourse(capacity: 2, price: 100.0);
        $m1 = $this->makeMember();
        $m2 = $this->makeMember();
        $bookingService = app(BookingService::class);
        $bookingService->createBooking($m1->id, $course->id);
        $bookingService->createBooking($m2->id, $course->id);

        $before = Course::find($course->id);

        $threw = false;
        try {
            // 同时夹带改名/改价，验证事务整体回滚
            app(CourseService::class)->updateCourse($course->id, [
                'capacity' => 1,
                'name' => '被篡改的名称',
                'price' => 999.0,
            ]);
        } catch (\Exception $e) {
            $threw = true;
            $this->assertStringContainsString('已确认预约', $e->getMessage());
        }
        $this->assertTrue($threw, '容量低于已确认预约人数时必须抛异常拒绝');

        $after = Course::find($course->id);
        $this->assertSame(2, (int) $after->capacity, '失败后容量必须保持原值 2');
        $this->assertSame($before->name, $after->name, '失败后课程名不得被篡改');
        $this->assertSame((string) $before->price, (string) $after->price, '失败后价格不得变动');

        // 会员数据与交易记录不受影响
        $this->assertSame('900.00', (string) Member::find($m1->id)->balance);
        $this->assertSame('900.00', (string) Member::find($m2->id)->balance);
        $this->assertSame(
            2,
            Transaction::whereIn('member_id', [$m1->id, $m2->id])->where('type', 'consume')->count()
        );
    }

    /**
     * 容量调整为等于已确认预约人数时应放行
     */
    public function test_capacity_equal_to_confirmed_count_is_allowed(): void
    {
        $course = $this->makeCourse(capacity: 5);
        $bookingService = app(BookingService::class);
        $bookingService->createBooking($this->makeMember()->id, $course->id);
        $bookingService->createBooking($this->makeMember()->id, $course->id);

        app(CourseService::class)->updateCourse($course->id, ['capacity' => 2]);

        $this->assertSame(2, (int) Course::find($course->id)->capacity);
    }

    /**
     * 扩容始终允许
     */
    public function test_expand_capacity_is_allowed(): void
    {
        $course = $this->makeCourse(capacity: 2);
        $bookingService = app(BookingService::class);
        $bookingService->createBooking($this->makeMember()->id, $course->id);
        $bookingService->createBooking($this->makeMember()->id, $course->id);

        app(CourseService::class)->updateCourse($course->id, ['capacity' => 10]);

        $this->assertSame(10, (int) Course::find($course->id)->capacity);
    }

    /**
     * 历史超卖数据：容量已低于已确认预约人数时，
     * 无论改名/改价（容量持平）还是扩容但仍低于已确认人数，都必须拒绝且字段不变；
     * 只有扩容到不低于已确认人数后才放行。
     */
    public function test_oversold_legacy_data_blocks_any_update_until_capacity_covers_confirmed(): void
    {
        // 模拟历史超卖：容量 2 却存在 5 个已确认预约（直接写入，绕过下单容量检查）
        $course = $this->makeCourse(capacity: 2, price: 100.0);
        for ($i = 0; $i < 5; $i++) {
            Booking::create([
                'member_id' => $this->makeMember()->id,
                'course_id' => $course->id,
                'price' => 100.00,
                'status' => 'confirmed',
                'booked_at' => now(),
            ]);
        }

        $service = app(CourseService::class);
        $before = Course::find($course->id);

        // 1) 仅改名（容量持平 2 < 已确认 5）：必须拒绝
        $this->assertRejectsBusiness(function () use ($service, $course) {
            $service->updateCourse($course->id, ['name' => '超卖改名']);
        });

        // 2) 仅改价（容量持平）：必须拒绝
        $this->assertRejectsBusiness(function () use ($service, $course) {
            $service->updateCourse($course->id, ['price' => 666.0]);
        });

        // 3) 扩容到 4（仍低于已确认 5）：必须拒绝
        $this->assertRejectsBusiness(function () use ($service, $course) {
            $service->updateCourse($course->id, ['capacity' => 4, 'name' => '扩容不足改名']);
        });

        // 所有字段必须保持不变（名称、价格、容量均未被篡改）
        $after = Course::find($course->id);
        $this->assertSame(2, (int) $after->capacity, '超卖状态下更新失败后容量必须保持 2');
        $this->assertSame($before->name, $after->name, '超卖状态下更新失败后名称不得变动');
        $this->assertSame((string) $before->price, (string) $after->price, '超卖状态下更新失败后价格不得变动');
        $this->assertSame($before->instructor, $after->instructor);
        $this->assertSame($before->schedule_time->toDateTimeString(), $after->schedule_time->toDateTimeString());
        $this->assertSame((int) $before->duration, (int) $after->duration);

        // 4) 扩容到 5（等于已确认人数）：放行
        $service->updateCourse($course->id, ['capacity' => 5]);
        $this->assertSame(5, (int) Course::find($course->id)->capacity);

        // 5) 修正后再改名/改价：放行，且容量保持为 5
        $service->updateCourse($course->id, ['name' => '超卖修正后改名', 'price' => 333.0]);
        $fixed = Course::find($course->id);
        $this->assertSame(5, (int) $fixed->capacity);
        $this->assertSame('超卖修正后改名', $fixed->name);
        $this->assertSame('333.00', (string) $fixed->price);
    }

    /**
     * 正常（未超卖）状态下，不涉及容量的改名/改价应正常放行
     */
    public function test_non_capacity_update_succeeds_when_not_oversold(): void
    {
        $course = $this->makeCourse(capacity: 10);
        app(BookingService::class)->createBooking($this->makeMember()->id, $course->id);

        app(CourseService::class)->updateCourse($course->id, ['name' => '正常改名', 'price' => 333.0]);

        $fresh = Course::find($course->id);
        $this->assertSame('正常改名', $fresh->name);
        $this->assertSame('333.00', (string) $fresh->price);
        $this->assertSame(10, (int) $fresh->capacity, '未传 capacity 时容量必须保持原值');
    }

    /**
     * 断言调用抛出业务校验异常
     */
    private function assertRejectsBusiness(callable $fn): void
    {
        $threw = false;
        try {
            $fn();
        } catch (BusinessException $e) {
            $threw = true;
            $this->assertStringContainsString('已确认预约', $e->getMessage());
        }
        $this->assertTrue($threw, '新容量低于已确认预约人数时必须抛出 BusinessException 拒绝更新');
    }
}
