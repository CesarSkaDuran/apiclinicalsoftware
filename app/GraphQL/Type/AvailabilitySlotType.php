<?php

namespace App\GraphQL\Type;

use Folklore\GraphQL\Support\Type as GraphQLType;
use GraphQL\Type\Definition\Type;

class AvailabilitySlotType extends GraphQLType
{
    protected $attributes = [
        'name' => 'AvailabilitySlot',
        'description' => 'Horario disponible para una cita'
    ];

    public function fields()
    {
        return [
            'start_time' => ['type' => Type::string()],
            'end_time' => ['type' => Type::string()],
        ];
    }
}
