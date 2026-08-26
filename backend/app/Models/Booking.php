<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * 预约记录模型
 * 
 * @property int $id
 * @property int $member_id 会员ID
 * @property int $course_id 课程ID
 * @property float $price 成交价格（预约时的课程实际价格）
 * @property string $status 预约状态
 * @property string $booked_at 预约时间
 */
class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'course_id',
        'price',
        'status',
        'booked_at',
    ];

    protected $casts = [
        'member_id' => 'integer',
        'course_id' => 'integer',
        'price' => 'decimal:2',
        'booked_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 是否已记录可靠的成交价格
     *
     * 历史预约（price 为 NULL）成交价无法可靠恢复，
     * 属于“待人工核实”状态，禁止自动退款。
     */
    public function hasDealPrice(): bool
    {
        return $this->price !== null;
    }

    /**
     * 获取预约所属的会员
     */
    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * 获取预约所属的课程
     */
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * 确认预约
     */
    public function confirm()
    {
        $this->status = 'confirmed';
        $this->save();
    }

    /**
     * 取消预约
     */
    public function cancel()
    {
        $this->status = 'cancelled';
        $this->save();
    }

    /**
     * 检查是否已确认
     */
    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }
}
