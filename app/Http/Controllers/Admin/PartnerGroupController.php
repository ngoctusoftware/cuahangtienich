<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerGroup;
use App\Services\ExcelImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerGroupController extends Controller
{
    public function downloadTemplate(ExcelImportService $excel): StreamedResponse
    {
        return $excel->downloadTemplate('partner-groups');
    }

    public function import(Request $request, ExcelImportService $excel): JsonResponse|RedirectResponse
    {
        $request->validate(['file' => 'required|file|extensions:xls,xlsx,csv|max:10240']);
        $count = $excel->import('partner-groups', $request->file('file'));

        if ($request->expectsJson()) {
            return response()->json(['imported_count' => $count]);
        }

        return back()->with('success', "Đã import {$count} nhóm đối tác.");
    }

    public function exportCurrent(Request $request, ExcelImportService $excel): StreamedResponse
    {
        $page = $request->integer('page', 1);
        $groups = $this->partnerGroupQuery($request)->orderBy('name')->paginate(15, ['*'], 'page', $page)->getCollection();

        return $excel->exportPartnerGroups($groups, 'partner-groups-page-'.$page.'.xls');
    }

    public function exportAll(ExcelImportService $excel): StreamedResponse
    {
        return $excel->exportPartnerGroups(PartnerGroup::orderBy('name')->get(), 'partner-groups-all.xls');
    }

    public function index(Request $request): View
    {
        $request->validate(['search' => 'nullable|string|max:255']);

        return view('admin.partner-groups.index', [
            'groups' => $this->partnerGroupQuery($request)
                ->withCount('partners')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    protected function partnerGroupQuery(Request $request): Builder
    {
        $search = '%'.trim($request->input('search', '')).'%';

        return PartnerGroup::query()
            ->when($request->filled('search'), fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $query->where('code', 'like', $search)
                    ->orWhere('name', 'like', $search)
                    ->orWhere('notes', 'like', $search);
            }));
    }

    public function create(): View
    {
        return view('admin.partner-groups.form', ['group' => new PartnerGroup]);
    }

    public function store(Request $request): RedirectResponse
    {
        PartnerGroup::create($this->validated($request));

        return redirect()->route('admin.partner-groups.index')->with('success', 'Đã thêm nhóm đối tác.');
    }

    public function edit(PartnerGroup $partnerGroup): View
    {
        return view('admin.partner-groups.form', ['group' => $partnerGroup]);
    }

    public function update(Request $request, PartnerGroup $partnerGroup): RedirectResponse
    {
        $partnerGroup->update($this->validated($request, $partnerGroup));

        return redirect()->route('admin.partner-groups.index')->with('success', 'Đã cập nhật nhóm đối tác.');
    }

    public function destroy(PartnerGroup $partnerGroup): RedirectResponse
    {
        if ($partnerGroup->partners()->exists()) {
            return back()->withErrors(['partner_group' => 'Không thể xóa nhóm đối tác đang được gắn với đối tác.']);
        }

        $partnerGroup->delete();

        return back()->with('success', 'Đã xóa nhóm đối tác.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|distinct|exists:partner_groups,id',
        ]);

        if (PartnerGroup::whereKey($data['ids'])->whereHas('partners')->exists()) {
            return back()->withErrors(['ids' => 'Không thể xóa nhóm đối tác đang được gắn với đối tác.']);
        }

        $deleted = PartnerGroup::whereKey($data['ids'])->delete();

        return back()->with('success', "Đã xóa {$deleted} nhóm đối tác.");
    }

    protected function validated(Request $request, ?PartnerGroup $partnerGroup = null): array
    {
        $codeRule = 'required|string|max:100|unique:partner_groups,code';
        if ($partnerGroup !== null) {
            $codeRule .= ','.$partnerGroup->id;
        }

        return $request->validate([
            'code' => $codeRule,
            'name' => 'required|string|max:255',
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}
