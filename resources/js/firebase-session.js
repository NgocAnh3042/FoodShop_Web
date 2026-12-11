import { onIdTokenChanged, signOut } from 'firebase/auth';
import { auth, firebaseConfigured } from './firebase-client';

const REFRESH_INTERVAL_MS = 45 * 60 * 1000;
const REFRESH_ENDPOINT = '/session/refresh-token';

const isAuthenticatedPage = () =>
    document.querySelector('meta[name="auth-authenticated"]')?.content === '1';

const getCsrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.content || '';

let inFlightRefresh = null;
let lastSyncedAt = Date.now();

/**
 * Lấy Firebase ID token mới nhất và đồng bộ lên session Laravel.
 */
export async function refreshSessionToken(forceRefresh = true) {
    if (!firebaseConfigured || !auth || !isAuthenticatedPage()) {
        return false;
    }

    if (inFlightRefresh) {
        return inFlightRefresh;
    }

    inFlightRefresh = (async () => {
        if (typeof auth.authStateReady === 'function') {
            await auth.authStateReady();
        }

        const currentUser = auth.currentUser;
        if (!currentUser) {
            return false;
        }

        const idToken = await currentUser.getIdToken(forceRefresh);
        if (!idToken) {
            return false;
        }

        const response = await window.fetch(REFRESH_ENDPOINT, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ id_token: idToken }),
        });

        if (!response.ok) {
            return false;
        }

        lastSyncedAt = Date.now();
        return true;
    })()
        .catch(() => false)
        .finally(() => {
            inFlightRefresh = null;
        });

    return inFlightRefresh;
}

/**
 * Gửi request fetch kèm tự động làm mới token và thử lại 1 lần nếu nhận 401.
 */
export async function fetchWithTokenRefresh(input, init = {}) {
    const response = await window.fetch(input, init);
    if (response.status !== 401 || !isAuthenticatedPage()) {
        return response;
    }

    const refreshed = await refreshSessionToken(true);
    if (!refreshed) {
        return response;
    }

    return window.fetch(input, init);
}

window.foodhubRefreshSessionToken = refreshSessionToken;
window.foodhubFetch = fetchWithTokenRefresh;

// Tự động đăng xuất Firebase khi người dùng submit form logout Laravel
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    const action = form.getAttribute('action') || '';
    if (!action.endsWith('/logout') || !auth || form.dataset.firebaseSignedOut === '1') {
        return;
    }

    event.preventDefault();
    form.dataset.firebaseSignedOut = '1';
    await signOut(auth).catch(() => {});
    form.submit();
});

if (firebaseConfigured && auth && isAuthenticatedPage()) {
    // Gắn interceptor Axios tự refresh token và retry 1 lần khi nhận HTTP 401
    if (window.axios?.interceptors?.response) {
        window.axios.interceptors.response.use(
            (response) => response,
            async (error) => {
                const config = error?.config;
                const status = error?.response?.status;
                const url = String(config?.url || '');

                if (status === 401 && config && !config._tokenRetried && !url.includes(REFRESH_ENDPOINT)) {
                    config._tokenRetried = true;
                    const refreshed = await refreshSessionToken(true);
                    if (refreshed) {
                        return window.axios.request(config);
                    }
                }

                return Promise.reject(error);
            }
        );
    }

    // Đồng bộ mỗi khi Firebase SDK tự xoay vòng ID token
    let initialEmission = true;
    onIdTokenChanged(auth, (user) => {
        if (initialEmission) {
            initialEmission = false;
            return;
        }
        if (user) {
            refreshSessionToken(false);
        }
    });

    // Làm mới định kỳ mỗi 45 phút (trước ngưỡng hết hạn 60 phút của Firebase)
    window.setInterval(() => {
        refreshSessionToken(true);
    }, REFRESH_INTERVAL_MS);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && Date.now() - lastSyncedAt >= REFRESH_INTERVAL_MS) {
            refreshSessionToken(true);
        }
    });
}
