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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade')->comment('会员ID');
            $table->enum('type', ['recharge', 'consume'])->comment('类型 recharge=充值 consume=消费');
            $table->decimal('amount', 10, 2)->comment('金额');
            $table->string('description', 255)->nullable()->comment('备注说明');
            $table->timestamps();

            $table->index('member_id');
            $table->index('type');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
