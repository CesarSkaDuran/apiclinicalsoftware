<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SpecialistScheduleDay extends Model
{
    protected $table = 'specialist_schedule_days';

    protected $guarded = [
        'id'
    ];
}
