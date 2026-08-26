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
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->comment('会员姓名');
            $table->string('phone', 20)->unique()->comment('手机号');
            $table->string('email', 100)->unique()->nullable()->comment('邮箱');
            $table->enum('gender', ['male', 'female'])->default('male')->comment('性别');
            $table->decimal('balance', 10, 2)->default(0.00)->comment('账户余额');
            $table->tinyInteger('status')->default(1)->comment('会员状态 1=正常 0=停用');
            $table->timestamps();
            $table->softDeletes();

            $table->index('phone');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
