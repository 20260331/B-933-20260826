<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Services\CourseService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

/**
 * 课程控制器
 * 处理课程相关的HTTP请求
 */
class CourseController extends Controller
{
    protected $courseService;

    public function __construct(CourseService $courseService)
    {
        $this->courseService = $courseService;
    }

    /**
     * 获取课程列表
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 10);

            $courses = $this->courseService->getCourses($page, $perPage);

            // 为每个课程添加剩余名额信息
            $courses->getCollection()->transform(function ($course) {
                $course->available_slots = $course->getAvailableSlots();
                $course->booked_count = $course->getConfirmedBookingsCount();
                return $course;
            });

            return response()->json([
                'success' => true,
                'data' => $courses,
                'message' => '获取成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '获取失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 获取课程详情
     */
    public function show(int $id): JsonResponse
    {
        try {
            $data = $this->courseService->getCourseDetail($id);

            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => '获取成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '获取失败：' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * 创建课程
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'instructor' => 'nullable|string|max:50',
            'capacity' => 'nullable|integer|min:1',
            'price' => 'required|numeric|min:0',
            'schedule_time' => 'required|date',
            'duration' => 'nullable|integer|min:1',
        ], [
            'name.required' => '课程名称不能为空',
            'price.required' => '课程价格不能为空',
            'price.numeric' => '价格必须为数字',
            'schedule_time.required' => '课程时间不能为空',
            'schedule_time.date' => '课程时间格式不正确',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $course = $this->courseService->createCourse($request->all());

            return response()->json([
                'success' => true,
                'data' => $course,
                'message' => '课程创建成功',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '创建失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 更新课程
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:100',
            'instructor' => 'nullable|string|max:50',
            'capacity' => 'nullable|integer|min:1',
            'price' => 'sometimes|required|numeric|min:0',
            'schedule_time' => 'sometimes|required|date',
            'duration' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $course = $this->courseService->updateCourse($id, $request->all());

            return response()->json([
                'success' => true,
                'data' => $course,
                'message' => '更新成功',
            ]);
        } catch (BusinessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '更新失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 删除课程
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->courseService->deleteCourse($id);

            return response()->json([
                'success' => true,
                'message' => '删除成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '删除失败：' . $e->getMessage(),
            ], 500);
        }
    }
}
