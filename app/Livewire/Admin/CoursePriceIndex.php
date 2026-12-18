<?php

namespace App\Livewire\Admin;

use App\Models\Course;
use Livewire\Component;

class CoursePriceIndex extends Component
{
    public ?int $editingId = null;
    public string $priceRwf = '';
    public bool $showModal = false;

    public function edit(int $courseId): void
    {
        $course = Course::findOrFail($courseId);
        $this->editingId = $course->id;
        $this->priceRwf = (string) $course->price_rwf;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->reset(['editingId', 'priceRwf', 'showModal']);
    }

    public function save(): void
    {
        $validated = $this->validate([
            'editingId' => 'required|exists:courses,id',
            'priceRwf' => 'required|integer|min:1|max:999999999',
        ]);

        $course = Course::findOrFail($validated['editingId']);
        $course->update(['price_rwf' => (int) $validated['priceRwf']]);

        session()->flash('success', "{$course->name} price updated to " . number_format($course->price_rwf) . ' RWF.');
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.admin.course-price-index', [
            'courses' => Course::orderBy('name')->get(),
        ])->layout('layouts.admin', ['header' => 'Course Prices']);
    }
}
