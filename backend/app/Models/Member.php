<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 会员模型
 * 
 * @property int $id
 * @property string $name 会员姓名
 * @property string $phone 手机号
 * @property string $email 邮箱
 * @property string $gender 性别
 * @property float $balance 账户余额
 * @property int $status 会员状态
 */
class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'gender',
        'balance',
        'status',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'status' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 获取会员的所有预约记录
     */
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * 获取会员的所有交易记录
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * 检查会员是否激活
     */
    public function isActive(): bool
    {
        return $this->status === 1;
    }

    /**
     * 检查余额是否充足
     */
    public function hasEnoughBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }
}
