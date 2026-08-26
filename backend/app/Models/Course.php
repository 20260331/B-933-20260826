<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * 课程模型
 * 
 * @property int $id
 * @property string $name 课程名称
 * @property string $instructor 教练姓名
 * @property int $capacity 课程容量
 * @property float $price 课程价格
 * @property string $schedule_time 课程时间
 * @property int $duration 课程时长（分钟）
 */
class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'instructor',
        'capacity',
        'price',
        'schedule_time',
        'duration',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'capacity' => 'integer',
        'duration' => 'integer',
        'schedule_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 获取课程的所有预约记录
     */
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * 获取已确认的预约数量
     */
    public function getConfirmedBookingsCount(): int
    {
        return $this->bookings()->where('status', 'confirmed')->count();
    }

    /**
     * 获取剩余名额
     */
    public function getAvailableSlots(): int
    {
        return $this->capacity - $this->getConfirmedBookingsCount();
    }

    /**
     * 检查是否还有名额
     */
    public function hasAvailableSlots(): bool
    {
        return $this->getAvailableSlots() > 0;
    }
}
