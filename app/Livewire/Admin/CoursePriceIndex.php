<?php

namespace App\Livewire\Admin;

use App\Models\Course;
use Illuminate\Support\Str;
use Livewire\Component;

class CoursePriceIndex extends Component
{
    public bool $embedded = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $priceRwf = '';
    public string $priceKes = '';
    public string $priceTzs = '';
    public string $duration = '4 Weeks';
    public string $description = '';
    public bool $isActive = true;
    public bool $showModal = false;
    public ?int $deleteModalCourseId = null;
    public string $deleteModalCourseName = '';

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->priceRwf = '';
        $this->priceKes = '';
        $this->priceTzs = '';
        $this->duration = '4 Weeks';
        $this->description = '';
        $this->isActive = true;
        $this->showModal = true;
    }

    public function edit(int $courseId): void
    {
        $this->resetValidation();
        $course = Course::findOrFail($courseId);
        $this->editingId = $course->id;
        $this->name = $course->name;
        $this->priceRwf = (string) $course->price_rwf;
        $this->priceKes = (string) $course->price_kes;
        $this->priceTzs = (string) $course->price_tzs;
        $this->duration = (string) ($course->duration ?? '4 Weeks');
        $this->description = (string) ($course->description ?? '');
        $this->isActive = (bool) $course->is_active;
        $this->showModal = true;
    }

    public function toggleActive(int $courseId): void
    {
        $course = Course::findOrFail($courseId);
        $course->update(['is_active' => !$course->is_active]);

        $stateLabel = $course->is_active ? 'shown on' : 'hidden from';
        session()->flash('course_success', "{$course->name} is now {$stateLabel} the booking page.");
    }

    public function closeModal(): void
    {
        $this->reset(['editingId', 'name', 'priceRwf', 'priceKes', 'priceTzs', 'duration', 'description', 'isActive', 'showModal']);
        $this->duration = '4 Weeks';
        $this->isActive = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'editingId' => 'nullable|exists:courses,id',
            'name' => 'required|string|max:120',
            'priceRwf' => 'required|integer|min:1|max:999999999',
            'priceKes' => 'required|integer|min:1|max:999999999',
            'priceTzs' => 'required|integer|min:1|max:999999999',
            'duration' => 'required|string|max:60',
            'description' => 'nullable|string|max:500',
            'isActive' => 'boolean',
        ]);

        $attributes = [
            'name' => trim($validated['name']),
            'price_rwf' => (int) $validated['priceRwf'],
            'price_kes' => (int) $validated['priceKes'],
            'price_tzs' => (int) $validated['priceTzs'],
            'duration' => trim($validated['duration']),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'is_active' => (bool) $validated['isActive'],
        ];

        if ($validated['editingId']) {
            $course = Course::findOrFail($validated['editingId']);
            $course->update($attributes);
        } else {
            $attributes['slug'] = $this->uniqueSlug($attributes['name']);
            $course = Course::create($attributes);
        }

        session()->flash('course_success', "{$course->name} saved (" . number_format($course->price_rwf) . ' RWF / ' . number_format($course->price_kes) . ' KES / ' . number_format($course->price_tzs) . ' TZS).');
        $this->closeModal();
    }

    public function openDeleteModal(int $courseId): void
    {
        $course = Course::findOrFail($courseId);
        $this->deleteModalCourseId = $course->id;
        $this->deleteModalCourseName = $course->name;
    }

    public function closeDeleteModal(): void
    {
        $this->deleteModalCourseId = null;
        $this->deleteModalCourseName = '';
    }

    public function confirmDelete(): void
    {
        if (!$this->deleteModalCourseId) {
            return;
        }

        $course = Course::findOrFail($this->deleteModalCourseId);
        $courseName = $course->name;
        $course->delete();

        $this->closeDeleteModal();
        session()->flash('course_success', "{$courseName} has been deleted.");
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'course';
        $slug = $base;
        $suffix = 2;

        while (Course::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public function render()
    {
        $view = view('livewire.admin.course-price-index', [
            'courses' => Course::orderBy('id')->get(),
        ]);

        if ($this->embedded) {
            return $view;
        }

        return $view->layout('layouts.admin', ['header' => 'Courses & Booking Prices']);
    }
}
