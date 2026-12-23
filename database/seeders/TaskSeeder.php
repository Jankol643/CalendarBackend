<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Calendar;
use App\Models\Category;
use App\Models\ScheduledTask;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first() ?? User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $calendar = Calendar::where('is_primary', true)->first()
            ?? Calendar::first();

        if ($calendar === null) {
            $this->command?->warn('Kein Kalender gefunden. Bitte zuerst CalendarSeeder ausführen.');
            return;
        }

        $now = CarbonImmutable::now('Europe/Vienna');

        // Nutzt sicher die vorhandenen Enum-Cases (unabhängig davon, ob int- oder string-backed)
        $priorities = TaskPriority::cases();
        $statuses = TaskStatus::cases();
        $defaultStatus = $statuses[0] ?? null;

        $tasks = [
            [
                'name' => 'Buy a gift',
                'description' => "Purchase a gift for John's birthday.",
                'due_date' => $now->addDays(2)->endOfDay(),
                'scheduled_start' => $now->addDays(1)->setTime(16, 0),
                'duration' => 60, // Minuten
                'priority' => $priorities[count($priorities) - 1] ?? null, // höchste Priorität
                'categories' => ['Gifts', 'Shopping'],
            ],
            [
                'name' => 'Order cake',
                'description' => 'Order a birthday cake for John.',
                'due_date' => $now->addDays(1)->endOfDay(),
                'scheduled_start' => $now->setTime(11, 0),
                'duration' => 30, // Minuten
                'priority' => $priorities[1] ?? $priorities[0] ?? null,
                'categories' => ['Food', 'Events'],
            ],
        ];

        foreach ($tasks as $index => $taskData) {
            $task = Task::updateOrCreate(
                [
                    'calendar_id' => $calendar->id,
                    'owner_type' => $user->getMorphClass(),
                    'owner_id' => $user->id,
                    'name' => $taskData['name'],
                ],
                [
                    'description' => $taskData['description'],
                    'status' => $defaultStatus,
                    'priority' => $taskData['priority'],
                    'due_date' => $taskData['due_date'],
                    'duration' => $taskData['duration'],
                    'sort_order' => $index + 1,
                ]
            );

            // Kategorien idempotent verknüpfen (ohne Duplikate in task_category_rel)
            if (!empty($taskData['categories'])) {
                $categoryIds = [];
                foreach ($taskData['categories'] as $categoryName) {
                    $category = Category::firstOrCreate(['name' => $categoryName]);
                    $categoryIds[] = $category->id;
                }
                $task->categories()->syncWithoutDetaching($categoryIds);
            }

            // ScheduledTask anlegen, damit die Aufgabe im Angular-Kalender erscheint
            $start = $taskData['scheduled_start'];
            $end = $start->addMinutes($taskData['duration']);

            ScheduledTask::updateOrCreate(
                [
                    'task_id' => $task->id,
                    'calendar_id' => $calendar->id,
                ],
                [
                    'start_datetime' => $start->format('Y-m-d H:i:s'),
                    'end_datetime' => $end->format('Y-m-d H:i:s'),
                    'duration' => $taskData['duration'],
                ]
            );
        }
    }
}
