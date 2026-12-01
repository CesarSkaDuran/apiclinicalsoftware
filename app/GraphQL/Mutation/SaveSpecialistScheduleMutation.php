<?php

namespace App\GraphQL\Mutation;

use App\DrRemision;
use App\Appointment;
use App\SpecialistScheduleDay;
use App\SpecialistScheduleService;
use Carbon\Carbon;
use Folklore\GraphQL\Support\Mutation;
use GraphQL;
use GraphQL\Type\Definition\Type;
use Illuminate\Support\Facades\DB;

class SaveSpecialistScheduleMutation extends Mutation
{
    protected $attributes = [
        'name' => 'saveSpecialistSchedule'
    ];

    public function type()
    {
        return GraphQL::type('specialistSchedule');
    }

    public function args()
    {
        return [
            'remision_id' => ['name' => 'remision_id', 'type' => Type::int()],
            'use_default' => ['name' => 'use_default', 'type' => Type::boolean()],
            'days' => ['name' => 'days', 'type' => Type::string()],
        ];
    }

    public function resolve($root, $args)
    {
        $userId = auth('api')->id();
        $remisionId = isset($args['remision_id']) ? $args['remision_id'] : null;

        if (!$remisionId || !DrRemision::where('user_id', $userId)->where('id', $remisionId)->exists()) {
            throw new \Exception('El especialista seleccionado no pertenece a esta agenda.');
        }

        $query = SpecialistScheduleDay::where('user_id', $userId)->where('remision_id', $remisionId);
        if (!empty($args['use_default'])) {
            $defaultDays = (new SpecialistScheduleService())->defaultDaysForUser($userId);
            $this->assertFutureAppointmentsFit($userId, $remisionId, $defaultDays);
            $query->delete();

            return (new SpecialistScheduleService())->forSpecialist($userId, $remisionId);
        }

        $days = isset($args['days']) ? json_decode($args['days'], true) : null;
        if (!is_array($days) || count($days) !== 7) {
            throw new \Exception('Debes configurar los siete días de la semana.');
        }

        $validatedDays = [];
        foreach ($days as $day) {
            $weekday = isset($day['weekday']) ? (int) $day['weekday'] : 0;
            if ($weekday < 1 || $weekday > 7 || isset($validatedDays[$weekday])) {
                throw new \Exception('La configuración semanal contiene días inválidos o repetidos.');
            }

            if (!isset($day['is_working']) || !is_bool($day['is_working'])) {
                throw new \Exception('Debes indicar si cada día es laboral o no.');
            }

            $isWorking = $day['is_working'];
            $startTime = isset($day['start_time']) ? $day['start_time'] : null;
            $endTime = isset($day['end_time']) ? $day['end_time'] : null;

            if ($isWorking) {
                if (!$this->isValidTime($startTime) || !$this->isValidTime($endTime) || $startTime >= $endTime) {
                    throw new \Exception('Cada día activo debe tener horas válidas y la hora final debe ser posterior.');
                }
            } else {
                $startTime = null;
                $endTime = null;
            }

            $validatedDays[$weekday] = [
                'weekday' => $weekday,
                'is_working' => $isWorking,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ];
        }

        if (count($validatedDays) !== 7) {
            throw new \Exception('Debes configurar los siete días de la semana.');
        }

        $this->assertFutureAppointmentsFit($userId, $remisionId, array_values($validatedDays));

        DB::transaction(function () use ($userId, $remisionId, $validatedDays) {
            SpecialistScheduleDay::where('user_id', $userId)->where('remision_id', $remisionId)->delete();
            foreach ($validatedDays as $day) {
                SpecialistScheduleDay::create(array_merge($day, [
                    'user_id' => $userId,
                    'remision_id' => $remisionId,
                ]));
            }
        });

        return (new SpecialistScheduleService())->forSpecialist($userId, $remisionId);
    }

    private function isValidTime($value)
    {
        return is_string($value) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value);
    }

    private function assertFutureAppointmentsFit($userId, $remisionId, $days)
    {
        $daysByWeekday = [];
        foreach ($days as $day) {
            $daysByWeekday[(int) $day['weekday']] = $day;
        }

        $now = Carbon::now(\App\AgendaBlock::TIMEZONE);
        $appointments = Appointment::where('user_id', $userId)
            ->where('remision_id', $remisionId)
            ->whereDate('date', '>=', $now->format('Y-m-d'))
            ->where(function ($query) {
                $query->whereNull('status')->orWhere('status', '!=', 4);
            })
            ->get(['date', 'time', 'end_time']);

        foreach ($appointments as $appointment) {
            $date = substr((string) $appointment->date, 0, 10);
            $start = Carbon::parse($date . ' ' . $appointment->time, \App\AgendaBlock::TIMEZONE);
            if ($start->getTimestamp() <= $now->getTimestamp()) {
                continue;
            }

            $weekday = (int) $start->format('N');
            $day = isset($daysByWeekday[$weekday]) ? $daysByWeekday[$weekday] : null;
            if (!$day || !$day['is_working']) {
                throw new \Exception('No puedes cerrar un día que ya tiene citas activas futuras.');
            }

            $end = $appointment->end_time
                ? Carbon::parse($date . ' ' . $appointment->end_time, \App\AgendaBlock::TIMEZONE)
                : $start->copy()->addMinutes(60);
            $opening = Carbon::parse($date . ' ' . $day['start_time'], \App\AgendaBlock::TIMEZONE);
            $closing = Carbon::parse($date . ' ' . $day['end_time'], \App\AgendaBlock::TIMEZONE);

            if ($start->lt($opening) || $end->gt($closing)) {
                throw new \Exception('El nuevo horario deja una cita activa fuera de la jornada. Revisa la agenda antes de guardar.');
            }
        }
    }
}
