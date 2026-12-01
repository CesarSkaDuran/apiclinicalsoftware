<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use App\Appointment;

class AgendaBlock extends Model
{
    const TIMEZONE = 'America/Bogota';

    protected $table = 'agenda_blocks';

    protected $guarded = [
        'id'
    ];

    public static function assertInFuture($date, $startTime)
    {
        $start = Carbon::parse($date . ' ' . $startTime, self::TIMEZONE);
        $now = Carbon::now(self::TIMEZONE);

        if ($start->getTimestamp() <= $now->getTimestamp()) {
            throw new \Exception('No puedes agendar una cita en una hora que ya pasó.');
        }
    }

    public static function assertNotBlocked($userId, $remisionId, $date, $startTime, $endTime, $ignoreBlockId = null)
    {
        if (!$userId || !$remisionId || !$date || !$startTime) {
            return;
        }

        $start = Carbon::parse($date . ' ' . $startTime);
        $end = $endTime ? Carbon::parse($date . ' ' . $endTime) : $start->copy()->addMinutes(60);

        if ($end->lessThanOrEqualTo($start)) {
            throw new \Exception('La hora de fin debe ser posterior a la hora de inicio.');
        }

        $blocksQuery = static::where('user_id', $userId)
            ->where('remision_id', $remisionId)
            ->whereDate('date', $date);

        if ($ignoreBlockId) {
            $blocksQuery->where('id', '!=', $ignoreBlockId);
        }

        $blocks = $blocksQuery->get(['start_time', 'end_time']);

        foreach ($blocks as $block) {
            if (static::overlaps(
                $start,
                $end,
                Carbon::parse($date . ' ' . $block->start_time),
                Carbon::parse($date . ' ' . $block->end_time)
            )) {
                throw new \Exception('El horario seleccionado está bloqueado para este doctor.');
            }
        }
    }

    public static function assertAvailable($userId, $remisionId, $date, $startTime, $endTime, $ignoreAppointmentId = null, $ignoreBlockId = null)
    {
        if (!$userId || !$remisionId || !$date || !$startTime) {
            return;
        }

        static::assertNotBlocked($userId, $remisionId, $date, $startTime, $endTime, $ignoreBlockId);

        $start = Carbon::parse($date . ' ' . $startTime);
        $end = $endTime ? Carbon::parse($date . ' ' . $endTime) : $start->copy()->addMinutes(60);

        $appointmentsQuery = Appointment::where('user_id', $userId)
            ->where('remision_id', $remisionId)
            ->whereDate('date', $date)
            ->where(function ($query) {
                $query->whereNull('status')->orWhere('status', '!=', 4);
            });

        if ($ignoreAppointmentId) {
            $appointmentsQuery->where('id', '!=', $ignoreAppointmentId);
        }

        foreach ($appointmentsQuery->get(['time', 'end_time']) as $appointment) {
            $appointmentStart = Carbon::parse($date . ' ' . $appointment->time);
            $appointmentEnd = $appointment->end_time
                ? Carbon::parse($date . ' ' . $appointment->end_time)
                : $appointmentStart->copy()->addMinutes(60);

            if (static::overlaps($start, $end, $appointmentStart, $appointmentEnd)) {
                throw new \Exception('El doctor ya tiene una cita en ese horario.');
            }
        }
    }

    private static function overlaps(Carbon $start, Carbon $end, Carbon $otherStart, Carbon $otherEnd)
    {
        return $start->lt($otherEnd) && $end->gt($otherStart);
    }
}
