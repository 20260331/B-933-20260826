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

            // 成交价格：以预约当下的课程价格为准，后续课程调价不影响本预约
            $dealPrice = $course->price;

            // 扣减余额
            $member->balance -= $dealPrice;
            $member->save();

            // 创建预约记录，保存成交价格快照
            $booking = Booking::create([
                'member_id' => $memberId,
                'course_id' => $courseId,
                'price' => $dealPrice,
                'status' => 'confirmed',
                'booked_at' => now(),
            ]);

            // 记录消费（关联预约，便于审计追溯）
            $member->transactions()->create([
                'booking_id' => $booking->id,
                'type' => 'consume',
                'amount' => $dealPrice,
                'description' => "预约课程：{$course->name}",
            ]);

            Log::info('Booking created', [
                'booking_id' => $booking->id,
                'member_id' => $memberId,
                'course_id' => $courseId,
                'price' => $dealPrice,
            ]);

            return $booking->load(['member', 'course']);
        });
    }

    /**
     * 取消预约（含退款）
     *
     * 退款规则：始终按预约时保存的成交价格（bookings.price 不可变快照）退款，
     * 课程后续调价不影响历史预约的退款金额；退款单独记录为 refund 交易。
     *
     * 历史预约若缺少成交价格（price 为 NULL，成交价待人工核实），
     * 禁止按课程现价等不可靠金额自动退款，需人工处理。
     */
    public function cancelBooking(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId) {
            $booking = Booking::lockForUpdate()->findOrFail($bookingId);

            if ($booking->status === 'cancelled') {
                throw new \Exception('此预约已取消');
            }

            // 成交价缺失（历史遗留数据）：在任何资金变动之前中止，
            // 事务回滚，余额与交易记录均不受影响，转人工核实处理。
            if (!$booking->hasDealPrice()) {
                throw new \Exception('该预约为历史记录，成交价待人工核实，无法自动退款，请联系管理员人工处理');
            }

            $member = Member::lockForUpdate()->findOrFail($booking->member_id);
            $course = Course::find($booking->course_id);
            $courseName = $course ? $course->name : "课程#{$booking->course_id}";

            // 退款金额始终取预约成交价格快照（严格使用该价格，禁止回退到课程现价）
            $refundAmount = $booking->price;

            // 退款到余额
            $member->balance += $refundAmount;
            $member->save();

            // 记录退款交易（refund 类型，关联预约）
            $member->transactions()->create([
                'booking_id' => $booking->id,
                'type' => 'refund',
                'amount' => $refundAmount,
                'description' => "取消预约退款：{$courseName}",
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
