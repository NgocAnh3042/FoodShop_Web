import {
    createUserWithEmailAndPassword,
    getRedirectResult,
    signInWithEmailAndPassword,
    signInWithRedirect,
    signOut,
    updateProfile,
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

const form = document.querySelector('#firebase-register-form');

if (form) {
    const nameInput = form.querySelector('[name="name"]');
    const emailInput = form.querySelector('[name="email"]');
    const phoneInput = form.querySelector('[name="phone"]');
    const passwordInput = form.querySelector('[name="password"]');
    const confirmationInput = form.querySelector('[name="password_confirmation"]');
    const termsInput = form.querySelector('#register-terms');
    const errorBox = form.querySelector('#register-error');
    const infoBox = form.querySelector('#register-info');
    const submitButton = form.querySelector('#register-submit');
    const submitLabel = form.querySelector('#register-submit-label');
    const googleButton = document.querySelector('#register-google-button');
    const coldStartNotice = createColdStartNotice(infoBox);

    const showError = (message) => {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
        infoBox?.classList.add('hidden');
    };
    const setBusy = (busy, label = 'Tạo tài khoản') => {
        submitButton.disabled = busy;
        submitLabel.textContent = busy ? label : 'Tạo tài khoản';
        if (googleButton) {
            googleButton.disabled = busy;
            googleButton.classList.toggle('opacity-60', busy);
        }
    };
    const submitIdentity = async (user, name) => {
        const idToken = await user.getIdToken(true);
        coldStartNotice.start();
        await createLaravelSession(form.dataset.sessionUrl, idToken, {
            name,
            phone: phoneInput.value.trim(),
        });
    };

    if (!firebaseConfigured) {
        showError('Thiếu cấu hình Firebase Web trong file .env.');
    } else {
        // Chuẩn bị persistence sớm để click đăng ký Google giữ nguyên user gesture
        prepareFirebaseAuth().catch(() => {});

        // Hoàn tất phiên nếu người dùng vừa quay lại từ fallback signInWithRedirect
        (async () => {
            try {
                const redirectResult = await getRedirectResult(auth);
                if (!redirectResult?.user) return;

                const displayName = redirectResult.user.displayName
                    || nameInput.value.trim()
                    || redirectResult.user.email?.split('@')[0]
                    || '';
                if (!displayName) throw new Error('Không lấy được tên hiển thị từ tài khoản Google.');

                setBusy(true, 'Đang hoàn tất đăng ký Google…');
                await submitIdentity(redirectResult.user, displayName);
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
            infoBox?.classList.add('hidden');

            if (!form.reportValidity()) return;
            if (passwordInput.value !== confirmationInput.value) {
                showError('Mật khẩu nhập lại chưa khớp.');
                confirmationInput.focus();
                return;
            }

            setBusy(true, 'Đang tạo tài khoản…');
            try {
                await prepareFirebaseAuth();
                let user;
                try {
                    const credential = await createUserWithEmailAndPassword(auth, emailInput.value.trim(), passwordInput.value);
                    user = credential.user;
                } catch (error) {
                    // Allow retrying the TiDB profile step if Firebase account creation already succeeded earlier.
                    if (error.code !== 'auth/email-already-in-use') throw error;
                    user = (await signInWithEmailAndPassword(auth, emailInput.value.trim(), passwordInput.value)).user;
                }
                await updateProfile(user, { displayName: nameInput.value.trim() });
                await submitIdentity(user, nameInput.value.trim());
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
            infoBox?.classList.add('hidden');
            if (!termsInput.checked) {
                showError('Vui lòng đồng ý với điều khoản và chính sách bảo mật trước khi đăng ký.');
                termsInput.focus();
                return;
            }
            setBusy(true, 'Đang kết nối Google…');
            const provider = createGoogleProvider();
            try {
                const credential = await signInWithGooglePopup(provider);
                const displayName = credential.user.displayName || nameInput.value.trim() || credential.user.email?.split('@')[0] || '';
                if (!displayName) throw new Error('Không lấy được tên hiển thị từ tài khoản Google.');
                await submitIdentity(credential.user, displayName);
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
    }
}
