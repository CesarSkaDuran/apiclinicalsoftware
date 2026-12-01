<?php

namespace App\GraphQL\Type;

use Folklore\GraphQL\Support\Type as GraphQLType;
use GraphQL;
use GraphQL\Type\Definition\Type;

class SpecialistScheduleType extends GraphQLType
{
    protected $attributes = [
        'name' => 'SpecialistSchedule',
        'description' => 'Horario semanal de un especialista'
    ];

    public function fields()
    {
        return [
            'remision_id' => ['type' => Type::int()],
            'uses_default' => ['type' => Type::boolean()],
            'days' => ['type' => Type::listOf(GraphQL::type('specialistScheduleDay'))],
        ];
    }
}
