<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Language;
use App\Repositories\Eloquent\Concerns\HandlesTaggedCache;
use App\Services\ExcelImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryController extends Controller
{
    use HandlesTaggedCache;

    public function downloadTemplate(ExcelImportService $excel): mixed
    {
        return $excel->downloadTemplate('categories');
    }

    public function import(Request $request, ExcelImportService $excel): JsonResponse|RedirectResponse
    {
        $request->validate(['file' => 'required|file|extensions:xls,xlsx,csv|max:10240']);
        $count = $excel->import('categories', $request->file('file'));

        if ($request->expectsJson()) {
            return response()->json(['imported_count' => $count]);
        }

        return back()->with('success', "Đã import {$count} danh mục.");
    }

    public function exportCurrent(Request $request, ExcelImportService $excel): StreamedResponse
    {
        $page = $request->integer('page', 1);
        $categories = $this->categoryQuery($request)->orderBy('sort_order')->paginate(15, ['*'], 'page', $page)->getCollection();

        return $excel->exportCategories($categories, 'categories-page-'.$page.'.xls');
    }

    public function exportAll(ExcelImportService $excel): StreamedResponse
    {
        $categories = Category::with('translations', 'parent.translations')->orderBy('sort_order')->get();

        return $excel->exportCategories($categories, 'categories-all.xls');
    }

    public function index(Request $request): View
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'parent_id' => 'nullable|integer|exists:categories,id',
            'is_active' => 'nullable|in:0,1',
        ]);
        $categories = $this->categoryQuery($request)->orderBy('sort_order')->paginate(15)->withQueryString();
        $parents = Category::with('translations')->orderBy('sort_order')->get();

        return view('admin.categories.index', compact('categories', 'parents'));
    }

    protected function categoryQuery(Request $request): Builder
    {
        $search = '%'.trim($request->input('search', '')).'%';

        return Category::with('translations', 'parent.translations')
            ->when($request->filled('search'), function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('translations', fn (Builder $translations) => $translations->where('name', 'like', $search))
                        ->orWhereHas('parent.translations', fn (Builder $translations) => $translations->where('name', 'like', $search));
                });
            })
            ->when($request->filled('parent_id'), fn (Builder $query) => $query->where('parent_id', $request->input('parent_id')))
            ->when($request->filled('is_active'), fn (Builder $query) => $query->where('is_active', $request->input('is_active') === '1'));
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category,
            'languages' => Language::where('is_active', true)->get(),
            'parents' => Category::with('translations')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $category = Category::create([
            'parent_id' => $data['parent_id'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncTranslations($category, $data['translations']);
        $this->forgetCache();

        return redirect()->route('admin.categories.index')->with('success', 'Đã thêm danh mục.');
    }

    public function edit(Category $category): View
    {
        $category->load('translations');

        return view('admin.categories.form', [
            'category' => $category,
            'languages' => Language::where('is_active', true)->get(),
            'parents' => Category::where('id', '!=', $category->id)->with('translations')->get(),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request);
        $category->update([
            'parent_id' => $data['parent_id'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncTranslations($category, $data['translations']);
        $this->forgetCache();

        return redirect()->route('admin.categories.index')->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();
        $this->forgetCache();

        return back()->with('success', 'Đã xoá danh mục.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|distinct|exists:categories,id',
        ]);
        $deleted = Category::whereKey($data['ids'])->delete();
        $this->forgetCache();

        return back()->with('success', "Đã xoá {$deleted} danh mục.");
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'sort_order' => 'nullable|integer',
            'translations' => 'required|array',
            'translations.*.name' => 'required|string|max:255',
        ]);
    }

    // Lưu tên/slug/mô tả theo từng ngôn ngữ (bảng category_translations)
    protected function syncTranslations(Category $category, array $translations): void
    {
        foreach ($translations as $languageId => $trans) {
            if (empty($trans['name'])) {
                continue;
            }
            $category->translations()->updateOrCreate(
                ['language_id' => $languageId],
                [
                    'name' => $trans['name'],
                    'slug' => Str::slug($trans['name']),
                    'description' => $trans['description'] ?? null,
                ]
            );
        }
    }

    protected function forgetCache(): void
    {
        $this->flushTagged(['categories', 'products']);
    }
}
