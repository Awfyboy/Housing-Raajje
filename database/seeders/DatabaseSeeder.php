<?php

namespace Database\Seeders;

use App\Enums\BranchLocations;
use App\Enums\UserRoles;
use App\Models\User;
use App\Models\Entity\Branch;
use App\Models\Entity\Admin;
use App\Models\Entity\BranchManager;
use App\Models\Entity\Staff;
use App\Models\Entity\Receptionist;
use App\Models\Entity\Owner;
use App\Models\Entity\Client;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Create the branches
        |--------------------------------------------------------------------------
        */

        $this->call(BranchSeeder::class);

        // Map each branch NAME to its actual database branch ID.
        $branchIds = [];
        foreach (Branch::all() as $branch) {
            $branchIds[$branch->name] = $branch->id;
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Define the users
        |--------------------------------------------------------------------------
        */
        $users = [
            // Administrators: no branch assignment.
            ['name' => 'Admin One', 'email' => 'admin1@housing4raajje.mv', 'phone' => '7000001', 'role' => UserRoles::ADMIN, 'mfa_enabled' => 1, 'email_verified_at' => now()],
            ['name' => 'Admin Two', 'email' => 'admin2@housing4raajje.mv', 'phone' => '7000002', 'role' => UserRoles::ADMIN, 'mfa_enabled' => 1, 'email_verified_at' => now()],
            ['name' => 'Admin Three', 'email' => 'admin3@housing4raajje.mv', 'phone' => '7000003', 'role' => UserRoles::ADMIN, 'mfa_enabled' => 1, 'email_verified_at' => now()],

            // Branch Managers
            ['name' => 'Branch Manager One', 'email' => 'bm1@housing4raajje.mv', 'phone' => '7000004', 'role' => UserRoles::BRANCH_MANAGER, 'branch_name' => 'Malé Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],
            ['name' => 'Branch Manager Two', 'email' => 'bm2@housing4raajje.mv', 'phone' => '7000005', 'role' => UserRoles::BRANCH_MANAGER, 'branch_name' => 'Villingili Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],
            ['name' => 'Branch Manager Three', 'email' => 'bm3@housing4raajje.mv', 'phone' => '7000006', 'role' => UserRoles::BRANCH_MANAGER, 'branch_name' => 'Hulhumalé Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],

            // Staff
            ['name' => 'Staff One', 'email' => 'staff1@housing4raajje.mv', 'phone' => '7000007', 'role' => UserRoles::STAFF, 'branch_name' => 'Malé Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],
            ['name' => 'Staff Two', 'email' => 'staff2@housing4raajje.mv', 'phone' => '7000008', 'role' => UserRoles::STAFF, 'branch_name' => 'Villingili Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],
            ['name' => 'Staff Three', 'email' => 'staff3@housing4raajje.mv', 'phone' => '7000009', 'role' => UserRoles::STAFF, 'branch_name' => 'Hulhumalé Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],

            // Receptionists
            ['name' => 'Receptionist One', 'email' => 'receptionist1@housing4raajje.mv', 'phone' => '7000010', 'role' => UserRoles::RECEPTIONIST, 'branch_name' => 'Malé Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],
            ['name' => 'Receptionist Two', 'email' => 'receptionist2@housing4raajje.mv', 'phone' => '7000011', 'role' => UserRoles::RECEPTIONIST, 'branch_name' => 'Villingili Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],
            ['name' => 'Receptionist Three', 'email' => 'receptionist3@housing4raajje.mv', 'phone' => '7000012', 'role' => UserRoles::RECEPTIONIST, 'branch_name' => 'Hulhumalé Branch', 'mfa_enabled' => 1, 'email_verified_at' => now()],

            // Property Owners 
            [
                'name' => 'Property Owner One',
                'email' => 'owner1@housing4raajje.mv',
                'phone' => '7000013',
                'role' => UserRoles::PROPERTY_OWNER,
                'mfa_enabled' => 0,
                'email_verified_at' => now(),
                'national_id' => 'A100001',
                'bank_account' => 'BML-100000001',
                'address' => 'M. Raajje Villa, Sosun Magu, Henveiru, Malé',
                'verified_phone' => true,
            ],
            [
                'name' => 'Property Owner Two',
                'email' => 'owner2@housing4raajje.mv',
                'phone' => '7000014',
                'role' => UserRoles::PROPERTY_OWNER,
                'mfa_enabled' => 0,
                'email_verified_at' => now(),
                'national_id' => 'A100002',
                'bank_account' => 'BML-100000002',
                'address' => 'H. Vaadhoo, Medhu Goalhi, Phase 1, Hulhumalé',
                'verified_phone' => true,
            ],
            [
                'name' => 'Property Owner Three',
                'email' => 'owner3@housing4raajje.mv',
                'phone' => '7000015',
                'role' => UserRoles::PROPERTY_OWNER,
                'mfa_enabled' => 0,
                'email_verified_at' => now(),
                'national_id' => 'A100003',
                'bank_account' => 'BML-100000003',
                'address' => 'V. Finifen, Ameer Ahmed Magu, Villingili',
                'verified_phone' => true,
            ],

            // Clients
            [
                'name' => 'Client One',
                'email' => 'client1@housing4raajje.mv',
                'phone' => '7000016',
                'role' => UserRoles::CLIENT,
                'mfa_enabled' => 0,
                'email_verified_at' => now(),
                'full_name' => 'Client One',
                'gender' => 'male',
                'date_of_birth' => '1991-02-05',
                'client_phone' => '7000016',
                'maximum_rent' => 20000,
                'preferred_location' => 'Malé',
                'preferred_rooms' => 2,
                'preferred_lease' => 12,
            ],
            [
                'name' => 'Client Two',
                'email' => 'client2@housing4raajje.mv',
                'phone' => '7000017',
                'role' => UserRoles::CLIENT,
                'mfa_enabled' => 0,
                'email_verified_at' => now(),
                'full_name' => 'Client Two',
                'gender' => 'female',
                'date_of_birth' => '2002-05-15',
                'client_phone' => '7000017',
                'maximum_rent' => 18000,
                'preferred_location' => 'Hulhumalé',
                'preferred_rooms' => 3,
                'preferred_lease' => 24,
            ],
            [
                'name' => 'Client Three',
                'email' => 'client3@housing4raajje.mv',
                'phone' => '7000018',
                'role' => UserRoles::CLIENT,
                'mfa_enabled' => 0,
                'email_verified_at' => now(),
                'full_name' => 'Client Three',
                'gender' => 'male',
                'date_of_birth' => '2000-11-20',
                'client_phone' => '7000018',
                'maximum_rent' => 15000,
                'preferred_location' => 'Villingili',
                'preferred_rooms' => 1,
                'preferred_lease' => 6,
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | 3. Create test users and their corresponding profile models
        |--------------------------------------------------------------------------
        */
        $counters = [
            UserRoles::ADMIN->value => 0,
            UserRoles::BRANCH_MANAGER->value => 0,
            UserRoles::STAFF->value => 0,
            UserRoles::RECEPTIONIST->value => 0,
        ];

        foreach ($users as $userData) {
            $role = $userData['role'];
            $roleKey = $role->value;

            $branchId = isset($userData['branch_name'])
                ? $branchIds[$userData['branch_name']]
                : null;

            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'phone' => $userData['phone'],
                    'password' => 'password123',
                    'role' => $role,
                    'branch_id' => $branchId,
                    'status' => 'active',
                    'mfa_enabled' => $userData['mfa_enabled'],
                    'email_verified_at' => $userData['email_verified_at'],
                ]
            );

            if (array_key_exists($roleKey, $counters)) {
                $counters[$roleKey]++;
                $number = $counters[$roleKey];
            }

            match ($role) {
                UserRoles::ADMIN => Admin::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'employee_number' => 'ADM' . str_pad($number, 3, '0', STR_PAD_LEFT),
                        'appointed_at' => now()->subMonths(6 * $number),
                        'employment_status' => 'active',
                    ]
                ),
                UserRoles::BRANCH_MANAGER => BranchManager::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'employee_number' => 'BM' . str_pad($number, 3, '0', STR_PAD_LEFT),
                        'appointed_at' => now()->subMonths(6 * $number),
                        'employment_status' => 'active',
                    ]
                ),
                UserRoles::STAFF => Staff::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'employee_number' => 'STF' . str_pad($number, 3, '0', STR_PAD_LEFT),
                        'hired_at' => now()->subMonths(6 * $number),
                        'employment_status' => 'active',
                    ]
                ),
                UserRoles::RECEPTIONIST => Receptionist::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'employee_number' => 'REC' . str_pad($number, 3, '0', STR_PAD_LEFT),
                        'hired_at' => now()->subMonths(6 * $number),
                        'employment_status' => 'active',
                    ]
                ),
                UserRoles::PROPERTY_OWNER => Owner::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'national_id' => $userData['national_id'] ?? null,
                        'bank_account' => $userData['bank_account'] ?? null,
                        'address' => $userData['address'] ?? null,
                        'verified_phone' => $userData['verified_phone'] ?? false,
                    ]
                ),
                UserRoles::CLIENT => Client::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'full_name' => $userData['full_name'] ?? $userData['name'],
                        'gender' => $userData['gender'] ?? null,
                        'date_of_birth' => $userData['date_of_birth'] ?? null,
                        'phone' => $userData['client_phone'] ?? $userData['phone'],
                        'maximum_rent' => $userData['maximum_rent'] ?? null,
                        'preferred_location' => $userData['preferred_location'] ?? null,
                        'preferred_rooms' => $userData['preferred_rooms'] ?? null,
                        'preferred_lease' => $userData['preferred_lease'] ?? null,
                    ]
                ),
            };
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Assign each Branch Manager to their branch (by NAME)
        |--------------------------------------------------------------------------
        */

        $managerAssignments = [
            'Malé Branch' => 'bm1@housing4raajje.mv',
            'Villingili Branch' => 'bm2@housing4raajje.mv',
            'Hulhumalé Branch' => 'bm3@housing4raajje.mv',
        ];

        foreach ($managerAssignments as $branchName => $email) {
            $manager = User::where('email', $email)->firstOrFail();
            $branch = Branch::where('name', $branchName)->firstOrFail();

            if ((int) $manager->branch_id !== (int) $branch->id) {
                throw new \RuntimeException("Branch assignment mismatch for {$email}.");
            }

            $branch->update(['manager_id' => $manager->id]);
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Generate Fake Owners & Clients
        |--------------------------------------------------------------------------
        */
        Owner::factory()->count(5)->create();
        
        Client::factory()->count(10)->create();

        /*
        |--------------------------------------------------------------------------
        | 6. Seed properties + registrations
        |--------------------------------------------------------------------------
        */
        $this->call(PropertySeeder::class);

        /*
        |--------------------------------------------------------------------------
        | 7. Seed Client One appointments
        |--------------------------------------------------------------------------
        */
        $this->call(AppointmentSeeder::class);
    }
}
