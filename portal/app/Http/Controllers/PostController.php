<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostController extends Controller
{
    /**
     * The list of messages (berichten), newest first.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $categories = Category::query()->visibleTo($user)->orderBy('name')->get(['id', 'name', 'admin_only']);

        $selected = $request->integer('categorie') ?: null;

        $posts = Post::query()
            ->visibleTo($user)
            ->when($selected, fn ($query) => $query->where('category_id', $selected))
            ->with('category:id,name,admin_only,is_absence')
            ->withCount(['attachments', 'recipients'])
            ->withExists(['readers as read_by_user' => fn ($query) => $query->where('users.id', $user->id)])
            ->orderByDesc('pinned')
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Post $post) => [
                'id' => $post->id,
                'title' => $post->title,
                'excerpt' => str(RichText::toPlainText($post->body))->limit(160)->toString(),
                'category' => $post->category,
                'attachments_count' => $post->attachments_count,
                'pinned' => $post->pinned,
                'is_private' => $post->is_private,
                'is_new' => $this->isNew($post, $user),
                'absent_from' => $post->absent_from?->toDateString(),
                'absent_until' => $post->absent_until?->toDateString(),
                'created_at' => $post->created_at,
            ]);

        return Inertia::render('berichten/index', [
            'posts' => $posts,
            'categories' => $categories,
            'selectedCategory' => $selected,
        ]);
    }

    public function show(Request $request, Post $post): Response
    {
        abort_unless($post->isVisibleTo($request->user()), 404);

        $post->markAsReadBy($request->user());
        $post->load(['category:id,name,admin_only,is_absence', 'author:id,name', 'attachments', 'recipients:id,name']);

        return Inertia::render('berichten/show', [
            'post' => $post,
            'canManage' => $post->isManageableBy($request->user()),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('berichten/form', [
            'post' => null,
            ...$this->formOptions($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePost($request);

        $post = Post::create([
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'body' => RichText::sanitize($data['body'] ?? null),
            'pinned' => $request->user()->is_admin && $request->boolean('pinned'),
            'is_private' => $this->isPrivate($data),
            'user_id' => $request->user()->id,
        ]);

        $post->recipients()->sync($this->recipientIds($request, $data));

        $this->storeAttachments($post, $request->file('attachments', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bericht geplaatst.']);

        return to_route('posts.show', $post);
    }

    public function edit(Request $request, Post $post): Response|RedirectResponse
    {
        Gate::authorize('manage-post', $post);

        if ($post->absent_from !== null) {
            return to_route('absences.edit', $post);
        }

        $post->load('attachments');

        return Inertia::render('berichten/form', [
            'post' => [...$post->toArray(), 'recipient_ids' => $post->recipients()->pluck('users.id')],
            ...$this->formOptions($request->user()),
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('manage-post', $post);

        // Ziekmeldingen have their own form.
        if ($post->absent_from !== null) {
            return to_route('absences.edit', $post);
        }

        $data = $this->validatePost($request);

        $post->update([
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'body' => RichText::sanitize($data['body'] ?? null),
            'pinned' => $request->user()->is_admin ? $request->boolean('pinned') : $post->pinned,
            'is_private' => $this->isPrivate($data),
        ]);

        $post->recipients()->sync($this->recipientIds($request, $data));

        $this->storeAttachments($post, $request->file('attachments', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bericht opgeslagen.']);

        return to_route('posts.show', $post);
    }

    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('manage-post', $post);

        $post->attachments->each->delete();
        $post->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bericht verwijderd.']);

        return to_route('posts.index');
    }

    /**
     * Download an attachment, but only when the user may read the message.
     */
    public function downloadAttachment(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->post->isVisibleTo($request->user()), 404);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->name);
    }

    public function destroyAttachment(Attachment $attachment): RedirectResponse
    {
        Gate::authorize('manage-post', $attachment->post);

        $attachment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bijlage verwijderd.']);

        return back();
    }

    /**
     * A post is "nieuw" for a user when it appeared after their account was made,
     * someone else wrote it and they have not opened it yet.
     */
    private function isNew(Post $post, User $user): bool
    {
        return ! $post->read_by_user
            && $post->user_id !== $user->id
            && $post->created_at->greaterThanOrEqualTo($user->created_at);
    }

    /**
     * Categories this user may post in, and the people a post can be addressed to.
     *
     * @return array<string, mixed>
     */
    private function formOptions(User $user): array
    {
        return [
            'categories' => Category::query()->visibleTo($user)->where('is_absence', false)->orderBy('name')->get(['id', 'name', 'admin_only', 'is_absence']),
            'people' => User::query()
                ->whereKeyNot($user->id)
                ->where('role', '!=', User::ROLE_ADMIN)
                ->orderBy('name')
                ->get(['id', 'name', 'deactivated_at'])
                ->map(fn (User $person) => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'is_active' => $person->is_active,
                ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isPrivate(array $data): bool
    {
        return ($data['audience'] ?? 'iedereen') === 'selectie';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function recipientIds(Request $request, array $data): array
    {
        if (($data['audience'] ?? 'iedereen') !== 'selectie') {
            return [];
        }

        return collect($data['recipients'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $request->user()->id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array{category_id: int, title: string, body?: string|null, audience?: string, recipients?: array<int, int>}
     */
    private function validatePost(Request $request): array
    {
        $category = Rule::exists('categories', 'id');

        // Ziekmeldingen go through their own form (with dates and without a reason).
        $category->where('is_absence', false);

        if (! $request->user()->is_admin) {
            $category->where('admin_only', false);
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:100000'],
            'category_id' => ['required', 'integer', $category],
            'pinned' => ['boolean'],
            'audience' => ['nullable', Rule::in(['iedereen', 'selectie'])],
            'recipients' => ['required_if:audience,selectie', 'array'],
            'recipients.*' => ['integer', Rule::exists('users', 'id')],
            'attachments' => ['nullable', 'array', 'max:20'],
            'attachments.*' => ['file', 'max:51200'],
        ], [], [
            'title' => 'titel',
            'body' => 'tekst',
            'category_id' => 'categorie',
            'audience' => 'lezers',
            'recipients' => 'personen',
            'attachments.*' => 'bijlage',
        ], [
            'recipients.required_if' => 'Kies minstens één persoon die dit bericht mag lezen.',
        ]);
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeAttachments(Post $post, array $files): void
    {
        foreach ($files as $file) {
            $post->attachments()->create([
                'name' => $file->getClientOriginalName(),
                'path' => $file->store('bijlagen', 'local'),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }
}
