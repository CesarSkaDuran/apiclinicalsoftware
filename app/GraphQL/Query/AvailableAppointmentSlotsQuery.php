<?php

namespace App\GraphQL\Query;

use App\AgendaBlock;
use App\Appointment;
use App\DrRemision;
use App\SpecialistScheduleService;
use Carbon\Carbon;
use Folklore\GraphQL\Support\Query;
use GraphQL;
use GraphQL\Type\Definition\Type;

class AvailableAppointmentSlotsQuery extends Query
{
    protected $attributes = [
        'name' => 'availableAppointmentSlots'
    ];

    public function type()
    {
        return Type::listOf(GraphQL::type('availabilitySlot'));
    }

    public function args()
    {
        return [
            'remision_id' => ['name' => 'remision_id', 'type' => Type::int()],
            'date' => ['name' => 'date', 'type' => Type::string()],
            'duration_minutes' => ['name' => 'duration_minutes', 'type' => Type::int()],
        ];
    }

    public function resolve($root, $args)
    {
        $userId = auth('api')->id();
        $remisionId = isset($args['remision_id']) ? $args['remision_id'] : null;

        if (!$remisionId || !isset($args['date'])) {
            return [];
        }

        if (!DrRemision::where('user_id', $userId)->where('id', $remisionId)->exists()) {
            throw new \Exception('El especialista seleccionado no pertenece a esta agenda.');
        }

        $date = Carbon::createFromFormat('Y-m-d', $args['date']);
        if (!$date || $date->format('Y-m-d') !== $args['date']) {
            throw new \Exception('La fecha seleccionada no es válida.');
        }

        $duration = isset($args['duration_minutes']) ? (int) $args['duration_minutes'] : 60;
        if ($duration < 5 || $duration > 480) {
            throw new \Exception('La duración debe estar entre 5 y 480 minutos.');
        }

        $isoDay = (int) $date->format('N');
        $schedule = (new SpecialistScheduleService())->forSpecialist($userId, $remisionId);
        $daySchedule = null;
        foreach ($schedule['days'] as $day) {
            if ((int) $day['weekday'] === $isoDay) {
                $daySchedule = $day;
                break;
            }
        }

        if (!$daySchedule || !$daySchedule['is_working'] || !$daySchedule['start_time'] || !$daySchedule['end_time']) {
            return [];
        }

        $openingTime = $daySchedule['start_time'];
        $closingTime = $daySchedule['end_time'];
        $timezone = AgendaBlock::TIMEZONE;

        try {
            $opening = Carbon::parse($args['date'] . ' ' . $openingTime, $timezone);
            $closing = Carbon::parse($args['date'] . ' ' . $closingTime, $timezone);
        } catch (\Exception $exception) {
            return [];
        }

        if ($closing->lessThanOrEqualTo($opening)) {
            return [];
        }

        $now = Carbon::now(AgendaBlock::TIMEZONE);
        $blocks = AgendaBlock::where('user_id', $userId)
            ->where('remision_id', $remisionId)
            ->whereDate('date', $args['date'])
            ->get(['start_time', 'end_time']);
        $slots = [];

        for ($slotStart = $opening->copy(); $slotStart->copy()->addMinutes($duration)->lessThanOrEqualTo($closing); $slotStart->addMinutes(15)) {
            $slotEnd = $slotStart->copy()->addMinutes($duration);
            if ($slotStart->getTimestamp() <= $now->getTimestamp()) {
                continue;
            }

            $available = true;

            foreach ($blocks as $block) {
                $blockStart = Carbon::parse($args['date'] . ' ' . $block->start_time, $timezone);
                $blockEnd = Carbon::parse($args['date'] . ' ' . $block->end_time, $timezone);

                if ($slotStart->lt($blockEnd) && $slotEnd->gt($blockStart)) {
                    $available = false;
                    break;
                }
            }

            if ($available) {
                $slots[] = [
                    'start_time' => $slotStart->format('H:i'),
                    'end_time' => $slotEnd->format('H:i'),
                ];
            }
        }

        return $slots;
    }
}
