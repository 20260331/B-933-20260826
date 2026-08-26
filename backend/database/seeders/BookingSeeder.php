<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 逐条插入预约，保留生成的主键以便关联对应的消费交易，保证可追溯
        $bookingId1 = DB::table('bookings')->insertGetId([
            'member_id' => 1,
            'course_id' => 1,
            'price' => 80.00,
            'status' => 'confirmed',
            'booked_at' => now()->subHours(2),
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);

        $bookingId2 = DB::table('bookings')->insertGetId([
            'member_id' => 2,
            'course_id' => 1,
            'price' => 80.00,
            'status' => 'confirmed',
            'booked_at' => now()->subHours(1),
            'created_at' => now()->subHours(1),
            'updated_at' => now()->subHours(1),
        ]);

        $bookingId3 = DB::table('bookings')->insertGetId([
            'member_id' => 3,
            'course_id' => 2,
            'price' => 100.00,
            'status' => 'confirmed',
            'booked_at' => now()->subMinutes(30),
            'created_at' => now()->subMinutes(30),
            'updated_at' => now()->subMinutes(30),
        ]);

        // 创建对应的交易记录，消费交易关联到具体预约
        DB::table('transactions')->insert([
            [
                'member_id' => 1,
                'booking_id' => $bookingId1,
                'type' => 'consume',
                'amount' => 80.00,
                'description' => '预约课程：瑜伽基础课',
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHours(2),
            ],
            [
                'member_id' => 2,
                'booking_id' => $bookingId2,
                'type' => 'consume',
                'amount' => 80.00,
                'description' => '预约课程：瑜伽基础课',
                'created_at' => now()->subHours(1),
                'updated_at' => now()->subHours(1),
            ],
            [
                'member_id' => 3,
                'booking_id' => $bookingId3,
                'type' => 'consume',
                'amount' => 100.00,
                'description' => '预约课程：动感单车',
                'created_at' => now()->subMinutes(30),
                'updated_at' => now()->subMinutes(30),
            ],
            // 添加一些充值记录
            [
                'member_id' => 1,
                'booking_id' => null,
                'type' => 'recharge',
                'amount' => 500.00,
                'description' => '账户充值',
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ],
            [
                'member_id' => 2,
                'booking_id' => null,
                'type' => 'recharge',
                'amount' => 800.00,
                'description' => '账户充值',
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ],
        ]);

        echo "✅ 已创建 3 个预约记录和 5 条交易记录\n";
    }
}
