<?php

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\User;
use Database\Seeders\ClassRoomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('the classes table and children.class_id column exist', function () {
    expect(Schema::hasTable('classes'))->toBeTrue()
        ->and(Schema::hasColumns('classes', ['name', 'min_age', 'max_age', 'fees', 'whatsapp_group', 'teacher_id', 'schedule', 'capacity', 'is_active']))->toBeTrue()
        ->and(Schema::hasColumn('children', 'class_id'))->toBeTrue();
});

test('a class belongs to a teacher and has many children', function () {
    $teacher = User::factory()->staff()->create();
    $class = ClassRoom::factory()->create(['teacher_id' => $teacher->id]);
    $child = Child::factory()->create(['class_id' => $class->id]);

    expect($class->teacher->is($teacher))->toBeTrue()
        ->and($class->children()->count())->toBe(1)
        ->and($child->classRoom->is($class))->toBeTrue();
});

test('the active scope returns only running classes', function () {
    ClassRoom::factory()->create();
    ClassRoom::factory()->inactive()->create();

    expect(ClassRoom::query()->active()->count())->toBe(1);
});

test('staff and administrators can view the class index', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.classes.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/classes'));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.classes.index'))
        ->assertOk();
});

test('parents cannot access class management', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.classes.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.classes.store'), [
            'name' => 'Sneaky',
            'min_age' => 5,
            'max_age' => 8,
            'capacity' => 10,
        ])
        ->assertForbidden();
});

test('an administrator can create, update, and delete a class', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->staff()->create();

    $this->actingAs($admin)->post(route('admin.classes.store'), [
        'name' => 'Little Lambs',
        'min_age' => 5,
        'max_age' => 8,
        'teacher_id' => $teacher->id,
        'capacity' => 25,
        'fees' => '6.99',
        'whatsapp_group' => 'https://chat.whatsapp.com/first-group',
        'is_active' => true,
        'schedule' => [
            ['day' => 'sunday', 'start_time' => '09:00', 'end_time' => '10:00'],
        ],
    ])->assertRedirect();

    $class = ClassRoom::where('name', 'Little Lambs')->firstOrFail();

    expect($class->min_age)->toBe(5)
        ->and($class->teacher_id)->toBe($teacher->id)
        ->and($class->fees)->toBe('6.99')
        ->and($class->whatsapp_group)->toBe('https://chat.whatsapp.com/first-group')
        ->and($class->feeCents())->toBe(699)
        ->and($class->schedule)->toHaveCount(1);

    $this->actingAs($admin)->get(route('admin.classes.index'))
        ->assertInertia(fn ($page) => $page->where('classes.data.0.whatsapp_group', 'https://chat.whatsapp.com/first-group'));

    $this->actingAs($admin)->patch(route('admin.classes.update', $class), [
        'name' => 'Little Lambs',
        'min_age' => 5,
        'max_age' => 9,
        'capacity' => 30,
        'fees' => '7.99',
        'whatsapp_group' => 'https://chat.whatsapp.com/updated-group',
        'is_active' => true,
    ])->assertRedirect();

    expect($class->fresh()->max_age)->toBe(9)
        ->and($class->fresh()->fees)->toBe('7.99')
        ->and($class->fresh()->whatsapp_group)->toBe('https://chat.whatsapp.com/updated-group');

    $this->actingAs($admin)->get(route('admin.classes.index'))
        ->assertInertia(fn ($page) => $page->where('classes.data.0.fees', '7.99'));

    $this->actingAs($admin)->patch(route('admin.classes.update', $class), [
        'name' => $class->name,
        'min_age' => 5,
        'max_age' => 9,
        'capacity' => 30,
        'fees' => '7.99',
        'is_active' => true,
    ])->assertSessionHasNoErrors();

    expect($class->fresh()->whatsapp_group)->toBe('https://chat.whatsapp.com/updated-group');

    $this->actingAs($admin)->patch(route('admin.classes.update', $class), [
        'name' => $class->name,
        'min_age' => 5,
        'max_age' => 9,
        'capacity' => 30,
        'fees' => '7.99',
        'whatsapp_group' => '',
        'is_active' => true,
    ])->assertSessionHasNoErrors();

    expect($class->fresh()->whatsapp_group)->toBeNull();

    $this->actingAs($admin)
        ->delete(route('admin.classes.destroy', $class))
        ->assertRedirect();

    expect(ClassRoom::find($class->id))->toBeNull();
});

test('overlapping active classes are rejected', function () {
    $admin = User::factory()->admin()->create();
    ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);

    $this->actingAs($admin)->post(route('admin.classes.store'), [
        'name' => 'Overlap',
        'min_age' => 7,
        'max_age' => 9,
        'capacity' => 10,
        'fees' => '6.99',
        'is_active' => true,
    ])->assertSessionHasErrors('min_age');

    expect(ClassRoom::where('name', 'Overlap')->exists())->toBeFalse();
});

test('adjacent non-overlapping active classes are accepted', function () {
    $admin = User::factory()->admin()->create();
    ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);

    $this->actingAs($admin)->post(route('admin.classes.store'), [
        'name' => 'Juniors',
        'min_age' => 9,
        'max_age' => 12,
        'capacity' => 10,
        'fees' => '7.99',
        'is_active' => true,
    ])->assertRedirect();

    expect(ClassRoom::where('name', 'Juniors')->exists())->toBeTrue();
});

