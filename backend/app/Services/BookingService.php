<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Course;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 预约服务类
 * 封装预约相关的业务逻辑
 */
class BookingService
{
    /**
     * 获取所有预约记录
     */
    public function getBookings(int $page = 1, int $perPage = 10)
    {
        return Booking::with(['member:id,name,phone', 'course:id,name,instructor,schedule_time,price'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 获取会员的预约记录
     */
    public function getMemberBookings(int $memberId)
    {
        return Booking::with(['course:id,name,instructor,schedule_time,price,duration'])
            ->where('member_id', $memberId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * 创建预约（含余额扣减和容量检查）
     */
    public function createBooking(int $memberId, int $courseId): Booking
    {
        return DB::transaction(function () use ($memberId, $courseId) {
            // 锁定会员和课程记录，防止并发问题
            $member = Member::lockForUpdate()->findOrFail($memberId);
            $course = Course::lockForUpdate()->findOrFail($courseId);

            // 检查会员状态
            if (!$member->isActive()) {
                throw new \Exception('会员账户未激活，无法预约');
            }

            // 检查课程容量
            if (!$course->hasAvailableSlots()) {
                throw new \Exception('课程名额已满，无法预约');
            }

            // 检查余额
            if (!$member->hasEnoughBalance($course->price)) {
                throw new \Exception('账户余额不足，请先充值');
            }

            // 检查是否已预约
            $existingBooking = Booking::where('member_id', $memberId)
                ->where('course_id', $courseId)
                ->where('status', '!=', 'cancelled')
                ->first();

            if ($existingBooking) {
                throw new \Exception('您已预约过此课程');
            }

            // 扣减余额
            $member->balance -= $course->price;
            $member->save();

            // 记录消费
            $member->transactions()->create([
                'type' => 'consume',
                'amount' => $course->price,
                'description' => "预约课程：{$course->name}",
            ]);

            // 创建预约记录（保存实际成交价格）
            $booking = Booking::create([
                'member_id' => $memberId,
                'course_id' => $courseId,
                'status' => 'confirmed',
                'price_paid' => $course->price,
                'booked_at' => now(),
            ]);

            Log::info('Booking created', [
                'booking_id' => $booking->id,
                'member_id' => $memberId,
                'course_id' => $courseId,
                'price_paid' => $course->price,
            ]);

            return $booking->load(['member', 'course']);
        });
    }

    /**
     * 取消预约（含退款）
     */
    public function cancelBooking(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId) {
            $booking = Booking::lockForUpdate()->findOrFail($bookingId);

            if ($booking->status === 'cancelled') {
                throw new \Exception('此预约已取消');
            }

            $member = Member::lockForUpdate()->find($booking->member_id);
            $course = Course::find($booking->course_id);

            $rawPrice = $booking->getRawOriginal('price_paid');
            $refundAmount = (float) $rawPrice;
            if (is_null($rawPrice) || $refundAmount <= 0) {
                throw new \Exception('预约成交价格缺失或异常，无法退款，请联系管理员处理');
            }

            $member->balance += $refundAmount;
            $member->save();

            // 记录退款交易
            $member->transactions()->create([
                'type' => 'refund',
                'amount' => $refundAmount,
                'description' => "取消预约退款：{$course->name}",
            ]);

            // 更新预约状态
            $booking->cancel();

            Log::info('Booking cancelled', [
                'booking_id' => $bookingId,
                'refund_amount' => $refundAmount,
            ]);

            return $booking->fresh(['member', 'course']);
        });
    }
}
