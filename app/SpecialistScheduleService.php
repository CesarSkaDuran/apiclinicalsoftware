<?php

namespace App;

class SpecialistScheduleService
{
    private $dayFields = [
        1 => 'mon',
        2 => 'tue',
        3 => 'wed',
        4 => 'thu',
        5 => 'fri',
        6 => 'sat',
        7 => 'sun'
    ];

    public function forSpecialist($userId, $remisionId)
    {
        $rows = SpecialistScheduleDay::where('user_id', $userId)
            ->where('remision_id', $remisionId)
            ->orderBy('weekday')
            ->get();

        if ($rows->count()) {
            $days = [];
            foreach ($this->dayFields as $weekday => $field) {
                $row = $rows->first(function ($item) use ($weekday) {
                    return (int) $item->weekday === $weekday;
                });
                $days[] = [
                    'weekday' => $weekday,
                    'is_working' => $row ? (bool) $row->is_working : false,
                    'start_time' => $row ? $this->formatTime($row->start_time) : null,
                    'end_time' => $row ? $this->formatTime($row->end_time) : null,
                ];
            }

            return [
                'remision_id' => (int) $remisionId,
                'uses_default' => false,
                'days' => $days,
            ];
        }

        return [
            'remision_id' => (int) $remisionId,
            'uses_default' => true,
            'days' => $this->defaultDaysForUser($userId),
        ];
    }

    public function defaultDaysForUser($userId)
    {
        $doctor = Doctor::where('user_id', $userId)->with('schedulle')->first();
        $schedule = $doctor ? $doctor->schedulle : null;
        $workingDays = $schedule
            ? array_map('intval', preg_split('/[:;,]/', (string) $schedule->working_days))
            : [];
        $days = [];

        foreach ($this->dayFields as $weekday => $field) {
            $startTime = $schedule ? $schedule->start_time : null;
            $endTime = $schedule ? $schedule->end_time : null;
            $dayHours = $schedule ? trim((string) $schedule->{$field}) : '';

            if ($dayHours !== '') {
                $parts = preg_split('/[;,]/', $dayHours);
                if (count($parts) >= 2) {
                    $startTime = trim($parts[0]);
                    $endTime = trim($parts[1]);
                }
            }

            $days[] = [
                'weekday' => $weekday,
                'is_working' => in_array($weekday, $workingDays, true),
                'start_time' => $this->formatTime($startTime),
                'end_time' => $this->formatTime($endTime),
            ];
        }

        return $days;
    }

    public function assertWithinWorkingHours($userId, $remisionId, $date, $startTime, $endTime)
    {
        $weekday = (int) date('N', strtotime($date));
        $schedule = $this->forSpecialist($userId, $remisionId);
        $day = null;

        foreach ($schedule['days'] as $scheduleDay) {
            if ((int) $scheduleDay['weekday'] === $weekday) {
                $day = $scheduleDay;
                break;
            }
        }

        if (!$day || !$day['is_working'] || !$day['start_time'] || !$day['end_time']) {
            throw new \Exception('El especialista no trabaja en la jornada seleccionada.');
        }

        $start = \Carbon\Carbon::parse($date . ' ' . $startTime, AgendaBlock::TIMEZONE);
        $end = $endTime
            ? \Carbon\Carbon::parse($date . ' ' . $endTime, AgendaBlock::TIMEZONE)
            : $start->copy()->addMinutes(60);
        $opening = \Carbon\Carbon::parse($date . ' ' . $day['start_time'], AgendaBlock::TIMEZONE);
        $closing = \Carbon\Carbon::parse($date . ' ' . $day['end_time'], AgendaBlock::TIMEZONE);

        if ($end->lessThanOrEqualTo($start)) {
            throw new \Exception('La hora de fin debe ser posterior a la hora de inicio.');
        }

        if ($start->lt($opening) || $end->gt($closing)) {
            throw new \Exception('La cita debe quedar dentro del horario laboral del especialista.');
        }
    }

    private function formatTime($value)
    {
        return $value ? substr((string) $value, 0, 5) : null;
    }
}
