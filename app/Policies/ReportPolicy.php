<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Log;

class ReportPolicy
{
    public function create(User $user): Response
    {
        return in_array($user->role, ['admin', 'manager'])
            ? Response::allow()
            : Response::deny('У вас немає прав для формування звітів.');
    }

    public function download(User $user, Report $report): Response
    {
        return ($user->id === $report->user_id || $user->role === 'admin')
            ? Response::allow()
            : Response::deny('У вас немає доступу до завантаження цього звіту.');
    }
}
