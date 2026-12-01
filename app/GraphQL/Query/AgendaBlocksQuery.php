<?php

namespace App\GraphQL\Query;

use App\AgendaBlock;
use Folklore\GraphQL\Support\Query;
use GraphQL;
use GraphQL\Type\Definition\Type;

class AgendaBlocksQuery extends Query
{
    protected $attributes = [
        'name' => 'agendaBlocks'
    ];

    public function type()
    {
        return Type::listOf(GraphQL::type('agendaBlock'));
    }

    public function args()
    {
        return [
            'remision_id' => ['name' => 'remision_id', 'type' => Type::int()],
        ];
    }

    public function resolve($root, $args)
    {
        $query = AgendaBlock::where('user_id', auth('api')->id());

        if (isset($args['remision_id'])) {
            $query->where('remision_id', $args['remision_id']);
        }

        return $query->get();
    }
}
