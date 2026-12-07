<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,confirmed,shipping,completed,cancelled',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d',
        ]);
        $search = '%'.trim($filters['search'] ?? '').'%';
        $orders = Order::with('customer')
            ->when(! empty($filters['search']), function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('order_code', 'like', $search)
                        ->orWhere('receiver_name', 'like', $search)
                        ->orWhere('receiver_phone', 'like', $search)
                        ->orWhere('receiver_address', 'like', $search)
                        ->orWhere('payment_method', 'like', $search)
                        ->orWhereHas('customer', fn ($customer) => $customer
                            ->where('name', 'like', $search)
                            ->orWhere('phone', 'like', $search)
                            ->orWhere('email', 'like', $search));
                });
            })
            ->when(! empty($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when(! empty($filters['date_from']), fn ($query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($query) => $query->whereDate('created_at', '<=', $filters['date_to']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load('items.product', 'payment', 'customer');

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:pending,confirmed,shipping,completed,cancelled']);
        $order->update($data);

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng.');
    }
}
