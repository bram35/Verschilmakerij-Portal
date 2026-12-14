<?php

use App\Models\User;
use App\Models\UserFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

test('users can upload files to their own folder', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('files.store'), [
        'files' => [UploadedFile::fake()->create('notities.docx', 50)],
    ])->assertRedirect(route('files.index'));

    $file = UserFile::sole();
    expect($file->user_id)->toBe($user->id)->and($file->name)->toBe('notities.docx');
    Storage::disk('local')->assertExists($file->path);

    $this->actingAs($user)->get(route('files.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bestanden/index')
            ->has('files', 1)
            ->missing('files.0.path')
        );
});

test('users can download and delete their own files', function () {
    $user = User::factory()->create();
    $file = $user->files()->create([
        'name' => 'foto.jpg',
        'path' => UploadedFile::fake()->create('foto.jpg', 20)->store("bestanden/{$user->id}", 'local'),
        'size' => 10,
    ]);

    $this->actingAs($user)->get(route('files.download', $file))->assertDownload('foto.jpg');
    $this->actingAs($user)->delete(route('files.destroy', $file))->assertRedirect(route('files.index'));

    expect(UserFile::count())->toBe(0);
    Storage::disk('local')->assertMissing($file->path);
});

test('nobody else can see, download or delete your files', function () {
    $owner = User::factory()->create();
    $file = $owner->files()->create([
        'name' => 'prive.pdf',
        'path' => UploadedFile::fake()->create('prive.pdf', 10)->store("bestanden/{$owner->id}", 'local'),
        'size' => 10,
    ]);

    $other = User::factory()->admin()->create();

    $this->actingAs($other)->get(route('files.index'))
        ->assertInertia(fn (Assert $page) => $page->has('files', 0));
    $this->actingAs($other)->get(route('files.download', $file))->assertNotFound();
    $this->actingAs($other)->delete(route('files.destroy', $file))->assertNotFound();

    expect(UserFile::count())->toBe(1);
});

test('uploading needs at least one file', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('files.store'), [])
        ->assertSessionHasErrors('files');
});
