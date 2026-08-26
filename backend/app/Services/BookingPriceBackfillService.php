<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPriceReview;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 历史预约成交价回填服务
 *
 * 目标：为缺失成交价（price=NULL）的历史预约，从消费流水中“可靠地”回填实际扣款金额。
 *
 * 关联依据（稳定、可验证）：
 *   1) 同一会员 member_id；
 *   2) 同一课程：消费交易 description 精确等于 "预约课程：{课程名}"（描述携带课程名，稳定可比）；
 *   3) 时间窗口：消费交易时间落在预约创建/预约时间前后的允许窗口内。
 *
 * 关键约束：
 *   - 一笔消费交易至多归属一个预约（whereNull('booking_id') 占用制），避免把后续同名课程消费误归旧预约；
 *   - 时间窗口内“唯一命中”才回填；无匹配 / 多候选（歧义）一律不写近似值，改登记待人工处理记录。
 */
class BookingPriceBackfillService
{
    /**
     * 消费交易与预约时间的匹配窗口（秒）。
     * 消费与预约在同一事务中先后写入，正常仅相差毫秒级；给出宽松窗口以兼容历史时钟误差，
     * 但足够小以区分“后续同名课程”的另一笔预约（那类通常间隔较大且各自有独立消费）。
     */
    public const MATCH_WINDOW_SECONDS = 300;

    /**
     * 回填所有缺失成交价的预约。
     *
     * @return array{filled:int, pending:int} 统计回填成功数与登记待处理数
     */
    public function backfillAll(): array
    {
        $filled = 0;
        $pending = 0;

        $bookings = Booking::whereNull('price')
            ->with('course')
            ->orderBy('id')
            ->get();

        foreach ($bookings as $booking) {
            $result = $this->resolveBooking($booking);
            if ($result === 'filled') {
                $filled++;
            } elseif ($result === 'pending') {
                $pending++;
            }
        }

        Log::info('Booking price backfill finished', ['filled' => $filled, 'pending' => $pending]);

        return ['filled' => $filled, 'pending' => $pending];
    }

    /**
     * 解析单个预约的成交价。
     *
     * @return string 'filled'|'pending'|'skip'
     */
    public function resolveBooking(Booking $booking): string
    {
        // 已有价格无需处理
        if ($booking->price !== null) {
            return 'skip';
        }

        // 课程可能已被删除，此时无法用课程名做稳定关联 -> 登记待处理
        if (! $booking->course) {
            $this->recordReview($booking, BookingPriceReview::REASON_NO_MATCH, collect());
            return 'pending';
        }

        $candidates = $this->findCandidateTransactions($booking);

        if ($candidates->count() === 1) {
            $this->applyBackfill($booking, $candidates->first());
            return 'filled';
        }

        $reason = $candidates->isEmpty()
            ? BookingPriceReview::REASON_NO_MATCH
            : BookingPriceReview::REASON_AMBIGUOUS;
        $this->recordReview($booking, $reason, $candidates);

        return 'pending';
    }

    /**
     * 依据稳定关联信息查找候选消费交易（尚未被占用、描述匹配、时间窗口内）。
     */
    public function findCandidateTransactions(Booking $booking): Collection
    {
        $description = "预约课程：{$booking->course->name}";
        $anchor = $this->bookingAnchorTime($booking);
        $windowStart = (clone $anchor)->subSeconds(self::MATCH_WINDOW_SECONDS);
        $windowEnd = (clone $anchor)->addSeconds(self::MATCH_WINDOW_SECONDS);

        return Transaction::where('member_id', $booking->member_id)
            ->where('type', 'consume')
            ->where('description', $description)
            ->whereNull('booking_id')
            ->whereBetween('created_at', [$windowStart, $windowEnd])
            ->orderBy('id')
            ->get();
    }

    /**
     * 预约的锚点时间：优先 booked_at，其次 created_at。
     */
    private function bookingAnchorTime(Booking $booking): Carbon
    {
        return $booking->booked_at ?? $booking->created_at ?? Carbon::now();
    }

    /**
     * 唯一命中时执行回填：写入 price 并建立交易关联（占用该消费交易）。
     */
    private function applyBackfill(Booking $booking, Transaction $transaction): void
    {
        DB::transaction(function () use ($booking, $transaction) {
            $booking->update(['price' => $transaction->amount]);
            $transaction->update(['booking_id' => $booking->id]);
        });

        Log::info('Booking price backfilled', [
            'booking_id' => $booking->id,
            'transaction_id' => $transaction->id,
            'price' => $transaction->amount,
        ]);
    }

    /**
     * 登记（或更新）待人工处理记录，避免重复登记。
     */
    private function recordReview(Booking $booking, string $reason, Collection $candidates): void
    {
        BookingPriceReview::updateOrCreate(
            ['booking_id' => $booking->id, 'status' => BookingPriceReview::STATUS_PENDING],
            [
                'reason' => $reason,
                'candidate_transaction_ids' => $candidates->pluck('id')->all(),
            ]
        );

        Log::warning('Booking price needs manual review', [
            'booking_id' => $booking->id,
            'reason' => $reason,
            'candidate_ids' => $candidates->pluck('id')->all(),
        ]);
    }
}
