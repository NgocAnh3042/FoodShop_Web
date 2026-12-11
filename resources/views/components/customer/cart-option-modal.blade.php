{{-- Modal chọn tùy chọn (optionGroups) và thêm món vào giỏ hàng --}}
<div id="foodhub-cart-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/55 backdrop-blur-sm"
    role="dialog" aria-modal="true" aria-labelledby="cart-modal-title">
    <div class="bg-surface-container-lowest rounded-3xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-outline-variant/30">
            <div class="min-w-0">
                <p id="cart-modal-store" class="font-label-sm text-primary font-bold uppercase tracking-wider truncate">FoodHub</p>
                <h3 id="cart-modal-title" class="font-headline-sm text-on-surface font-extrabold truncate">Chọn món</h3>
            </div>
            <button type="button" id="cart-modal-close" aria-label="Đóng"
                class="w-9 h-9 rounded-full bg-surface-container hover:bg-surface-container-high flex items-center justify-center text-on-surface">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div id="cart-modal-body" class="p-6 overflow-y-auto flex-1 flex flex-col gap-5">
            <div id="cart-modal-loading" class="py-10 text-center text-on-surface-variant font-body-md">
                Đang tải thông tin món ăn...
            </div>

            <div id="cart-modal-content" class="hidden flex-col gap-4">
                <div class="flex items-start gap-4">
                    <img id="cart-modal-img" src="" alt="" class="w-20 h-20 rounded-2xl object-cover bg-surface-container hidden shrink-0" />
                    <div class="min-w-0 flex-1">
                        <p id="cart-modal-price" class="font-headline-md text-primary font-extrabold"></p>
                        <p id="cart-modal-desc" class="font-body-sm text-on-surface-variant mt-1 line-clamp-2"></p>
                    </div>
                </div>

                <div id="cart-modal-options" class="flex flex-col gap-4"></div>

                <div class="flex flex-col gap-1.5">
                    <label for="cart-modal-note" class="font-label-md text-on-surface font-bold">Ghi chú món (tùy chọn)</label>
                    <input id="cart-modal-note" type="text" maxlength="500"
                        placeholder="Ví dụ: ít cay, không hành..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-outline-variant/40 text-on-surface font-body-md focus:ring-2 focus:ring-primary/40 outline-none" />
                </div>

                <div id="cart-modal-error" class="hidden rounded-xl bg-error-container/50 text-error px-4 py-2.5 font-body-sm font-semibold"></div>

                <div id="cart-modal-conflict" class="hidden rounded-2xl bg-secondary-fixed/50 border border-secondary-container p-4 flex flex-col gap-3">
                    <p id="cart-modal-conflict-text" class="font-body-sm text-on-surface font-semibold"></p>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" id="cart-modal-keep-old"
                            class="px-4 py-2 rounded-full bg-surface-container-lowest text-on-surface font-label-sm font-bold border border-outline-variant/40">
                            Giữ giỏ cũ
                        </button>
                        <button type="button" id="cart-modal-replace"
                            class="px-4 py-2 rounded-full bg-primary text-on-primary font-label-sm font-bold">
                            Xóa giỏ cũ &amp; Thêm món mới
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div id="cart-modal-footer" class="hidden items-center justify-between gap-4 px-6 py-4 border-t border-outline-variant/30 bg-surface-container-low">
            <div class="flex items-center bg-surface-container-lowest rounded-full border border-outline-variant/40 px-1.5 py-1">
                <button type="button" id="cart-modal-qty-minus" class="w-8 h-8 rounded-full hover:bg-surface-container flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">remove</span>
                </button>
                <span id="cart-modal-qty" class="w-8 text-center font-label-lg font-bold text-on-surface">1</span>
                <button type="button" id="cart-modal-qty-plus" class="w-8 h-8 rounded-full hover:bg-surface-container flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">add</span>
                </button>
            </div>

            <button type="button" id="cart-modal-submit"
                class="flex-1 py-3 px-5 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-lg font-bold shadow-md transition-all flex items-center justify-center gap-2">
                <span>Thêm vào giỏ</span>
                <span id="cart-modal-total" class="font-extrabold"></span>
            </button>
        </div>
    </div>
</div>
