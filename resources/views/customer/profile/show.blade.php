<x-customer.account-layout title="Thông tin cá nhân" :user="$user" active="profile" subtitle="...">
    <form method="POST" action="{{ route('account.profile.update') }}" class="flex flex-col gap-8">
        @csrf
        @method('PATCH')

        @if (session('status'))
            <div class="rounded-2xl bg-tertiary-fixed/40 text-on-tertiary-fixed px-5 py-4 flex items-center gap-3 shadow-sm" role="status">
                <span class="material-symbols-outlined text-tertiary text-[22px]">check_circle</span>
                <span class="font-label-md text-label-md font-bold">{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->has('profile'))
            <div class="rounded-2xl bg-error-container text-on-error-container px-5 py-4 flex items-center gap-3 shadow-sm" role="alert">
                <span class="material-symbols-outlined text-error text-[22px]">error</span>
                <span class="font-label-md text-label-md font-semibold">{{ $errors->first('profile') }}</span>
            </div>
        @endif

        <x-customer.sections.account.profile.basic-info :user="$user" />
        <x-customer.sections.account.profile.security />
        <x-customer.sections.account.profile.action-bar />
    </form>
</x-customer.account-layout>
