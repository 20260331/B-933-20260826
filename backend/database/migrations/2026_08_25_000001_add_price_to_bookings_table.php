<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('status')->comment('成交价格（预约时的课程价格）');
        });

        // 回填历史预约的成交价格：取预约对应课程的当前价格（查询构造器实现）
        $coursePrices = DB::table('courses')->pluck('price', 'id');
        DB::table('bookings')->whereNull('price')->chunkById(100, function ($bookings) use ($coursePrices) {
            foreach ($bookings as $booking) {
                DB::table('bookings')
                    ->where('id', $booking->id)
                    ->update(['price' => $coursePrices[$booking->course_id] ?? 0]);
            }
        });

        // 历史数据处理完成后，约束成交价不可为空
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable(false)->change()->comment('成交价格（预约时的课程价格）');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
