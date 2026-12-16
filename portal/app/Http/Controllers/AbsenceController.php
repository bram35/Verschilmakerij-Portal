<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Support\RichText;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ziekmeldingen: a short form (wie, vanaf, tot) that becomes a post in the absence category.
 * On purpose there is no field for a reason, because of the AVG.
 */
class AbsenceController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('berichten/ziekmelding', [
            'absence' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAbsence($request);

        $post = Post::create([
            ...$this->attributes($data),
            'category_id' => Category::absence()->id,
            'user_id' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ziekmelding geplaatst.']);

        return to_route('posts.show', $post);
    }

    public function edit(Post $post): Response
    {
        Gate::authorize('manage-post', $post);

        abort_if($post->absent_from === null, 404);

        return Inertia::render('berichten/ziekmelding', [
            'absence' => [
                'id' => $post->id,
                'name' => str($post->title)->after('Afwezig: ')->toString(),
                'absent_from' => $post->absent_from->toDateString(),
                'absent_until' => $post->absent_until?->toDateString(),
                'note' => $post->body === null ? null : RichText::toPlainText($post->body),
            ],
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('manage-post', $post);

        abort_if($post->absent_from === null, 404);

        $post->update($this->attributes($this->validateAbsence($request)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ziekmelding opgeslagen.']);

        return to_route('posts.show', $post);
    }

    /**
     * @return array{name: string, absent_from: string, absent_until?: string|null, note?: string|null}
     */
    private function validateAbsence(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'absent_from' => ['required', 'date'],
            'absent_until' => ['nullable', 'date', 'after_or_equal:absent_from'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], [
            'name' => 'naam',
            'absent_from' => 'eerste dag afwezig',
            'absent_until' => 'laatste dag afwezig',
            'note' => 'opmerking',
        ]);
    }

    /**
     * @param  array{name: string, absent_from: string, absent_until?: string|null, note?: string|null}  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'title' => 'Afwezig: '.$data['name'],
            'body' => RichText::fromPlainText($data['note'] ?? null),
            'absent_from' => CarbonImmutable::parse($data['absent_from'])->toDateString(),
            'absent_until' => isset($data['absent_until']) ? CarbonImmutable::parse($data['absent_until'])->toDateString() : null,
            'pinned' => false,
        ];
    }
}
