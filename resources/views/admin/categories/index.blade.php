@extends('admin.layouts.app')
@section('title', 'Danh mục')
@section('content')
@php($bulkDeleteFormId = 'bulk-delete-categories')
@include('admin.partials.page-heading', ['title' => 'Quản lý danh mục'])
<div class="panel">
    <div class="panel-header admin-list-toolbar">
        @include('admin.partials.list-search', [
            'placeholder' => 'Tìm theo tên danh mục hoặc danh mục cha...',
            'filters' => [
                ['name' => 'parent_id', 'placeholder' => 'Tất cả danh mục cha', 'options' => $parents->mapWithKeys(fn ($parent) => [$parent->id => $parent->translation()?->name ?? 'Danh mục '.$parent->id])],
                ['name' => 'is_active', 'placeholder' => 'Tất cả trạng thái', 'options' => [1 => 'Hoạt động', 0 => 'Không hoạt động']],
            ],
        ])
        <div class="admin-list-actions">
            <div class="dropdown">
                <button type="button" class="btn btn-outline-success btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-file-excel"></i> Xuất Excel
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('admin.categories.export.current', request()->query()) }}"><i class="fas fa-list me-2"></i>Xuất danh sách hiện tại</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.categories.export.all') }}"><i class="fas fa-layer-group me-2"></i>Xuất tất cả danh sách</a></li>
                </ul>
            </div>
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#importExcelModal-categories"><i class="fas fa-file-import"></i> Import Excel</button>
            <a href="{{ route('admin.categories.create') }}" class="btn btn-admin-primary btn-sm" data-admin-create-modal><i class="fas fa-plus"></i> Thêm danh mục</a>
        </div>
    </div>
    @include('admin.partials.bulk-delete-toolbar', ['formId' => $bulkDeleteFormId, 'routeName' => 'admin.categories.bulk-destroy'])
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th width="20"><input type="checkbox" class="form-check-input" data-bulk-select="{{ $bulkDeleteFormId }}" aria-label="Chọn tất cả trên trang"></th>
                    <th class="text-center" width="30">#</th>
                    <th>Tên</th>
                    <th>Danh mục cha</th>
                    <!-- <th>Thứ tự</th> -->
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($categories as $cat)
                    <tr>
                        <td><input type="checkbox" class="form-check-input" name="ids[]" value="{{ $cat->id }}" form="{{ $bulkDeleteFormId }}" data-bulk-delete-form="{{ $bulkDeleteFormId }}" aria-label="Chọn danh mục {{ $cat->translation()?->name }}"></td>
                        <td class="text-center">{{ $categories->firstItem() + $loop->index }}</td>
                        <td>{{ $cat->translation()?->name }}</td>
                        <td>{{ $cat->parent?->translation()?->name ?? '—' }}</td>
                        <!-- <td>{{ $cat->sort_order }}</td> -->
                        <td>{!! $cat->is_active ? '<span class="badge bg-success rounded-5">Hoạt động</span>' : '<span class="badge bg-danger">Không hoạt động</span>' !!}</td>
                        <td>
                            <a href="{{ route('admin.categories.edit', $cat) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="d-inline" onsubmit="return confirm('Xoá danh mục này?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-3">{{ $categories->links('pagination::bootstrap-5') }}</div>
</div>
@php($importType = 'categories')
@include('admin.partials.excel-import-modal')
@endsection
