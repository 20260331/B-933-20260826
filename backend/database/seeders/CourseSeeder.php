<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('courses')->insert([
            [
                'name' => '瑜伽基础课',
                'instructor' => '李教练',
                'capacity' => 15,
                'price' => 80.00,
                'schedule_time' => now()->addDays(1)->setTime(9, 0),
                'duration' => 60,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => '动感单车',
                'instructor' => '王教练',
                'capacity' => 20,
                'price' => 100.00,
                'schedule_time' => now()->addDays(1)->setTime(14, 0),
                'duration' => 45,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => '力量训练',
                'instructor' => '张教练',
                'capacity' => 10,
                'price' => 120.00,
                'schedule_time' => now()->addDays(2)->setTime(10, 0),
                'duration' => 90,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => '普拉提',
                'instructor' => '陈教练',
                'capacity' => 12,
                'price' => 90.00,
                'schedule_time' => now()->addDays(2)->setTime(16, 0),
                'duration' => 60,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'HIIT高强度训练',
                'instructor' => '刘教练',
                'capacity' => 18,
                'price' => 110.00,
                'schedule_time' => now()->addDays(3)->setTime(18, 0),
                'duration' => 45,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => '拳击课',
                'instructor' => '马教练',
                'capacity' => 15,
                'price' => 150.00,
                'schedule_time' => now()->addDays(3)->setTime(19, 30),
                'duration' => 60,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        echo "✅ 已创建 6 个课程记录\n";
    }
}
