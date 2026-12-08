<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\SponsorApplication;
use Illuminate\Support\Facades\Auth;

class SidebarService
{
    private ?int $cachedUserId = null;

    private ?array $cachedMenus = null;

    public function getMenus(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        if ($this->cachedUserId === $user->id && $this->cachedMenus !== null) {
            return $this->cachedMenus;
        }

        $menus = config('sidebar.menus', []);
        $badgeCache = [];
        $filteredMenus = [];

        foreach ($menus as $menuGroup) {
            $filteredItems = [];
            $hasActive = false;
            $groupBadgeTotal = 0;

            foreach ($menuGroup['items'] as $item) {
                if (! in_array($user->role, $item['roles'], true)) {
                    continue;
                }

                $badge = 0;
                if (! empty($item['badge_key'])) {
                    $key = $item['badge_key'];
                    $badgeCache[$key] ??= $this->resolveBadge($key, $user->role);
                    $badge = $badgeCache[$key];
                }

                $itemActive = $this->isActive($item['active']);
                if ($itemActive) {
                    $hasActive = true;
                }
                $groupBadgeTotal += $badge;

                $item['badge'] = $badge;
                $filteredItems[] = $item;
            }

            if (! empty($filteredItems)) {
                $defaultCollapsedRoles = $menuGroup['default_collapsed_roles'] ?? [];
                $defaultOpen = ! in_array($user->role, $defaultCollapsedRoles, true);

                $filteredMenus[] = [
                    'section' => $menuGroup['section'],
                    'collapsible' => $menuGroup['collapsible'] ?? true,
                    'default_open' => $defaultOpen,
                    'has_active' => $hasActive,
                    'badge_total' => $groupBadgeTotal,
                    'items' => $filteredItems,
                ];
            }
        }

        $this->cachedUserId = $user->id;
        $this->cachedMenus = $filteredMenus;

        return $filteredMenus;
    }

    public function isActive(array $routes): bool
    {
        foreach ($routes as $route) {
            if (request()->routeIs($route)) {
                return true;
            }
        }

        return false;
    }

    private function resolveBadge(string $badgeKey, string $role): int
    {
        return match ($badgeKey) {
            'pending_payments' => Payment::regular()->where('status', 'pending')->count(),
            'pending_major_payments' => Payment::majorEvent()->where('status', 'pending')->count(),
            'pending_sponsor_apps' => match ($role) {
                'bendahara' => SponsorApplication::where('status', 'pending_finance')->count(),
                'sponsor' => SponsorApplication::where('status', 'pending')->count(),
                default => SponsorApplication::whereIn('status', ['pending', 'pending_finance'])->count(),
            },
            default => 0,
        };
    }
}
