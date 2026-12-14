<?php

namespace App\Http\Controllers\Beheer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('beheer/categorieen', [
            'categories' => Category::query()->withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validateCategory($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categorie toegevoegd.']);

        return to_route('admin.categories.index');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validateCategory($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categorie opgeslagen.']);

        return to_route('admin.categories.index');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->posts()->exists()) {
            return back()->withErrors(['category' => 'Deze categorie heeft nog berichten. Verplaats of verwijder die eerst.']);
        }

        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categorie verwijderd.']);

        return to_route('admin.categories.index');
    }

    /**
     * @return array{name: string, admin_only: bool}
     */
    private function validateCategory(Request $request): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'admin_only' => ['boolean'],
        ], [], ['name' => 'naam']);

        return [
            'name' => $request->string('name')->toString(),
            'admin_only' => $request->boolean('admin_only'),
        ];
    }
}
