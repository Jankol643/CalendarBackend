<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Calendar;
use App\Models\User;
use Illuminate\Database\Seeder;

final class CalendarSeeder extends Seeder
{
    public function run(): void
    {
        // Stellt sicher, dass ein Benutzer existiert, falls CalendarSeeder einzeln ausgeführt wird
        $user = User::first() ?? User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $calendars = [
            [
                'name' => 'Persönlich',
                'description' => 'Standardkalender für persönliche Termine.',
                'color' => '#4f46e5', // Kontrastsichere Markenfarbe
                'timezone' => 'Europe/Vienna',
                'is_primary' => true,
                'is_visible' => true,
            ],
            [
                'name' => 'Birthdays',
                'description' => 'A calendar for all birthdays.',
                'color' => '#d50000', // Kontrastsicheres Rot (Tomate) aus deiner Palette
                'timezone' => 'Europe/Vienna',
                'is_primary' => false,
                'is_visible' => true,
            ],
        ];

        foreach ($calendars as $calendarData) {
            Calendar::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'name' => $calendarData['name'],
                    'deleted_at' => null,
                ],
                $calendarData
            );
        }
    }
}
