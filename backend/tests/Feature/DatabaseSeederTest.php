<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 验证迁移后执行 DatabaseSeeder 能够成功，且种子数据完整
 */
class DatabaseSeederTest extends TestCase
{
    /**
     * migrate:fresh --seed 必须成功执行
     */
    public function test_migrate_fresh_with_seed_runs_successfully(): void
    {
        $exitCode = Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

        $this->assertSame(0, $exitCode, 'migrate:fresh --seed 执行失败：' . Artisan::output());

        // 种子数据已写入
        $this->assertGreaterThan(0, DB::table('members')->count());
        $this->assertGreaterThan(0, DB::table('courses')->count());
        $this->assertGreaterThan(0, DB::table('bookings')->count());
        $this->assertGreaterThan(0, DB::table('transactions')->count());
    }

    /**
     * 种子预约的成交价必须非空且与对应课程价格一致
     */
    public function test_seeded_bookings_have_price_matching_course(): void
    {
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

        $this->assertSame(0, DB::table('bookings')->whereNull('price')->count(), '存在成交价为空的种子预约');

        foreach (DB::table('bookings')->get() as $booking) {
            $coursePrice = DB::table('courses')->where('id', $booking->course_id)->value('price');
            $this->assertEquals(
                (float) $coursePrice,
                (float) $booking->price,
                "预约#{$booking->id} 成交价与课程价格不一致"
            );
        }
    }
}
