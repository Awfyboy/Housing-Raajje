<?php

namespace Database\Seeders;

use App\Models\Entity\Application;
use App\Models\Entity\Branch;
use App\Models\Entity\Client;
use App\Models\Entity\Property;
use App\Models\Entity\Staff;
use App\Models\Entity\Viewing;
use Illuminate\Database\Seeder;
use RuntimeException;

class AppointmentSeeder extends Seeder
{
    private const CLIENT_EMAIL = 'client1@housing4raajje.mv';

    private const STAFF_EMAIL = 'staff1@housing4raajje.mv';

    private const APPLICATION_MESSAGE = 'Demo appointment seed for Client One.';

    private const APPOINTMENT_NOTES = 'Demo appointment arranged for Client One.';

    public function run(): void
    {
        $branch = Branch::query()->where('name', 'Malé Branch')->firstOrFail();
        $client = Client::query()
            ->whereHas('user', fn ($query) => $query->where('email', self::CLIENT_EMAIL))
            ->firstOrFail();
        $staff = Staff::query()
            ->where('employment_status', Staff::STATUS_ACTIVE)
            ->whereHas('user', fn ($query) => $query
                ->where('email', self::STAFF_EMAIL)
                ->where('branch_id', $branch->id))
            ->firstOrFail();

        $properties = $branch->properties()
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Property::STATUS_AVAILABLE])
            ->orderBy('id')
            ->limit(3)
            ->get();

        if ($properties->count() !== 3) {
            throw new RuntimeException('Run PropertySeeder before AppointmentSeeder; at least three Malé properties are required.');
        }

        foreach ($properties as $index => $property) {
            $application = Application::query()
                ->where('client_id', $client->id)
                ->where('property_id', $property->id)
                ->whereIn('status', [
                    Application::STATUS_PENDING,
                    Application::STATUS_UNDER_REVIEW,
                    Application::STATUS_APPROVED,
                ])
                ->orderBy('id')
                ->first();

            if (! $application) {
                $application = Application::query()
                    ->where('client_id', $client->id)
                    ->where('property_id', $property->id)
                    ->orderBy('id')
                    ->first();

                if ($application) {
                    $application->update([
                        'status' => Application::STATUS_PENDING,
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                        'rejection_reason' => null,
                    ]);
                } else {
                    $application = Application::query()->create([
                        'client_id' => $client->id,
                        'property_id' => $property->id,
                        'message' => self::APPLICATION_MESSAGE,
                        'status' => Application::STATUS_PENDING,
                        'submitted_at' => now(),
                    ]);
                }
            }

            Viewing::query()->updateOrCreate(
                [
                    'application_id' => $application->id,
                    'notes' => self::APPOINTMENT_NOTES,
                ],
                [
                    'scheduled_by' => $client->user_id,
                    'staff_id' => $staff->id,
                    'scheduled_at' => now()->addDays($index + 1)->setTime(10 + $index, 0),
                    'status' => Viewing::STATUS_CONFIRMED,
                    'completed_at' => null,
                ]
            );
        }
    }
}
