<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAgendaBlocksTable extends Migration
{
    public function up()
    {
        Schema::create('agenda_blocks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('remision_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'remision_id', 'date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('agenda_blocks');
    }
}
