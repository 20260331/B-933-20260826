<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Course;
use App\Models\Member;
use App\Services\CourseService;
use Illuminate\Database\QueryException;
use Tests\TestCase;

/**
 * 课程更新接口 HTTP 状态码分层测试
 *
 * - 业务校验失败（容量低于已确认预约人数）：422
 * - 课程不存在：404
 * - 数据库异常/其他非预期异常：500（保持原有行为）
 */
class CourseApiHttpTest extends TestCase
{
    private function makeCourse(int $capacity = 10, float $price = 100.0): Course
    {
        return Course::create([
            'name' => 'HTTP测试课程',
            'instructor' => '测试教练',
            'capacity' => $capacity,
            'price' => $price,
            'schedule_time' => now()->addWeek(),
            'duration' => 60,
        ]);
    }

    private function makeMember(): Member
    {
        return Member::create([
            'name' => 'HTTP测试会员',
            'phone' => '136' . random_int(10000000, 99999999),
            'gender' => 'male',
            'balance' => 1000,
            'status' => 1,
        ]);
    }

    /**
     * 容量低于已确认预约人数：返回 422，响应体结构保持兼容，且数据不变
     */
    public function test_capacity_violation_returns_422(): void
    {
        $course = $this->makeCourse(capacity: 2);
        // 直接写入 2 个已确认预约（模拟历史/已有预约）
        for ($i = 0; $i < 2; $i++) {
            Booking::create([
                'member_id' => $this->makeMember()->id,
                'course_id' => $course->id,
                'price' => 100.00,
                'status' => 'confirmed',
                'booked_at' => now(),
            ]);
        }

        $response = $this->putJson("/api/courses/{$course->id}", [
            'capacity' => 1,
            'name' => '夹带改名',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertStringContainsString('已确认预约', $response->json('message'));

        // 数据必须保持不变
        $fresh = Course::find($course->id);
        $this->assertSame(2, (int) $fresh->capacity);
        $this->assertSame('HTTP测试课程', $fresh->name);
    }

    /**
     * 超卖状态下改名（容量持平但低于已确认人数）：同样返回 422
     */
    public function test_oversold_name_only_update_returns_422(): void
    {
        $course = $this->makeCourse(capacity: 2);
        for ($i = 0; $i < 5; $i++) {
            Booking::create([
                'member_id' => $this->makeMember()->id,
                'course_id' => $course->id,
                'price' => 100.00,
                'status' => 'confirmed',
                'booked_at' => now(),
            ]);
        }

        $this->putJson("/api/courses/{$course->id}", ['name' => '超卖改名'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame('HTTP测试课程', Course::find($course->id)->name);
    }

    /**
     * 课程不存在：返回 404
     */
    public function test_missing_course_returns_404(): void
    {
        $this->putJson('/api/courses/999999', ['name' => '不存在'])
            ->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    /**
     * 数据库异常（QueryException）：保持原有 500
     */
    public function test_database_exception_returns_500(): void
    {
        $course = $this->makeCourse();

        $this->app->instance(CourseService::class, new class extends CourseService {
            public function updateCourse(int $id, array $data): Course
            {
                throw new QueryException(
                    'mysql',
                    'update courses set ...',
                    [],
                    new \RuntimeException('simulated database failure')
                );
            }
        });

        $this->putJson("/api/courses/{$course->id}", ['name' => '触发DB异常'])
            ->assertStatus(500)
            ->assertJson(['success' => false]);
    }

    /**
     * 其他非预期异常：保持原有 500
     */
    public function test_unexpected_exception_returns_500(): void
    {
        $course = $this->makeCourse();

        $this->app->instance(CourseService::class, new class extends CourseService {
            public function updateCourse(int $id, array $data): Course
            {
                throw new \RuntimeException('unexpected boom');
            }
        });

        $this->putJson("/api/courses/{$course->id}", ['name' => '触发意外异常'])
            ->assertStatus(500)
            ->assertJson(['success' => false]);
    }

    /**
     * 合法更新：返回 200 且数据生效
     */
    public function test_valid_update_returns_200(): void
    {
        $course = $this->makeCourse(capacity: 10);

        $this->putJson("/api/courses/{$course->id}", ['name' => '更新后的课程名'])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'message' => '更新成功']);

        $this->assertSame('更新后的课程名', Course::find($course->id)->name);
    }

    /**
     * 请求参数校验失败（如 capacity=0）仍为 422（表单校验层）
     */
    public function test_invalid_payload_returns_422_validation(): void
    {
        $course = $this->makeCourse();

        $this->putJson("/api/courses/{$course->id}", ['capacity' => 0])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }
}
