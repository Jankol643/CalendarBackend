<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Calendar;
use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class EventSeeder extends Seeder
{
    public function run(): void
    {
        $primaryCalendar = Calendar::where('is_primary', true)->first()
            ?? Calendar::first();

        $birthdayCalendar = Calendar::where('name', 'Birthdays')->first()
            ?? $primaryCalendar;

        if ($primaryCalendar === null || $birthdayCalendar === null) {
            $this->command?->warn('Keine Kalender gefunden. Bitte zuerst CalendarSeeder ausführen.');
            return;
        }

        $now = CarbonImmutable::now('Europe/Vienna');

        // 1. Wiederkehrendes / festes Beispiel-Event im aktuellen Monat
        $birthdayStart = $now->startOfDay();
        Event::updateOrCreate(
            [
                'calendar_id' => $birthdayCalendar->id,
                'title' => "John's Birthday",
            ],
            [
                'description' => "Celebrate John's birthday with a party.",
                'start_date' => $birthdayStart->format('Y-m-d H:i:s'),
                'end_date' => $birthdayStart->endOfDay()->format('Y-m-d H:i:s'),
                'timezone' => 'Europe/Vienna',
                'location' => 'Hauptstraße 12, 4060 Leonding',
                'all_day' => true,
            ]
        );

        // 2. Realistische Termine rund um die aktuelle Woche (damit Month/Week/Day-View sofort gefüllt sind)
        $sampleEvents = [
            [
                'title' => 'Team-Sync & Wochenplanung',
                'description' => 'Abstimmung der aktuellen Aufgaben und Meilensteine.',
                'start' => $now->setTime(9, 30),
                'durationMinutes' => 60,
                'location' => 'Konferenzraum A / Online',
                'all_day' => false,
            ],
            [
                'title' => 'Projekt-Review Barrierefreiheit (EN 301 549)',
                'description' => 'Kontrast- und Tastaturtest der Kalenderoberfläche.',
                'start' => $now->addDays(1)->setTime(14, 0),
                'durationMinutes' => 90,
                'location' => 'Büro Leonding',
                'all_day' => false,
            ],
            [
                'title' => 'Zahnarzttermin',
                'description' => 'Halbjährliche Kontrolluntersuchung.',
                'start' => $now->addDays(3)->setTime(10, 15),
                'durationMinutes' => 45,
                'location' => 'Linz Zentrum',
                'all_day' => false,
            ],
        ];

        foreach ($sampleEvents as $item) {
            $start = $item['start'];
            $end = $start->addMinutes($item['durationMinutes']);

            Event::updateOrCreate(
                [
                    'calendar_id' => $primaryCalendar->id,
                    'title' => $item['title'],
                ],
                [
                    'description' => $item['description'],
                    'start_date' => $start->format('Y-m-d H:i:s'),
                    'end_date' => $end->format('Y-m-d H:i:s'),
                    'timezone' => 'Europe/Vienna',
                    'location' => $item['location'],
                    'all_day' => $item['all_day'],
                ]
            );
        }

        // Optional: Zufällige Termine im aktuellen Monat erzeugen
        $this->createRandomEvents(6, $primaryCalendar);
    }

    /**
     * Erzeugt eine definierte Anzahl realistischer Zufallstermine im aktuellen Monat.
     */
    public function createRandomEvents(int $numEvents = 10, ?Calendar $calendar = null): void
    {
        $targetCalendar = $calendar
            ?? Calendar::where('is_primary', true)->first()
            ?? Calendar::first();

        if ($targetCalendar === null) {
            return;
        }

        $locations = [
            'Büro Leonding',
            'Linz Hauptplatz',
            'Online-Meeting',
            'Coworking Space',
            'Besprechungsraum 2',
        ];

        $monthStart = CarbonImmutable::now('Europe/Vienna')->startOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        for ($i = 1; $i <= $numEvents; $i++) {
            $dayOffset = random_int(0, $daysInMonth - 1);
            $hour = random_int(8, 17);
            $minute = [0, 15, 30, 45][array_rand([0, 15, 30, 45])];
            $allDay = random_int(0, 4) === 0; // ~20 % ganztägig

            $start = $monthStart->addDays($dayOffset)->setTime($hour, $minute);
            $end = $allDay
                ? $start->endOfDay()
                : $start->addMinutes([30, 60, 90, 120][array_rand([30, 60, 90, 120])]);

            Event::create([
                'calendar_id' => $targetCalendar->id,
                'title' => "Termin #{$i}",
                'description' => "Automatisch generierter Testeintrag #{$i}.",
                'start_date' => $allDay ? $start->startOfDay()->format('Y-m-d H:i:s') : $start->format('Y-m-d H:i:s'),
                'end_date' => $end->format('Y-m-d H:i:s'),
                'timezone' => 'Europe/Vienna',
                'location' => $locations[array_rand($locations)],
                'all_day' => $allDay,
            ]);
        }
    }
}
