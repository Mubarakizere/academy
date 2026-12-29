@php
    $currentRoute = request()->route()?->getName() ?? '';

    $navGroups = [
        [
            'key' => 'admissions',
            'label' => 'Admissions & Billing',
            'collapsible' => true,
            'items' => [
                [
                    'label' => 'Applications',
                    'route' => route('admin.applications'),
                    'active' => request()->routeIs('admin.applications'),
                    'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                ],
                [
                    'label' => 'Courses & Prices',
                    'route' => route('admin.course-prices'),
                    'active' => request()->routeIs('admin.course-prices'),
                    'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'label' => 'Promo Codes',
                    'route' => route('admin.promo-codes'),
                    'active' => request()->routeIs('admin.promo-codes'),
                    'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                ],
                [
                    'label' => 'Certificates',
                    'route' => Route::has('admin.certificates.index') ? route('admin.certificates.index') : (Route::has('admin.certificates') ? route('admin.certificates') : '#'),
                    'active' => request()->routeIs('admin.certificates*'),
                    'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
                ],
            ],
        ],
        [
            'key' => 'academics',
            'label' => 'Academics',
            'collapsible' => true,
            'items' => [
                [
                    'label' => 'Teachers',
                    'route' => Route::has('admin.teachers.index') ? route('admin.teachers.index') : '#',
                    'active' => request()->routeIs('admin.teachers*'),
                    'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                ],
                [
                    'label' => 'Students',
                    'route' => Route::has('admin.students.index') ? route('admin.students.index') : '#',
                    'active' => request()->routeIs('admin.students*'),
                    'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
                ],
                [
                    'label' => 'Classrooms',
                    'route' => Route::has('admin.classrooms.index') ? route('admin.classrooms.index') : '#',
                    'active' => request()->routeIs('admin.classrooms*'),
                    'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                ],
                [
                    'label' => 'Subjects',
                    'route' => Route::has('admin.subjects.index') ? route('admin.subjects.index') : '#',
                    'active' => request()->routeIs('admin.subjects*'),
                    'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                ],
                [
                    'label' => 'Announcements',
                    'route' => Route::has('admin.announcements.index') ? route('admin.announcements.index') : '#',
                    'active' => request()->routeIs('admin.announcements*'),
                    'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z',
                ],
            ],
        ],
        [
            'key' => 'website',
            'label' => 'Website Content',
            'collapsible' => true,
            'items' => [
                [
                    'label' => 'Hero Carousel',
                    'route' => Route::has('admin.carousels.index') ? route('admin.carousels.index') : '#',
                    'active' => request()->routeIs('admin.carousels*'),
                    'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
                [
                    'label' => 'Academy Stats',
                    'route' => Route::has('admin.stats.index') ? route('admin.stats.index') : '#',
                    'active' => request()->routeIs('admin.stats*'),
                    'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                ],
                [
                    'label' => 'Alumni Reviews',
                    'route' => Route::has('admin.reviews.index') ? route('admin.reviews.index') : '#',
                    'active' => request()->routeIs('admin.reviews*'),
                    'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
                ],
            ],
        ],
    ];

    $initialOpenGroups = [];
    foreach ($navGroups as $group) {
        $hasActive = collect($group['items'])->contains(fn ($item) => $item['active']);
        $initialOpenGroups[$group['key']] = $hasActive || ($currentRoute === 'admin.dashboard' && $group['key'] === 'admissions');
    }
@endphp

<div class="h-full bg-white text-slate-800 flex flex-col justify-between select-none font-sans border-r border-slate-200 transition-all duration-200"
    :class="sidebarCollapsed ? 'w-20' : 'w-64'"
    x-data="{ openGroups: {{ json_encode($initialOpenGroups) }} }">

    {{-- Brand Header --}}
    <div class="h-20 px-4 flex items-center justify-between border-b border-slate-200/80 shrink-0">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="Diva House Logo" class="w-5 h-5 object-contain">
            </div>
            <div x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="min-w-0">
                <div class="text-sm font-bold text-slate-900 font-heading tracking-tight truncate">Diva House</div>
                <div class="text-[11px] font-medium text-slate-500 truncate">Admin Portal</div>
            </div>
        </a>

        <div class="flex items-center gap-1 shrink-0">
            <button type="button" @click="sidebarCollapsed = !sidebarCollapsed"
                class="hidden lg:inline-flex p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
                :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'">
                <svg class="w-4 h-4 transition-transform duration-200" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <button type="button" @click="sidebarOpen = false"
                class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
                title="Close menu">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-3">
        {{-- Dashboard Link --}}
        @php $dashboardActive = $currentRoute === 'admin.dashboard'; @endphp
        <a href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : '#' }}"
            title="Dashboard"
            class="flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ $dashboardActive ? 'bg-slate-900 text-white font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 font-medium' }}"
            :class="sidebarCollapsed ? 'justify-center px-2' : ''">
            <svg class="w-4 h-4 shrink-0 {{ $dashboardActive ? 'text-amber-400' : 'text-slate-400' }}"
                fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
        </a>

        {{-- Collapsible Groups --}}
        @foreach ($navGroups as $group)
            <div class="pt-1">
                <button type="button"
                    x-show="!sidebarCollapsed"
                    @click="openGroups['{{ $group['key'] }}'] = !openGroups['{{ $group['key'] }}']"
                    class="w-full flex items-center justify-between px-3 py-1.5 rounded-lg text-[11px] font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-700 hover:bg-slate-50 transition-colors">
                    <span>{{ $group['label'] }}</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200"
                        :class="openGroups['{{ $group['key'] }}'] ? 'rotate-180' : ''"
                        fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div x-show="sidebarCollapsed || openGroups['{{ $group['key'] }}']"
                    x-collapse
                    class="mt-1 space-y-1">
                    @foreach ($group['items'] as $item)
                        <a href="{{ $item['route'] }}"
                            title="{{ $item['label'] }}"
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ $item['active'] ? 'bg-slate-900 text-white font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 font-medium' }}"
                            :class="sidebarCollapsed ? 'justify-center px-2' : ''">
                            <svg class="w-4 h-4 shrink-0 {{ $item['active'] ? 'text-amber-400' : 'text-slate-400' }}"
                                fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    {{-- Account Footer --}}
    <div class="p-3 border-t border-slate-200/80 bg-white shrink-0">
        <div class="flex items-center gap-3 px-2 py-1.5" :class="sidebarCollapsed ? 'flex-col justify-center gap-2 px-0' : 'justify-between'">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center font-bold text-xs shrink-0"
                    title="{{ Auth::user()?->name ?? 'Administrator' }}">
                    {{ strtoupper(substr(Auth::user()?->name ?? 'AD', 0, 2)) }}
                </div>
                <div x-show="!sidebarCollapsed" class="min-w-0">
                    <div class="text-xs font-semibold text-slate-900 truncate">{{ Auth::user()?->name ?? 'Administrator' }}</div>
                    <div class="text-[11px] text-slate-500 truncate">Administrator</div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" title="Sign out"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>

</div>
