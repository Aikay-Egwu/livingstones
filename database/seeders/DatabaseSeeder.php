<?php

namespace Database\Seeders;

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\Event;
use App\Models\EventImage;
use App\Models\GrowthArea;
use App\Models\GrowthRecord;
use App\Models\Habit;
use App\Models\Subscription;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the platform with the admin account, sample content, and demo members.
     */
    public function run(): void
    {
        // Administrative and staff accounts for the admin console.
        $admin = User::factory()->admin()->create([
            'name' => 'Ikenna Egwu',
            'email' => 'justaikay@gmail.com',
            'phone' => '07925563838',
            'whatsapp' => '07925563838',
            'location' => 'Sunderland',
        ]);
        $admin = User::factory()->admin()->create([
            'name' => 'Temidayo Fayemi',
            'email' => 'eunydee18@gmail.com',
            'phone' => '+447752597317',
            'whatsapp' => '+447752597317',
            'location' => 'Sunderland',
        ]);

        /*  User::factory()->staff()->create([
                'name' => 'Grace Mentor',
                'email' => 'staff@livingstoneministry.co.uk',
            ]);

            // A demo parent account with two registered children.
            $parent = User::factory()->create([
                'name' => 'Demo Parent',
                'email' => 'parent@example.com',
            ]); */

        // Age-based classes; teachings and daily habits are delivered per class.
        $this->call(ClassRoomSeeder::class);
        $classes = ClassRoom::query()->whereIn('name', ['Juniors (5-8)', 'Seniors (9-12)', 'Teens (13+)'])->get();

        /*  Child::factory()->for($parent)->create([
             'first_name' => 'Ethan',
             'last_name' => 'Demo',
             'age_group' => '9-12',
             'class_id' => $seniors->id,
         ]); */

        /* Child::factory()->for($parent)->create([
            'first_name' => 'Amara',
            'last_name' => 'Demo',
            'age_group' => '5-8',
            'class_id' => $juniors->id,
        ]); */

        // A demo active membership so the portal shows subscription status.
        /* Subscription::create([
            'user_id' => $parent->id,
            'type' => 'monthly',
            'stripe_id' => 'sub_demo_'.Str::random(12),
            'stripe_status' => 'active',
            'stripe_price' => 'price_demo_monthly',
            'quantity' => 1,
        ]); */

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
        /* $areas = GrowthArea::all();
        foreach ($areas as $area) {
            GrowthRecord::factory()->create([
                'user_id' => $parent->id,
                'growth_area_id' => $area->id,
                'recorded_by_id' => $admin->id,
            ]);
        } */

        // The fixed habit categories forming the student accountability tracker.
        $habitNames = [
            'Read a portion of the Bible',
            'Spend time in prayer',
            'Meditate on a Bible verse or passage',
            'Show kindness through an action',
            'Speak a kind word to someone',
        ];
        foreach ($habitNames as $index => $name) {
            Habit::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'sort_order' => $index,
            ]);
        }

        // Both demo classes track the same set of daily habit tasks.
        $habits = Habit::all();
        foreach ($classes as $class) {
            $class->habits()->syncWithoutDetaching($habits);
        }

        // Recent weekly teachings, delivered to both demo classes.
        Teaching::factory()->count(8)->create();
        Teaching::factory()->create([
            'title' => 'David and the Five Smooth Stones',
            'slug' => 'david-and-the-five-smooth-stones',
            'category' => 'Bible Stories',
            'scripture' => '1 Samuel 17',
            'is_featured' => true,
        ]);

        $teachings = Teaching::all();
        foreach ($classes as $class) {
            $class->teachings()->syncWithoutDetaching($teachings);
        }

        // Past events, each with three real gallery images written to disk.
        Event::factory()->count(5)->create()->each(function (Event $event) {
            foreach (range(1, 3) as $index) {
                EventImage::factory()->for($event)->create([
                    'path' => $this->placeholderImage("{$event->title} · {$index}"),
                ]);
            }
        });
    }

    /**
     * Generate a simple branded placeholder JPEG and return its public disk path.
     */
    private function placeholderImage(string $label): string
    {
        $path = 'events/'.Str::uuid().'.jpg';
        $directory = storage_path('app/public/events');
        File::ensureDirectoryExists($directory);

        // Draw a navy canvas with the event label so the gallery has real images.
        $image = imagecreatetruecolor(1200, 800);
        $navy = (int) imagecolorallocate($image, 0, 49, 94);
        $white = (int) imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $navy);
        imagestring($image, 5, 40, 380, substr($label, 0, 60), $white);
        imagejpeg($image, storage_path("app/public/{$path}"), 85);
        imagedestroy($image);

        return $path;
    }
}
