@extends('admin.layouts.app')
@section('title', 'Đơn hàng')
@section('content')
@include('admin.partials.page-heading', ['title' => 'Danh sách đơn hàng'])
<div class="panel">
    <div class="panel-header admin-list-toolbar">
        @include('admin.partials.list-search', [
            'placeholder' => 'Tìm theo mã đơn, khách nhận hoặc số điện thoại...',
            'fields' => [
                ['name' => 'date_from', 'type' => 'date', 'label' => 'Từ ngày'],
                ['name' => 'date_to', 'type' => 'date', 'label' => 'Đến ngày'],
            ],
            'filters' => [
                ['name' => 'status', 'placeholder' => 'Tất cả trạng thái', 'options' => ['pending' => 'Chờ xử lý', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã huỷ']],
            ],
        ])
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Mã đơn</th><th>Khách nhận</th><th>SĐT</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td>{{ $order->order_code }}</td>
                        <td>{{ $order->receiver_name }}</td>
                        <td>{{ $order->receiver_phone }}</td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ number_format($order->total) }}₫</td>
                        <td>{{ $order->payment_method }}</td>
                        <td><span class="badge bg-info">{{ $order->status }}</span></td>
                        <td><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $orders->links() }}</div>
</div>
@endsection
