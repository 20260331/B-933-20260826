<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // bookings.price 记录预约成交价格，用于取消退款，保证课程调价不影响历史预约。
        // 允许为 NULL：历史预约若无法从可靠关联的消费交易唯一确定成交价，则保持 NULL，
        // 绝不使用课程当前价格等近似值静默回填。回填由后续迁移调用专门的解析服务完成。
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('course_id')->comment('预约成交价格（NULL 表示历史数据无法可靠确定）');
        });

        // transactions.booking_id 建立消费/退款交易与预约记录的可追溯关联。
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('booking_id')->nullable()->after('member_id')
                ->constrained('bookings')->nullOnDelete()->comment('关联的预约ID');
            $table->index('booking_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['booking_id']);
            $table->dropIndex(['booking_id']);
            $table->dropColumn('booking_id');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
