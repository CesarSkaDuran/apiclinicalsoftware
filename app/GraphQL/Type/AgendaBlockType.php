<?php

namespace App\GraphQL\Type;

use Folklore\GraphQL\Support\Type as GraphQLType;
use GraphQL\Type\Definition\Type;

class AgendaBlockType extends GraphQLType
{
    protected $attributes = [
        'name' => 'AgendaBlock',
        'description' => 'Bloqueo de horario en la agenda'
    ];

    public function fields()
    {
        return [
            'id' => ['type' => Type::int()],
            'user_id' => ['type' => Type::int()],
            'remision_id' => ['type' => Type::int()],
            'date' => ['type' => Type::string()],
            'start_time' => ['type' => Type::string()],
            'end_time' => ['type' => Type::string()],
            'reason' => ['type' => Type::string()],
        ];
    }
}
