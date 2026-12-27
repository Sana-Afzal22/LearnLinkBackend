<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LearnerSeeder extends Seeder
{
    public function run(): void
    {
        $firstNames = [
            'Ayesha', 'Ali', 'Ahmed', 'Fatima', 'Hamza',
            'Hassan', 'Zain', 'Maham', 'Hira', 'Usman',
            'Abdullah', 'Maryam', 'Bilal', 'Sana', 'Areeba',
            'Ahmad', 'Laiba', 'Daniyal', 'Iqra', 'Saad',
            'Amna', 'Umar', 'Noor', 'Zoya', 'Huzaifa'
        ];

        $lastNames = [
            'Khan', 'Ali', 'Ahmed', 'Malik', 'Sheikh',
            'Butt', 'Raza', 'Iqbal', 'Aslam', 'Hussain',
            'Akram', 'Shah', 'Siddiqui', 'Chaudhry', 'Tariq',
            'Javed', 'Farooq', 'Abbas', 'Nawaz', 'Mehmood'
        ];

        $password = Hash::make('password123');
        $number = 1;

        foreach ($firstNames as $firstName) {
            foreach ($lastNames as $lastName) {
                User::updateOrCreate(
                    ['email' => 'learner' . $number . '@learnlink.com'],
                    [
                        'name' => $firstName . ' ' . $lastName,
                        'password' => $password,
                    ]
                );

                $number++;
            }
        }
    }
}
