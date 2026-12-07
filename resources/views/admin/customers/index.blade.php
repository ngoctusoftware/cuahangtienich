@extends('admin.layouts.app')
@section('title', 'Khách hàng')
@section('content')
@php($bulkDeleteFormId = 'bulk-delete-customers')
@include('admin.partials.page-heading', ['title' => 'Quản lý khách hàng'])
<div class="panel">
    <div class="panel-header admin-list-toolbar">
        @include('admin.partials.list-search', [
            'placeholder' => 'Tìm theo tên, email hoặc số điện thoại...',
            'filters' => [
                ['name' => 'customer_group_id', 'placeholder' => 'Tất cả nhóm', 'options' => $groups->pluck('name', 'id')],
                ['name' => 'is_active', 'placeholder' => 'Tất cả trạng thái', 'options' => [1 => 'Hoạt động', 0 => 'Đã khóa']],
            ],
        ])
        <div class="admin-list-actions">
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#importExcelModal-customers"><i class="fas fa-file-import"></i> Import Excel</button>
            <a href="{{ route('admin.customers.create') }}" class="btn btn-admin-primary btn-sm" data-admin-create-modal><i class="fas fa-plus"></i> Thêm khách hàng</a>
        </div>
    </div>
    @include('admin.partials.bulk-delete-toolbar', ['formId' => $bulkDeleteFormId, 'routeName' => 'admin.customers.bulk-destroy'])
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th><input type="checkbox" class="form-check-input" data-bulk-select="{{ $bulkDeleteFormId }}" aria-label="Chọn tất cả trên trang"></th><th>Tên</th><th>Email</th><th>SĐT</th><th>Nhóm</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
                @foreach($customers as $c)
                    <tr>
                        <td><input type="checkbox" class="form-check-input" name="ids[]" value="{{ $c->id }}" form="{{ $bulkDeleteFormId }}" data-bulk-delete-form="{{ $bulkDeleteFormId }}" aria-label="Chọn khách hàng {{ $c->name }}"></td>
                        <td>{{ $c->name }}</td>
                        <td>{{ $c->email }}</td>
                        <td>{{ $c->phone }}</td>
                        <td>{{ $c->group?->name ?? '—' }}</td>
                        <td>{!! $c->is_active ? '<span class="badge bg-success">Hoạt động</span>' : '<span class="badge bg-secondary">Khoá</span>' !!}</td>
                        <td>
                            <a href="{{ route('admin.customers.edit', $c) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.customers.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('Xoá khách hàng này?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $customers->links() }}</div>
</div>
@php($importType = 'customers')
@include('admin.partials.excel-import-modal')
@endsection
