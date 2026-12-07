<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\PartnerGroup;
use App\Services\ExcelImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerController extends Controller
{
    public function downloadTemplate(ExcelImportService $excel): StreamedResponse
    {
        return $excel->downloadTemplate('partners');
    }

    public function import(Request $request, ExcelImportService $excel): JsonResponse|RedirectResponse
    {
        $request->validate(['file' => 'required|file|extensions:xls,xlsx,csv|max:10240']);
        $count = $excel->import('partners', $request->file('file'));

        if ($request->expectsJson()) {
            return response()->json(['imported_count' => $count]);
        }

        return back()->with('success', "Đã import {$count} đối tác.");
    }

    public function exportCurrent(Request $request, ExcelImportService $excel): StreamedResponse
    {
        $page = $request->integer('page', 1);
        $partners = $this->partnerQuery($request)->orderBy('name')->paginate(15, ['*'], 'page', $page)->getCollection();

        return $excel->exportPartners($partners, 'partners-page-'.$page.'.xls');
    }

    public function exportAll(ExcelImportService $excel): StreamedResponse
    {
        return $excel->exportPartners(Partner::orderBy('name')->get(), 'partners-all.xls');
    }

    public function index(Request $request): View
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'partner_group_id' => 'nullable|integer|exists:partner_groups,id',
            'is_active' => 'nullable|in:0,1',
        ]);
        $partners = $this->partnerQuery($request)
            ->withCount('products')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        $partnerGroups = PartnerGroup::orderBy('name')->get();

        return view('admin.partners.index', compact('partners', 'partnerGroups'));
    }

    protected function partnerQuery(Request $request): Builder
    {
        $search = '%'.trim($request->input('search', '')).'%';

        return Partner::with('partnerGroup')
            ->when($request->filled('search'), function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', $search)
                        ->orWhere('partner_group_code', 'like', $search)
                        ->orWhere('contact_name', 'like', $search)
                        ->orWhere('phone', 'like', $search)
                        ->orWhere('email', 'like', $search)
                        ->orWhereHas('partnerGroup', fn (Builder $group) => $group
                            ->where('code', 'like', $search)
                            ->orWhere('name', 'like', $search));
                });
            })
            ->when($request->filled('partner_group_id'), fn (Builder $query) => $query->where('partner_group_id', $request->input('partner_group_id')))
            ->when($request->filled('is_active'), fn (Builder $query) => $query->where('is_active', $request->input('is_active') === '1'));
    }

    public function create(): View
    {
        return view('admin.partners.form', [
            'partner' => new Partner,
            'partnerGroups' => PartnerGroup::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->normalizePartnerGroup($data);
        $data['is_active'] = $request->boolean('is_active');
        Partner::create($data);

        return redirect()->route('admin.partners.index')->with('success', 'Đã thêm đối tác.');
    }

    public function edit(Partner $partner): View
    {
        return view('admin.partners.form', [
            'partner' => $partner,
            'partnerGroups' => PartnerGroup::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $data = $this->validated($request);
        $this->normalizePartnerGroup($data);
        $data['is_active'] = $request->boolean('is_active');
        $partner->update($data);

        return redirect()->route('admin.partners.index')->with('success', 'Đã cập nhật đối tác.');
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        if ($partner->products()->exists()) {
            return back()->withErrors(['partner' => 'Không thể xóa đối tác đang được gắn với sản phẩm.']);
        }

        $partner->delete();

        return back()->with('success', 'Đã xóa đối tác.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|distinct|exists:partners,id',
        ]);

        if (Partner::whereKey($data['ids'])->whereHas('products')->exists()) {
            return back()->withErrors(['ids' => 'Không thể xóa đối tác đang được gắn với sản phẩm.']);
        }

        $deleted = Partner::whereKey($data['ids'])->delete();

        return back()->with('success', "Đã xóa {$deleted} đối tác.");
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'partner_group_id' => 'nullable|integer|exists:partner_groups,id',
            'partner_group_code' => 'nullable|string|max:100|exists:partner_groups,code',
            'zalo_telegram_link' => 'nullable|string|max:2048',
            'contact_name' => 'nullable|string|max:255',
            'telegram_support_link' => 'nullable|string|max:2048',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:2000',
            'is_active' => 'nullable|boolean',
        ]);
    }

    protected function normalizePartnerGroup(array &$data): void
    {
        $partnerGroup = null;
        if (! empty($data['partner_group_id'])) {
            $partnerGroup = PartnerGroup::find((int) $data['partner_group_id']);
        } elseif (! empty($data['partner_group_code'])) {
            $partnerGroup = PartnerGroup::where('code', $data['partner_group_code'])->first();
        }

        $data['partner_group_id'] = $partnerGroup?->id;
        $data['partner_group_code'] = $partnerGroup?->code;
    }
}
