<?php

namespace Database\Seeders;

use App\Models\TenderCategory;
use Illuminate\Database\Seeder;

/**
 * Reference data — must also run in production. Slugs match the frontend's
 * translation keys (createTender.categories.<slug>), so do not rename them.
 */
class TenderCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'construction' => 'مقاولات وبناء',
            'maintenance' => 'صيانة',
            'electrical' => 'أعمال كهربائية',
            'plumbing' => 'أعمال سباكة',
            'supply' => 'توريد مواد',
            'furnishing' => 'تأثيث',
            'other' => 'أخرى',
        ];

        foreach ($categories as $slug => $name) {
            TenderCategory::updateOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }
    }
}
