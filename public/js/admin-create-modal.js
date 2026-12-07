document.addEventListener('DOMContentLoaded', function () {
    const modalElement = document.getElementById('adminCreateModal');
    if (!modalElement || typeof bootstrap === 'undefined') {
        return;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    const modalBody = modalElement.querySelector('.modal-body');
    const modalTitle = modalElement.querySelector('#adminCreateModalTitle');
    let activeCreateUrl = null;

    function destroyModalEditors() {
        if (typeof CKEDITOR === 'undefined') {
            return;
        }

        Object.values(CKEDITOR.instances).forEach(function (editor) {
            editor.destroy(true);
        });
    }

    function initializeModalEditors() {
        if (typeof CKEDITOR === 'undefined') {
            return;
        }

        modalBody.querySelectorAll('textarea.experiences').forEach(function (textarea) {
            if (!textarea.id) {
                textarea.id = 'editor_' + Math.random().toString(36).slice(2, 11);
            }

            if (!CKEDITOR.instances[textarea.id]) {
                CKEDITOR.replace(textarea.id, {
                    language: 'vi',
                    versionCheck: false,
                });
            }
        });
    }

    function showError(message) {
        modalBody.querySelector('.admin-create-modal-message')?.remove();

        const alert = document.createElement('div');
        alert.className = 'alert alert-danger admin-create-modal-message';
        alert.textContent = message;
        modalBody.prepend(alert);
    }

    function displayPage(html) {
        const page = new DOMParser().parseFromString(html, 'text/html');
        const content = page.querySelector('.admin-main');

        if (!content) {
            throw new Error('Không tìm thấy biểu mẫu trong phản hồi từ máy chủ.');
        }

        destroyModalEditors();
        modalBody.innerHTML = content.innerHTML;
        modalBody.querySelector('.form-card > h4')?.remove();
        initializeModalEditors();
    }

    document.addEventListener('click', async function (event) {
        const trigger = event.target.closest('[data-admin-create-modal]');
        if (!trigger) {
            return;
        }

        event.preventDefault();
        activeCreateUrl = trigger.href;
        modalTitle.textContent = trigger.textContent.trim();
        modalBody.innerHTML = '<div class="text-center text-muted py-5">Đang tải biểu mẫu...</div>';
        modal.show();

        try {
            const response = await fetch(activeCreateUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
            });

            if (response.redirected && new URL(response.url).pathname !== new URL(activeCreateUrl).pathname) {
                window.location.assign(response.url);
                return;
            }

            if (!response.ok) {
                throw new Error(`Không thể tải biểu mẫu (HTTP ${response.status}).`);
            }

            displayPage(await response.text());
        } catch (error) {
            showError(error.message || 'Không thể tải biểu mẫu. Vui lòng thử lại.');
        }
    });

    modalElement.addEventListener('submit', async function (event) {
        const form = event.target.closest('.modal-body form');
        if (!form) {
            return;
        }

        event.preventDefault();
        if (typeof CKEDITOR !== 'undefined') {
            Object.values(CKEDITOR.instances).forEach(function (editor) {
                editor.updateElement();
            });
        }

        const submitButton = event.submitter || form.querySelector('[type="submit"]');
        const originalButtonContent = submitButton?.innerHTML;
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Đang lưu...';
        }

        try {
            const response = await fetch(form.action, {
                method: form.method || 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
            });

            const html = await response.text();
            const responsePage = new DOMParser().parseFromString(html, 'text/html');
            const validationErrors = responsePage.querySelector('.admin-main .alert-danger');

            if (response.redirected && new URL(response.url).pathname !== new URL(activeCreateUrl).pathname) {
                if (validationErrors) {
                    modalBody.querySelector('.admin-create-modal-message')?.remove();
                    validationErrors.classList.add('admin-create-modal-message');
                    modalBody.prepend(validationErrors);
                    return;
                }

                window.location.assign(response.url);
                return;
            }

            if (!response.ok) {
                throw new Error(`Không thể lưu biểu mẫu (HTTP ${response.status}).`);
            }

            displayPage(html);
        } catch (error) {
            showError(error.message || 'Không thể lưu biểu mẫu. Vui lòng thử lại.');
        } finally {
            if (submitButton?.isConnected) {
                submitButton.disabled = false;
                submitButton.innerHTML = originalButtonContent;
            }
        }
    });

    modalElement.addEventListener('hidden.bs.modal', destroyModalEditors);
});
