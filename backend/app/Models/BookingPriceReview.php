<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * 预约成交价待人工处理记录
 *
 * 当历史预约无法从消费流水唯一且稳定地确认成交价时登记，供人工补录/确认。
 *
 * @property int $id
 * @property int $booking_id 待确认预约ID
 * @property string $reason 原因 no_match|ambiguous
 * @property array|null $candidate_transaction_ids 候选消费交易ID
 * @property string $status 处理状态 pending|resolved
 * @property float|null $resolved_price 人工确认成交价
 * @property int|null $resolved_transaction_id 关联的消费交易
 * @property string|null $resolved_by 处理人
 * @property string|null $resolved_at 处理时间
 */
class BookingPriceReview extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_RESOLVED = 'resolved';

    public const REASON_NO_MATCH = 'no_match';
    public const REASON_AMBIGUOUS = 'ambiguous';

    protected $fillable = [
        'booking_id',
        'reason',
        'candidate_transaction_ids',
        'status',
        'resolved_price',
        'resolved_transaction_id',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'candidate_transaction_ids' => 'array',
        'resolved_price' => 'decimal:2',
        'resolved_transaction_id' => 'integer',
        'resolved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function resolvedTransaction()
    {
        return $this->belongsTo(Transaction::class, 'resolved_transaction_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
