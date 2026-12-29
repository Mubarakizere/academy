<div class="{{ $embedded ? 'space-y-4' : 'p-6 space-y-6' }}">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            @if ($embedded)
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Booking Catalog</span>
                <h2 class="text-lg font-black text-slate-900 font-heading">Courses & Tuition Prices</h2>
                <p class="text-xs text-slate-500 mt-0.5">Edit the course names, descriptions, and RWF prices displayed to students while booking.</p>
            @else
                <h1 class="text-2xl font-extrabold text-slate-900 font-heading">Courses & Booking Prices</h1>
                <p class="text-sm text-slate-500 mt-1">Manage the course names, descriptions, and RWF tuition shown on the booking form. Promo discounts are applied at checkout.</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('apply') }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                <span>View Booking Page ↗</span>
            </a>
            <button type="button" wire:click="create"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-extrabold uppercase tracking-wider shadow-xs transition">
                <span>+ Add Course</span>
            </button>
        </div>
    </div>

    @if (session()->has('course_success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold">
            ✓ {{ session('course_success') }}
        </div>
    @endif

    @if ($courses->where('is_active', true)->isEmpty())
        <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 text-xs font-semibold">
            No active courses are currently visible on the booking form. Activate or add at least one course so students can book.
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Course Shown on Booking</th>
                        <th class="px-5 py-3.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Booking Price</th>
                        <th class="px-5 py-3.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Booking Status</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($courses as $course)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 max-w-md">
                                <div class="font-bold text-sm text-slate-900">{{ $course->name }}</div>
                                <div class="text-xs text-slate-500 font-semibold mt-0.5">{{ $course->duration }}</div>
                                @if ($course->description)
                                    <p class="text-[11px] text-slate-500 mt-1 line-clamp-2">{{ $course->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-sm font-black text-amber-700">
                                <div>{{ number_format($course->price_rwf) }} RWF</div>
                                <div class="text-xs font-bold text-slate-600 mt-0.5">{{ number_format($course->price_kes) }} KES</div>
                                <div class="text-xs font-bold text-slate-600 mt-0.5">{{ number_format($course->price_tzs) }} TZS</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <button type="button" wire:click="toggleActive({{ $course->id }})"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold border transition {{ $course->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $course->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    <span>{{ $course->is_active ? 'Shown on /apply' : 'Hidden' }}</span>
                                </button>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <button type="button" wire:click="edit({{ $course->id }})"
                                    class="rounded-xl bg-slate-900 text-white px-4 py-2 text-xs font-bold hover:bg-slate-700 transition">
                                    Edit Course & Price
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">
                                No courses have been added yet. Click <strong>+ Add Course</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4" wire:click.self="closeModal">
            <div class="w-full max-w-lg rounded-3xl bg-white p-6 sm:p-7 shadow-2xl border border-slate-200">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900 font-heading">
                            {{ $editingId ? 'Edit Booking Course & Price' : 'Add Booking Course' }}
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Changes appear immediately on the public booking page (`/apply`) for new applications.
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="mt-5 space-y-4">
                    <div>
                        <label for="course-name" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Course Name *</label>
                        <input id="course-name" type="text" wire:model="name" placeholder="e.g. Lashes Artistry Masterclass"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-amber-400 focus:ring-amber-400" required>
                        @error('name') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="course-price-rwf" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Rwanda Price (RWF) *</label>
                            <input id="course-price-rwf" type="number" min="1" step="1" wire:model="priceRwf" placeholder="350000"
                                class="w-full rounded-xl border-slate-300 text-sm font-bold focus:border-amber-400 focus:ring-amber-400" required>
                            @error('priceRwf') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="course-price-kes" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Kenya Price (KES) *</label>
                            <input id="course-price-kes" type="number" min="1" step="1" wire:model="priceKes" placeholder="30000"
                                class="w-full rounded-xl border-slate-300 text-sm font-bold focus:border-amber-400 focus:ring-amber-400" required>
                            @error('priceKes') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="course-price-tzs" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Tanzania Price (TZS) *</label>
                            <input id="course-price-tzs" type="number" min="1" step="1" wire:model="priceTzs" placeholder="650000"
                                class="w-full rounded-xl border-slate-300 text-sm font-bold focus:border-amber-400 focus:ring-amber-400" required>
                            @error('priceTzs') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="course-duration" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Duration *</label>
                            <input id="course-duration" type="text" wire:model="duration" placeholder="e.g. 4 Weeks"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-amber-400 focus:ring-amber-400" required>
                            @error('duration') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="course-description" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Description Shown While Booking</label>
                        <textarea id="course-description" rows="3" wire:model="description" placeholder="Short summary displayed on the course card at /apply..."
                            class="w-full rounded-xl border-slate-300 text-xs focus:border-amber-400 focus:ring-amber-400"></textarea>
                        @error('description') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <label class="flex items-center gap-2.5 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-amber-500 focus:ring-amber-400">
                        <span class="text-xs font-bold text-slate-700">Show this course on the booking form (`/apply`)</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="closeModal" class="rounded-xl bg-slate-100 hover:bg-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 uppercase">Cancel</button>
                        <button type="submit" class="rounded-xl bg-amber-400 hover:bg-amber-300 px-5 py-2.5 text-xs font-extrabold text-slate-950 uppercase shadow-sm">
                            {{ $editingId ? 'Save Changes' : 'Create Course' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
