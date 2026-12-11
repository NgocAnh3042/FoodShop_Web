const formatVnd = (amount) =>
    `${new Intl.NumberFormat('vi-VN').format(Math.round(amount || 0))}đ`;

const getCsrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.content || '';

function showCartToast(message, isError = false) {
    let toast = document.getElementById('foodhub-cart-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'foodhub-cart-toast';
        toast.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 z-[60] px-5 py-3 rounded-full shadow-2xl font-body-md text-sm flex items-center gap-2 transition-all duration-300 opacity-0 translate-y-4 pointer-events-none';
        document.body.appendChild(toast);
    }

    toast.className = `fixed bottom-6 left-1/2 -translate-x-1/2 z-[60] px-5 py-3 rounded-full shadow-2xl font-body-md text-sm flex items-center gap-2 transition-all duration-300 opacity-100 translate-y-0 pointer-events-none ${
        isError ? 'bg-error text-white' : 'bg-inverse-surface text-inverse-on-surface'
    }`;
    toast.innerHTML = `<span class="material-symbols-outlined text-lg">${isError ? 'error' : 'check_circle'}</span><span>${message}</span>`;

    window.setTimeout(() => {
        toast.classList.remove('opacity-100', 'translate-y-0');
        toast.classList.add('opacity-0', 'translate-y-4');
    }, 2600);
}

function updateHeaderCartCount(count) {
    const badge = document.getElementById('header-cart-count');
    if (badge) {
        badge.textContent = String(count);
    }
}

