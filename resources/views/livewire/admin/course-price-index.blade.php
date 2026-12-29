<div>
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 font-heading">Courses &amp; Tuition Prices</h2>
                <p class="text-xs text-slate-500 mt-0.5">Manage course names, descriptions, and RWF, KES, and TZS prices shown on the booking form.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('apply') }}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                    <span>View Booking Page ↗</span>
                </a>
                <button type="button" wire:click="create"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                    <span>+ Add Course</span>
                </button>
            </div>
        </div>

        @if (session()->has('course_success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-semibold">
                {{ session('course_success') }}
            </div>
        @endif

        @if ($courses->where('is_active', true)->isEmpty())
            <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 text-xs font-medium">
                No active courses are currently visible on the booking form. Activate or add at least one course so students can book.
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50/70 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Course</th>
                            <th class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Booking Prices</th>
                            <th class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                            <th class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($courses as $course)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 max-w-md align-top">
                                    <div class="font-semibold text-sm text-slate-900">{{ $course->name }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $course->duration }}</div>
                                    @if ($course->description)
                                        <p class="text-[11px] text-slate-500 mt-1 line-clamp-2">{{ $course->description }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap align-top">
                                    <div class="text-sm font-semibold text-slate-900">{{ number_format($course->price_rwf) }} RWF</div>
                                    <div class="text-[11px] text-slate-600 mt-0.5">{{ number_format($course->price_kes) }} KES</div>
                                    <div class="text-[11px] text-slate-600 mt-0.5">{{ number_format($course->price_tzs) }} TZS</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap align-top">
                                    <button type="button" wire:click="toggleActive({{ $course->id }})"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition {{ $course->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $course->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $course->is_active ? 'Shown on /apply' : 'Hidden' }}</span>
                                    </button>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right align-top">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" wire:click="edit({{ $course->id }})"
                                            class="rounded-lg bg-slate-900 text-white px-3 py-1.5 text-[11px] font-medium hover:bg-slate-800 transition">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="openDeleteModal({{ $course->id }})"
                                            class="rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-1.5 text-[11px] font-medium transition">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-xs text-slate-500">
                                    No courses have been added yet. Click <strong>+ Add Course</strong> to create one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Create / Edit Course Modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4" wire:click.self="closeModal">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 font-heading">
                            {{ $editingId ? 'Edit Course & Prices' : 'Add Course' }}
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Changes appear immediately on the booking page (`/apply`).
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="mt-4 space-y-4">
                    <div>
                        <label for="course-name" class="block text-xs font-semibold text-slate-700 mb-1">Course Name *</label>
                        <input id="course-name" type="text" wire:model="name" placeholder="e.g. Lashes Artistry Masterclass"
                            class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900" required>
                        @error('name') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="course-price-rwf" class="block text-xs font-semibold text-slate-700 mb-1">Rwanda Price (RWF) *</label>
                            <input id="course-price-rwf" type="number" min="1" step="1" wire:model="priceRwf" placeholder="350000"
                                class="w-full rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900 focus:ring-slate-900" required>
                            @error('priceRwf') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="course-price-kes" class="block text-xs font-semibold text-slate-700 mb-1">Kenya Price (KES) *</label>
                            <input id="course-price-kes" type="number" min="1" step="1" wire:model="priceKes" placeholder="30000"
                                class="w-full rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900 focus:ring-slate-900" required>
                            @error('priceKes') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="course-price-tzs" class="block text-xs font-semibold text-slate-700 mb-1">Tanzania Price (TZS) *</label>
                            <input id="course-price-tzs" type="number" min="1" step="1" wire:model="priceTzs" placeholder="650000"
                                class="w-full rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900 focus:ring-slate-900" required>
                            @error('priceTzs') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="course-duration" class="block text-xs font-semibold text-slate-700 mb-1">Duration *</label>
                            <input id="course-duration" type="text" wire:model="duration" placeholder="e.g. 4 Weeks"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900" required>
                            @error('duration') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="course-description" class="block text-xs font-semibold text-slate-700 mb-1">Description</label>
                        <textarea id="course-description" rows="3" wire:model="description" placeholder="Short summary displayed on the course card at /apply..."
                            class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900"></textarea>
                        @error('description') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <label class="flex items-center gap-2 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                        <span class="text-xs font-medium text-slate-700">Show this course on the booking form (`/apply`)</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="closeModal" class="rounded-xl bg-slate-100 hover:bg-slate-200 px-4 py-2 text-xs font-semibold text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-slate-900 hover:bg-slate-800 px-4 py-2 text-xs font-semibold text-white">
                            {{ $editingId ? 'Save Changes' : 'Create Course' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete Course Confirmation Modal --}}
    @if ($deleteModalCourseId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4" wire:click.self="closeDeleteModal">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 space-y-4 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">Delete Course</h3>
                    <button type="button" wire:click="closeDeleteModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Are you sure you want to delete <strong class="text-slate-900">{{ $deleteModalCourseName }}</strong>? Existing student applications will be preserved, and this action cannot be undone.
                </p>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="closeDeleteModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmDelete" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs">
                        Delete Course
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
