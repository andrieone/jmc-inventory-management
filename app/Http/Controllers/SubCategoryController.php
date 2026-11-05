<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubCategoryRequest;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubCategoryController extends Controller
{
    /**
     * Display a paginated list of sub categories.
     */
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $subCategories = SubCategory::query()
            ->with('category:id,code,name')
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereHas('category', fn ($query) => $query->whereLike('name', "%{$search}%")),
            ))
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('sub-categories/index', [
            'subCategories' => $subCategories,
            'categories' => Category::query()->orderBy('name')->get(['id', 'code', 'name']),
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * Store a newly created sub category.
     */
    public function store(SubCategoryRequest $request): RedirectResponse
    {
        SubCategory::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sub kategori berhasil ditambahkan.']);

        return back();
    }

    /**
     * Update the given sub category.
     */
    public function update(SubCategoryRequest $request, SubCategory $subCategory): RedirectResponse
    {
        $subCategory->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sub kategori berhasil diperbarui.']);

        return back();
    }

    /**
     * Delete the given sub category when no incoming goods use it.
     */
    public function destroy(SubCategory $subCategory): RedirectResponse
    {
        if ($subCategory->incomingGoods()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Sub kategori sudah digunakan pada data barang masuk dan tidak dapat dihapus.']);

            return back();
        }

        $subCategory->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sub kategori berhasil dihapus.']);

        return back();
    }
}
