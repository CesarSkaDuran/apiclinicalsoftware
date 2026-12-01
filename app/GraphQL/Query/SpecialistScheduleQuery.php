<?php

namespace App\GraphQL\Query;

use App\DrRemision;
use App\SpecialistScheduleService;
use Folklore\GraphQL\Support\Query;
use GraphQL;
use GraphQL\Type\Definition\Type;

class SpecialistScheduleQuery extends Query
{
    protected $attributes = [
        'name' => 'specialistSchedule'
    ];

    public function type()
    {
        return GraphQL::type('specialistSchedule');
    }

    public function args()
    {
        return [
            'remision_id' => ['name' => 'remision_id', 'type' => Type::int()],
        ];
    }

    public function resolve($root, $args)
    {
        $userId = auth('api')->id();
        $remisionId = isset($args['remision_id']) ? $args['remision_id'] : null;

        if (!$remisionId || !DrRemision::where('user_id', $userId)->where('id', $remisionId)->exists()) {
            throw new \Exception('El especialista seleccionado no pertenece a esta agenda.');
        }

        return (new SpecialistScheduleService())->forSpecialist($userId, $remisionId);
    }
}
