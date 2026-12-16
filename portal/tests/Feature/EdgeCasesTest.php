<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('email addresses are stored in lower case so logging in works with any capitals', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Jan Jansen',
        'email' => '  Jan.Jansen@Waardelab.NL ',
        'password' => 'geheim-wachtwoord',
        'role' => User::ROLE_USER,
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'jan.jansen@waardelab.nl')->exists())->toBeTrue();

    auth()->logout();

    $this->post(route('login.store'), ['email' => 'JAN.jansen@waardelab.nl', 'password' => 'geheim-wachtwoord'])
        ->assertRedirect(route('home'));
    $this->assertAuthenticated();
});

test('the same address with other capitals cannot be used twice', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    User::factory()->create(['email' => 'piet@example.com']);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Piet 2',
        'email' => 'Piet@Example.com',
        'password' => 'geheim-wachtwoord',
        'role' => User::ROLE_USER,
    ])->assertSessionHasErrors('email');
});

test('pages that do not exist show a friendly dutch page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/berichten/99999')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('fout')->where('status', 404));
});

test('pages you may not open show a friendly dutch page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.users.index'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('fout')->where('status', 403));
});

test('an expired page sends you back with an explanation instead of an error', function () {
    Route::middleware('web')->post('/_test-419', fn () => abort(419));

    $this->actingAs(User::factory()->create())
        ->from('/berichten')
        ->post('/_test-419')
        ->assertRedirect('/berichten');
});

test('the normal post form cannot be used for ziekmeldingen', function () {
    $poster = User::factory()->create(['role' => User::ROLE_POSTER]);
    $absence = Category::absence();

    $this->actingAs($poster)->get(route('posts.create'))
        ->assertInertia(fn (Assert $page) => $page->where('categories', fn ($categories) => collect($categories)->doesntContain('id', $absence->id)));

    $this->actingAs($poster)->post(route('posts.store'), [
        'title' => 'Ziek',
        'category_id' => $absence->id,
    ])->assertSessionHasErrors('category_id');
});

test('a ziekmelding cannot be changed through the normal post form', function () {
    $poster = User::factory()->create(['role' => User::ROLE_POSTER]);
    $post = Post::create([
        'category_id' => Category::absence()->id,
        'user_id' => $poster->id,
        'title' => 'Afwezig: Anna',
        'absent_from' => '2026-12-16',
    ]);

    $this->actingAs($poster)->put(route('posts.update', $post), [
        'title' => 'Iets anders',
        'category_id' => Category::factory()->create()->id,
    ])->assertRedirect(route('absences.edit', $post));

    expect($post->fresh()->title)->toBe('Afwezig: Anna');
});

test('a file that is missing on the server gives a friendly not found instead of an error', function () {
    $user = User::factory()->create();
    $file = $user->files()->create(['name' => 'weg.pdf', 'path' => 'bestanden/weg.pdf', 'size' => 10]);

    $this->actingAs($user)->get(route('files.download', $file))->assertNotFound();
});

test('an attachment that is missing on the server gives a friendly not found', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();
    $attachment = $post->attachments()->create(['name' => 'x.pdf', 'path' => 'bijlagen/weg.pdf', 'size' => 1]);

    $this->actingAs($user)->get(route('attachments.download', $attachment))->assertNotFound();
});

test('ziekmeldingen on the start page follow the dutch date, also just after midnight', function () {
    // 00:30 in Amsterdam is still the day before in UTC.
    $this->travelTo(CarbonImmutable::parse('2026-12-17 00:30', 'Europe/Amsterdam'));
    Post::create([
        'category_id' => Category::absence()->id,
        'title' => 'Afwezig: Anna',
        'absent_from' => '2026-12-17',
    ]);

    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->has('absences', 1));
});

test('a post for specific people stays private when those people are deleted', function () {
    $poster = User::factory()->create(['role' => User::ROLE_POSTER]);
    $anna = User::factory()->create();
    $piet = User::factory()->create();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $category = Category::factory()->create(['admin_only' => false]);

    $this->actingAs($poster)->post(route('posts.store'), [
        'title' => 'Alleen voor Anna',
        'category_id' => $category->id,
        'audience' => 'selectie',
        'recipients' => [$anna->id],
    ])->assertSessionHasNoErrors();
    $post = Post::where('title', 'Alleen voor Anna')->firstOrFail();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $anna))->assertRedirect();

    expect($post->fresh()->is_private)->toBeTrue()
        ->and($post->fresh()->isVisibleTo($piet))->toBeFalse()
        ->and($post->fresh()->isVisibleTo($poster))->toBeTrue();

    $this->actingAs($piet)->get(route('posts.show', $post))->assertNotFound();
    $this->actingAs($piet)->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('posts.data', fn ($posts) => collect($posts)->doesntContain('id', $post->id)));
    $this->actingAs($piet)->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('latest', fn ($posts) => collect($posts)->doesntContain('id', $post->id)));
});

test('making a private post public again works', function () {
    $poster = User::factory()->create(['role' => User::ROLE_POSTER]);
    $anna = User::factory()->create();
    $category = Category::factory()->create(['admin_only' => false]);
    $post = Post::factory()->create(['user_id' => $poster->id, 'category_id' => $category->id, 'is_private' => true]);
    $post->recipients()->sync([$anna->id]);

    $this->actingAs($poster)->put(route('posts.update', $post), [
        'title' => $post->title,
        'category_id' => $category->id,
        'audience' => 'iedereen',
    ])->assertRedirect();

    expect($post->fresh()->is_private)->toBeFalse()
        ->and($post->recipients()->count())->toBe(0)
        ->and($post->fresh()->isVisibleTo(User::factory()->create()))->toBeTrue();
});

test('a deactivated colleague who is still logged in sees why on the login page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->forceFill(['deactivated_at' => now()])->save();

    $this->get(route('home'))->assertRedirect(route('login'));
    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('errors.email', fn ($m) => str_contains($m, 'gedeactiveerd')));
});
