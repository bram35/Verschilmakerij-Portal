<?php

use App\Http\Controllers\FileUploadController;
use App\Models\User;
use App\Models\UserFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * Upload some text in pieces, the way the browser does it.
 */
function uploadInPieces($test, User $user, string $name, string $content, int $pieceSize = 4): UserFile
{
    $start = $test->actingAs($user)->postJson(route('uploads.start'), [
        'name' => $name,
        'size' => strlen($content),
        'mime_type' => 'text/plain',
    ])->assertOk()->json();

    foreach (str_split($content, $pieceSize) as $i => $piece) {
        $test->actingAs($user)->post(route('uploads.chunk', $start['id']), [
            'offset' => $i * $pieceSize,
            'chunk' => UploadedFile::fake()->createWithContent('blob', $piece),
        ], ['Accept' => 'application/json'])->assertOk();
    }

    $id = $test->actingAs($user)->postJson(route('uploads.finish', $start['id']))->assertOk()->json('id');

    return UserFile::findOrFail($id);
}

function fileFor(User $owner, string $name = 'prive.pdf'): UserFile
{
    return $owner->files()->create([
        'name' => $name,
        'path' => UploadedFile::fake()->create($name, 10)->store("bestanden/{$owner->id}", 'local'),
        'size' => 10,
    ]);
}

test('users can upload a file in pieces to their own folder', function () {
    $user = User::factory()->create();

    $file = uploadInPieces($this, $user, 'notities.txt', 'Hallo, dit is een groot bestand!');

    expect($file->user_id)->toBe($user->id)
        ->and($file->name)->toBe('notities.txt')
        ->and($file->size)->toBe(32);
    expect(Storage::disk('local')->get($file->path))->toBe('Hallo, dit is een groot bestand!');
    expect(Storage::disk('local')->files("uploads-tmp/{$user->id}"))->toBe([]);

    $this->actingAs($user)->get(route('files.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bestanden/index')
            ->has('files', 1)
            ->missing('files.0.path')
            ->where('usage', 32)
        );
});

test('a piece sent twice is not added twice', function () {
    $user = User::factory()->create();
    $id = $this->actingAs($user)->postJson(route('uploads.start'), ['name' => 'a.txt', 'size' => 8])->json('id');

    $piece = fn () => UploadedFile::fake()->createWithContent('blob', 'abcd');
    $this->actingAs($user)->post(route('uploads.chunk', $id), ['offset' => 0, 'chunk' => $piece()], ['Accept' => 'application/json'])->assertOk();
    $this->actingAs($user)->post(route('uploads.chunk', $id), ['offset' => 0, 'chunk' => $piece()], ['Accept' => 'application/json'])
        ->assertStatus(409)
        ->assertJson(['received' => 4]);

    $this->actingAs($user)->postJson(route('uploads.finish', $id))->assertStatus(422);
    expect(UserFile::count())->toBe(0);
});

test('files above the maximum size are refused', function () {
    config(['portal.max_upload_mb' => 1]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('uploads.start'), ['name' => 'film.mp4', 'size' => 2 * 1024 * 1024])
        ->assertStatus(422)
        ->assertJsonValidationErrors('size');
});

test('you cannot add pieces to someone else\'s upload', function () {
    $owner = User::factory()->create();
    $id = $this->actingAs($owner)->postJson(route('uploads.start'), ['name' => 'a.txt', 'size' => 4])->json('id');

    $this->actingAs(User::factory()->create())->post(route('uploads.chunk', $id), [
        'offset' => 0,
        'chunk' => UploadedFile::fake()->createWithContent('blob', 'abcd'),
    ], ['Accept' => 'application/json'])->assertNotFound();
});

test('a cancelled upload leaves nothing behind', function () {
    $user = User::factory()->create();
    $id = $this->actingAs($user)->postJson(route('uploads.start'), ['name' => 'a.txt', 'size' => 4])->json('id');

    $this->actingAs($user)->deleteJson(route('uploads.cancel', $id))->assertOk();

    expect(Storage::disk('local')->files("uploads-tmp/{$user->id}"))->toBe([]);
});

test('the piece size stays below the php limits', function () {
    expect(FileUploadController::chunkSize())->toBeGreaterThan(0)
        ->toBeLessThanOrEqual(config('portal.chunk_mb') * 1024 * 1024);
});

test('users can download and delete their own files', function () {
    $user = User::factory()->create();
    $file = fileFor($user, 'foto.jpg');

    $this->actingAs($user)->get(route('files.download', $file))->assertDownload('foto.jpg');
    $this->actingAs($user)->delete(route('files.destroy', $file))->assertRedirect(route('files.index'));

    expect(UserFile::count())->toBe(0);
    Storage::disk('local')->assertMissing($file->path);
});

test('nobody else can see, download or delete your files', function () {
    $owner = User::factory()->create();
    $file = fileFor($owner);
    $other = User::factory()->admin()->create();

    $this->actingAs($other)->get(route('files.index'))
        ->assertInertia(fn (Assert $page) => $page->has('files', 0)->has('sharedWithMe', 0));
    $this->actingAs($other)->get(route('files.download', $file))->assertNotFound();
    $this->actingAs($other)->delete(route('files.destroy', $file))->assertNotFound();
    $this->actingAs($other)->put(route('files.share', $file), ['users' => [$other->id]])->assertNotFound();

    expect(UserFile::count())->toBe(1)
        ->and($file->sharedWith()->count())->toBe(0);
});

test('you can share a file with colleagues, who can then download it', function () {
    $owner = User::factory()->create();
    $anna = User::factory()->create(['name' => 'Anna']);
    $piet = User::factory()->create();
    $file = fileFor($owner, 'video.mp4');

    $this->actingAs($owner)->put(route('files.share', $file), ['users' => [$anna->id]])->assertRedirect();

    $this->actingAs($owner)->get(route('files.index'))
        ->assertInertia(fn (Assert $page) => $page->where('files.0.shared_with.0.name', 'Anna'));

    $this->actingAs($anna)->get(route('files.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('files', 0)
            ->has('sharedWithMe', 1)
            ->where('sharedWithMe.0.owner', $owner->name));
    $this->actingAs($anna)->get(route('files.download', $file))->assertDownload('video.mp4');

    // Anna may not delete or re-share it, and Piet cannot get it at all.
    $this->actingAs($anna)->delete(route('files.destroy', $file))->assertNotFound();
    $this->actingAs($anna)->put(route('files.share', $file), ['users' => [$piet->id]])->assertNotFound();
    $this->actingAs($piet)->get(route('files.download', $file))->assertNotFound();

    // Sharing with nobody makes it private again.
    $this->actingAs($owner)->put(route('files.share', $file), ['users' => []])->assertRedirect();
    $this->actingAs($anna)->get(route('files.download', $file))->assertNotFound();
});

test('you can remove a shared file from your own list', function () {
    $owner = User::factory()->create();
    $anna = User::factory()->create();
    $file = fileFor($owner);
    $file->sharedWith()->attach($anna->id);

    $this->actingAs($anna)->delete(route('files.leave', $file))->assertRedirect();

    expect($file->sharedWith()->count())->toBe(0)
        ->and(UserFile::count())->toBe(1);
});

test('deleting a file also removes it for the people it was shared with', function () {
    $owner = User::factory()->create();
    $anna = User::factory()->create();
    $file = fileFor($owner);
    $file->sharedWith()->attach($anna->id);

    $this->actingAs($owner)->delete(route('files.destroy', $file));

    $this->actingAs($anna)->get(route('files.index'))
        ->assertInertia(fn (Assert $page) => $page->has('sharedWithMe', 0));
});
