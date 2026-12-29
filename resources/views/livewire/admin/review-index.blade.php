<div>
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 font-heading">Alumni Reviews</h2>
                <p class="text-xs text-slate-500 mt-0.5">Manage alumni testimonials and student stories displayed on the homepage.</p>
            </div>
            <button type="button" wire:click="create"
                class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold px-4 py-2 rounded-xl text-xs transition shrink-0">
                + Add Review
            </button>
        </div>

        @if (session()->has('success'))
            <div class="px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50/70 border-b border-slate-100 text-slate-500 font-semibold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="p-4">Student</th>
                            <th class="p-4">Role &amp; Location</th>
                            <th class="p-4">Course</th>
                            <th class="p-4">Comment</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($reviews as $rev)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="p-4 align-top">
                                    <div class="flex items-center gap-3">
                                        <span class="w-8 h-8 rounded-lg bg-slate-900 text-amber-400 font-semibold text-xs flex items-center justify-center shrink-0">
                                            {{ $rev->avatar_initials ?: 'DH' }}
                                        </span>
                                        <span class="font-semibold text-slate-900 text-sm">{{ $rev->student_name }}</span>
                                    </div>
                                </td>
                                <td class="p-4 align-top">
                                    <p class="font-semibold text-slate-900">{{ $rev->role_title }}</p>
                                    <span class="text-slate-500 text-[11px]">{{ $rev->location }}</span>
                                </td>
                                <td class="p-4 align-top">
                                    <span class="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg text-[11px] font-medium">
                                        {{ $rev->course_name }}
                                    </span>
                                </td>
                                <td class="p-4 align-top max-w-xs truncate text-slate-600">
                                    "{{ $rev->comment }}"
                                </td>
                                <td class="p-4 align-top">
                                    <button type="button" wire:click="toggleActive({{ $rev->id }})"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors {{ $rev->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                        {{ $rev->is_active ? 'Active' : 'Disabled' }}
                                    </button>
                                </td>
                                <td class="p-4 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" wire:click="edit({{ $rev->id }})"
                                            class="bg-slate-900 hover:bg-slate-800 text-white font-medium px-3 py-1.5 rounded-lg text-[11px] transition-colors">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="confirmDelete({{ $rev->id }})"
                                            class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-medium px-3 py-1.5 rounded-lg text-[11px] transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-500">
                                    No reviews found. Click <strong>+ Add Review</strong> to create one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">
                {{ $reviews->links() }}
            </div>
        </div>
    </div>

    {{-- Form Modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('showForm', false)">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-5 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">
                        {{ $editingId ? 'Edit Alumni Review' : 'Create Alumni Review' }}
                    </h3>
                    <button type="button" wire:click="$set('showForm', false)" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <div class="space-y-3.5 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Student Name *</label>
                        <input type="text" wire:model="student_name" class="w-full rounded-xl border-slate-300 p-2.5 focus:ring-slate-900 focus:border-slate-900">
                        @error('student_name') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Role Title *</label>
                            <input type="text" wire:model="role_title" class="w-full rounded-xl border-slate-300 p-2.5 focus:ring-slate-900 focus:border-slate-900">
                            @error('role_title') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Location *</label>
                            <select wire:model="location" class="w-full rounded-xl border-slate-300 p-2.5 focus:ring-slate-900 focus:border-slate-900">
                                <option value="Kigali">Kigali</option>
                                <option value="Rubavu">Rubavu</option>
                                <option value="Nairobi">Nairobi</option>
                                <option value="Mombasa">Mombasa</option>
                                <option value="Dar es Salaam">Dar es Salaam</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Course Name *</label>
                            <select wire:model="course_name" class="w-full rounded-xl border-slate-300 p-2.5 focus:ring-slate-900 focus:border-slate-900">
                                <option value="Lashes Artistry">Lashes Artistry</option>
                                <option value="Pro Makeup">Pro Makeup</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Rating (1-5)</label>
                            <input type="number" min="1" max="5" wire:model="rating" class="w-full rounded-xl border-slate-300 p-2.5 focus:ring-slate-900 focus:border-slate-900">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Review Quote / Comment *</label>
                        <textarea wire:model="comment" rows="3" class="w-full rounded-xl border-slate-300 p-2.5 focus:ring-slate-900 focus:border-slate-900"></textarea>
                        @error('comment') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <label class="flex items-center gap-2 font-medium text-slate-700 cursor-pointer">
                            <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                            <span>Active (Visible on Homepage)</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200">Cancel</button>
                    <button type="button" wire:click="save" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800">Save Review</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Delete Modal --}}
    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('showDeleteModal', false)">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">Delete Review</h3>
                    <button type="button" wire:click="$set('showDeleteModal', false)" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">Are you sure you want to delete this alumni review? This action cannot be undone.</p>
                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="$set('showDeleteModal', false)" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700">Cancel</button>
                    <button type="button" wire:click="delete" class="px-4 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700">Delete Review</button>
                </div>
            </div>
        </div>
    @endif
</div>
