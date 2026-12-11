<div class="flex p-1 bg-surface-container rounded-xl mb-6 max-w-md" role="tablist">
    <button
        class="flex-1 py-2 px-3 rounded-lg font-label-md text-label-md font-bold transition-all text-on-surface bg-surface-container-lowest shadow-sm flex items-center justify-center gap-1.5"
        id="tab-password" onclick="switchLoginTab('password')" type="button">
        <span class="material-symbols-outlined text-[17px]">lock</span>
        Mật khẩu
    </button>
    <button
        class="flex-1 py-2 px-3 rounded-lg font-label-md text-label-md font-medium transition-all text-on-surface-variant hover:text-on-surface flex items-center justify-center gap-1.5"
        id="tab-otp" onclick="switchLoginTab('otp')" type="button">
        <span class="material-symbols-outlined text-[17px]">sms</span>
        Mã OTP SMS
    </button>
</div>
