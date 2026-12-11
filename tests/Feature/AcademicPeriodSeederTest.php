<?php

namespace Tests\Feature;

use App\Models\Semester;
use Database\Seeders\AcademicPeriodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicPeriodSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_one_current_academic_year_and_semester(): void
    {
        $this->seed(AcademicPeriodSeeder::class);
        $this->seed(AcademicPeriodSeeder::class);

        $this->assertDatabaseHas('academic_years', ['name' => '2026-2027', 'is_current' => true]);
        $this->assertDatabaseHas('semesters', ['name' => 'First Semester', 'is_current' => true]);
        $this->assertDatabaseCount('academic_years', 1);
        $this->assertDatabaseHas('semesters', ['name' => 'Second Semester', 'is_current' => false]);
        $this->assertDatabaseHas('semesters', ['name' => 'Midyear', 'is_current' => false]);
        $this->assertDatabaseCount('semesters', 3);
    }

    public function test_reseeding_preserves_the_selected_semester(): void
    {
        Semester::create(['name' => 'Second Semester', 'is_current' => true]);
        $this->seed(AcademicPeriodSeeder::class);

        $this->assertSame(1, Semester::where('is_current', true)->count());
        $this->assertDatabaseHas('semesters', ['name' => 'Second Semester', 'is_current' => true]);
    }
}