function initCartModal() {
    const modal = document.getElementById('foodhub-cart-modal');
    if (!modal) {
        return;
    }

    const closeBtn = document.getElementById('cart-modal-close');
    const loadingEl = document.getElementById('cart-modal-loading');
    const contentEl = document.getElementById('cart-modal-content');
    const footerEl = document.getElementById('cart-modal-footer');
    const titleEl = document.getElementById('cart-modal-title');
    const storeEl = document.getElementById('cart-modal-store');
    const imgEl = document.getElementById('cart-modal-img');
    const priceEl = document.getElementById('cart-modal-price');
    const descEl = document.getElementById('cart-modal-desc');
    const optionsEl = document.getElementById('cart-modal-options');
    const noteEl = document.getElementById('cart-modal-note');
    const errorEl = document.getElementById('cart-modal-error');
    const conflictEl = document.getElementById('cart-modal-conflict');
    const conflictTextEl = document.getElementById('cart-modal-conflict-text');
    const keepOldBtn = document.getElementById('cart-modal-keep-old');
    const replaceBtn = document.getElementById('cart-modal-replace');
    const qtyMinusBtn = document.getElementById('cart-modal-qty-minus');
    const qtyPlusBtn = document.getElementById('cart-modal-qty-plus');
    const qtyEl = document.getElementById('cart-modal-qty');
    const submitBtn = document.getElementById('cart-modal-submit');
    const totalEl = document.getElementById('cart-modal-total');

    let currentDish = null;
    let quantity = 1;
    let busy = false;

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        currentDish = null;
    };

    const showError = (msg) => {
        if (!msg) {
            errorEl.classList.add('hidden');
            errorEl.textContent = '';
            return;
        }
        errorEl.textContent = msg;
        errorEl.classList.remove('hidden');
    };

    const getSelectedOptionIds = () => {
        const inputs = optionsEl.querySelectorAll('input:checked');
        return Array.from(inputs).map((input) => input.value);
    };

    const recalculateTotal = () => {
        if (!currentDish) return;
        let extra = 0;
        optionsEl.querySelectorAll('input:checked').forEach((input) => {
            extra += Number(input.dataset.extraPrice || 0);
        });
        const unit = Number(currentDish.price || 0) + extra;
        totalEl.textContent = formatVnd(unit * quantity);
        qtyEl.textContent = String(quantity);
    };

    const renderOptionGroups = (groups) => {
        optionsEl.innerHTML = '';
        if (!Array.isArray(groups) || groups.length === 0) {
            return;
        }

        groups.forEach((group) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'rounded-2xl bg-surface-container-low p-4 flex flex-col gap-2.5';

            const header = document.createElement('div');
            header.className = 'flex items-center justify-between gap-2';
            const title = document.createElement('span');
            title.className = 'font-label-lg text-on-surface font-bold';
            title.textContent = group.name;

            const hint = document.createElement('span');
            hint.className = `px-2 py-0.5 rounded-full font-label-sm font-bold ${
                group.required ? 'bg-primary-fixed text-on-primary-fixed' : 'bg-surface-container text-on-surface-variant'
            }`;
            hint.textContent = group.required
                ? (group.maxSelect === 1 ? 'Bắt buộc • Chọn 1' : `Bắt buộc • ${group.minSelect}-${group.maxSelect}`)
                : (group.maxSelect === 1 ? 'Tùy chọn • Tối đa 1' : `Tùy chọn • Tối đa ${group.maxSelect}`);

            header.appendChild(title);
            header.appendChild(hint);
            wrapper.appendChild(header);

            const isRadio = Number(group.maxSelect) === 1;
            const inputName = `option_group_${group.id}`;

            (group.options || []).forEach((opt) => {
                const label = document.createElement('label');
                label.className = 'flex items-center justify-between gap-3 p-2.5 rounded-xl bg-surface-container-lowest hover:bg-surface cursor-pointer';

                const left = document.createElement('div');
                left.className = 'flex items-center gap-2.5 min-w-0';

                const input = document.createElement('input');
                input.type = isRadio ? 'radio' : 'checkbox';
                input.name = inputName;
                input.value = String(opt.id);
                input.dataset.groupId = String(group.id);
                input.dataset.maxSelect = String(group.maxSelect);
                input.dataset.extraPrice = String(opt.extraPrice || 0);
                input.className = 'w-4 h-4 accent-primary cursor-pointer';

                input.addEventListener('change', () => {
                    if (!isRadio && Number(group.maxSelect) > 0) {
                        const checkedInGroup = optionsEl.querySelectorAll(`input[data-group-id="${group.id}"]:checked`);
                        if (checkedInGroup.length > Number(group.maxSelect)) {
                            input.checked = false;
                            showError(`Nhóm "${group.name}" chỉ được chọn tối đa ${group.maxSelect} tùy chọn.`);
                            return;
                        }
                    }
                    showError('');
                    recalculateTotal();
                });

                const optName = document.createElement('span');
                optName.className = 'font-body-md text-on-surface truncate';
                optName.textContent = opt.name;

                left.appendChild(input);
                left.appendChild(optName);

                const priceSpan = document.createElement('span');
                priceSpan.className = 'font-label-md text-primary font-semibold shrink-0';
                priceSpan.textContent = Number(opt.extraPrice) > 0 ? `+${formatVnd(opt.extraPrice)}` : '0đ';

                label.appendChild(left);
                label.appendChild(priceSpan);
                wrapper.appendChild(label);
            });

            optionsEl.appendChild(wrapper);
        });
    };

    const submitAdd = async (confirmReplace = false) => {
        if (!currentDish || busy) return;

        // Kiểm tra ràng buộc minSelect ở client trước khi gửi
        for (const group of (currentDish.optionGroups || [])) {
            const count = optionsEl.querySelectorAll(`input[data-group-id="${group.id}"]:checked`).length;
            if (group.minSelect > 0 && count < group.minSelect) {
                showError(`Vui lòng chọn ít nhất ${group.minSelect} tùy chọn cho mục "${group.name}".`);
                return;
            }
        }

        busy = true;
        submitBtn.disabled = true;
        showError('');

        try {
            const response = await window.fetch('/cart/items', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({
                    restaurant_id: String(currentDish.restaurantId),
                    dish_id: String(currentDish.id),
                    quantity,
                    option_ids: getSelectedOptionIds(),
                    note: noteEl.value.trim(),
                    confirm_replace: confirmReplace,
                }),
            });

            const data = await response.json().catch(() => ({}));
            if (response.status === 409 && data.status === 'conflict') {
                conflictTextEl.textContent = data.currentRestaurantName
                    ? `Giỏ hàng hiện đang có món của quán "${data.currentRestaurantName}". Bạn muốn xóa giỏ cũ để thêm món này không?`
                    : (data.message || 'Giỏ hàng đang có món của quán khác. Xóa giỏ cũ để thêm món mới?');
                conflictEl.classList.remove('hidden');
                return;
            }

            if (!response.ok) {
                showError(data.message || 'Không thể thêm món vào giỏ hàng.');
                return;
            }

            updateHeaderCartCount(data.count ?? 0);
            const addedName = currentDish.name;
            closeModal();
            showCartToast(`Đã thêm "${addedName}" vào giỏ hàng`);
        } catch {
            showError('Lỗi kết nối khi thêm món vào giỏ hàng.');
        } finally {
            busy = false;
            submitBtn.disabled = false;
        }
    };

    const openDishModal = async (dishId) => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        loadingEl.classList.remove('hidden');
        contentEl.classList.add('hidden');
        footerEl.classList.add('hidden');
        conflictEl.classList.add('hidden');
        showError('');
        quantity = 1;
        noteEl.value = '';
        titleEl.textContent = 'Đang tải món...';
        storeEl.textContent = 'FoodHub';

        try {
            const response = await window.fetch(`/catalog/dishes/${encodeURIComponent(dishId)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                loadingEl.textContent = data.message || 'Không thể tải thông tin món ăn.';
                return;
            }

            currentDish = data;
            titleEl.textContent = data.name || 'Chi tiết món';
            storeEl.textContent = data.restaurantName || 'Quán đối tác';
            priceEl.textContent = formatVnd(data.price);
            descEl.textContent = data.description || '';

            if (data.imageUrl) {
                imgEl.src = data.imageUrl;
                imgEl.alt = data.name || '';
                imgEl.classList.remove('hidden');
            } else {
                imgEl.classList.add('hidden');
            }

            renderOptionGroups(data.optionGroups || []);
            recalculateTotal();

            loadingEl.classList.add('hidden');
            contentEl.classList.remove('hidden');
            contentEl.classList.add('flex');
            footerEl.classList.remove('hidden');
            footerEl.classList.add('flex');
        } catch {
            loadingEl.textContent = 'Lỗi kết nối khi tải thông tin món ăn.';
        }
    };

    closeBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });
    keepOldBtn?.addEventListener('click', closeModal);
    replaceBtn?.addEventListener('click', () => submitAdd(true));
    submitBtn?.addEventListener('click', () => submitAdd(false));
    qtyMinusBtn?.addEventListener('click', () => {
        if (quantity > 1) {
            quantity--;
            recalculateTotal();
        }
    });
    qtyPlusBtn?.addEventListener('click', () => {
        if (quantity < 99) {
            quantity++;
            recalculateTotal();
        }
    });

    window.foodhubCart = { openDishModal };
}

document.addEventListener('DOMContentLoaded', initCartModal);
