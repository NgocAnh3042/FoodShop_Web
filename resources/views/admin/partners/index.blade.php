<x-admin-layout title="Quản lý người dùng & Đối tác quán">
    @php
        $users = is_array($users ?? null) ? $users : [];
        $stores = is_array($stores ?? null) ? $stores : [];
        $filters = is_array($filters ?? null) ? $filters : ['q' => '', 'role' => 'all'];
        $currentUid = (string) ($currentUid ?? '');
        $roleLabels = [
            'user' => 'Khách hàng (user)',
            'restaurant' => 'Chủ quán (restaurant)',
            'shipper' => 'Tài xế (shipper)',
            'admin' => 'Quản trị (admin)',
        ];
    @endphp

    <div class="px-space-lg py-space-md max-w-7xl mx-auto w-full flex flex-col gap-space-lg">
        <div>
            <h1 class="font-headline-md text-on-surface">Quản lý người dùng &amp; Danh sách quán</h1>
            <p class="font-body-sm text-on-surface-variant">
                Tổng {{ $totalUsers ?? 0 }} tài khoản • {{ count($stores) }} cửa hàng (chỉ xem danh sách quán; chức năng duyệt KYC/khóa quán đang chờ API).
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-tertiary-container/40 border border-tertiary/30 text-on-surface px-space-md py-space-sm font-body-md">
                {{ session('status') }}
            </div>
        @endif

        @if (! empty($apiError))
            <div class="rounded-xl bg-error-container text-on-error-container px-space-md py-space-sm font-body-md">
                {{ $apiError }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-error-container text-on-error-container px-space-md py-space-sm font-body-md">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Lọc người dùng --}}
        <form method="GET" action="{{ route('admin.partners.index') }}" class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm grid grid-cols-1 md:grid-cols-4 gap-space-sm">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Tìm tên, email, SĐT..."
                class="md:col-span-2 px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
            <select name="role" class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface">
                <option value="all" @selected($filters['role'] === 'all')>Tất cả vai trò</option>
                @foreach ($roleLabels as $val => $label)
                    <option value="{{ $val }}" @selected($filters['role'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex gap-space-xs">
                <button type="submit" class="flex-1 px-space-md py-space-sm rounded-xl bg-primary text-on-primary font-label-md">Lọc</button>
                <a href="{{ route('admin.partners.index') }}" class="px-space-md py-space-sm rounded-xl bg-surface-container-high text-on-surface font-label-md flex items-center">Đặt lại</a>
            </div>
        </form>

        {{-- Bảng người dùng --}}
        <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm overflow-x-auto">
            <h2 class="font-headline-sm text-on-surface mb-space-md">Tài khoản người dùng ({{ count($users) }})</h2>
            <table class="w-full text-left text-body-sm">
                <thead>
                    <tr class="border-b border-outline-variant/20 text-on-surface-variant">
                        <th class="py-2 pr-3">Tên / Email</th>
                        <th class="py-2 pr-3">SĐT</th>
                        <th class="py-2 pr-3">Vai trò &amp; Trạng thái</th>
                        <th class="py-2 text-right">Xóa mềm</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/10">
                    @forelse ($users as $u)
                        @php
                            $uid = (string) ($u['uid'] ?? '');
                            $uRole = mb_strtolower((string) ($u['role'] ?? 'user'));
                            $uAvail = (bool) ($u['isAvailable'] ?? (strtoupper((string) ($u['status'] ?? 'ACTIVE')) === 'ACTIVE'));
                            $isSelf = $currentUid !== '' && $uid === $currentUid;
                        @endphp
                        <tr>
                            <td class="py-3 pr-3">
                                <p class="font-medium text-on-surface">
                                    {{ $u['fullName'] ?? $u['name'] ?? '—' }}
                                    @if ($isSelf)
                                        <span class="ml-1 px-2 py-0.5 rounded-full text-xs bg-primary-container text-on-primary-container">Bạn</span>
                                    @endif
                                </p>
                                <p class="text-xs text-on-surface-variant">{{ $u['email'] ?? '—' }}</p>
                            </td>
                            <td class="py-3 pr-3">{{ $u['phoneNumber'] ?? $u['phone'] ?? '—' }}</td>
                            <td class="py-3 pr-3">
                                <form method="POST" action="{{ route('admin.partners.users.update', ['firebaseUid' => $uid]) }}" data-disable-on-submit class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                                    <select name="role" class="px-2 py-1 rounded-lg bg-surface-container-low text-xs" @disabled($isSelf)>
                                        @foreach ($roleLabels as $val => $label)
                                            <option value="{{ $val }}" @selected($uRole === $val)>{{ $val }}</option>
                                        @endforeach
                                    </select>
                                    <select name="is_available" class="px-2 py-1 rounded-lg bg-surface-container-low text-xs" @disabled($isSelf)>
                                        <option value="1" @selected($uAvail)>Hoạt động</option>
                                        <option value="0" @selected(! $uAvail)>Tạm khóa</option>
                                    </select>
                                    @if (! $isSelf)
                                        <button type="submit" data-submit-btn class="px-3 py-1 rounded-lg bg-secondary text-on-secondary text-xs disabled:opacity-50">Lưu</button>
                                    @else
                                        <span class="text-xs text-on-surface-variant">Không thể tự sửa quyền</span>
                                    @endif
                                </form>
                            </td>
                            <td class="py-3 text-right">
                                @if (! $isSelf)
                                    <form method="POST" action="{{ route('admin.partners.users.destroy', ['firebaseUid' => $uid]) }}"
                                        onsubmit="return confirm('Xác nhận xóa mềm tài khoản này?');" data-disable-on-submit class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                                        <button type="submit" data-submit-btn class="px-3 py-1 rounded-lg bg-error-container text-on-error-container text-xs disabled:opacity-50">
                                            Xóa
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-on-surface-variant">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-on-surface-variant">Không có người dùng nào phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Danh sách quán (chỉ xem) --}}
        <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
            <h2 class="font-headline-sm text-on-surface mb-space-md">Danh sách cửa hàng ({{ count($stores) }}) — Chỉ xem</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-sm">
                @forelse ($stores as $st)
                    <div class="p-space-md rounded-xl bg-surface-container-low">
                        <p class="font-title-sm text-on-surface">{{ $st['name'] ?? '—' }}</p>
                        <p class="text-xs text-on-surface-variant mt-1">{{ $st['address'] ?? '—' }}</p>
                    </div>
                @empty
                    <p class="text-body-sm text-on-surface-variant">Chưa có cửa hàng nào.</p>
                @endforelse
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('form[data-disable-on-submit]').forEach(function (form) {
            form.addEventListener('submit', function () {
                setTimeout(function () {
                    form.querySelectorAll('button[type="submit"], [data-submit-btn]').forEach(function (btn) {
                        btn.disabled = true;
                    });
                }, 0);
            });
        });
    </script>
</x-admin-layout>
