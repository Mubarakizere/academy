<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>East Africa Campuses | Diva House Beauty Academy (Rwanda, Kenya &amp; Tanzania)</title>
    <meta name="description"
        content="Train at Diva House Beauty Academy studios in Kigali & Rubavu (Rwanda), Nairobi & Mombasa (Kenya), and Dar es Salaam (Tanzania).">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-heading { font-family: 'Outfit', sans-serif; }
    </style>
</head>

<body class="antialiased bg-slate-50 text-slate-900 selection:bg-amber-300 selection:text-slate-950">

    <x-navbar />

    {{-- Page Header --}}
    <section class="bg-slate-950 text-white py-14 border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-amber-400">East Africa Training Studios</p>
            <h1 class="mt-2 text-3xl sm:text-5xl font-extrabold text-white font-heading tracking-tight">
                Our Campuses
            </h1>
            <p class="mt-3 text-slate-300 text-sm sm:text-base max-w-2xl leading-relaxed">
                Practical beauty training studios across <strong class="text-white">Rwanda</strong> (Kigali &amp; Rubavu), <strong class="text-white">Kenya</strong> (Nairobi &amp; Mombasa), and <strong class="text-white">Tanzania</strong> (Dar es Salaam).
            </p>
        </div>
    </section>

    {{-- Campuses Grid --}}
    @php
        $campuses = [
            [
                'country' => 'Rwanda',
                'code' => 'RW',
                'name' => 'Kigali Campus',
                'address' => 'Kigali, Rwanda',
                'currency' => 'RWF',
                'phone' => '+250 780 159 059',
                'description' => 'Our Kigali studio offers full-time, evening, and weekend practical sessions for Eyelash Extensions & Lash Artistry and Professional Makeup.',
                'highlights' => [
                    'Full-time, evening & weekend schedules',
                    'Starter training kits included',
                    'Online card & mobile money checkout (RWF)',
                ],
            ],
            [
                'country' => 'Rwanda',
                'code' => 'RW',
                'name' => 'Rubavu Campus',
                'address' => 'Rubavu, Rwanda',
                'currency' => 'RWF',
                'phone' => '+250 780 159 059',
                'description' => 'Serving Western Rwanda with hands-on lash artistry and professional makeup training led by experienced academy instructors.',
                'highlights' => [
                    'Hands-on live model practice',
                    'Starter training kits included',
                    'Online card & mobile money checkout (RWF)',
                ],
            ],
            [
                'country' => 'Kenya',
                'code' => 'KE',
                'name' => 'Nairobi Campus',
                'address' => 'Bihi Towers, Moi Avenue',
                'currency' => 'KES',
                'phone' => '+254 118 465 054',
                'description' => 'Located in central Nairobi at Bihi Towers on Moi Avenue, equipped with dedicated lash and makeup workstations.',
                'highlights' => [
                    'Central CBD access at Bihi Towers',
                    'Day, evening & weekend tracks',
                    'Local admissions support in KES',
                ],
            ],
            [
                'country' => 'Kenya',
                'code' => 'KE',
                'name' => 'Mombasa Campus',
                'address' => 'Bamburi Fisheries',
                'currency' => 'KES',
                'phone' => '+254 118 465 054',
                'description' => 'Our coastal Kenya hub at Bamburi Fisheries, providing practical beauty certification training for students across the coast.',
                'highlights' => [
                    'Coastal studio at Bamburi Fisheries',
                    'Starter training kits included',
                    'Local admissions support in KES',
                ],
            ],
            [
                'country' => 'Tanzania',
                'code' => 'TZ',
                'name' => 'Dar es Salaam Campus',
                'address' => 'Mbuyuni, Dar es Salaam',
                'currency' => 'TZS',
                'phone' => '+250 780 159 059',
                'description' => 'Our Tanzania training hub at Mbuyuni, Dar es Salaam, offering practical masterclasses in lash extensions and professional makeup.',
                'highlights' => [
                    'Located at Mbuyuni, Dar es Salaam',
                    'Hands-on live model sessions',
                    'Local admissions support in TZS',
                ],
            ],
        ];
    @endphp

    <section class="py-14 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($campuses as $campus)
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 flex flex-col justify-between space-y-5">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-slate-900 text-amber-400 font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $campus['code'] }}
                                    </div>
                                    <div>
                                        <h2 class="text-lg font-bold text-slate-900 font-heading leading-tight">{{ $campus['name'] }}</h2>
                                        <p class="text-xs font-medium text-slate-500 mt-0.5">{{ $campus['address'] }}</p>
                                    </div>
                                </div>
                                <span class="bg-slate-100 text-slate-700 font-semibold text-[11px] px-2.5 py-1 rounded-md shrink-0">
                                    {{ $campus['currency'] }}
                                </span>
                            </div>

                            <p class="text-xs text-slate-600 leading-relaxed">
                                {{ $campus['description'] }}
                            </p>

                            <ul class="space-y-2 pt-3 border-t border-slate-100 text-xs text-slate-700">
                                @foreach ($campus['highlights'] as $item)
                                    <li class="flex items-center gap-2.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                            <a href="tel:{{ preg_replace('/\s+/', '', $campus['phone']) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                {{ $campus['phone'] }}
                            </a>
                            <a href="{{ route('apply') }}" class="inline-flex items-center justify-center bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs py-2 px-4 rounded-xl transition-colors">
                                Apply →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <x-footer />

</body>

</html>
