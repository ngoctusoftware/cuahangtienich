@extends('admin.layouts.app')
@section('title', 'Nhóm đối tác')
@section('content')
@php($bulkDeleteFormId = 'bulk-delete-partner-groups')
@include('admin.partials.page-heading', ['title' => 'Quản lý nhóm đối tác'])
<div class="panel">
    <div class="panel-header admin-list-toolbar">
        @include('admin.partials.list-search', ['placeholder' => 'Tìm theo mã, tên hoặc ghi chú nhóm đối tác...'])
        <div class="admin-list-actions">
            <div class="dropdown">
                <button type="button" class="btn btn-outline-success btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-file-excel"></i> Xuất Excel
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('admin.partner-groups.export.current', request()->query()) }}"><i class="fas fa-list me-2"></i>Xuất danh sách hiện tại</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.partner-groups.export.all') }}"><i class="fas fa-layer-group me-2"></i>Xuất tất cả danh sách</a></li>
                </ul>
            </div>
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#importExcelModal-partner-groups">
                <i class="fas fa-file-import"></i> Import Excel
            </button>
            <a href="{{ route('admin.partner-groups.create') }}" class="btn btn-admin-primary btn-sm" data-admin-create-modal>
                <i class="fas fa-plus"></i> Thêm nhóm
            </a>
        </div>
    </div>
    @include('admin.partials.bulk-delete-toolbar', ['formId' => $bulkDeleteFormId, 'routeName' => 'admin.partner-groups.bulk-destroy'])
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th><input type="checkbox" class="form-check-input" data-bulk-select="{{ $bulkDeleteFormId }}" aria-label="Chọn tất cả trên trang"></th>
                    <th>Mã nhóm đối tác</th>
                    <th>Tên nhóm đối tác</th>
                    <th>Số đối tác</th>
                    <th>Ghi chú</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($groups as $group)
                    <tr>
                        <td><input type="checkbox" class="form-check-input" name="ids[]" value="{{ $group->id }}" form="{{ $bulkDeleteFormId }}" data-bulk-delete-form="{{ $bulkDeleteFormId }}" aria-label="Chọn nhóm {{ $group->name }}"></td>
                        <td>{{ $group->code }}</td>
                        <td>{{ $group->name }}</td>
                        <td>{{ $group->partners_count }}</td>
                        <td>{{ $group->notes ?? '—' }}</td>
                        <td class="text-nowrap">
                            <a href="{{ route('admin.partner-groups.edit', $group) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.partner-groups.destroy', $group) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa nhóm đối tác này?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Chưa có nhóm đối tác nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3">{{ $groups->links('pagination::bootstrap-5') }}</div>
</div>
@php($importType = 'partner-groups')
@include('admin.partials.excel-import-modal')
@endsection
