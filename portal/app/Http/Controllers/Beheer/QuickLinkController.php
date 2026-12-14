<?php

namespace App\Http\Controllers\Beheer;

use App\Http\Controllers\Controller;
use App\Models\QuickLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuickLinkController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('beheer/snelle-links', [
            'links' => QuickLink::query()->orderBy('position')->orderBy('id')->get(['id', 'title', 'url']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateLink($request);

        QuickLink::create([...$data, 'position' => (int) QuickLink::max('position') + 1]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Link toegevoegd.']);

        return to_route('admin.links.index');
    }

    public function update(Request $request, QuickLink $link): RedirectResponse
    {
        $link->update($this->validateLink($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Link opgeslagen.']);

        return to_route('admin.links.index');
    }

    public function move(Request $request, QuickLink $link): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $links = QuickLink::query()->orderBy('position')->orderBy('id')->get()->values();
        $index = $links->search(fn (QuickLink $item) => $item->is($link));
        $swap = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && $swap >= 0 && $swap < $links->count()) {
            $ordered = $links->all();
            [$ordered[$index], $ordered[$swap]] = [$ordered[$swap], $ordered[$index]];

            foreach ($ordered as $position => $item) {
                $item->update(['position' => $position]);
            }
        }

        return to_route('admin.links.index');
    }

    public function destroy(QuickLink $link): RedirectResponse
    {
        $link->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Link verwijderd.']);

        return to_route('admin.links.index');
    }

    /**
     * @return array{title: string, url: string}
     */
    private function validateLink(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:60'],
            'url' => ['required', 'string', 'max:2048'],
        ], [], ['title' => 'naam', 'url' => 'webadres']);

        $url = trim($data['url']);

        // Iemand typt vaak "www.voorbeeld.nl" zonder https://.
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) !== 1) {
            $url = 'https://'.$url;
        }

        validator(['url' => $url], ['url' => ['url:http,https']], [], ['url' => 'webadres'])->validate();

        return ['title' => $data['title'], 'url' => $url];
    }
}
