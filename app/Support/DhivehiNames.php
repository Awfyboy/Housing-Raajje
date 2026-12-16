<?php

namespace App\Support;

class DhivehiNames
{
    private const MALE_NAMES = [
        'Mohamed',
        'Ahmed',
        'Ibrahim',
        'Hassan',
        'Hussain',
        'Ali',
        'Abdulla',
        'Ismail',
        'Abdul Rahman',
        'Abdul Hakeem',
        'Yusuf',
        'Amin',
        'Rasheed',
        'Shifan',
        'Muaaz',
        'Faisal',
        'Azeem',
        'Imran',
        'Nashid',
        'Riyaz',
    ];

    private const FEMALE_NAMES = [
        'Aishath',
        'Fathimath',
        'Aminath',
        'Mariyam',
        'Hawwa',
        'Zainab',
        'Khadheeja',
        'Rifka',
        'Shifana',
        'Nashfa',
        'Niuma',
        'Nadheem',
        'Raniya',
        'Zuhura',
        'Mariya',
        'Hana',
        'Ayesha',
        'Laila',
        'Safa',
        'Nisha',
    ];

    private const SECOND_NAMES = [
        'Shifan',
        'Rasheed',
        'Nashid',
        'Faisal',
        'Riyaz',
        'Shareef',
        'Waheed',
        'Hameed',
        'Zahir',
        'Latheef',
        'Jaleel',
        'Niyaz',
        'Saeed',
        'Shah',
        'Adil',
        'Azeez',
        'Mujthaba',
        'Sameer',
        'Hilmy',
        'Rauf',
    ];

    public static function fullName(?string $gender = null): string
    {
        $firstNames = match ($gender) {
            'male' => self::MALE_NAMES,
            'female' => self::FEMALE_NAMES,
            default => array_merge(
                self::MALE_NAMES,
                self::FEMALE_NAMES
            ),
        };

        $firstName = fake()->randomElement($firstNames);
        $secondName = fake()->randomElement(self::SECOND_NAMES);

        return "{$firstName} {$secondName}";
    }
}
