<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Institution;
use App\Models\Tender;
use App\Models\TenderCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a complete tender, published and open, deadline in the future.
 *
 * @extends Factory<Tender>
 */
class TenderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'institution_id' => Institution::factory()->approved(),
            'title' => 'ترميم '.fake()->randomElement(['مدرسة', 'عيادة', 'مبنى إداري', 'مركز مجتمعي']),
            'category_id' => TenderCategory::factory(),
            'area_id' => Area::factory(),
            'governorate_id' => fn (array $attributes) => Area::find($attributes['area_id'])->governorate_id,
            'latitude' => fake()->randomFloat(7, 31.22, 31.59),
            'longitude' => fake()->randomFloat(7, 34.22, 34.56),
            'description' => fake()->text(300),
            'scope_of_work' => "إزالة ومعالجة الأجزاء المتضررة\nتنفيذ أعمال العزل والتشطيبات\nفحص الأعمال وتسليم الموقع",
            'qualification_requirements' => "سجل تجاري ساري\nخبرة لا تقل عن 5 سنوات\nتنفيذ مشاريع مشابهة",
            'estimated_budget' => fake()->numberBetween(10, 500) * 1000,
            'execution_duration_days' => fake()->numberBetween(30, 180),
            'expected_start_date' => now()->addDays(20)->toDateString(),
            'offers_deadline' => now()->addDays(7),
            'contact_name' => fake()->name(),
            'contact_title' => 'مدير المشاريع',
            'contact_email' => fake()->safeEmail(),
            'status' => 'open',
            'published_at' => now()->subDays(3),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Tender $tender) {
            if ($tender->status !== 'draft') {
                $tender->assignReferenceNumber();
            }
        });
    }

    /** Partially filled, as if saved mid-wizard. Only the title is guaranteed. */
    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => 'draft',
            'published_at' => null,
            'scope_of_work' => null,
            'qualification_requirements' => null,
            'estimated_budget' => null,
            'execution_duration_days' => null,
            'expected_start_date' => null,
            'offers_deadline' => null,
        ]);
    }

    public function open(): static
    {
        return $this->state(fn () => ['status' => 'open']);
    }

    public function paused(): static
    {
        return $this->state(fn () => ['status' => 'paused']);
    }

    /** Still open (evaluation phase) but no longer accepting offers. */
    public function pastDeadline(): static
    {
        return $this->state(fn () => [
            'status' => 'open',
            'published_at' => now()->subDays(20),
            'offers_deadline' => now()->subDay(),
        ]);
    }

    public function awarded(): static
    {
        return $this->state(fn () => [
            'status' => 'awarded',
            'published_at' => now()->subDays(30),
            'offers_deadline' => now()->subDays(10),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'completed',
            'published_at' => now()->subDays(200),
            'offers_deadline' => now()->subDays(180),
            'completed_at' => now()->subDays(5),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => 'cancelled',
            'cancellation_reason' => 'تغيّر نطاق المشروع',
            'cancelled_at' => now()->subDay(),
        ]);
    }
}
