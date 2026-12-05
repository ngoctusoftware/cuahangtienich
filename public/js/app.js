// Placeholder cho JS tương tác phía client (đếm số lượng giỏ hàng động qua AJAX, v.v.)
document.addEventListener('DOMContentLoaded', function () {
    console.log('ZEK Shop frontend loaded');

    document.addEventListener('click', function (event) {
        const toggle = event.target.closest('.category-submenu-toggle');
        if (!toggle) {
            return;
        }

        const submenu = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!submenu) {
            return;
        }

        const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!isExpanded));
        submenu.classList.toggle('show', !isExpanded);
    });
});
