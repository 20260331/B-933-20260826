<?php

namespace App\Services;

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
     * 使用数据库事务并对课程加锁，防止在校验容量时并发预约导致的竞态。
     * 若把容量调整为低于当前已确认预约人数，则抛出异常且课程数据保持不变。
     */
    public function updateCourse(int $id, array $data): Course
    {
        return DB::transaction(function () use ($id, $data) {
            $course = Course::lockForUpdate()->findOrFail($id);

            // 容量缩减校验：不得低于已确认预约人数
            if (array_key_exists('capacity', $data) && $data['capacity'] !== null) {
                $confirmedCount = $course->getConfirmedBookingsCount();
                if ((int) $data['capacity'] < $confirmedCount) {
                    throw new \Exception("课程已有 {$confirmedCount} 个已确认预约，容量不能小于该人数");
                }
            }

            $course->update([
                'name' => $data['name'] ?? $course->name,
                'instructor' => $data['instructor'] ?? $course->instructor,
                'capacity' => $data['capacity'] ?? $course->capacity,
                'price' => $data['price'] ?? $course->price,
                'schedule_time' => $data['schedule_time'] ?? $course->schedule_time,
                'duration' => $data['duration'] ?? $course->duration,
            ]);

            Log::info('Course updated', ['course_id' => $course->id]);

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
