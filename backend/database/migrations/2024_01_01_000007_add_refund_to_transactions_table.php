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
        // 扩展交易类型枚举：recharge=充值 consume=消费 refund=退款
        DB::statement("ALTER TABLE transactions MODIFY COLUMN type ENUM('recharge', 'consume', 'refund') NOT NULL COMMENT '类型 recharge=充值 consume=消费 refund=退款'");

        Schema::table('transactions', function (Blueprint $table) {
            // 关联预约：用于追溯消费/退款对应的预约记录
            $table->unsignedBigInteger('booking_id')->nullable()->after('member_id')->comment('关联预约ID');
            $table->index('booking_id');
            $table->foreign('booking_id')->references('id')->on('bookings')->nullOnDelete();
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

        DB::statement("UPDATE transactions SET type = 'recharge' WHERE type = 'refund'");
        DB::statement("ALTER TABLE transactions MODIFY COLUMN type ENUM('recharge', 'consume') NOT NULL COMMENT '类型 recharge=充值 consume=消费'");
    }
};
