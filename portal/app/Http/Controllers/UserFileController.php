<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Mijn bestanden": your own folder for (large) files, which you can share with colleagues.
 * Uploading goes through FileUploadController.
 */
class UserFileController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('bestanden/index', [
            'files' => $user->files()
                ->with('sharedWith:id,name')
                ->latest()
                ->latest('id')
                ->get()
                ->map(fn (UserFile $file) => [
                    ...$file->only(['id', 'name', 'mime_type', 'size', 'created_at']),
                    'shared_with' => $file->sharedWith->map->only(['id', 'name'])->values(),
                ]),
            'sharedWithMe' => $user->sharedFiles()
                ->with('user:id,name')
                ->latest('user_file_shares.created_at')
                ->get()
                ->map(fn (UserFile $file) => [
                    ...$file->only(['id', 'name', 'mime_type', 'size', 'created_at']),
                    'owner' => $file->user?->name,
                ]),
            'people' => User::query()
                ->active()
                ->whereKeyNot($user->id)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $person) => ['id' => $person->id, 'name' => $person->name, 'is_active' => true]),
            'usage' => (int) $user->files()->sum('size'),
            'maxUploadSize' => config('portal.max_upload_mb') * 1024 * 1024,
        ]);
    }

    public function download(Request $request, UserFile $file): StreamedResponse
    {
        abort_unless($file->isAccessibleBy($request->user()), 404);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, $file->name);
    }

    /**
     * Choose who else may download this file. An empty list means: only you.
     */
    public function share(Request $request, UserFile $file): RedirectResponse
    {
        abort_unless($file->isOwnedBy($request->user()), 404);

        $data = $request->validate([
            'users' => ['array'],
            'users.*' => ['integer', Rule::exists('users', 'id')],
        ]);

        $ids = collect($data['users'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $request->user()->id)
            ->unique()
            ->values();

        $file->sharedWith()->sync($ids->all());

        Inertia::flash('toast', ['type' => 'success', 'message' => $ids->isEmpty()
            ? 'Alleen jij kunt dit bestand nu zien.'
            : "Gedeeld met {$ids->count()} ".($ids->count() === 1 ? 'persoon' : 'personen').'.']);

        return back();
    }

    /**
     * Remove a file someone shared with you from your own list.
     */
    public function leave(Request $request, UserFile $file): RedirectResponse
    {
        $file->sharedWith()->detach($request->user()->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bestand weggehaald uit je lijst.']);

        return back();
    }

    public function destroy(Request $request, UserFile $file): RedirectResponse
    {
        abort_unless($file->isOwnedBy($request->user()), 404);

        $file->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bestand verwijderd.']);

        return to_route('files.index');
    }
}
