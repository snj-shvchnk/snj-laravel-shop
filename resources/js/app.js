function openModal(id) {
    const modal = document.getElementById(id);

    if (!modal) {
        return;
    }

    modal.classList.remove('hidden');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');
}

function closeModal(modal) {
    if (!modal) {
        return;
    }

    modal.classList.add('hidden');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('overflow-hidden');
}

function closeAllModals() {
    document.querySelectorAll('[data-modal]').forEach((modal) => closeModal(modal));
}

function toggleDeleteForm(formId, sourceForm, visible, id = null) {
    const deleteForm = document.getElementById(formId);
    const deleteButton = document.querySelector(`[data-delete-form="${formId}"]`);

    if (!deleteForm || !sourceForm) {
        return;
    }

    if (visible && id) {
        deleteForm.action = sourceForm.dataset.deleteUrl.replace('__ID__', id);
        deleteForm.classList.remove('hidden');
        deleteButton?.classList.remove('hidden');
    } else {
        deleteForm.classList.add('hidden');
        deleteForm.action = '';
        deleteButton?.classList.add('hidden');
    }
}

function setCategoryFormMode(mode, data = {}) {
    const form = document.getElementById('category-form');

    if (!form) {
        return;
    }

    const methodInput = form.querySelector('[name="_method"]');
    const editIdInput = form.querySelector('[name="_edit_category_id"]');
    const title = document.getElementById('category-modal-title');
    const submitBtn = form.querySelector('[data-submit-btn]');

    if (mode === 'edit') {
        form.action = form.dataset.updateUrl.replace('__ID__', data.id);
        methodInput.disabled = false;
        editIdInput.value = data.id;
        title.textContent = 'Редагувати категорію';
        submitBtn.textContent = 'Зберегти';
        form.querySelector('[name="name"]').value = data.name ?? '';
        form.querySelector('[name="slug"]').value = data.slug ?? '';
        toggleDeleteForm('category-delete-form', form, true, data.id);
    } else {
        form.action = form.dataset.storeUrl;
        methodInput.disabled = true;
        editIdInput.value = '';
        title.textContent = 'Нова категорія';
        submitBtn.textContent = 'Створити';
        form.reset();
        toggleDeleteForm('category-delete-form', form, false);
    }
}

function setProductFormMode(mode, data = {}) {
    const form = document.getElementById('product-form');

    if (!form) {
        return;
    }

    const methodInput = form.querySelector('[name="_method"]');
    const editIdInput = form.querySelector('[name="_edit_product_id"]');
    const title = document.getElementById('product-modal-title');
    const submitBtn = form.querySelector('[data-submit-btn]');
    const isActiveInput = form.querySelector('input[type="checkbox"][name="is_active"]');

    if (mode === 'edit') {
        form.action = form.dataset.updateUrl.replace('__ID__', data.id);
        methodInput.disabled = false;
        editIdInput.value = data.id;
        title.textContent = 'Редагувати товар';
        submitBtn.textContent = 'Зберегти';
        form.querySelector('[name="name"]').value = data.name ?? '';
        form.querySelector('[name="sku"]').value = data.sku ?? '';
        form.querySelector('[name="price"]').value = data.price ?? '';
        form.querySelector('[name="category_id"]').value = data.categoryId ?? '';
        isActiveInput.checked = data.isActive === '1' || data.isActive === true || data.isActive === 1;
        toggleDeleteForm('product-delete-form', form, true, data.id);
    } else {
        form.action = form.dataset.storeUrl;
        methodInput.disabled = true;
        editIdInput.value = '';
        title.textContent = 'Новий товар';
        submitBtn.textContent = 'Створити';
        form.reset();
        isActiveInput.checked = true;
        if (data.categoryId) {
            form.querySelector('[name="category_id"]').value = data.categoryId;
        }
        toggleDeleteForm('product-delete-form', form, false);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-delete-submit]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = button.dataset.deleteForm
                ? document.getElementById(button.dataset.deleteForm)
                : button.closest('form');

            if (!form?.action) {
                return;
            }

            const nameSource = button.dataset.nameSource;
            const name = nameSource
                ? document.querySelector(nameSource)?.value?.trim() || 'без назви'
                : '';
            const template = form.dataset.confirmTemplate ?? 'Видалити запис?';
            const message = template.replace(':name', name);

            if (window.confirm(message)) {
                form.submit();
            }
        });
    });

    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const modalId = button.dataset.modalOpen;
            const mode = button.dataset.formMode ?? 'create';

            if (modalId === 'category-modal') {
                if (mode === 'edit') {
                    setCategoryFormMode('edit', {
                        id: button.dataset.categoryId,
                        name: button.dataset.categoryName,
                        slug: button.dataset.categorySlug,
                    });
                } else {
                    setCategoryFormMode('create');
                }
            }

            if (modalId === 'product-modal') {
                if (mode === 'edit') {
                    setProductFormMode('edit', {
                        id: button.dataset.productId,
                        name: button.dataset.productName,
                        sku: button.dataset.productSku,
                        price: button.dataset.productPrice,
                        categoryId: button.dataset.productCategoryId,
                        isActive: button.dataset.productIsActive,
                    });
                } else {
                    setProductFormMode('create', {
                        categoryId: button.dataset.defaultCategoryId,
                    });
                }
            }

            openModal(modalId);
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((element) => {
        element.addEventListener('click', () => {
            closeModal(element.closest('[data-modal]'));
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllModals();
        }
    });

    const modalsRoot = document.getElementById('catalog-modals');

    if (!modalsRoot) {
        return;
    }

    const autoOpen = modalsRoot.dataset.openModal;

    if (autoOpen === 'category-modal' && modalsRoot.dataset.editCategoryId) {
        setCategoryFormMode('edit', {
            id: modalsRoot.dataset.editCategoryId,
            name: document.querySelector('#category-form [name="name"]')?.value,
            slug: document.querySelector('#category-form [name="slug"]')?.value,
        });
    } else if (autoOpen === 'product-modal' && modalsRoot.dataset.editProductId) {
        const form = document.getElementById('product-form');
        setProductFormMode('edit', {
            id: modalsRoot.dataset.editProductId,
            name: form?.querySelector('[name="name"]')?.value,
            sku: form?.querySelector('[name="sku"]')?.value,
            price: form?.querySelector('[name="price"]')?.value,
            categoryId: form?.querySelector('[name="category_id"]')?.value,
            isActive: form?.querySelector('input[type="checkbox"][name="is_active"]')?.checked ? '1' : '0',
        });
    }

    if (autoOpen) {
        openModal(autoOpen);
    }
});
