<form action="{{ url()->current() }}" method="GET" class="admin-list-filters d-flex flex-wrap align-items-center gap-2 px-3 py-3 border-bottom">
    <input
        type="search"
        name="search"
        value="{{ request('search') }}"
        class="form-control form-control-sm admin-list-search"
        placeholder="{{ $placeholder }}"
        aria-label="{{ $placeholder }}"
    >

    @foreach($fields ?? [] as $field)
        <input
            type="{{ $field['type'] }}"
            name="{{ $field['name'] }}"
            value="{{ request($field['name']) }}"
            class="form-control form-control-sm admin-list-filter-input"
            aria-label="{{ $field['label'] }}"
            placeholder="{{ $field['label'] }}"
        >
    @endforeach

    @foreach($filters ?? [] as $filter)
        <select name="{{ $filter['name'] }}" class="form-select form-select-sm admin-list-filter-select" aria-label="{{ $filter['placeholder'] }}">
            <option value="">{{ $filter['placeholder'] }}</option>
            @foreach($filter['options'] as $value => $label)
                <option value="{{ $value }}" {{ (string) request($filter['name']) === (string) $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    @endforeach

    <button type="submit" class="btn btn-admin-primary btn-sm">
        <i class="fas fa-search me-1"></i> Tìm kiếm
    </button>
    <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm">Đặt lại</a>
</form>
