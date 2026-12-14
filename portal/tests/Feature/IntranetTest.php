<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the default intranet categories exist', function () {
    expect(Category::where('name', 'Mededelingen')->exists())->toBeTrue()
        ->and(Category::where('name', 'Ziekmeldingen')->value('is_absence'))->toBeTrue()
        ->and(Category::where('name', 'Intern')->value('admin_only'))->toBeTrue();
});

test('pinned messages are shown first', function () {
    $user = User::factory()->create(['created_at' => now()->subYear()]);
    $pinned = Post::factory()->create(['pinned' => true, 'created_at' => now()->subWeek()]);
    $newest = Post::factory()->create(['created_at' => now()]);

    $this->actingAs($user)->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('posts.data.0.id', $pinned->id)
            ->where('posts.data.0.pinned', true)
            ->where('posts.data.1.id', $newest->id)
        );
});

test('admins can pin a message', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)->post(route('posts.store'), [
        'title' => 'Belangrijk',
        'category_id' => $category->id,
        'pinned' => '1',
    ]);

    expect(Post::sole()->pinned)->toBeTrue();
});

test('messages are new until the user opens them', function () {
    $user = User::factory()->create(['created_at' => now()->subDay()]);
    $post = Post::factory()->create();

    $this->actingAs($user)->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('posts.data.0.is_new', true));

    $this->actingAs($user)->get(route('posts.show', $post))->assertOk();

    $this->actingAs($user)->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('posts.data.0.is_new', false));
});

test('old messages from before the account existed are not marked new', function () {
    Post::factory()->create(['created_at' => now()->subMonth()]);
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('posts.data.0.is_new', false));
});

test('admins can post a ziekmelding with the short form', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('absences.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('berichten/ziekmelding'));

    $this->actingAs($admin)->post(route('absences.store'), [
        'name' => 'Piet de Vries',
        'absent_from' => '2026-12-15',
        'absent_until' => '2026-12-17',
    ])->assertRedirect();

    $post = Post::sole();
    expect($post->title)->toBe('Afwezig: Piet de Vries')
        ->and($post->absent_from->toDateString())->toBe('2026-12-15')
        ->and($post->absent_until->toDateString())->toBe('2026-12-17')
        ->and($post->category->is_absence)->toBeTrue();

    $this->actingAs(User::factory()->create())->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('posts.data.0.absent_from', '2026-12-15')
            ->where('posts.data.0.absent_until', '2026-12-17')
        );
});

test('the last day of a ziekmelding cannot be before the first day', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('absences.store'), [
            'name' => 'Piet',
            'absent_from' => '2026-12-15',
            'absent_until' => '2026-12-10',
        ])
        ->assertSessionHasErrors('absent_until');
});

test('a ziekmelding is edited with the short form', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('absences.store'), [
        'name' => 'Piet',
        'absent_from' => '2026-12-15',
    ]);
    $post = Post::sole();

    $this->actingAs($admin)->get(route('posts.edit', $post))->assertRedirect(route('absences.edit', $post));

    $this->actingAs($admin)->put(route('absences.update', $post), [
        'name' => 'Piet',
        'absent_from' => '2026-12-15',
        'absent_until' => '2026-12-19',
    ])->assertRedirect(route('posts.show', $post));

    expect($post->fresh()->absent_until->toDateString())->toBe('2026-12-19');
});

test('users cannot post ziekmeldingen', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('absences.create'))->assertForbidden();
    $this->actingAs($user)->post(route('absences.store'), [
        'name' => 'Piet',
        'absent_from' => '2026-12-15',
    ])->assertForbidden();
});
