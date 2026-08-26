<?php

use App\Services\BookingPriceBackfillService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * 使用可验证的稳定关联信息回填历史预约成交价：
     * 以“同一会员 + 同一课程（描述精确匹配）+ 预约时间与交易时间的时间窗口”作为关联依据，
     * 仅当窗口内唯一命中时才回填 price 并建立 booking_id 关联；
     * 无匹配或多条候选（歧义）时，不写入任何近似值，改为登记待人工处理记录。
     */
    public function up(): void
    {
        app(BookingPriceBackfillService::class)->backfillAll();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 数据回填不做逆向处理（列与待办表由其它迁移负责回滚）。
    }
};
