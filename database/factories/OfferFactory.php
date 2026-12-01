<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a new (unopened) offer from a contractor on an open tender.
 *
 * @extends Factory<Offer>
 */
class OfferFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tender_id' => Tender::factory(),
            'provider_id' => User::factory()->state(['role' => 'contractor']),
            // Whole shekels so withItems() can split it exactly.
            'total_price' => fake()->numberBetween(5, 300) * 1000,
            'execution_duration_days' => fake()->numberBetween(30, 150),
            'validity_days' => 90,
            'warranty_months' => fake()->randomElement([12, 18, 24]),
            'team_size' => fake()->numberBetween(4, 25),
            'start_within_days' => 7,
            'cover_message' => fake()->text(300),
            'strengths' => ['مدة تنفيذ أقصر من المطلوب', 'فريق عمل ذو خبرة موثّقة', 'خطة سلامة متكاملة'],
            'status' => 'new',
            'submitted_at' => now()->subDays(2),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Offer $offer) => $offer->assignReferenceNumber());
    }

    public function fromCraftsman(): static
    {
        return $this->state(fn () => [
            'provider_id' => User::factory()->state(['role' => 'craftsman']),
        ]);
    }

    public function reviewed(): static
    {
        return $this->state(fn () => [
            'status' => 'reviewed',
            'reviewed_at' => now()->subDay(),
        ]);
    }

    public function shortlisted(): static
    {
        return $this->state(fn () => [
            'status' => 'shortlisted',
            'reviewed_at' => now()->subDay(),
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => [
            'status' => 'accepted',
            'reviewed_at' => now()->subDays(2),
            'decided_at' => now()->subDay(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => 'rejected',
            'reviewed_at' => now()->subDays(2),
            'decided_at' => now()->subDay(),
            'rejection_reason' => 'السعر أعلى من الميزانية التقديرية',
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn () => ['status' => 'withdrawn']);
    }

    /**
     * Adds 3 technical items and 4 price items whose amounts add up exactly to total_price.
     */
    public function withItems(): static
    {
        return $this->afterCreating(function (Offer $offer) {
            foreach (['خطة التنفيذ وإدارة الموقع', 'إدارة الجودة والسلامة', 'الفريق والمعدات'] as $i => $title) {
                $offer->technicalItems()->create([
                    'title' => $title,
                    'description' => fake()->text(200),
                    'sort_order' => $i + 1,
                ]);
            }

            $descriptions = ['الأعمال التحضيرية وتجهيز الموقع', 'الأعمال الإنشائية والمدنية', 'الأعمال الكهربائية والميكانيكية', 'أعمال التشطيبات'];
            $total = (int) $offer->total_price;
            $remaining = $total;

            foreach ($descriptions as $i => $description) {
                $isLast = $i === count($descriptions) - 1;
                $amount = $isLast ? $remaining : intdiv($total, 4);
                $remaining -= $amount;

                $offer->priceItems()->create([
                    'description' => $description,
                    'amount' => $amount,
                    'sort_order' => $i + 1,
                ]);
            }
        });
    }
}
