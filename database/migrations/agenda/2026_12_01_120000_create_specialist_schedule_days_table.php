<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateSpecialistScheduleDaysTable extends Migration
{
    public function up()
    {
        Schema::create('specialist_schedule_days', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('remision_id');
            $table->unsignedTinyInteger('weekday');
            $table->boolean('is_working')->default(false);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'remision_id', 'weekday'], 'specialist_schedule_day_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('specialist_schedule_days');
    }
}
