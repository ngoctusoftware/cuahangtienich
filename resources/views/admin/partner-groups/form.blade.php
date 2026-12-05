@extends('admin.layouts.app')
@section('title', $group->exists ? 'Sửa nhóm đối tác' : 'Thêm nhóm đối tác')
@section('content')
<div class="form-card">
    <h4 class="mb-4">{{ $group->exists ? 'Sửa nhóm đối tác' : 'Thêm nhóm đối tác' }}</h4>
    <form action="{{ $group->exists ? route('admin.partner-groups.update', $group) : route('admin.partner-groups.store') }}" method="POST">
        @csrf
        @if($group->exists)
            @method('PUT')
        @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label for="partner-group-code" class="form-label">Mã nhóm đối tác <span class="text-danger">*</span></label>
                <input id="partner-group-code" type="text" name="code" class="form-control" value="{{ old('code', $group->code) }}" maxlength="100" required>
            </div>
            <div class="col-md-6">
                <label for="partner-group-name" class="form-label">Tên nhóm đối tác <span class="text-danger">*</span></label>
                <input id="partner-group-name" type="text" name="name" class="form-control" value="{{ old('name', $group->name) }}" maxlength="255" required>
            </div>
            <div class="col-12">
                <label for="partner-group-notes" class="form-label">Ghi chú</label>
                <textarea id="partner-group-notes" name="notes" class="form-control" rows="3">{{ old('notes', $group->notes) }}</textarea>
            </div>
        </div>
        <button class="btn btn-admin-primary mt-4">Lưu nhóm đối tác</button>
        <a href="{{ route('admin.partner-groups.index') }}" class="btn btn-outline-secondary mt-4">Quay lại</a>
    </form>
</div>
@endsection
