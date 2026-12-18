<div class="p-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 font-heading">Course Prices</h1>
            <p class="text-sm text-slate-500 mt-1">Set the RWF tuition charged at every campus. Promo discounts are applied at checkout.</p>
        </div>
        <span class="inline-flex px-3 py-1.5 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold">Currency: RWF</span>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-extrabold uppercase tracking-wider text-slate-500">Course</th>
                        <th class="px-6 py-4 text-left text-xs font-extrabold uppercase tracking-wider text-slate-500">Tuition</th>
                        <th class="px-6 py-4 text-right text-xs font-extrabold uppercase tracking-wider text-slate-500">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($courses as $course)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900">{{ $course->name }}</div>
                                <div class="text-xs text-slate-500">{{ $course->duration }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm font-extrabold text-amber-700">{{ number_format($course->price_rwf) }} RWF</td>
                            <td class="px-6 py-4 text-right">
                                <button wire:click="edit({{ $course->id }})" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-xs font-bold hover:bg-slate-700">
                                    Change Price
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-10 text-center text-sm text-slate-500">No courses have been added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" wire:click.self="closeModal">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-extrabold text-slate-900">Update course tuition</h2>
                <p class="text-sm text-slate-500 mt-1">New applications will use this RWF amount.</p>
                <form wire:submit="save" class="mt-5 space-y-4">
                    <div>
                        <label for="course-price-rwf" class="block text-xs font-bold text-slate-700 mb-1">Price (RWF)</label>
                        <input id="course-price-rwf" type="number" min="1" step="1" wire:model="priceRwf" class="w-full rounded-xl border-slate-300 focus:border-amber-400 focus:ring-amber-400" required>
                        @error('priceRwf') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeModal" class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-lg bg-amber-400 px-4 py-2 text-sm font-extrabold text-slate-950">Save price</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
