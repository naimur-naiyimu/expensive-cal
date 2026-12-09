<?php

namespace App\Http\Middleware;

use App\Domain\Transactions\Services\CategoryService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $activeWallets = [];
        $activeCategories = [];
        $notifications = [];
        $unreadNotificationCount = 0;

        if ($user) {
            app(CategoryService::class)->ensureDefaults($user);
            $activeWallets = $user->wallets()
                ->where('is_archived', false)
                ->orderBy('name')
                ->get(['id', 'name', 'type', 'current_balance']);
            $activeCategories = $user->categories()
                ->where('is_archived', false)
                ->orderBy('type')
                ->orderBy('name')
                ->get(['id', 'name', 'type', 'color']);
            $notifications = $user->budgetNotifications()
                ->latest('created_at')
                ->limit(10)
                ->get(['id', 'type', 'title', 'message', 'read_at', 'created_at']);
            $unreadNotificationCount = $user->budgetNotifications()
                ->whereNull('read_at')
                ->count();
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? $user->only(['id', 'name', 'email', 'avatar_url', 'email_verified_at']) : null,
                'settings' => $user ? $user->settings()->first() : null,
            ],
            'quickEntryData' => [
                'wallets' => $activeWallets,
                'categories' => $activeCategories,
            ],
            'notificationsData' => [
                'items' => $notifications,
                'unreadCount' => $unreadNotificationCount,
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}
