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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('课程名称');
            $table->string('instructor', 50)->nullable()->comment('教练姓名');
            $table->integer('capacity')->default(20)->comment('课程容量');
            $table->decimal('price', 10, 2)->comment('课程价格');
            $table->dateTime('schedule_time')->comment('课程时间');
            $table->integer('duration')->default(60)->comment('课程时长（分钟）');
            $table->timestamps();

            $table->index('schedule_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
