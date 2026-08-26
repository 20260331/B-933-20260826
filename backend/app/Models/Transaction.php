<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * 交易记录模型
 * 
 * @property int $id
 * @property int $member_id 会员ID
 * @property int $booking_id 关联预约ID
 * @property string $type 交易类型
 * @property float $amount 交易金额
 * @property string $description 描述
 */
class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'booking_id',
        'type',
        'amount',
        'description',
    ];

    protected $casts = [
        'member_id' => 'integer',
        'booking_id' => 'integer',
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 获取交易所属的会员
     */
    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * 获取交易关联的预约
     */
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * 检查是否为充值
     */
    public function isRecharge(): bool
    {
        return $this->type === 'recharge';
    }

    /**
     * 检查是否为消费
     */
    public function isConsume(): bool
    {
        return $this->type === 'consume';
    }

    /**
     * 检查是否为退款
     */
    public function isRefund(): bool
    {
        return $this->type === 'refund';
    }
}
