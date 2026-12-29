<?php

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSegment;
use Illuminate\Database\MariaDbConnection;
use Illuminate\Database\MySqlConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('children and newsletter tables compile without forward references or create-column positioning on MySQL and MariaDB', function (string $driver) {
    $pdo = $this->createMock(PDO::class);
    $pdo->method('getAttribute')->willReturn($driver === 'mariadb' ? '5.5.5-10.11.0-MariaDB' : '8.0.36');
    $connection = $driver === 'mariadb'
        ? new MariaDbConnection($pdo, 'livingstone', '', ['driver' => $driver])
        : new MySqlConnection($pdo, 'livingstone', '', ['driver' => $driver]);
    $original = Schema::getFacadeRoot();
    Schema::swap($connection->getSchemaBuilder());

    try {
        $queries = $connection->pretend(function (): void {
            (require database_path('migrations/2026_12_20_000002_create_children_table.php'))->up();
            (require database_path('migrations/2026_12_20_000008_create_newsletter_campaigns_table.php'))->up();
            (require database_path('migrations/2026_12_29_000002_add_deferred_foreign_keys.php'))->up();
        });

        $sql = implode("\n", array_column($queries, 'query'));

        expect($sql)->toContain('`username` varchar(255) null, `password` varchar(255) null, `remember_token` varchar(100) null')
            ->not->toContain(' after ')
            ->toContain('`class_id` bigint unsigned null')
            ->toContain('`segment_id` bigint unsigned null')
            ->toContain('alter table `children` add constraint `children_class_id_foreign` foreign key (`class_id`) references `classes` (`id`) on delete set null')
            ->toContain('alter table `newsletter_campaigns` add constraint `newsletter_campaigns_segment_id_foreign` foreign key (`segment_id`) references `newsletter_segments` (`id`) on delete set null');
    } finally {
        Schema::swap($original);
    }
})->with(['mysql', 'mariadb']);

test('deferred foreign keys preserve set-null behavior and can be applied again', function () {
    $migration = require database_path('migrations/2026_12_29_000002_add_deferred_foreign_keys.php');
    $migration->up();

    $class = ClassRoom::factory()->create();
    $child = Child::factory()->create(['class_id' => $class->id]);
    $segment = NewsletterSegment::factory()->create();
    $campaign = NewsletterCampaign::factory()->create(['segment_id' => $segment->id]);

    expect(Schema::hasForeignKey('children', ['class_id']))->toBeTrue()
        ->and(Schema::hasForeignKey('newsletter_campaigns', ['segment_id']))->toBeTrue();

    $class->delete();
    $segment->delete();

    expect($child->fresh()->class_id)->toBeNull()
        ->and($campaign->fresh()->segment_id)->toBeNull();
});
