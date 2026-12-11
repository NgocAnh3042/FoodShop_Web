import { initializeApp } from 'firebase/app';
import { browserLocalPersistence, getAuth, GoogleAuthProvider, setPersistence, signInWithPopup } from 'firebase/auth';

function readRuntimeFirebaseConfig() {
    const meta = document.querySelector('meta[name="firebase-config"]');
    if (!meta?.content) {
        return {};
    }

    try {
        return JSON.parse(meta.content) || {};
    } catch {
        return {};
    }
}

const runtimeConfig = readRuntimeFirebaseConfig();

const config = {
    apiKey: import.meta.env.VITE_FIREBASE_API_KEY || runtimeConfig.api_key || '',
    authDomain: import.meta.env.VITE_FIREBASE_AUTH_DOMAIN || runtimeConfig.auth_domain || '',
    projectId: import.meta.env.VITE_FIREBASE_PROJECT_ID || runtimeConfig.project_id || '',
    appId: import.meta.env.VITE_FIREBASE_APP_ID || runtimeConfig.app_id || '',
};

export const firebaseConfigured = Boolean(config.apiKey && config.authDomain && config.projectId && config.appId);
export const auth = firebaseConfigured ? getAuth(initializeApp(config)) : null;

export async function prepareFirebaseAuth() {
    if (auth) {
        // Giữ phiên Firebase ở trình duyệt để tự động làm mới ID token khi cần
        await setPersistence(auth, browserLocalPersistence);
    }
}

export async function createLaravelSession(url, idToken, payload = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({ ...payload, id_token: idToken }),
    });

    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw new Error(result.message || 'Không thể tạo phiên đăng nhập.');
    }

    window.location.assign(result.redirect);
}

const COLD_START_MESSAGE = 'Máy chủ đang khởi động, vui lòng chờ tối đa 1 phút…';

/**
 * Hiển thị thông báo chờ khởi động máy chủ nếu quá ngưỡng thời gian chưa có phản hồi.
 */
export function createColdStartNotice(infoBox, delayMs = 5000) {
    let timerId = null;

    return {
        start() {
            this.clear(true);
            if (!infoBox) return;
            timerId = window.setTimeout(() => {
                infoBox.textContent = COLD_START_MESSAGE;
                infoBox.classList.remove('hidden');
            }, delayMs);
        },
        clear(hideBox = false) {
            if (timerId !== null) {
                window.clearTimeout(timerId);
                timerId = null;
            }
            if (hideBox && infoBox) {
                infoBox.classList.add('hidden');
            }
        },
    };
}

export const POPUP_REDIRECT_FALLBACK_CODES = new Set([
    'auth/popup-blocked',
    'auth/operation-not-supported-in-this-environment',
]);

export function createGoogleProvider() {
    const provider = new GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });

    return provider;
}

/**
 * Mở popup Google trực tiếp theo thao tác click và tự hủy trạng thái chờ nếu popup bị treo do COOP.
 */
export function signInWithGooglePopup(provider, { timeoutMs = 60000, focusGraceMs = 4000, focusArmDelayMs = 1500 } = {}) {
    return new Promise((resolve, reject) => {
        if (!auth) {
            reject(new Error('Chưa cấu hình Firebase Authentication.'));
            return;
        }

        let settled = false;
        let focusTimer = null;
        let totalTimer = null;
        let armTimer = null;

        const cleanup = () => {
            if (armTimer !== null) window.clearTimeout(armTimer);
            if (totalTimer !== null) window.clearTimeout(totalTimer);
            if (focusTimer !== null) window.clearTimeout(focusTimer);
            window.removeEventListener('focus', handleWindowFocus);
            window.removeEventListener('blur', handleWindowBlur);
        };

        const rejectAsTimeout = () => {
            if (settled) return;
            settled = true;
            cleanup();
            const timeoutError = new Error('Google popup timeout');
            timeoutError.code = 'foodhub/google-popup-timeout';
            reject(timeoutError);
        };

        function handleWindowFocus() {
            if (settled || focusTimer !== null) return;
            focusTimer = window.setTimeout(rejectAsTimeout, focusGraceMs);
        }

        function handleWindowBlur() {
            if (focusTimer !== null) {
                window.clearTimeout(focusTimer);
                focusTimer = null;
            }
        }

        totalTimer = window.setTimeout(rejectAsTimeout, timeoutMs);
        armTimer = window.setTimeout(() => {
            if (settled) return;
            window.addEventListener('focus', handleWindowFocus);
            window.addEventListener('blur', handleWindowBlur);
        }, focusArmDelayMs);

        // Gọi signInWithPopup đồng bộ ngay trong click handler để giữ user gesture
        const popupPromise = signInWithPopup(auth, provider);

        popupPromise.then(
            (credential) => {
                if (settled) return;
                settled = true;
                cleanup();
                resolve(credential);
            },
            (error) => {
                if (settled) return;
                settled = true;
                cleanup();
                reject(error);
            },
        );

        // Tránh unhandled rejection nếu popup bị đóng muộn sau khi đã thoát timeout
        popupPromise.catch(() => {});
    });
}

export function firebaseErrorMessage(error) {
    const messages = {
        'auth/invalid-credential': 'Email hoặc mật khẩu không chính xác.',
        'auth/invalid-email': 'Địa chỉ email không hợp lệ.',
        'auth/email-already-in-use': 'Email đã có tài khoản. Hãy đăng nhập hoặc tiếp tục đăng ký để liên kết hồ sơ.',
        'auth/weak-password': 'Mật khẩu cần có ít nhất 6 ký tự.',
        'auth/too-many-requests': 'Bạn thử quá nhiều lần. Hãy đợi một chút rồi thử lại.',
        'auth/network-request-failed': 'Không thể kết nối Firebase. Hãy kiểm tra mạng rồi thử lại.',
        'auth/popup-blocked': 'Trình duyệt đã chặn cửa sổ Google. Hãy cho phép popup rồi thử lại.',
        'auth/popup-closed-by-user': 'Bạn đã đóng cửa sổ đăng nhập Google.',
        'auth/cancelled-popup-request': 'Yêu cầu đăng nhập Google trước đó đã bị hủy. Vui lòng thử lại.',
        'auth/unauthorized-domain': 'Tên miền hiện tại chưa được cho phép trong Firebase Authentication (kiểm tra Authorized domains gồm localhost và 127.0.0.1).',
        'auth/operation-not-supported-in-this-environment': 'Trình duyệt hiện tại không hỗ trợ cửa sổ bật lên Google. Vui lòng thử lại hoặc dùng trình duyệt khác.',
        'auth/account-exists-with-different-credential': 'Email này đã được đăng ký bằng phương thức khác. Hãy đăng nhập bằng email và mật khẩu.',
        'foodhub/google-popup-timeout': 'Cửa sổ đăng nhập Google không phản hồi hoặc đã bị đóng. Vui lòng bấm thử lại (hoặc kiểm tra trình duyệt có chặn popup không).',
    };

    return messages[error?.code] || error?.message || 'Đã xảy ra lỗi. Vui lòng thử lại.';
}
