<div>
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 font-heading">Graduate Certificates</h2>
                <p class="text-xs text-slate-500 mt-0.5">Issue verification codes and manage graduate credentials.</p>
            </div>

            <button type="button" wire:click="create"
                class="inline-flex items-center justify-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs px-4 py-2 rounded-xl transition shrink-0">
                + Issue Certificate
            </button>
        </div>

        @if (session()->has('success'))
            <div class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80">
            <input type="text" wire:model.live.debounce.300ms="search"
                placeholder="Search by graduate name, certificate #, course, or campus..."
                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-slate-900 focus:border-slate-900">
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50/70 border-b border-slate-100 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                        <tr>
                            <th class="py-3.5 px-5">Certificate #</th>
                            <th class="py-3.5 px-5">Graduate</th>
                            <th class="py-3.5 px-5">Course</th>
                            <th class="py-3.5 px-5">Campus</th>
                            <th class="py-3.5 px-5">Issue Date</th>
                            <th class="py-3.5 px-5">Status</th>
                            <th class="py-3.5 px-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($certificates as $cert)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-5 align-top">
                                    <span class="font-mono font-semibold text-slate-900 text-xs bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">
                                        {{ $cert->certificate_number }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 align-top">
                                    <div class="font-semibold text-slate-900 text-sm">{{ $cert->student_name }}</div>
                                    @if ($cert->student_email)
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $cert->student_email }}</div>
                                    @endif
                                </td>
                                <td class="py-4 px-5 align-top">
                                    <div class="font-semibold text-slate-900">{{ $cert->course_name }}</div>
                                    <div class="text-[11px] text-amber-700 mt-0.5">{{ $cert->grade }}</div>
                                </td>
                                <td class="py-4 px-5 align-top text-slate-600">
                                    {{ $cert->location }}
                                </td>
                                <td class="py-4 px-5 align-top text-slate-500 whitespace-nowrap">
                                    {{ $cert->issue_date?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="py-4 px-5 align-top whitespace-nowrap">
                                    <button type="button" wire:click="toggleValid({{ $cert->id }})" title="Toggle status"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors {{ $cert->is_valid ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $cert->is_valid ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                        <span>{{ $cert->is_valid ? 'Verified Valid' : 'Revoked' }}</span>
                                    </button>
                                </td>
                                <td class="py-4 px-5 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" wire:click="edit({{ $cert->id }})"
                                            class="bg-slate-900 hover:bg-slate-800 text-white font-medium px-3 py-1.5 rounded-lg text-[11px] transition-colors">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="confirmDelete({{ $cert->id }})"
                                            class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-medium px-3 py-1.5 rounded-lg text-[11px] transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-500">
                                    No graduate certificates found matching your search.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100">
                {{ $certificates->links() }}
            </div>
        </div>
    </div>

    {{-- Issue / Edit Certificate Form Modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" wire:click.self="$set('showForm', false)">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-2xl w-full max-h-[90vh] overflow-y-auto p-6 space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 font-heading">
                            {{ $editingId ? 'Edit Graduate Certificate' : 'Issue New Graduate Certificate' }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Record stored in the public verification registry.</p>
                    </div>
                    <button type="button" wire:click="$set('showForm', false)" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit.prevent="save" class="space-y-4 text-xs">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-semibold text-slate-700">Certificate Verification ID *</label>
                            <button type="button" wire:click="generateCode" class="text-amber-700 font-semibold hover:underline text-[11px]">
                                Re-Generate ID
                            </button>
                        </div>
                        <input type="text" wire:model="certificate_number" required placeholder="DH-2026-XXXX"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono font-semibold text-slate-900 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                        @error('certificate_number') <span class="text-rose-600 font-medium text-[11px] mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-semibold text-slate-700 block mb-1">Graduate Full Name *</label>
                            <input type="text" wire:model="student_name" required placeholder="e.g. Jane Mukamana"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-medium text-slate-900 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                            @error('student_name') <span class="text-rose-600 font-medium text-[11px] mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="font-semibold text-slate-700 block mb-1">Graduate Email (Optional)</label>
                            <input type="email" wire:model="student_email" placeholder="jane@example.com"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                            @error('student_email') <span class="text-rose-600 font-medium text-[11px] mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-semibold text-slate-700 block mb-1">Select Academy Course</label>
                            <select wire:model.live="course_id"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                                <option value="">-- Custom Course Name --</option>
                                @foreach ($courses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="font-semibold text-slate-700 block mb-1">Course Title *</label>
                            <input type="text" wire:model="course_name" required placeholder="Lashes Artistry Masterclass"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-medium text-slate-900 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                            @error('course_name') <span class="text-rose-600 font-medium text-[11px] mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-semibold text-slate-700 block mb-1">Issue Date *</label>
                            <input type="date" wire:model="issue_date" required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                            @error('issue_date') <span class="text-rose-600 font-medium text-[11px] mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="font-semibold text-slate-700 block mb-1">Grade / Award Title *</label>
                            <input type="text" wire:model="grade" required placeholder="Certified Specialist"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                            @error('grade') <span class="text-rose-600 font-medium text-[11px] mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="font-semibold text-slate-700 block mb-1">Training Hub / Campus Location *</label>
                        <input type="text" wire:model="location" required placeholder="Kigali Flagship Hub (Rwanda)"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                        @error('location') <span class="text-rose-600 font-medium text-[11px] mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <section class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                            <div>
                                <h4 class="text-xs font-semibold text-slate-800">Supporting documents <span class="font-normal text-slate-400">(optional)</span></h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">Add public video links showing the student's practice or final assessment.</p>
                            </div>
                            <button type="button" wire:click="addSupportingDocument" @disabled(count($supporting_documents) >= 10)
                                class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-slate-300 font-semibold text-[11px] transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                + Add video link
                            </button>
                        </div>

                        @error('supporting_documents') <p class="text-rose-600 font-medium text-[11px]">{{ $message }}</p> @enderror
                        @forelse ($supporting_documents as $index => $document)
                            <div wire:key="supporting-document-{{ $index }}" class="grid grid-cols-1 sm:grid-cols-[minmax(0,0.8fr)_minmax(0,1.4fr)_auto] gap-2 items-start rounded-xl bg-white border border-slate-200 p-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Label</label>
                                    <input type="text" wire:model="supporting_documents.{{ $index }}.title" maxlength="100" placeholder="Final practical exam"
                                        class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                                    @error("supporting_documents.$index.title") <span class="text-rose-600 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Video URL</label>
                                    <input type="url" wire:model="supporting_documents.{{ $index }}.url" maxlength="2048" placeholder="https://youtu.be/..."
                                        class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:bg-white focus:ring-slate-900 focus:border-slate-900">
                                    @error("supporting_documents.$index.url") <span class="text-rose-600 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <button type="button" wire:click="removeSupportingDocument({{ $index }})" aria-label="Remove supporting video link"
                                    class="sm:mt-6 justify-self-end sm:justify-self-auto px-2.5 py-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 text-[11px] font-medium transition-colors">
                                    Remove
                                </button>
                            </div>
                        @empty
                            <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-3 text-[11px] text-slate-500">No links added. The public certificate page will only show this section when links are available.</p>
                        @endforelse
                    </section>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" wire:model="is_valid" class="w-4 h-4 rounded text-slate-900 focus:ring-slate-900 border-slate-300">
                            <span class="font-medium text-slate-700">Certificate Authorized &amp; Searchable on Website</span>
                        </label>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                        <button type="button" wire:click="$set('showForm', false)"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                            Cancel
                        </button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition-colors">
                            {{ $editingId ? 'Save Changes' : 'Issue Certificate' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
            wire:keydown.escape.window="cancelDelete"
            wire:click.self="cancelDelete">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">Delete Certificate</h3>
                    <button type="button" wire:click="cancelDelete" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Are you sure you want to permanently remove this certificate record? This action cannot be undone.
                </p>

                @if ($deletingCertificate)
                    <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200 space-y-1 text-xs">
                        <div class="font-mono font-semibold text-slate-900">{{ $deletingCertificate->certificate_number }}</div>
                        <div class="font-semibold text-slate-900">{{ $deletingCertificate->student_name }}</div>
                        <div class="text-slate-500">{{ $deletingCertificate->course_name }}</div>
                    </div>
                @endif

                <div class="flex justify-end gap-2.5 pt-2">
                    <button wire:click="cancelDelete" type="button"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                        Cancel
                    </button>
                    <button wire:click="delete" type="button"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition-colors">
                        Delete Certificate
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
