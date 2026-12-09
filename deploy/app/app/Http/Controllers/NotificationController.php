<?php

namespace App\Http\Controllers;

use App\Models\BudgetNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markRead(BudgetNotification $notification): RedirectResponse
    {
        $this->authorize('update', $notification);

        if (! $notification->read_at) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()
            ->budgetNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back();
    }
}
