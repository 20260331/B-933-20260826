<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Course;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 课程服务类
 * 封装课程相关的业务逻辑
 */
class CourseService
{
    /**
     * 获取分页的课程列表
     */
    public function getCourses(int $page = 1, int $perPage = 10)
    {
        return Course::with([
            'bookings' => function ($query) {
                $query->where('status', 'confirmed');
            }
        ])
            ->orderBy('schedule_time', 'asc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 获取课程详情
     */
    public function getCourseDetail(int $id)
    {
        $course = Course::with([
            'bookings' => function ($query) {
                $query->where('status', 'confirmed')
                    ->with('member:id,name,phone');
            }
        ])->findOrFail($id);

        return [
            'course' => $course,
            'booked_count' => $course->getConfirmedBookingsCount(),
            'available_slots' => $course->getAvailableSlots(),
        ];
    }

    /**
     * 创建课程
     */
    public function createCourse(array $data): Course
    {
        try {
            $course = Course::create([
                'name' => $data['name'],
                'instructor' => $data['instructor'] ?? '',
                'capacity' => $data['capacity'] ?? 20,
                'price' => $data['price'],
                'schedule_time' => $data['schedule_time'],
                'duration' => $data['duration'] ?? 60,
            ]);

            Log::info('Course created', ['course_id' => $course->id, 'name' => $course->name]);

            return $course;
        } catch (\Exception $e) {
            Log::error('Failed to create course', ['error' => $e->getMessage(), 'data' => $data]);
            throw $e;
        }
    }

    /**
     * 更新课程
     *
     * 业务规则：无论本次更新是缩容、持平还是扩容，都必须先统计已确认预约人数；
     * 只要新容量（未传 capacity 时为当前容量）低于已确认预约人数就拒绝更新，
     * 事务回滚，课程名称、价格、容量等所有字段保持不变。
     * 这同时覆盖历史超卖数据（容量本就小于已确认人数）必须先扩容修正的场景。
     */
    public function updateCourse(int $id, array $data): Course
    {
        return DB::transaction(function () use ($id, $data) {
            // 锁定课程行，防止与预约下单/并发修改相互干扰
            $course = Course::lockForUpdate()->findOrFail($id);

            $newCapacity = isset($data['capacity']) ? (int) $data['capacity'] : (int) $course->capacity;

            // 无条件统计已确认预约人数（持课程行锁，与预约下单互斥）
            $confirmedCount = $course->bookings()->where('status', 'confirmed')->count();

            if ($newCapacity < $confirmedCount) {
                throw new BusinessException("课程已有 {$confirmedCount} 个已确认预约，容量不能低于已确认预约人数");
            }

            $course->update([
                'name' => $data['name'] ?? $course->name,
                'instructor' => $data['instructor'] ?? $course->instructor,
                'capacity' => $newCapacity,
                'price' => $data['price'] ?? $course->price,
                'schedule_time' => $data['schedule_time'] ?? $course->schedule_time,
                'duration' => $data['duration'] ?? $course->duration,
            ]);

            Log::info('Course updated', [
                'course_id' => $course->id,
                'new_capacity' => $newCapacity,
                'confirmed_count' => $confirmedCount,
            ]);

            return $course->fresh();
        });
    }

    /**
     * 删除课程
     */
    public function deleteCourse(int $id): bool
    {
        $course = Course::findOrFail($id);

        // 检查是否有已确认的预约
        if ($course->getConfirmedBookingsCount() > 0) {
            throw new \Exception('此课程还有已确认的预约，无法删除');
        }

        $result = $course->delete();
        Log::info('Course deleted', ['course_id' => $id]);

        return $result;
    }
}
