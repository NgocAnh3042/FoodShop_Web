import {
    getRedirectResult,
    sendPasswordResetEmail,
    signInWithEmailAndPassword,
    signInWithRedirect,
    signOut,
} from 'firebase/auth';
import {
    auth,
    createColdStartNotice,
    createGoogleProvider,
    createLaravelSession,
    firebaseConfigured,
    firebaseErrorMessage,
    POPUP_REDIRECT_FALLBACK_CODES,
    prepareFirebaseAuth,
    signInWithGooglePopup,
} from './firebase-client';

const form = document.querySelector('#firebase-login-form');

if (form) {
    const emailInput = form.querySelector('[name="email"]');
    const passwordInput = form.querySelector('[name="password"]');
    const submitButton = form.querySelector('#login-submit');
    const submitLabel = form.querySelector('#login-submit-label');
    const errorBox = form.querySelector('#login-error');
    const infoBox = form.querySelector('#login-info');
    const forgotLink = form.querySelector('#firebase-forgot-password');
    const togglePassword = form.querySelector('#toggle-pwd-btn');
    const googleButton = document.querySelector('#login-google-button');
    const coldStartNotice = createColdStartNotice(infoBox);

    const showError = (message) => {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
        infoBox.classList.add('hidden');
    };
    const setBusy = (busy, label = 'Đăng nhập') => {
        submitButton.disabled = busy;
        submitLabel.textContent = busy ? label : 'Đăng nhập';
        if (googleButton) {
            googleButton.disabled = busy;
            googleButton.classList.toggle('opacity-60', busy);
        }
    };

    if (!firebaseConfigured) {
        showError('Thiếu cấu hình Firebase Web trong file .env.');
    } else {
        // Chuẩn bị persistence sớm để click đăng nhập Google giữ nguyên user gesture
        prepareFirebaseAuth().catch(() => {});

        // Hoàn tất phiên nếu người dùng vừa quay lại từ fallback signInWithRedirect
        (async () => {
            try {
                const redirectResult = await getRedirectResult(auth);
                if (!redirectResult?.user) return;

                setBusy(true, 'Đang hoàn tất đăng nhập Google…');
                coldStartNotice.start();
                await createLaravelSession(form.dataset.sessionUrl, await redirectResult.user.getIdToken(true), {
                    provider: 'google',
                    name: redirectResult.user.displayName || '',
                });
            } catch (error) {
                coldStartNotice.clear(true);
                await signOut(auth).catch(() => {});
                showError(firebaseErrorMessage(error));
                setBusy(false);
            } finally {
                coldStartNotice.clear(false);
            }
        })();

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            errorBox.classList.add('hidden');
            infoBox.classList.add('hidden');
            setBusy(true, 'Đang đăng nhập…');

            try {
                await prepareFirebaseAuth();
                const credential = await signInWithEmailAndPassword(auth, emailInput.value.trim(), passwordInput.value);
                coldStartNotice.start();
                await createLaravelSession(form.dataset.sessionUrl, await credential.user.getIdToken(true), {
                    provider: 'password',
                });
            } catch (error) {
                coldStartNotice.clear(true);
                await signOut(auth).catch(() => {});
                showError(firebaseErrorMessage(error));
                setBusy(false);
            } finally {
                coldStartNotice.clear(false);
            }
        });

        googleButton?.addEventListener('click', async () => {
            errorBox.classList.add('hidden');
            infoBox.classList.add('hidden');
            setBusy(true, 'Đang kết nối Google…');
            const provider = createGoogleProvider();

            try {
                const credential = await signInWithGooglePopup(provider);
                coldStartNotice.start();
                await createLaravelSession(form.dataset.sessionUrl, await credential.user.getIdToken(true), {
                    provider: 'google',
                    name: credential.user.displayName || '',
                });
            } catch (error) {
                if (POPUP_REDIRECT_FALLBACK_CODES.has(error?.code)) {
                    setBusy(true, 'Đang chuyển hướng tới Google…');
                    try {
                        await signInWithRedirect(auth, provider);
                        return;
                    } catch (redirectError) {
                        coldStartNotice.clear(true);
                        await signOut(auth).catch(() => {});
                        showError(firebaseErrorMessage(redirectError));
                        setBusy(false);
                        return;
                    }
                }

                coldStartNotice.clear(true);
                await signOut(auth).catch(() => {});
                showError(firebaseErrorMessage(error));
                setBusy(false);
            } finally {
                coldStartNotice.clear(false);
            }
        });

        forgotLink?.addEventListener('click', async (event) => {
            event.preventDefault();
            coldStartNotice.clear(true);
            errorBox.classList.add('hidden');
            infoBox.classList.add('hidden');
            const email = emailInput.value.trim();
            if (!email) {
                emailInput.focus();
                showError('Nhập email trước để nhận liên kết đặt lại mật khẩu.');
                return;
            }
            try {
                await prepareFirebaseAuth();
                await sendPasswordResetEmail(auth, email);
                infoBox.textContent = 'Nếu email có tài khoản, Firebase sẽ gửi hướng dẫn đặt lại mật khẩu.';
                infoBox.classList.remove('hidden');
            } catch (error) {
                showError(firebaseErrorMessage(error));
            }
        });

        togglePassword?.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePassword.querySelector('#pwd-icon').textContent = isPassword ? 'visibility_off' : 'visibility';
        });
    }
}
