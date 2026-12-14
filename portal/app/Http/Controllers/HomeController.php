<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\QuickLink;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * De startpagina van het intranet: belangrijk nieuws, laatste berichten,
 * wie er vandaag afwezig is, snelle links en je eigen recente bestanden.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = now()->toDateString();

        $base = fn () => Post::query()
            ->visibleTo($user)
            ->with('category:id,name,admin_only,is_absence')
            ->withExists(['readers as read_by_user' => fn ($query) => $query->where('users.id', $user->id)]);

        $pinned = $base()->where('pinned', true)->latest()->limit(3)->get();

        $latest = $base()
            ->where('pinned', false)
            ->whereNull('absent_from')
            ->latest()
            ->latest('id')
            ->limit(6)
            ->get();

        $absences = $base()
            ->whereNotNull('absent_from')
            ->whereDate('absent_from', '<=', $today)
            ->where(fn (Builder $query) => $query->whereNull('absent_until')->orWhereDate('absent_until', '>=', $today))
            ->orderBy('absent_from')
            ->get();

        $unread = $base()
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $user->id))
            ->where('created_at', '>=', $user->created_at)
            ->whereDoesntHave('readers', fn ($query) => $query->where('users.id', $user->id))
            ->count();

        return Inertia::render('start', [
            'pinned' => $pinned->map(fn (Post $post) => $this->card($post, $user)),
            'latest' => $latest->map(fn (Post $post) => $this->card($post, $user)),
            'absences' => $absences->map(fn (Post $post) => [
                'id' => $post->id,
                'name' => str($post->title)->after('Afwezig: ')->toString(),
                'absent_from' => $post->absent_from->toDateString(),
                'absent_until' => $post->absent_until?->toDateString(),
            ]),
            'unreadCount' => $unread,
            'quickLinks' => QuickLink::query()->orderBy('position')->orderBy('id')->get(['id', 'title', 'url']),
            'recentFiles' => $user->files()->latest()->limit(4)->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Post $post, User $user): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'excerpt' => str(RichText::toPlainText($post->body))->limit(140)->toString(),
            'category' => $post->category,
            'is_new' => ! $post->read_by_user
                && $post->user_id !== $user->id
                && $post->created_at->greaterThanOrEqualTo($user->created_at),
            'created_at' => $post->created_at,
        ];
    }
}
