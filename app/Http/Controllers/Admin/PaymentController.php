<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,paid,failed,refunded',
            'method' => 'nullable|string|max:100',
        ]);
        $search = '%'.trim($request->input('search', '')).'%';
        $payments = Payment::with('order')
            ->when($request->filled('search'), function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('method', 'like', $search)
                        ->orWhere('transaction_code', 'like', $search)
                        ->orWhereHas('order', fn ($order) => $order->where('order_code', 'like', $search));
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('method'), fn ($query) => $query->where('method', $request->input('method')))
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $methods = Payment::query()->distinct()->orderBy('method')->pluck('method', 'method');

        return view('admin.payments.index', compact('payments', 'methods'));
    }

    public function updateStatus(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:pending,paid,failed,refunded']);
        $payment->update($data);

        return back()->with('success', 'Đã cập nhật trạng thái thanh toán.');
    }
}
