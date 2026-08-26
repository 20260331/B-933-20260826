<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Exceptions\BookingPriceUnresolvedException;
use App\Models\BookingPriceReview;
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
        } catch (BookingPriceUnresolvedException $e) {
            // 成交价无法自动确认：不阻塞，返回待人工处理信息，引导补录成交价
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [
                    'requires_manual_review' => true,
                    'review' => $e->review,
                ],
            ], 409);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * 获取待人工处理的成交价补录记录
     */
    public function priceReviews(): JsonResponse
    {
        $reviews = BookingPriceReview::with(['booking.member:id,name,phone', 'booking.course:id,name,price'])
            ->where('status', BookingPriceReview::STATUS_PENDING)
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $reviews,
            'message' => '获取成功',
        ]);
    }

    /**
     * 人工确认成交价并取消预约（含退款）
     */
    public function resolveAndCancel(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'price' => 'required|numeric|min:0',
            'operator' => 'nullable|string|max:100',
            'transaction_id' => 'nullable|integer|exists:transactions,id',
        ], [
            'price.required' => '请填写确认的成交价',
            'price.numeric' => '成交价必须为数字',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $booking = $this->bookingService->resolvePriceAndCancel(
                $id,
                (float) $request->price,
                $request->operator,
                $request->transaction_id !== null ? (int) $request->transaction_id : null
            );

            return response()->json([
                'success' => true,
                'data' => $booking,
                'message' => '已按确认成交价完成退款并取消预约',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
