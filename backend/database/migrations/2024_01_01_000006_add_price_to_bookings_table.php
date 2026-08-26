<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * price 为预约时的实际成交价格快照，一经写入不可变。
     *
     * 注意：历史预约的成交价无法从现有数据可靠恢复
     * （历史消费交易未关联预约，按 member/course 匹配存在
     * “取消后重新预约、期间已调价”等歧义），因此这里【不做回填】，
     * 历史记录 price 保持 NULL，表示成交价待人工核实；
     * 此类预约禁止自动退款（见 BookingService::cancelBooking）。
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('course_id')
                ->comment('成交价格（预约时课程实际价格快照，不可变）；NULL=历史预约成交价待人工核实');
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
