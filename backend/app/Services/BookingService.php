<?php

namespace App\Services;

use App\Exceptions\BookingPriceUnresolvedException;
use App\Models\Booking;
use App\Models\BookingPriceReview;
use App\Models\Member;
use App\Models\Course;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 预约服务类
 * 封装预约相关的业务逻辑
 */
class BookingService
{
    public function __construct(
        private BookingPriceBackfillService $priceBackfill
    ) {
    }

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

            // 记录本次预约的实际成交价格，后续调价不影响该笔预约的退款
            $dealPrice = $course->price;

            // 扣减余额
            $member->balance -= $dealPrice;
            $member->save();

            // 先创建预约记录，保存成交价格
            $booking = Booking::create([
                'member_id' => $memberId,
                'course_id' => $courseId,
                'price' => $dealPrice,
                'status' => 'confirmed',
                'booked_at' => now(),
            ]);

            // 记录消费，并关联到本次预约，便于追溯
            $booking->transactions()->create([
                'member_id' => $memberId,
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
     * 始终按预约的实际成交价退款。若历史预约缺少成交价：
     *   1) 先尝试用稳定关联信息自动回填；
     *   2) 回填成功则正常退款；
     *   3) 仍无法确认时，生成待人工处理记录并抛出 BookingPriceUnresolvedException，
     *      引导走 resolvePriceAndCancel() 人工补录流程，而非静默阻塞。
     */
    public function cancelBooking(int $bookingId): Booking
    {
        $booking = Booking::findOrFail($bookingId);

        if ($booking->status === 'cancelled') {
            throw new \Exception('此预约已取消');
        }

        // 成交价缺失时，先尝试可靠自动回填（在独立事务中提交，不受后续回滚影响）
        if ($booking->price === null) {
            $this->priceBackfill->resolveBooking($booking);
            $booking->refresh();
        }

        // 自动回填后仍无法确认 -> 交给人工处理流程（待办已在 resolveBooking 中持久化）
        if ($booking->price === null) {
            $review = BookingPriceReview::where('booking_id', $booking->id)
                ->where('status', BookingPriceReview::STATUS_PENDING)
                ->firstOrFail();
            throw new BookingPriceUnresolvedException($review);
        }

        return DB::transaction(function () use ($booking) {
            // 事务内重新加锁并复核状态，避免并发重复取消
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);
            if ($locked->status === 'cancelled') {
                throw new \Exception('此预约已取消');
            }

            return $this->refundAndCancel($locked, (float) $locked->price);
        });
    }

    /**
     * 人工确认成交价后取消预约（含退款），在同一事务内完成。
     *
     * 用于无法自动确认成交价的历史预约：运营人员补录/确认成交价（可选关联具体消费交易），
     * 系统据此写回 booking.price、关闭待办、并按该价格退款、写退款交易、更新状态。
     *
     * @param int $bookingId 预约ID
     * @param float $confirmedPrice 人工确认的成交价
     * @param string|null $operator 处理人
     * @param int|null $transactionId 可选：确认关联的历史消费交易ID
     */
    public function resolvePriceAndCancel(
        int $bookingId,
        float $confirmedPrice,
        ?string $operator = null,
        ?int $transactionId = null
    ): Booking {
        if ($confirmedPrice < 0) {
            throw new \Exception('确认的成交价不能为负数');
        }

        return DB::transaction(function () use ($bookingId, $confirmedPrice, $operator, $transactionId) {
            $booking = Booking::lockForUpdate()->findOrFail($bookingId);

            if ($booking->status === 'cancelled') {
                throw new \Exception('此预约已取消');
            }

            // 写回成交价
            $booking->update(['price' => $confirmedPrice]);

            // 若指定了历史消费交易，则建立可追溯关联（要求属于同一会员且未被占用）
            if ($transactionId !== null) {
                $tx = Transaction::where('id', $transactionId)
                    ->where('member_id', $booking->member_id)
                    ->whereNull('booking_id')
                    ->lockForUpdate()
                    ->first();
                if ($tx) {
                    $tx->update(['booking_id' => $booking->id]);
                }
            }

            // 关闭对应的待人工处理记录
            BookingPriceReview::where('booking_id', $booking->id)
                ->where('status', BookingPriceReview::STATUS_PENDING)
                ->update([
                    'status' => BookingPriceReview::STATUS_RESOLVED,
                    'resolved_price' => $confirmedPrice,
                    'resolved_transaction_id' => $transactionId,
                    'resolved_by' => $operator,
                    'resolved_at' => now(),
                ]);

            return $this->refundAndCancel($booking, $confirmedPrice);
        });
    }

    /**
     * 事务内执行退款、写退款交易并更新预约状态。
     * 调用方需保证已处于事务中，且 $refundAmount 为确定的成交价。
     */
    private function refundAndCancel(Booking $booking, float $refundAmount): Booking
    {
        $member = Member::lockForUpdate()->find($booking->member_id);
        $course = Course::find($booking->course_id);
        $courseName = $course ? $course->name : "课程#{$booking->course_id}";

        // 退款
        $member->balance += $refundAmount;
        $member->save();

        // 记录退款，并关联到本次预约，便于追溯
        $booking->transactions()->create([
            'member_id' => $member->id,
            'type' => 'recharge',
            'amount' => $refundAmount,
            'description' => "取消预约退款：{$courseName}",
        ]);

        // 更新预约状态
        $booking->cancel();

        Log::info('Booking cancelled', [
            'booking_id' => $booking->id,
            'refund_amount' => $refundAmount,
        ]);

        return $booking->fresh(['member', 'course']);
    }
}
