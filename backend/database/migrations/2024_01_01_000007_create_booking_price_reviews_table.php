<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * 待人工处理表：当历史预约无法从消费流水“唯一且稳定”地确认成交价时，
     * 在此登记一条 pending 记录，供人工补录/确认成交价，避免误归属或阻塞取消。
     */
    public function up(): void
    {
        Schema::create('booking_price_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->onDelete('cascade')->comment('待确认的预约ID');
            $table->enum('reason', ['no_match', 'ambiguous'])->comment('原因 no_match=无匹配消费 ambiguous=多条候选无法唯一确认');
            $table->json('candidate_transaction_ids')->nullable()->comment('候选消费交易ID列表（歧义时供人工判断）');
            $table->enum('status', ['pending', 'resolved'])->default('pending')->comment('处理状态');
            $table->decimal('resolved_price', 10, 2)->nullable()->comment('人工确认的成交价');
            $table->foreignId('resolved_transaction_id')->nullable()->constrained('transactions')->nullOnDelete()->comment('人工确认关联的消费交易');
            $table->string('resolved_by', 100)->nullable()->comment('处理人');
            $table->timestamp('resolved_at')->nullable()->comment('处理时间');
            $table->timestamps();

            $table->index('booking_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_price_reviews');
    }
};
