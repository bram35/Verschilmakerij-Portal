<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

test('users see public messages but not internal ones', function () {
    $public = Post::factory()->create(['title' => 'Voor iedereen']);
    $internal = Post::factory()->for(Category::factory()->adminOnly())->create(['title' => 'Alleen beheer']);

    $this->actingAs(User::factory()->create())
        ->get(route('posts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('berichten/index')
            ->has('posts.data', 1)
            ->where('posts.data.0.id', $public->id)
            ->where('categories', fn ($categories) => collect($categories)->every(fn ($c) => ! $c['admin_only']))
        );
});

test('admins see internal messages too', function () {
    Post::factory()->create();
    Post::factory()->for(Category::factory()->adminOnly())->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('posts.index'))
        ->assertInertia(fn (Assert $page) => $page->has('posts.data', 2));
});

test('messages can be filtered by category', function () {
    $category = Category::factory()->create();
    $post = Post::factory()->for($category)->create();
    Post::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('posts.index', ['categorie' => $category->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.id', $post->id)
        );
});

test('users cannot open an internal message or its attachment', function () {
    $post = Post::factory()->for(Category::factory()->adminOnly())->create();
    $attachment = $post->attachments()->create([
        'name' => 'geheim.pdf',
        'path' => UploadedFile::fake()->create('geheim.pdf', 10)->store('bijlagen', 'local'),
        'size' => 10,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)->get(route('posts.show', $post))->assertNotFound();
    $this->actingAs($user)->get(route('attachments.download', $attachment))->assertNotFound();
});

test('users can read a message and download its attachment', function () {
    $post = Post::factory()->create();
    $attachment = $post->attachments()->create([
        'name' => 'rooster.pdf',
        'path' => UploadedFile::fake()->create('rooster.pdf', 10)->store('bijlagen', 'local'),
        'size' => 10,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)->get(route('posts.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('berichten/show')
            ->has('post.attachments', 1)
            ->missing('post.attachments.0.path')
        );

    $this->actingAs($user)->get(route('attachments.download', $attachment))
        ->assertOk()
        ->assertDownload('rooster.pdf');
});

test('users cannot post, edit or delete messages', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();

    $this->actingAs($user)->get(route('posts.create'))->assertForbidden();
    $this->actingAs($user)->post(route('posts.store'), [
        'title' => 'Hallo',
        'category_id' => $post->category_id,
    ])->assertForbidden();
    $this->actingAs($user)->get(route('posts.edit', $post))->assertForbidden();
    $this->actingAs($user)->put(route('posts.update', $post), ['title' => 'x', 'category_id' => $post->category_id])->assertForbidden();
    $this->actingAs($user)->delete(route('posts.destroy', $post))->assertForbidden();

    expect(Post::count())->toBe(1);
});

test('admins can post a message with attachments', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $response = $this->actingAs($admin)->post(route('posts.store'), [
        'title' => 'Nieuw rooster',
        'body' => 'Zie de bijlage.',
        'category_id' => $category->id,
        'attachments' => [
            UploadedFile::fake()->create('rooster.pdf', 100),
            UploadedFile::fake()->create('foto.jpg', 20),
        ],
    ]);

    $post = Post::sole();
    $response->assertRedirect(route('posts.show', $post));

    expect($post->title)->toBe('Nieuw rooster')
        ->and($post->user_id)->toBe($admin->id)
        ->and($post->attachments)->toHaveCount(2);

    Storage::disk('local')->assertExists($post->attachments->first()->path);
});

test('a message needs a title and a category', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('posts.store'), [])
        ->assertSessionHasErrors(['title', 'category_id']);
});

test('admins can edit a message and remove an attachment', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create();
    $attachment = $post->attachments()->create([
        'name' => 'oud.pdf',
        'path' => UploadedFile::fake()->create('oud.pdf', 10)->store('bijlagen', 'local'),
        'size' => 10,
    ]);
    $newCategory = Category::factory()->adminOnly()->create();

    $this->actingAs($admin)->put(route('posts.update', $post), [
        'title' => 'Aangepast',
        'body' => 'Nieuwe tekst',
        'category_id' => $newCategory->id,
    ])->assertRedirect(route('posts.show', $post));

    expect($post->fresh())
        ->title->toBe('Aangepast')
        ->category_id->toBe($newCategory->id);

    $this->actingAs($admin)->delete(route('attachments.destroy', $attachment))->assertRedirect();

    expect($post->attachments()->count())->toBe(0);
    Storage::disk('local')->assertMissing($attachment->path);
});

test('admins can delete a message and its files are removed', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create();
    $path = UploadedFile::fake()->create('a.pdf', 10)->store('bijlagen', 'local');
    $post->attachments()->create(['name' => 'a.pdf', 'path' => $path, 'size' => 10]);

    $this->actingAs($admin)->delete(route('posts.destroy', $post))->assertRedirect(route('posts.index'));

    expect(Post::count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
});
