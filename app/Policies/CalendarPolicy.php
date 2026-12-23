<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Calendar;
use App\Models\User;

class CalendarPolicy
{
    public function view(User $user, Calendar $calendar): bool
    {
        return (int) $user->id === (int) $calendar->user_id;
    }

    public function update(User $user, Calendar $calendar): bool
    {
        return (int) $user->id === (int) $calendar->user_id;
    }

    public function delete(User $user, Calendar $calendar): bool
    {
        return (int) $user->id === (int) $calendar->user_id;
    }
}


    // TODO: Add a 'create' method to check if a user can create a calendar.
    // TODO: Add a 'restore' method to check if a user can restore a calendar (soft deletes).
    // TODO: Add a 'forceDelete' method to check if a user can permanently delete a calendar.
    // TODO: Consider using scopes for more complex authorization rules.
    // TODO: Implement tests for all policy methods to ensure correct behavior.
    // TODO: Add a method to check if a user can share the calendar.
    // TODO: Add a method to check if a user can view shared calendar events.
    // TODO: Consider using a service class to handle complex authorization logic.
    // TODO: Review and refactor the code to adhere to PSR-12 coding standards.
    // TODO: Add comments to explain complex logic or design decisions.
    // TODO: Implement a mechanism for handling unauthorized access (e.g., redirect to login).
    // TODO: Consider using middleware to protect routes based on these policies.
    // TODO: Ensure proper error handling and logging for authorization failures.
    // TODO: Add unit tests to cover different user roles and permissions scenarios.