<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('members')->insert([
            [
                'name' => '张三',
                'phone' => '13800138001',
                'email' => 'zhangsan@example.com',
                'gender' => 'male',
                'balance' => 500.00,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => '李四',
                'phone' => '13800138002',
                'email' => 'lisi@example.com',
                'gender' => 'female',
                'balance' => 800.00,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => '王五',
                'phone' => '13800138003',
                'email' => 'wangwu@example.com',
                'gender' => 'male',
                'balance' => 1200.00,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => '赵六',
                'phone' => '13800138004',
                'email' => 'zhaoliu@example.com',
                'gender' => 'female',
                'balance' => 300.00,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => '孙七',
                'phone' => '13800138005',
                'email' => 'sunqi@example.com',
                'gender' => 'male',
                'balance' => 1500.00,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        echo "✅ 已创建 5 个会员记录\n";
    }
}
