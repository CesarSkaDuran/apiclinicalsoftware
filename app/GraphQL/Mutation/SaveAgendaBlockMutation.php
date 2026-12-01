<?php

namespace App\GraphQL\Mutation;

use App\AgendaBlock;
use App\DrRemision;
use Folklore\GraphQL\Support\Mutation;
use GraphQL;
use GraphQL\Type\Definition\Type;

class SaveAgendaBlockMutation extends Mutation
{
    protected $attributes = [
        'name' => 'saveAgendaBlock'
    ];

    public function type()
    {
        return GraphQL::type('agendaBlock');
    }

    public function args()
    {
        return [
            'id' => ['name' => 'id', 'type' => Type::int()],
            'remision_id' => ['name' => 'remision_id', 'type' => Type::int()],
            'date' => ['name' => 'date', 'type' => Type::string()],
            'start_time' => ['name' => 'start_time', 'type' => Type::string()],
            'end_time' => ['name' => 'end_time', 'type' => Type::string()],
            'reason' => ['name' => 'reason', 'type' => Type::string()],
            'delete' => ['name' => 'delete', 'type' => Type::int()],
        ];
    }

    public function resolve($root, $args)
    {
        $userId = auth('api')->id();

        if (isset($args['delete'])) {
            $block = AgendaBlock::where('user_id', $userId)->find($args['id']);

            if (!$block) {
                throw new \Exception('No se encontró el bloqueo de agenda.');
            }

            $block->delete();

            return $block;
        }

        if (!isset($args['remision_id'], $args['date'], $args['start_time'], $args['end_time'])) {
            throw new \Exception('Doctor, fecha y rango horario son obligatorios.');
        }

        if (!DrRemision::where('user_id', $userId)->where('id', $args['remision_id'])->exists()) {
            throw new \Exception('El doctor seleccionado no pertenece a esta agenda.');
        }

        try {
            $startFormat = strlen($args['start_time']) === 8 ? 'H:i:s' : 'H:i';
            $endFormat = strlen($args['end_time']) === 8 ? 'H:i:s' : 'H:i';
            $start = \Carbon\Carbon::createFromFormat('Y-m-d ' . $startFormat, $args['date'] . ' ' . $args['start_time']);
            $end = \Carbon\Carbon::createFromFormat('Y-m-d ' . $endFormat, $args['date'] . ' ' . $args['end_time']);
        } catch (\Exception $exception) {
            throw new \Exception('La fecha o las horas del bloqueo no son válidas.');
        }

        if (!$start || !$end || $end->lessThanOrEqualTo($start)) {
            throw new \Exception('La hora de fin debe ser posterior a la hora de inicio.');
        }

        $blockQuery = AgendaBlock::where('user_id', $userId)
            ->where('remision_id', $args['remision_id'])
            ->whereDate('date', $args['date'])
            ->where('start_time', '<', $end->format('H:i:s'))
            ->where('end_time', '>', $start->format('H:i:s'));

        if (isset($args['id'])) {
            $blockQuery->where('id', '!=', $args['id']);
        }

        if ($blockQuery->exists()) {
            throw new \Exception('Ya existe un bloqueo que se cruza con este horario.');
        }

        AgendaBlock::assertAvailable(
            $userId,
            $args['remision_id'],
            $args['date'],
            $start->format('H:i:s'),
            $end->format('H:i:s'),
            null,
            isset($args['id']) ? $args['id'] : null
        );

        $block = isset($args['id'])
            ? AgendaBlock::where('user_id', $userId)->find($args['id'])
            : new AgendaBlock();

        if (!$block) {
            throw new \Exception('No se encontró el bloqueo de agenda.');
        }

        $block->user_id = $userId;
        $block->remision_id = $args['remision_id'];
        $block->date = $args['date'];
        $block->start_time = $start->format('H:i:s');
        $block->end_time = $end->format('H:i:s');
        $block->reason = isset($args['reason']) ? $args['reason'] : null;
        $block->save();

        return $block;
    }
}
