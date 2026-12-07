<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LanguageController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'is_active' => 'nullable|in:0,1',
            'is_default' => 'nullable|in:0,1',
        ]);
        $search = '%'.trim($request->input('search', '')).'%';
        $languages = Language::query()
            ->when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('code', 'like', $search)
                    ->orWhere('name', 'like', $search)
                    ->orWhere('name_en', 'like', $search)
                    ->orWhere('locale', 'like', $search);
            }))
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->input('is_active') === '1'))
            ->when($request->filled('is_default'), fn ($query) => $query->where('is_default', $request->input('is_default') === '1'))
            ->orderBy('sort_order')
            ->get();

        return view('admin.languages.index', compact('languages'));
    }

    public function create(): View
    {
        return view('admin.languages.form', ['language' => new Language]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Language::create($data);
        Cache::forget('languages:active');

        return redirect()->route('admin.languages.index')->with('success', 'Đã thêm ngôn ngữ.');
    }

    public function edit(Language $language): View
    {
        return view('admin.languages.form', compact('language'));
    }

    public function update(Request $request, Language $language): RedirectResponse
    {
        $language->update($this->validated($request, $language->id));
        Cache::forget('languages:active');

        return redirect()->route('admin.languages.index')->with('success', 'Đã cập nhật ngôn ngữ.');
    }

    public function destroy(Language $language): RedirectResponse
    {
        $language->delete();
        Cache::forget('languages:active');

        return back()->with('success', 'Đã xoá ngôn ngữ.');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => 'required|string|max:20|unique:languages,code,'.$ignoreId,
            'name' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'locale' => 'required|string|max:20|unique:languages,locale,'.$ignoreId,
            'direction' => 'required|in:ltr,rtl',
            'flag_icon' => 'nullable|string',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }
}
