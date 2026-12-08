<?php

namespace App\Http\Controllers;

use App\Domain\Transactions\Services\CategoryService;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request, CategoryService $categoryService): Response
    {
        $user = $request->user();
        $categoryService->ensureDefaults($user);

        $categories = $user->categories()
            ->orderBy('is_archived')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function store(StoreCategoryRequest $request, CategoryService $categoryService): RedirectResponse
    {
        $categoryService->createCategory($request->user(), $request->validated());

        return back()->with('status', 'Category created.');
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category,
        CategoryService $categoryService,
    ): RedirectResponse {
        $this->authorize('update', $category);

        $categoryService->updateCategory($request->user(), $category, $request->validated());

        return back()->with('status', 'Category updated.');
    }

    public function archive(Request $request, Category $category, CategoryService $categoryService): RedirectResponse
    {
        $this->authorize('update', $category);

        $archived = $request->boolean('archived', ! $category->is_archived);
        $categoryService->setArchived($request->user(), $category, $archived);

        return back()->with('status', $archived ? 'Category archived.' : 'Category restored.');
    }
}
