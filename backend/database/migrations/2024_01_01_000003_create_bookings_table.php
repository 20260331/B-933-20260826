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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade')->comment('会员ID');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade')->comment('课程ID');
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending')->comment('预约状态');
            $table->timestamp('booked_at')->nullable()->comment('预约时间');
            $table->timestamps();

            $table->index('member_id');
            $table->index('course_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
