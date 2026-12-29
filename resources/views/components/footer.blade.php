<footer class="bg-slate-950 text-slate-400 py-14 border-t border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-10 mb-10">
            <div class="space-y-4 md:col-span-1">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Diva House Beauty Academy Logo" class="h-10 w-auto object-contain">
                    <div>
                        <span class="text-sm font-bold text-white font-heading block">DIVA HOUSE BEAUTY ACADEMY</span>
                        <p class="text-xs text-amber-400 font-medium">Rwanda, Kenya &amp; Tanzania</p>
                    </div>
                </a>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Hands-on certification masterclasses in Eyelash Extensions &amp; Lash Artistry and Professional Makeup.
                </p>
            </div>

            <div class="space-y-3">
                <h4 class="text-xs font-semibold text-white uppercase tracking-wider font-heading">Academy</h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('home') }}" class="hover:text-amber-400 transition-colors">Home</a></li>
                    <li><a href="{{ route('courses') }}" class="hover:text-amber-400 transition-colors">Training Courses</a></li>
                    <li><a href="{{ route('campuses') }}" class="hover:text-amber-400 transition-colors">Campuses</a></li>
                    <li><a href="{{ route('certifications') }}" class="hover:text-amber-400 transition-colors">Certification</a></li>
                    <li><a href="{{ route('apply') }}" class="hover:text-amber-400 transition-colors">Apply for Intake</a></li>
                </ul>
            </div>

            <div class="space-y-3">
                <h4 class="text-xs font-semibold text-white uppercase tracking-wider font-heading">Campus Locations</h4>
                <ul class="space-y-2 text-xs text-slate-400">
                    <li><strong class="text-slate-200">Rwanda:</strong> Kigali &amp; Rubavu</li>
                    <li><strong class="text-slate-200">Kenya:</strong> Nairobi (Bihi Towers, Moi Avenue)</li>
                    <li><strong class="text-slate-200">Kenya:</strong> Mombasa (Bamburi Fisheries)</li>
                    <li><strong class="text-slate-200">Tanzania:</strong> Dar es Salaam (Mbuyuni)</li>
                </ul>
            </div>

            <div class="space-y-3">
                <h4 class="text-xs font-semibold text-white uppercase tracking-wider font-heading">Admissions &amp; Contact</h4>
                <div class="space-y-3 text-xs">
                    <div class="flex flex-col space-y-0.5">
                        <span class="text-slate-400 text-[11px]">Kenya Admissions:</span>
                        <a href="tel:+254118465054" class="text-amber-400 font-semibold hover:underline text-sm">+254 118 465 054</a>
                    </div>
                    <div class="flex flex-col space-y-0.5">
                        <span class="text-slate-400 text-[11px]">Rwanda &amp; Tanzania Admissions:</span>
                        <a href="tel:+250780159059" class="text-amber-400 font-semibold hover:underline text-sm">+250 780 159 059</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-xs text-slate-500">&copy; {{ date('Y') }} Diva House Beauty Academy. All rights reserved.</p>
            <p class="text-xs text-slate-500">Lashes Artistry &amp; Pro Makeup Certification Programs</p>
        </div>
    </div>
</footer>
