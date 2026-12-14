<?php

namespace App\Http\Controllers;

use App\Models\UserFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Mijn bestanden": a private folder per user, e.g. to send files to yourself.
 */
class UserFileController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('bestanden/index', [
            'files' => $request->user()->files()->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:51200'],
        ], [], [
            'files' => 'bestanden',
            'files.*' => 'bestand',
        ]);

        $user = $request->user();

        foreach ($request->file('files') as $file) {
            $user->files()->create([
                'name' => $file->getClientOriginalName(),
                'path' => $file->store("bestanden/{$user->id}", 'local'),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bestanden opgeslagen.']);

        return to_route('files.index');
    }

    public function download(Request $request, UserFile $file): StreamedResponse
    {
        abort_unless($file->user_id === $request->user()->id, 404);

        return Storage::disk('local')->download($file->path, $file->name);
    }

    public function destroy(Request $request, UserFile $file): RedirectResponse
    {
        abort_unless($file->user_id === $request->user()->id, 404);

        $file->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bestand verwijderd.']);

        return to_route('files.index');
    }
}
