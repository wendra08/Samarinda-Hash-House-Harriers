<?php

namespace App\Livewire;

use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Facade;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Adapts the existing read-only list queries and Blade tables to Livewire. */
class AdminList extends Component
{
    public const MODULES = ['users', 'participants', 'major-registrations', 'memberships', 'membership-plans', 'events', 'galleries', 'gallery-albums', 'categories', 'organization', 'sponsors', 'merchandise', 'payments', 'rewards', 'sponsor-applications', 'sponsor-contributions', 'notifications', 'attendance.by-event', 'attendance.report'];
    public const NO_SEARCH_MODULES = ['membership-plans', 'rewards', 'sponsor-contributions', 'sponsor-applications'];

    #[Locked]
    public string $module;

    #[Locked]
    public array $parameters = [];

    public string $search = '';

    #[Locked]
    public array $filters = [];

    public function mount(string $module, array $parameters = []): void
    {
        $this->module = $module;
        $this->parameters = $parameters;
        $this->navigate(request()->query());
    }

    public function updatedSearch(): void
    {
        $this->search = mb_substr($this->search, 0, 100);
        foreach (array_keys($this->filters) as $key) {
            if ($key === 'page' || str_ends_with($key, '_page')) unset($this->filters[$key]);
        }
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->updatedSearch();
    }

    public function navigate(array $query): void
    {
        $this->authorizeList();
        $allowed = ['scope', 'kind', 'status', 'plan', 'category_id', 'event_id', 'sort', 'direction', 'page', 'members_page', 'sponsors_page', 'contributions_page', 'date_from', 'date_to'];
        $this->filters = [];
        foreach ($allowed as $key) {
            if (isset($query[$key]) && is_scalar($query[$key])) {
                $this->filters[$key] = mb_substr((string) $query[$key], 0, 100);
            }
        }
        if (!in_array($this->module, self::NO_SEARCH_MODULES, true) && isset($query['search']) && is_scalar($query['search'])) {
            $this->search = mb_substr((string) $query['search'], 0, 100);
        } else {
            $this->search = '';
        }
    }

    private function listRoute()
    {
        abort_unless(in_array($this->module, self::MODULES, true), 404);
        $name = 'admin.'.$this->module.(str_starts_with($this->module, 'attendance.') ? '' : '.index');
        return app('router')->getRoutes()->getByName($name);
    }

    private function authorizeList(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->role !== 'participant', 403);
        foreach ($this->listRoute()->gatherMiddleware() as $middleware) {
            if (str_starts_with($middleware, RoleMiddleware::class.':')) {
                $roles = explode(',', substr($middleware, strlen(RoleMiddleware::class) + 1));
                abort_unless(in_array($user->role, $roles, true), 403);
            }
        }
    }

    public function render()
    {
        $this->authorizeList();
        $route = $this->listRoute();
        $url = route($route->getName(), $this->parameters);
        $original = request();
        $query = $this->filters + ['search' => mb_substr(trim($this->search), 0, 100)];
        $listRequest = Request::create($url, 'GET', $query);
        $listRequest->setUserResolver($original->getUserResolver());
        $listRequest->setRouteResolver(fn () => $route);
        if ($original->hasSession()) $listRequest->setLaravelSession($original->session());

        // Legacy repositories read request filters. Scope that context strictly to
        // this render; never dispatch a route or execute user-selected actions.
        app()->instance('request', $listRequest);
        Facade::clearResolvedInstance('request');
        Paginator::currentPathResolver(fn () => $url);
        try {
            [$controller, $method] = explode('@', $route->getActionName());
            $data = app()->call([app($controller), $method], $this->parameters)->getData();
            $html = view('livewire.admin-lists.'.$this->module, $data)->render();
        } finally {
            app()->instance('request', $original);
            Facade::clearResolvedInstance('request');
            Paginator::currentPathResolver(fn () => request()->url());
        }

        return view('livewire.admin-list', compact('html', 'url'));
    }
}
