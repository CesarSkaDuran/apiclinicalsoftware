<?php

namespace App\GraphQL\Mutation;

use GraphQL;
use Folklore\GraphQL\Support\Mutation;
use GraphQL\Type\Definition\Type;
use HC\Histories\Appointment\Application\CreateAppointmentAsAppUser;
use HC\Histories\Appointment\Infrastructure\EloquentAppointmentRepository;
use HC\Histories\AppPatient\Application\AppPatientFinderByUser;
use HC\Histories\AppPatient\Infrastructure\EloquentAppPatientRepository;
use Illuminate\Support\Facades\Auth;
use App\Appointment;
use App\AgendaBlock;
use App\Patient;
use App\DrRemision;
use App\SpecialistScheduleService;

class CreateDoctorAppointmentMutation extends Mutation
{
    protected $attributes = [
        'name' => 'create or update record'
    ];

    public function type()
    {
        return GraphQL::type('appointment');
    }

    public function args()
    {
        return [
            'id' => ['name' => 'id', 'type' => Type::int()],
            'patient_id' => ['name' => 'patient_id', 'type' => Type::int()],
            'remision_id' => ['name' => 'remision_id', 'type' => Type::int()],
            'name' => ['name' => 'name', 'type' => Type::string()],
            'value' => ['name' => 'value', 'type' => Type::string()],
            'date' => ['name' => 'date', 'type' => Type::string()],
            'time' => ['name' => 'time', 'type' => Type::string()],
            'end_time' => ['name' => 'end_time', 'type' => Type::string()],
            'reason' => ['name' => 'reason', 'type' => Type::string()],
            'payment_type' => ['name' => 'payment_type', 'type' => Type::int()],
            'type' => ['name' => 'type', 'type' => Type::int()],
            'status' => ['name' => 'status', 'type' => Type::int()],
        ];
    }

    public function rules()
    {
        return [];
    }

    public function resolve($root, $args)
    {
        $currentUser = Auth::user();
        $appointmentCreator = new CreateAppointmentAsAppUser(new EloquentAppointmentRepository());
        $appUserFinder = new AppPatientFinderByUser(new EloquentAppPatientRepository());

        if (!isset($args['id']) && !isset($args['remision_id'])) {
            throw new \Exception('Selecciona el doctor de la cita.');
        }

        if (isset($args['remision_id'])
            && !DrRemision::where('user_id', $currentUser->id)->where('id', $args['remision_id'])->exists()) {
            throw new \Exception('El doctor seleccionado no pertenece a esta agenda.');
        }

        if (!isset($args['id']) && isset($args['remision_id'], $args['date'], $args['time'])) {
            AgendaBlock::assertInFuture($args['date'], $args['time']);
            (new SpecialistScheduleService())->assertWithinWorkingHours(
                $currentUser->id,
                $args['remision_id'],
                $args['date'],
                $args['time'],
                isset($args['end_time']) ? $args['end_time'] : null
            );
            AgendaBlock::assertNotBlocked(
                $currentUser->id,
                $args['remision_id'],
                $args['date'],
                $args['time'],
                isset($args['end_time']) ? $args['end_time'] : null
            );
        }

        // $appPatient = $appUserFinder->execute($currentUser->id);
        // $args['app_user_id'] = $appPatient->id();
        if (isset($args['id'])) {
            $appointment = Appointment::where('id', $args['id'])->first();

            if ($appointment) {
                if (!isset($args['status']) || (int) $args['status'] !== 4) {
                    $targetDate = isset($args['date']) ? $args['date'] : $appointment->date;
                    $targetTime = isset($args['time']) ? $args['time'] : $appointment->time;
                    $targetEndTime = isset($args['end_time']) ? $args['end_time'] : $appointment->end_time;
                    $targetRemisionId = isset($args['remision_id']) ? $args['remision_id'] : $appointment->remision_id;
                    $timeChanged = substr((string) $appointment->date, 0, 10) !== substr((string) $targetDate, 0, 10)
                        || substr((string) $appointment->time, 0, 5) !== substr((string) $targetTime, 0, 5)
                        || substr((string) $appointment->end_time, 0, 5) !== substr((string) $targetEndTime, 0, 5);
                    $remisionChanged = (int) $appointment->remision_id !== (int) $targetRemisionId;

                    if ($timeChanged) {
                        AgendaBlock::assertInFuture($targetDate, $targetTime);
                        (new SpecialistScheduleService())->assertWithinWorkingHours(
                            $currentUser->id,
                            $targetRemisionId,
                            $targetDate,
                            $targetTime,
                            $targetEndTime
                        );
                    }

                    if ($timeChanged || $remisionChanged) {
                        AgendaBlock::assertNotBlocked(
                            $currentUser->id,
                            $targetRemisionId,
                            $targetDate,
                            $targetTime,
                            $targetEndTime
                        );
                    }
                }

                $appointment->name = isset($args['name']) ? $args['name'] : $appointment->name;
                $appointment->value = isset($args['value']) ? $args['value'] : $appointment->value;
                $appointment->date = isset($args['date']) ? $args['date'] : $appointment->date;
                $appointment->time = isset($args['time']) ? $args['time'] : $appointment->time;
                $appointment->end_time = isset($args['end_time']) ? $args['end_time'] : $appointment->end_time;
                $appointment->payment_type = isset($args['payment_type']) ? $args['payment_type'] : $appointment->payment_type;
                $appointment->reason = isset($args['reason']) ? $args['reason'] : $appointment->reason;
                $appointment->type = isset($args['type']) ? $args['type'] : $appointment->type;
                $appointment->status = isset($args['status']) ? $args['status'] : $appointment->status;
                
                $appointment->remision_id = isset($args['remision_id']) ? $args['remision_id'] : $appointment->remision_id;
                $appointment->save();

                return ['id' => $appointment->id];
            }

            return ['id' => null];
        } else {
            $args['user_id'] = $currentUser->id;

            if (!isset($args['name']) && isset($args['patient_id'])) {
                $patient = Patient::where('user_id', $currentUser->id)->find($args['patient_id']);

                if (!$patient) {
                    throw new \Exception('No se encontró el paciente seleccionado.');
                }

                $args['name'] = $patient->name;
            }

            if (!isset($args['name']) || trim($args['name']) === '') {
                throw new \Exception('El nombre del paciente es obligatorio para crear la cita.');
            }

            $args['reason'] = isset($args['reason']) ? $args['reason'] : '';
            $appointmentId = $appointmentCreator->execute($args);
    
            return ['id' => $appointmentId];
        }
    }
}
