<div class="admin-page-heading">
    <a href="{{ route('admin.dashboard') }}" class="admin-home-link" aria-label="Về trang chủ quản trị" title="Trang chủ quản trị">
        <i class="fas fa-home"></i>
    </a>
    <span class="admin-page-heading-divider" aria-hidden="true"></span>
    <h1>{{ $title }}</h1>
    @isset($createRoute)
        <a href="{{ $createRoute }}" class="btn btn-outline-primary admin-page-create" data-admin-create-modal aria-label="{{ $createLabel }}" title="{{ $createLabel }}">
            <i class="fas fa-plus" aria-hidden="true"></i>
        </a>
    @endisset
</div>
