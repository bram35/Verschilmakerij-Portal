<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Uploads for "Mijn bestanden" in small pieces, so very large files work
 * whatever the PHP upload limits of the server are (handy on shared hosting like Strato).
 *
 * 1. start: tell the server name and size, get an id and the piece size back.
 * 2. chunk: send the pieces in order.
 * 3. finish: the server checks the size and adds the file to your folder.
 */
class FileUploadController extends Controller
{
    private const TEMP_DIR = 'uploads-tmp';

    public function start(Request $request): JsonResponse
    {
        $maxBytes = config('portal.max_upload_mb') * 1024 * 1024;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1', 'max:'.$maxBytes],
            'mime_type' => ['nullable', 'string', 'max:255'],
        ], [
            'size.max' => 'Dit bestand is te groot. Het maximum is '.$this->humanSize($maxBytes).'.',
        ], [
            'name' => 'bestandsnaam',
            'size' => 'bestandsgrootte',
        ]);

        $user = $request->user();
        $this->removeStaleUploads($user);

        $id = (string) Str::uuid();
        $disk = $this->disk();
        $disk->put($this->metaPath($user, $id), json_encode([
            'name' => $data['name'],
            'size' => (int) $data['size'],
            'mime_type' => $data['mime_type'] ?? null,
        ]));
        $disk->put($this->partPath($user, $id), '');

        return response()->json([
            'id' => $id,
            'chunk_size' => self::chunkSize(),
        ]);
    }

    public function chunk(Request $request, string $upload): JsonResponse
    {
        $user = $request->user();
        $meta = $this->meta($user, $upload);

        $request->validate([
            'offset' => ['required', 'integer', 'min:0'],
            'chunk' => ['required', 'file'],
        ]);

        $disk = $this->disk();
        $partPath = $disk->path($this->partPath($user, $upload));
        clearstatcache(true, $partPath);
        $received = filesize($partPath);

        // A piece that does not follow on what we already have (for example sent twice): tell the browser where we are.
        if ((int) $request->input('offset') !== $received) {
            return response()->json(['received' => $received], 409);
        }

        $chunk = $request->file('chunk');

        if ($received + $chunk->getSize() > $meta['size']) {
            $this->forget($user, $upload);

            return response()->json(['message' => 'Het bestand is groter dan aangekondigd.'], 422);
        }

        $in = fopen($chunk->getRealPath(), 'rb');
        $out = fopen($partPath, 'ab');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        clearstatcache(true, $partPath);

        return response()->json(['received' => filesize($partPath)]);
    }

    public function finish(Request $request, string $upload): JsonResponse
    {
        $user = $request->user();
        $meta = $this->meta($user, $upload);
        $disk = $this->disk();
        $part = $this->partPath($user, $upload);

        if ($disk->size($part) !== $meta['size']) {
            return response()->json(['message' => 'Het bestand is niet helemaal aangekomen. Probeer het opnieuw.'], 422);
        }

        $path = "bestanden/{$user->id}/{$upload}";
        $disk->move($part, $path);
        $disk->delete($this->metaPath($user, $upload));

        $file = $user->files()->create([
            'name' => $meta['name'],
            'path' => $path,
            'mime_type' => $meta['mime_type'],
            'size' => $meta['size'],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bestand opgeslagen.']);

        return response()->json(['id' => $file->id]);
    }

    public function cancel(Request $request, string $upload): JsonResponse
    {
        $this->forget($request->user(), $upload);

        return response()->json(['cancelled' => true]);
    }

    /**
     * Piece size in bytes: the configured size, but below the PHP limits of this server.
     */
    public static function chunkSize(): int
    {
        $limits = array_filter([
            config('portal.chunk_mb') * 1024 * 1024,
            self::iniBytes((string) ini_get('upload_max_filesize')),
            self::iniBytes((string) ini_get('post_max_size')),
        ]);

        // Leave room for the rest of the form data.
        return max(256 * 1024, min($limits) - 64 * 1024);
    }

    private static function iniBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '0' || $value === '-1') {
            return 0;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /**
     * @return array{name: string, size: int, mime_type: string|null}
     */
    private function meta(User $user, string $upload): array
    {
        abort_unless(Str::isUuid($upload), 404);

        $json = $this->disk()->get($this->metaPath($user, $upload));
        abort_if($json === null, 404);

        return json_decode($json, true);
    }

    private function forget(User $user, string $upload): void
    {
        if (! Str::isUuid($upload)) {
            return;
        }

        $this->disk()->delete([$this->metaPath($user, $upload), $this->partPath($user, $upload)]);
    }

    /**
     * Throw away uploads of this user that were started more than a day ago and never finished.
     */
    private function removeStaleUploads(User $user): void
    {
        $disk = $this->disk();

        foreach ($disk->files(self::TEMP_DIR."/{$user->id}") as $path) {
            if ($disk->lastModified($path) < now()->subDay()->getTimestamp()) {
                $disk->delete($path);
            }
        }
    }

    private function metaPath(User $user, string $upload): string
    {
        return self::TEMP_DIR."/{$user->id}/{$upload}.json";
    }

    private function partPath(User $user, string $upload): string
    {
        return self::TEMP_DIR."/{$user->id}/{$upload}.part";
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }

    private function humanSize(int $bytes): string
    {
        return $bytes >= 1024 ** 3
            ? rtrim(rtrim(number_format($bytes / 1024 ** 3, 1, ',', ''), '0'), ',').' GB'
            : round($bytes / 1024 ** 2).' MB';
    }
}
