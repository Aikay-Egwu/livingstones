<?php

namespace Database\Seeders;

use App\Models\Child;
use App\Models\Event;
use App\Models\EventImage;
use App\Models\GrowthArea;
use App\Models\GrowthRecord;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the platform with the admin account, sample content, and demo members.
     */
    public function run(): void
    {
        // Administrative and staff accounts for the admin console.
        $admin = User::factory()->admin()->create([
            'name' => 'Living Stones Admin',
            'email' => 'admin@livingstoneministry.co.uk',
            'phone' => '07925563838',
            'whatsapp' => '07925563838',
            'location' => 'Sunderland',
        ]);

        User::factory()->staff()->create([
            'name' => 'Grace Mentor',
            'email' => 'staff@livingstoneministry.co.uk',
        ]);

        // A demo parent account with two registered children.
        $parent = User::factory()->create([
            'name' => 'Demo Parent',
            'email' => 'parent@example.com',
        ]);

        Child::factory()->for($parent)->create([
            'first_name' => 'Ethan',
            'last_name' => 'Demo',
            'age_group' => '9-12',
        ]);

        Child::factory()->for($parent)->create([
            'first_name' => 'Amara',
            'last_name' => 'Demo',
            'age_group' => '5-8',
        ]);

        // Growth areas forming the accountability framework.
        $areaNames = ['Scripture', 'Prayer', 'Worship', 'Service', 'Character'];
        foreach ($areaNames as $index => $name) {
            GrowthArea::create([
                'name' => $name,
                'slug' => strtolower($name),
                'description' => "How {$name} is developing in the member's walk with Christ.",
                'sort_order' => $index,
            ]);
        }

        // Sample growth records for the demo parent.
        $areas = GrowthArea::all();
        foreach ($areas as $area) {
            GrowthRecord::factory()->create([
                'user_id' => $parent->id,
                'growth_area_id' => $area->id,
                'recorded_by_id' => $admin->id,
            ]);
        }

        // Recent weekly teachings.
        Teaching::factory()->count(8)->create();
        Teaching::factory()->create([
            'title' => 'David and the Five Smooth Stones',
            'slug' => 'david-and-the-five-smooth-stones',
            'category' => 'Bible Stories',
            'scripture' => '1 Samuel 17',
            'is_featured' => true,
        ]);

        // Past events with gallery images.
        Event::factory()->count(5)->create()->each(function (Event $event) {
            EventImage::factory()->count(3)->for($event)->create();
        });
    }
}
