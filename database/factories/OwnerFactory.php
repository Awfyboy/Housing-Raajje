<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Entity\Owner;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class OwnerFactory extends Factory
{
    protected $model = Owner::class;

    public function definition(): array
    {
        $gender = $this->faker->randomElement(['male', 'female']);
        $fullName = \App\Support\DhivehiNames::fullName($gender);

        // Maldivian-style residential addresses
        $addresses = [
            'Asurumaage, Ameenee Magu, Henveiru, Malé',
            'Dhumburi, Majeedhee Magu, Galolhu, Malé',
            'Veyoge, Boduthakurufaanu Magu, Maafannu, Malé',
            'Mirusmaage, Fareedhee Magu, Machchangolhi, Malé',
            'Finifenmaage, Orchid Magu, Henveiru, Malé',
            'Aabaadhu, Sosun Magu, Galolhu, Malé',
            'Rahvehi, Nirolhu Magu, Phase 1, Hulhumalé',
            'Huvandhumaa, Ahigas Magu, Phase 1, Hulhumalé',
            'Kethi, Hithigas Magu, Phase 1, Hulhumalé',
            'Dhoovehi, Reethigas Magu, Phase 2, Hulhumalé',
            'Kurangi, Dhonveli Magu, Phase 2, Hulhumalé',
            'Villu, Violet Magu, Phase 2, Hulhumalé',
            'Ethere, Goalhi 1, Villingili',
            'Bahaaru, Goalhi 2, Villingili',
            'Fashan, Goalhi 3, Villingili',
            'Kaani, Goalhi 4, Villingili',
            'Dhigga, Goalhi 5, Villingili',
            'Boa, Ameer Ahmed Magu, Villingili',
        ];

        $user = User::create([
            'name' => $fullName,
            'email' => $this->faker->unique()->safeEmail(),
            'password' => Hash::make('password123'),
            'role' => \App\Enums\UserRoles::PROPERTY_OWNER,
            'status' => 'active',
            'email_verified_at' => now(),
            'phone' => '7' . $this->faker->numerify('######'),
        ]);

        return [
            'user_id' => $user->id,
            'national_id' => $this->faker->numerify('A######'),
            'bank_account' => $this->faker->numerify('BML-#########'),
            'verified_phone' => true,
            'address' => $this->faker->randomElement($addresses),
        ];
    }
}
