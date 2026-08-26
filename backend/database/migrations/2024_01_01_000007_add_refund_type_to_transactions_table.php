<?php

use App\Models\Transaction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('type', ['recharge', 'consume', 'refund'])
                ->comment('类型 recharge=充值 consume=消费 refund=退款')
                ->change();
        });
    }

    public function down(): void
    {
        Transaction::where('type', 'refund')->update(['type' => 'recharge']);

        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('type', ['recharge', 'consume'])
                ->comment('类型 recharge=充值 consume=消费')
                ->change();
        });
    }
};