test('an inactive class may overlap an active one', function () {
    $admin = User::factory()->admin()->create();
    ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);

    $this->actingAs($admin)->post(route('admin.classes.store'), [
        'name' => 'Archived Little Ones',
        'min_age' => 5,
        'max_age' => 8,
        'capacity' => 10,
        'fees' => '6.99',
        'is_active' => false,
    ])->assertRedirect();

    expect(ClassRoom::where('name', 'Archived Little Ones')->exists())->toBeTrue();
});

test('editing a class into an overlap is rejected', function () {
    $admin = User::factory()->admin()->create();
    ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $juniors = ClassRoom::factory()->create(['min_age' => 9, 'max_age' => 12]);

    $this->actingAs($admin)->patch(route('admin.classes.update', $juniors), [
        'name' => $juniors->name,
        'min_age' => 7,
        'max_age' => 12,
        'capacity' => 20,
        'fees' => '7.99',
        'is_active' => true,
    ])->assertSessionHasErrors('min_age');
});

test('capacity cannot shrink below the number of assigned children', function () {
    $admin = User::factory()->admin()->create();
    $class = ClassRoom::factory()->create(['capacity' => 20]);
    Child::factory()->count(3)->create(['class_id' => $class->id]);

    $this->actingAs($admin)->patch(route('admin.classes.update', $class), [
        'name' => $class->name,
        'min_age' => $class->min_age,
        'max_age' => $class->max_age,
        'capacity' => 2,
        'fees' => '6.99',
        'is_active' => true,
    ])->assertSessionHasErrors('capacity');

    expect($class->fresh()->capacity)->toBe(20);
});

test('the schedule shape and age bounds are validated', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.classes.store'), [
        'name' => 'Bad Schedule',
        'min_age' => 5,
        'max_age' => 8,
        'capacity' => 10,
        'fees' => '6.99',
        'schedule' => [
            ['day' => 'funday', 'start_time' => '25:00', 'end_time' => '10:00'],
        ],
    ])->assertSessionHasErrors(['schedule.0.day', 'schedule.0.start_time']);

    $this->actingAs($admin)->post(route('admin.classes.store'), [
        'name' => 'Bad Ages',
        'min_age' => 2,
        'max_age' => 20,
        'capacity' => 10,
        'fees' => '6.99',
    ])->assertSessionHasErrors(['min_age', 'max_age']);
});

test('class WhatsApp links must be web URLs and remain optional', function () {
    $admin = User::factory()->admin()->create();
    $payload = [
        'name' => 'Young children',
        'min_age' => 3,
        'max_age' => 4,
        'capacity' => 10,
        'fees' => '6.99',
    ];

    foreach (['not-a-link', 'javascript:alert(1)', 'ftp://example.com/group', str_repeat('a', 2049)] as $link) {
        $this->actingAs($admin)->post(route('admin.classes.store'), [...$payload, 'whatsapp_group' => $link])
            ->assertSessionHasErrors('whatsapp_group');
    }

    $this->actingAs($admin)->post(route('admin.classes.store'), $payload)->assertSessionHasNoErrors();

    expect(ClassRoom::where('name', 'Young children')->firstOrFail()->whatsapp_group)->toBeNull();
});

test('the teacher must be a staff member or administrator', function () {
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.classes.store'), [
        'name' => 'Led by a parent',
        'min_age' => 5,
        'max_age' => 8,
        'capacity' => 10,
        'fees' => '6.99',
        'teacher_id' => $parent->id,
    ])->assertSessionHasErrors('teacher_id');
});

test('class fees are required, nonnegative, and limited to two decimal places', function () {
    $admin = User::factory()->admin()->create();

    foreach ([null, '-1', '6.999', '1000000'] as $fee) {
        $this->actingAs($admin)->post(route('admin.classes.store'), [
            'name' => 'Invalid fee',
            'min_age' => 5,
            'max_age' => 8,
            'capacity' => 10,
            'fees' => $fee,
        ])->assertSessionHasErrors('fees');
    }

    $this->actingAs($admin)->post(route('admin.classes.store'), [
        'name' => 'Free class',
        'min_age' => 5,
        'max_age' => 8,
        'capacity' => 10,
        'fees' => '0',
    ])->assertSessionHasNoErrors();

    expect(ClassRoom::where('name', 'Free class')->firstOrFail()->feeCents())->toBe(0);
});

test('the class seeder supplies the three distinct monthly fees', function () {
    $this->seed(ClassRoomSeeder::class);
    $this->seed(ClassRoomSeeder::class);

    expect(ClassRoom::query()->orderBy('min_age')->get()->map(fn (ClassRoom $class) => [$class->min_age, $class->max_age, $class->fees])->all())
        ->toBe([[5, 8, '6.99'], [9, 12, '7.99'], [13, 16, '8.99']]);
});

test('the class seeder does not reset existing administrator edits', function () {
    $juniors = ClassRoom::factory()->create([
        'name' => 'Juniors (5-8)',
        'min_age' => 5,
        'max_age' => 7,
        'fees' => '10.00',
    ]);

    $this->seed(ClassRoomSeeder::class);
    $this->seed(ClassRoomSeeder::class);

    expect($juniors->fresh()->fees)->toBe('10.00')
        ->and($juniors->fresh()->max_age)->toBe(7)
        ->and(ClassRoom::query()->count())->toBe(3)
        ->and(ClassRoom::query()->where('name', 'Seniors (9-12)')->firstOrFail()->fees)->toBe('7.99');
});
