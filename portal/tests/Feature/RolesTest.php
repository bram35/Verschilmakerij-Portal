<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function openCategory(): Category
{
    return Category::where('admin_only', false)->where('is_absence', false)->firstOrFail();
}

test('a poster can place messages but not reach the beheer pages', function () {
    $poster = User::factory()->poster()->create();

    $this->actingAs($poster)->get(route('posts.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('berichten/form')
            ->where('categories', fn ($categories) => collect($categories)->every(fn ($c) => ! $c['admin_only'])));

    $this->actingAs($poster)->post(route('posts.store'), [
        'title' => 'Hallo allemaal',
        'body' => '<p>Tekst</p>',
        'category_id' => openCategory()->id,
        'pinned' => true,
    ])->assertRedirect();

    $post = Post::where('title', 'Hallo allemaal')->sole();
    expect($post->user_id)->toBe($poster->id)
        ->and($post->pinned)->toBeFalse();

    $this->actingAs($poster)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($poster)->get(route('absences.create'))->assertOk();
});

test('a poster cannot post in an admin-only category', function () {
    $poster = User::factory()->poster()->create();
    $intern = Category::where('admin_only', true)->firstOrFail();

    $this->actingAs($poster)->post(route('posts.store'), [
        'title' => 'Geheim',
        'category_id' => $intern->id,
    ])->assertSessionHasErrors('category_id');

    expect(Post::count())->toBe(0);
});

test('a poster can only change their own messages', function () {
    $poster = User::factory()->poster()->create();
    $own = Post::factory()->create(['user_id' => $poster->id, 'category_id' => openCategory()->id]);
    $other = Post::factory()->create(['category_id' => openCategory()->id]);

    $this->actingAs($poster)->get(route('posts.edit', $own))->assertOk();
    $this->actingAs($poster)->get(route('posts.edit', $other))->assertForbidden();
    $this->actingAs($poster)->delete(route('posts.destroy', $other))->assertForbidden();

    $this->actingAs($poster)->get(route('posts.show', $other))
        ->assertInertia(fn (Assert $page) => $page->where('canManage', false));
    $this->actingAs($poster)->get(route('posts.show', $own))
        ->assertInertia(fn (Assert $page) => $page->where('canManage', true));

    $this->actingAs($poster)->delete(route('posts.destroy', $own))->assertRedirect();
    expect(Post::find($own->id))->toBeNull()
        ->and(Post::find($other->id))->not->toBeNull();
});

test('ordinary users cannot place messages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('posts.create'))->assertForbidden();
    $this->actingAs($user)->post(route('posts.store'), [
        'title' => 'Nee',
        'category_id' => openCategory()->id,
    ])->assertForbidden();
});

test('a message for specific people is only visible to them, the author and beheerders', function () {
    $poster = User::factory()->poster()->create();
    $anna = User::factory()->create();
    $piet = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($poster)->post(route('posts.store'), [
        'title' => 'Alleen voor Anna',
        'body' => '<p>Hoi Anna</p>',
        'category_id' => openCategory()->id,
        'audience' => 'selectie',
        'recipients' => [$anna->id],
    ])->assertRedirect();

    $post = Post::where('title', 'Alleen voor Anna')->sole();
    expect($post->recipients()->pluck('users.id')->all())->toBe([$anna->id]);

    $this->actingAs($anna)->get(route('posts.show', $post))->assertOk();
    $this->actingAs($poster)->get(route('posts.show', $post))->assertOk();
    $this->actingAs($admin)->get(route('posts.show', $post))->assertOk();
    $this->actingAs($piet)->get(route('posts.show', $post))->assertNotFound();

    $this->actingAs($piet)->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));
    $this->actingAs($anna)->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.is_private', true));
    $this->actingAs($piet)->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->has('latest', 0)->where('unreadCount', 0));
});

test('choosing specific people requires at least one person', function () {
    $this->actingAs(User::factory()->poster()->create())->post(route('posts.store'), [
        'title' => 'Voor niemand',
        'category_id' => openCategory()->id,
        'audience' => 'selectie',
    ])->assertSessionHasErrors('recipients');
});

test('editing a message can make it public again', function () {
    $admin = User::factory()->admin()->create();
    $anna = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $admin->id, 'category_id' => openCategory()->id]);
    $post->recipients()->sync([$anna->id]);

    $this->actingAs($admin)->put(route('posts.update', $post), [
        'title' => $post->title,
        'category_id' => $post->category_id,
        'audience' => 'iedereen',
        'recipients' => [$anna->id],
    ])->assertRedirect();

    expect($post->recipients()->count())->toBe(0);
});

test('admins can deactivate and activate an account', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.users.deactivate', $user))->assertRedirect();
    expect($user->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->post(route('admin.users.activate', $user))->assertRedirect();
    expect($user->fresh()->is_active)->toBeTrue();
});

test('admins cannot deactivate themselves and others cannot deactivate anyone', function () {
    $admin = User::factory()->admin()->create();
    $poster = User::factory()->poster()->create();

    $this->actingAs($admin)->post(route('admin.users.deactivate', $admin))->assertSessionHasErrors('user');
    $this->actingAs($poster)->post(route('admin.users.deactivate', $admin))->assertForbidden();

    expect($admin->fresh()->is_active)->toBeTrue();
});

test('a deactivated account cannot log in', function () {
    $user = User::factory()->deactivated()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a deactivated account that is still logged in gets logged out', function () {
    $user = User::factory()->deactivated()->create();

    $this->actingAs($user)->get(route('home'))->assertRedirect(route('login'));

    $this->assertGuest();
});

test('admins can give someone the poster role', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'role' => 'poster',
    ])->assertRedirect(route('admin.users.index'));

    expect($user->fresh()->can_post)->toBeTrue()
        ->and($user->fresh()->is_admin)->toBeFalse();
});
