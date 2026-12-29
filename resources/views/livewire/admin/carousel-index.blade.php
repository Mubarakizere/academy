<div>
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 font-heading">Hero Carousel Slides</h2>
                <p class="text-xs text-slate-500 mt-0.5">Add, edit, reorder, or remove slides shown on the home page hero.</p>
            </div>
            <button type="button" wire:click="create"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs rounded-xl transition shrink-0">
                + Add Slide
            </button>
        </div>

        @if (session()->has('success'))
            <div class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4 text-center">Order</th>
                            <th class="py-3.5 px-4">Preview</th>
                            <th class="py-3.5 px-4">Badge &amp; Title</th>
                            <th class="py-3.5 px-4">Button</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($carousels as $slide)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 text-center font-mono font-semibold text-slate-700 align-top">
                                    #{{ $slide->order }}
                                </td>
                                <td class="py-3.5 px-4 align-top">
                                    <div class="w-24 h-14 rounded-lg overflow-hidden border border-slate-200 bg-slate-900">
                                        <img src="{{ asset($slide->image) }}" alt="{{ $slide->title }}" class="w-full h-full object-cover">
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 align-top">
                                    @if ($slide->badge)
                                        <span class="inline-block bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-semibold px-2 py-0.5 rounded-full mb-1">
                                            {{ $slide->badge }}
                                        </span>
                                    @endif
                                    <p class="font-semibold text-slate-900 text-sm leading-snug">{{ $slide->title }}</p>
                                    <p class="text-[11px] text-slate-500 truncate max-w-xs mt-0.5">{{ $slide->subtitle }}</p>
                                </td>
                                <td class="py-3.5 px-4 align-top">
                                    <span class="inline-flex items-center bg-slate-100 text-slate-700 text-[11px] font-medium px-2.5 py-1 rounded-lg">
                                        {{ $slide->button_text }} ({{ $slide->button_link }})
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center align-top">
                                    <button type="button" wire:click="toggleActive({{ $slide->id }})"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors {{ $slide->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                        {{ $slide->is_active ? 'Active' : 'Disabled' }}
                                    </button>
                                </td>
                                <td class="py-3.5 px-4 text-right align-top whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" wire:click="edit({{ $slide->id }})"
                                            class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-medium rounded-lg transition-colors">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="confirmDelete({{ $slide->id }})"
                                            class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-medium rounded-lg transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-slate-500">
                                    No carousel slides found. Click <strong>+ Add Slide</strong> to create one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $carousels->links() }}
            </div>
        </div>
    </div>

    {{-- Add/Edit Form Modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('showForm', false)">
            <div class="bg-white rounded-2xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-6 shadow-xl border border-slate-200 space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">
                        {{ $editingId ? 'Edit Carousel Slide' : 'Add Carousel Slide' }}
                    </h3>
                    <button type="button" wire:click="$set('showForm', false)" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit.prevent="save" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Slide Title *</label>
                        <input type="text" wire:model="title" class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900">
                        @error('title') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Badge Tagline (Optional)</label>
                        <input type="text" wire:model="badge" placeholder="e.g. Intake 2026 • Kigali & Nairobi" class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Subtitle / Description</label>
                        <textarea wire:model="subtitle" rows="2" class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900"></textarea>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Image Asset Path *</label>
                        <input type="text" wire:model="image" placeholder="images/slides/lashes_slide.png" class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900">
                        @error('image') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Button Text</label>
                            <input type="text" wire:model="button_text" class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Button Link</label>
                            <input type="text" wire:model="button_link" class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center pt-1">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Display Order</label>
                            <input type="number" wire:model="order" class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900">
                        </div>
                        <div class="flex items-center gap-2 sm:pt-5">
                            <input type="checkbox" wire:model="is_active" id="is_active" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                            <label for="is_active" class="font-medium text-slate-700 cursor-pointer">Active on Home Page</label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl">
                            Save Slide
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete Modal --}}
    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('showDeleteModal', false)">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">Delete Carousel Slide</h3>
                    <button type="button" wire:click="$set('showDeleteModal', false)" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Are you sure you want to permanently remove this slide from the home page hero section?
                </p>
                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="$set('showDeleteModal', false)" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">Cancel</button>
                    <button type="button" wire:click="delete" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl">Delete Slide</button>
                </div>
            </div>
        </div>
    @endif
</div>
