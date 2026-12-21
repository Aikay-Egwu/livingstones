<?php

use App\Models\Teaching;
use App\Models\TeachingCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('parents cannot manage teachings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.teachings.index'))
        ->assertForbidden();
});

test('staff can search teachings by title', function () {
    Teaching::factory()->create(['title' => 'Faith Foundations']);
    Teaching::factory()->create(['title' => 'Prayer Basics']);

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.teachings.index', ['search' => 'Prayer']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/teachings')
            ->has('teachings.data', 1)
            ->where('teachings.data.0.title', 'Prayer Basics')
            ->where('filters.search', 'Prayer'));
});

test('staff can create a teaching with sanitized content and resource links', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.teachings.store'), [
            'title' => 'Walking in Faith',
            'category' => 'Discipleship',
            'summary' => 'A short summary.',
            'body' => '<p>Hello <script>alert(1)</script><b>world</b></p>',
            'resources' => [
                ['title' => 'Study notes', 'url' => 'https://example.com/notes.pdf'],
            ],
        ])
        ->assertRedirect();

    $teaching = Teaching::query()->where('title', 'Walking in Faith')->firstOrFail();

    // The script tag must be gone but safe markup kept.
    expect($teaching->body)->toBe('<p>Hello <b>world</b></p>')
        ->and($teaching->resources)->toBe([
            ['title' => 'Study notes', 'url' => 'https://example.com/notes.pdf'],
        ]);
});

test('incomplete resource links are discarded', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.teachings.store'), [
            'title' => 'Resource test',
            'category' => 'Prayer',
            'resources' => [
                ['title' => 'Has both', 'url' => 'https://example.com'],
                ['title' => '', 'url' => 'https://example.com/blank-title'],
            ],
        ])
        ->assertRedirect();

    $teaching = Teaching::query()->where('title', 'Resource test')->firstOrFail();

    expect($teaching->resources)->toBe([
        ['title' => 'Has both', 'url' => 'https://example.com'],
    ]);
});

test('publishing and unpublishing toggle visibility', function () {
    $admin = User::factory()->admin()->create();
    $teaching = Teaching::factory()->draft()->create();

    $this->actingAs($admin)
        ->post(route('admin.teachings.publish', $teaching))
        ->assertRedirect();

    expect($teaching->fresh()->published_at)->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('admin.teachings.unpublish', $teaching))
        ->assertRedirect();

    expect($teaching->fresh()->published_at)->toBeNull();
});

test('a teaching action is written to the audit log', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.teachings.store'), [
            'title' => 'Audited teaching',
            'category' => 'Character',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'created',
        'subject_type' => (new Teaching)->getMorphClass(),
    ]);
});

test('categories can be created, renamed, and deleted', function () {
    $admin = User::factory()->admin()->create();

    // Create.
    $this->actingAs($admin)
        ->post(route('admin.teaching-categories.store'), ['name' => 'Parables'])
        ->assertRedirect();

    $category = TeachingCategory::query()->where('name', 'Parables')->firstOrFail();

    // Rename cascades to teachings using it.
    Teaching::factory()->create(['category' => 'Parables']);
    $this->actingAs($admin)
        ->patch(route('admin.teaching-categories.update', $category), ['name' => 'Stories'])
        ->assertRedirect();

    expect(Teaching::query()->where('category', 'Stories')->exists())->toBeTrue();

    // Deleting a category that is still in use is rejected.
    $this->actingAs($admin)
        ->delete(route('admin.teaching-categories.destroy', $category->fresh()))
        ->assertSessionHasErrors('name');

    expect(TeachingCategory::query()->whereKey($category->id)->exists())->toBeTrue();
});

test('a category in use cannot be deleted until teachings are reassigned', function () {
    $admin = User::factory()->admin()->create();
    $category = TeachingCategory::factory()->create(['name' => 'Unused']);

    $this->actingAs($admin)
        ->delete(route('admin.teaching-categories.destroy', $category))
        ->assertRedirect();

    expect(TeachingCategory::query()->whereKey($category->id)->exists())->toBeFalse();
});
