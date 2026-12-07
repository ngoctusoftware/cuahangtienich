@extends('admin.layouts.app')
@section('title', 'Menu header')
@section('content')
    @include('admin.partials.page-heading', ['title' => 'Quản lý menu header'])
    <div class="panel">
        <div class="panel-header admin-list-toolbar">
            @include('admin.partials.list-search', [
                'placeholder' => 'Tìm theo key, nhãn hoặc liên kết...',
                'filters' => [
                    ['name' => 'link_type', 'placeholder' => 'Tất cả kiểu liên kết', 'options' => $linkTypes],
                    ['name' => 'is_category', 'placeholder' => 'Danh mục và liên kết', 'options' => [1 => 'Danh mục sản phẩm', 0 => 'Liên kết khác']],
                    ['name' => 'is_active', 'placeholder' => 'Tất cả trạng thái', 'options' => [1 => 'Hiển thị', 0 => 'Ẩn']],
                ],
            ])
            <div class="admin-list-actions">
            <a href="{{ route('admin.header-menu.create') }}" class="btn btn-admin-primary btn-sm" data-admin-create-modal><i
                    class="fas fa-plus"></i> Thêm mục menu</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Key</th>
                        <th>Nhãn hiện tại</th>
                        <th>Kiểu liên kết</th>
                        <th>Thứ tự</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($menuItems as $item)
                        <tr>
                            <td>{{ $item->key }}</td>
                            <td><i class="{{ $item->icon }} me-1"></i>{{ $item->translation()?->label }}</td>
                            <td>{{ $item->is_category ? 'Danh mục sản phẩm' : strtoupper($item->link_type) }}</td>
                            <td>{{ $item->sort_order }}</td>
                            <td>{!! $item->is_active ? '<span class="badge bg-success">Hiển thị</span>' : '<span class="badge bg-secondary">Ẩn</span>' !!}
                            </td>
                            <td>
                                <a href="{{ route('admin.header-menu.edit', $item) }}" class="btn btn-sm btn-outline-primary"><i
                                        class="fas fa-edit"></i></a>
                                <form action="{{ route('admin.header-menu.destroy', $item) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Xoá mục menu này?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">Chưa có mục menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection