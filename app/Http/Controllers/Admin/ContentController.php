<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Language;
use App\Repositories\Eloquent\Concerns\HandlesTaggedCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

// Quản lý nội dung tĩnh: banner trang chủ, giới thiệu, tin tức, chính sách...
class ContentController extends Controller
{
    use HandlesTaggedCache;

    public function index(Request $request): View
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:100',
            'is_active' => 'nullable|in:0,1',
        ]);
        $search = '%'.trim($request->input('search', '')).'%';
        $contents = Content::with('translations')
            ->when($request->filled('search'), function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('key', 'like', $search)
                        ->orWhere('type', 'like', $search)
                        ->orWhereHas('translations', fn ($translations) => $translations
                            ->where('title', 'like', $search)
                            ->orWhere('body', 'like', $search));
                });
            })
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->input('type')))
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->input('is_active') === '1'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.contents.index', [
            'contents' => $contents,
            'types' => Content::query()->distinct()->orderBy('type')->pluck('type', 'type'),
        ]);
    }

    public function create(): View
    {
        return view('admin.contents.form', ['content' => new Content, 'languages' => Language::where('is_active', true)->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $content = Content::create([
            'key' => $data['key'],
            'type' => $data['type'],
            'rating' => $data['rating'] ?? 5,
            'is_active' => $request->boolean('is_active'),
            'image' => $request->hasFile('image') ? $request->file('image')->store('contents', 'public') : null,
        ]);

        $this->syncTranslations($content, $data['translations']);
        $this->flushTagged(['contents']);

        return redirect()->route('admin.contents.index')->with('success', 'Đã thêm nội dung.');
    }

    public function edit(Content $content): View
    {
        $content->load('translations');

        return view('admin.contents.form', ['content' => $content, 'languages' => Language::where('is_active', true)->get()]);
    }

    public function update(Request $request, Content $content): RedirectResponse
    {
        $data = $this->validated($request, $content->id);

        $content->update([
            'key' => $data['key'],
            'type' => $data['type'],
            'rating' => $data['rating'] ?? 5,
            'is_active' => $request->boolean('is_active'),
            'image' => $request->hasFile('image') ? $request->file('image')->store('contents', 'public') : $content->image,
        ]);

        $this->syncTranslations($content, $data['translations']);
        $this->flushTagged(['contents']);

        return redirect()->route('admin.contents.index')->with('success', 'Đã cập nhật nội dung.');
    }

    public function destroy(Content $content): RedirectResponse
    {
        $content->delete();
        $this->flushTagged(['contents']);

        return back()->with('success', 'Đã xoá nội dung.');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'key' => 'required|string|unique:contents,key,'.$ignoreId,
            'type' => 'required|in:page,block,news,testimonial',
            'rating' => 'nullable|integer|min:1|max:5',
            'image' => 'nullable|image|max:2048',
            'translations' => 'required|array',
            'translations.*.title' => 'required|string|max:255',
        ]);
    }

    protected function syncTranslations(Content $content, array $translations): void
    {
        foreach ($translations as $languageId => $trans) {
            if (empty($trans['title'])) {
                continue;
            }
            $content->translations()->updateOrCreate(
                ['language_id' => $languageId],
                ['title' => $trans['title'], 'slug' => Str::slug($trans['title']), 'body' => $trans['body'] ?? null]
            );
        }
    }
}
