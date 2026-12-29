<?php

namespace Tests\Feature;

use App\Livewire\Admin\CoursePriceIndex;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCourseBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_and_courses_page_display_booking_courses_and_prices(): void
    {
        $admin = $this->createAdmin();

        Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'description' => 'Extensions training',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Total Applications')
            ->assertSee('Applications by Campus')
            ->assertSee('Payment Status');

        $this->actingAs($admin)
            ->get(route('admin.course-prices'))
            ->assertOk()
            ->assertSee('Lashes Artistry Masterclass')
            ->assertSee('350,000 RWF')
            ->assertSee('Shown on /apply');
    }

    public function test_admin_can_create_edit_and_toggle_booking_course_names_and_prices(): void
    {
        $admin = $this->createAdmin();

        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'description' => 'Original description',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        // Edit existing course name and RWF price via embedded dashboard widget
        Livewire::actingAs($admin)
            ->test(CoursePriceIndex::class, ['embedded' => true])
            ->call('edit', $course->id)
            ->set('name', 'Luxury Lash Extensions Pro')
            ->set('priceRwf', '420000')
            ->set('priceKes', '42000')
            ->set('priceTzs', '650000')
            ->set('duration', '5 Weeks')
            ->set('description', 'Updated booking summary')
            ->call('save')
            ->assertHasNoErrors();

        $course->refresh();
        $this->assertSame('Luxury Lash Extensions Pro', $course->name);
        $this->assertSame(420000, $course->price_rwf);
        $this->assertSame(42000, $course->price_kes);
        $this->assertSame(650000, $course->price_tzs);
        $this->assertSame('5 Weeks', $course->duration);

        // Create a brand new course
        Livewire::actingAs($admin)
            ->test(CoursePriceIndex::class)
            ->call('create')
            ->set('name', 'Bridal Nail Artistry')
            ->set('priceRwf', '280000')
            ->set('priceKes', '28000')
            ->set('priceTzs', '500000')
            ->set('duration', '3 Weeks')
            ->set('description', 'Gel polish, acrylics, and nail design.')
            ->set('isActive', true)
            ->call('save')
            ->assertHasNoErrors();

        // Both updated and newly added courses show on /apply while booking
        $this->get(route('apply'))
            ->assertOk()
            ->assertSee('Luxury Lash Extensions Pro')
            ->assertSee('420,000 RWF')
            ->assertSee('Bridal Nail Artistry')
            ->assertSee('280,000 RWF');

        // Hiding a course removes it from /apply while preserving its record
        Livewire::actingAs($admin)
            ->test(CoursePriceIndex::class, ['embedded' => true])
            ->call('toggleActive', $course->id);

        $this->assertFalse($course->fresh()->is_active);

        $this->get(route('apply'))
            ->assertOk()
            ->assertDontSee('Luxury Lash Extensions Pro')
            ->assertSee('Bridal Nail Artistry');

        // Deleting a course via confirmation modal
        Livewire::actingAs($admin)
            ->test(CoursePriceIndex::class)
            ->call('openDeleteModal', $course->id)
            ->assertSee('Delete Course')
            ->assertSee('Luxury Lash Extensions Pro')
            ->call('confirmDelete')
            ->assertSee('Luxury Lash Extensions Pro has been deleted.');

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_non_admin_cannot_access_course_prices_route(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('admin.course-prices'))
            ->assertForbidden();
    }

    private function createAdmin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
