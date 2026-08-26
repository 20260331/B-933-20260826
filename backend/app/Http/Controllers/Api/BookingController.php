<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

/**
 * 预约控制器
 * 处理预约相关的HTTP请求
 */
class BookingController extends Controller
{
    protected $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    /**
     * 获取所有预约记录
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 10);

            $bookings = $this->bookingService->getBookings($page, $perPage);

            return response()->json([
                'success' => true,
                'data' => $bookings,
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
     * 获取指定会员的预约记录
     */
    public function getByMember(int $memberId): JsonResponse
    {
        try {
            $bookings = $this->bookingService->getMemberBookings($memberId);

            return response()->json([
                'success' => true,
                'data' => $bookings,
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
     * 创建预约
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'member_id' => 'required|integer|exists:members,id',
            'course_id' => 'required|integer|exists:courses,id',
        ], [
            'member_id.required' => '会员ID不能为空',
            'member_id.exists' => '会员不存在',
            'course_id.required' => '课程ID不能为空',
            'course_id.exists' => '课程不存在',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $booking = $this->bookingService->createBooking(
                $request->member_id,
                $request->course_id
            );

            return response()->json([
                'success' => true,
                'data' => $booking,
                'message' => '预约成功',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * 取消预约
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $booking = $this->bookingService->cancelBooking($id);

            return response()->json([
                'success' => true,
                'data' => $booking,
                'message' => '预约已取消，费用已退回',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
