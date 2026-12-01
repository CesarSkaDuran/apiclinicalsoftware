<?php

namespace App\GraphQL\Type;

use Folklore\GraphQL\Support\Type as GraphQLType;
use GraphQL\Type\Definition\Type;

class SpecialistScheduleDayType extends GraphQLType
{
    protected $attributes = [
        'name' => 'SpecialistScheduleDay',
        'description' => 'Jornada laboral de un día para un especialista'
    ];

    public function fields()
    {
        return [
            'weekday' => ['type' => Type::int()],
            'is_working' => ['type' => Type::boolean()],
            'start_time' => ['type' => Type::string()],
            'end_time' => ['type' => Type::string()],
        ];
    }
}
