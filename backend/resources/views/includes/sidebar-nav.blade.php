@php
    $sidebarService = app(\App\Services\SidebarService::class);
    $menus = $sidebarService->getMenus();
    $storageKey = 'sh3-sidebar-v2-' . (auth()->user()?->role ?? 'guest');
    $defaultOpenSections = collect($menus)
        ->filter(fn ($group) => ($group['default_open'] ?? true) || ($group['has_active'] ?? false))
        ->pluck('section')
        ->values()
        ->all();
    $activeSections = collect($menus)
        ->filter(fn ($group) => $group['has_active'] ?? false)
        ->pluck('section')
        ->values()
        ->all();
@endphp

<nav class="custom-scroll flex-1 space-y-4 overflow-y-auto px-3 py-5" aria-label="Navigasi utama"
     x-data="{
         storageKey: @js($storageKey),
         scrollKey: 'sh3-sidebar-scroll-' + @js($navId ?? 'desktop'),
         openSections: [],
         init() {
             const raw = localStorage.getItem(this.storageKey);
             if (raw !== null) {
                 try {
                     const parsed = JSON.parse(raw);
                     this.openSections = Array.isArray(parsed) ? parsed : @js($defaultOpenSections);
                 } catch {
                     this.openSections = @js($defaultOpenSections);
                 }
             } else {
                 this.openSections = @js($defaultOpenSections);
             }
             for (const active of @js($activeSections)) {
                 if (!this.openSections.includes(active)) {
                     this.openSections.push(active);
                 }
             }

             this.restoreScroll();
             window.addEventListener('beforeunload', () => this.saveScroll());
         },
         restoreScroll() {
             const doScroll = () => {
                 const saved = sessionStorage.getItem(this.scrollKey);
                 if (saved !== null && !isNaN(parseInt(saved, 10))) {
                     this.$el.scrollTop = parseInt(saved, 10);
                 } else {
                     const active = this.$el.querySelector('.sidebar-link-active');
                     if (active) {
                         active.scrollIntoView({ block: 'nearest', behavior: 'instant' });
                     }
                 }
             };

             doScroll();
             this.$nextTick(doScroll);
             setTimeout(doScroll, 80);
         },
         saveScroll() {
             sessionStorage.setItem(this.scrollKey, this.$el.scrollTop);
         },
         toggle(section) {
             if (this.openSections.includes(section)) {
                 this.openSections = this.openSections.filter(s => s !== section);
             } else {
                 this.openSections.push(section);
             }
             localStorage.setItem(this.storageKey, JSON.stringify(this.openSections));
             this.$nextTick(() => this.saveScroll());
         },
         isOpen(section) {
             return this.openSections.includes(section);
         }
     }"
     x-init="init()"
     @scroll.passive="saveScroll()">
    @foreach ($menus as $menuGroup)
        <div class="space-y-1">
            @if ($menuGroup['collapsible'] ?? true)
                <button type="button"
                        @click="toggle(@js($menuGroup['section']))"
                        class="sidebar-section-label mb-1 flex w-full cursor-pointer select-none items-center justify-between rounded-xl px-3 py-1.5 transition-colors hover:bg-white/10">
                    <span class="truncate">{{ $menuGroup['section'] }}</span>
                    <span class="flex items-center gap-1.5">
                        @if (($menuGroup['badge_total'] ?? 0) > 0)
                            <span x-show="!isOpen(@js($menuGroup['section']))"
                                  class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-white/90 px-1 text-[10px] font-bold leading-none text-slate-900 shadow-2xs">
                                {{ $menuGroup['badge_total'] }}
                            </span>
                        @endif
                        <svg class="h-3.5 w-3.5 shrink-0 text-white/55 transition-transform duration-200"
                             :class="isOpen(@js($menuGroup['section'])) ? 'rotate-0' : '-rotate-90'"
                             fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </span>
                </button>
            @endif

            <div @if ($menuGroup['collapsible'] ?? true)
                     x-show="isOpen(@js($menuGroup['section']))"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                 @endif
                 class="space-y-1">
                @foreach ($menuGroup['items'] as $item)
                    @php
                        $isItemActive = $sidebarService->isActive($item['active']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       @click="saveScroll()"
                       class="sidebar-link {{ $isItemActive ? 'sidebar-link-active' : 'sidebar-link-inactive' }}">
                        {!! $item['icon'] !!}
                        <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                        @if (($item['badge'] ?? 0) > 0)
                            <span class="ml-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-bold leading-none {{ $isItemActive ? 'bg-primary-600 text-white' : 'bg-white/20 text-white ring-1 ring-white/30' }}"
                                  title="{{ $item['badge'] }} menunggu tindak lanjut">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>
