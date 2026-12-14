<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\QuickLink;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the start page shows pinned news, latest news and current absences', function () {
    $user = User::factory()->create(['created_at' => now()->subYear()]);
    $absence = Category::absence();

    $pinned = Post::factory()->create(['pinned' => true, 'title' => 'Belangrijk']);
    $news = Post::factory()->create(['title' => 'Nieuws']);
    Post::factory()->for(Category::factory()->adminOnly())->create(['title' => 'Geheim']);

    Post::factory()->for($absence)->create(['title' => 'Afwezig: Piet', 'absent_from' => now()->subDay(), 'absent_until' => now()->addDay()]);
    Post::factory()->for($absence)->create(['title' => 'Afwezig: Klaas', 'absent_from' => now()->subWeek(), 'absent_until' => null]);
    Post::factory()->for($absence)->create(['title' => 'Afwezig: Oud', 'absent_from' => now()->subWeek(), 'absent_until' => now()->subDays(3)]);
    Post::factory()->for($absence)->create(['title' => 'Afwezig: Later', 'absent_from' => now()->addWeek()]);

    $this->actingAs($user)->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('start')
            ->has('pinned', 1)
            ->where('pinned.0.id', $pinned->id)
            ->has('latest', 1)
            ->where('latest.0.id', $news->id)
            ->has('absences', 2)
            ->where('absences.0.name', 'Klaas')
            ->where('absences.1.name', 'Piet')
            ->where('unreadCount', 6)
        );
});

test('the start page shows quick links and your own recent files', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $user->files()->create([
        'name' => 'mijn.pdf',
        'path' => UploadedFile::fake()->create('mijn.pdf', 1)->store('bestanden', 'local'),
        'size' => 1,
    ]);
    User::factory()->create()->files()->create(['name' => 'niet-van-mij.pdf', 'path' => 'x', 'size' => 1]);
    QuickLink::create(['title' => 'Rooster', 'url' => 'https://rooster.example.com', 'position' => 1]);

    $this->actingAs($user)->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('recentFiles', 1)
            ->where('recentFiles.0.name', 'mijn.pdf')
            ->has('quickLinks', 1)
            ->where('quickLinks.0.title', 'Rooster')
        );
});

test('admins can manage quick links', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.links.index'))->assertOk();

    $this->actingAs($admin)->post(route('admin.links.store'), [
        'title' => 'Rooster',
        'url' => 'www.rooster.nl',
    ])->assertRedirect(route('admin.links.index'));

    $this->actingAs($admin)->post(route('admin.links.store'), [
        'title' => 'Handboek',
        'url' => 'https://handboek.nl',
    ]);

    [$first, $second] = QuickLink::orderBy('position')->get();
    expect($first->url)->toBe('https://www.rooster.nl');

    $this->actingAs($admin)->post(route('admin.links.move', $second), ['direction' => 'up']);
    expect(QuickLink::orderBy('position')->first()->title)->toBe('Handboek');

    $this->actingAs($admin)->put(route('admin.links.update', $first), [
        'title' => 'Werkrooster',
        'url' => 'https://rooster.nl',
    ]);
    expect($first->fresh()->title)->toBe('Werkrooster');

    $this->actingAs($admin)->delete(route('admin.links.destroy', $first));
    expect(QuickLink::count())->toBe(1);
});

test('quick links must be real web addresses', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.links.store'), ['title' => 'Fout', 'url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors('url');

    expect(QuickLink::count())->toBe(0);
});

test('users cannot manage quick links', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.links.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.links.store'), ['title' => 'x', 'url' => 'https://x.nl'])->assertForbidden();
});
