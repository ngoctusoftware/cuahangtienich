<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Services\ExcelImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function downloadTemplate(ExcelImportService $excel): mixed
    {
        return $excel->downloadTemplate('customers');
    }

    public function import(Request $request, ExcelImportService $excel): JsonResponse|RedirectResponse
    {
        $request->validate(['file' => 'required|file|extensions:xls,xlsx,csv|max:10240']);
        $count = $excel->import('customers', $request->file('file'));

        if ($request->expectsJson()) {
            return response()->json(['imported_count' => $count]);
        }

        return back()->with('success', "Đã import {$count} khách hàng.");
    }

    public function index(Request $request): View
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'customer_group_id' => 'nullable|integer|exists:customer_groups,id',
            'is_active' => 'nullable|in:0,1',
        ]);
        $search = '%'.trim($request->input('search', '')).'%';
        $customers = Customer::with('group')
            ->when($request->filled('search'), function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search)
                        ->orWhere('phone', 'like', $search);
                });
            })
            ->when($request->filled('customer_group_id'), fn ($query) => $query->where('customer_group_id', $request->input('customer_group_id')))
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->input('is_active') === '1'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'groups' => CustomerGroup::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.customers.form', ['customer' => new Customer, 'groups' => CustomerGroup::all()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:customers,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|min:6',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
            'is_active' => 'nullable|boolean',
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active');

        Customer::create($data);

        return redirect()->route('admin.customers.index')->with('success', 'Đã thêm khách hàng.');
    }

    public function edit(Customer $customer): View
    {
        return view('admin.customers.form', ['customer' => $customer, 'groups' => CustomerGroup::all()]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:customers,email,'.$customer->id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|min:6',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
            'is_active' => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $customer->update($data);

        return redirect()->route('admin.customers.index')->with('success', 'Đã cập nhật khách hàng.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return back()->with('success', 'Đã xoá khách hàng.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|distinct|exists:customers,id',
        ]);
        $deleted = Customer::whereKey($data['ids'])->delete();

        return back()->with('success', "Đã xoá {$deleted} khách hàng.");
    }
}
