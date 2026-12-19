(() => {
    const installPrompt = document.getElementById('pwa-install');
    const installAction = document.getElementById('pwa-install-action');
    const installHelp = document.getElementById('pwa-install-help');
    const dismissButton = document.getElementById('pwa-install-dismiss');

    if (!installPrompt || !installAction || !installHelp || !dismissButton) {
        return;
    }

    const isStandalone = window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;

    const manifestLink = document.querySelector('link[rel="manifest"]');

    if ('serviceWorker' in navigator && manifestLink) {
        window.addEventListener('load', () => {
            const appBaseUrl = new URL('.', manifestLink.href);

            navigator.serviceWorker.register(new URL('sw.js?v=2', appBaseUrl), {
                scope: appBaseUrl.pathname,
            })
                .catch((error) => console.error('Gagal mendaftarkan service worker:', error));
        });
    }

    if (isStandalone) {
        return;
    }

    let deferredPrompt = null;
    let helpVisible = false;

    const showInstallInstructions = () => {
        const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent);

        installHelp.textContent = !window.isSecureContext
            ? 'Pemasangan aplikasi memerlukan HTTPS. Untuk lokal, buka aplikasi melalui localhost atau aktifkan SSL pada domain Laragon.'
            : isIos
                ? 'Di Safari, ketuk tombol Bagikan, lalu pilih "Tambahkan ke Layar Utama".'
                : 'Buka menu browser, lalu pilih "Install aplikasi" atau "Tambahkan ke layar utama".';
        installHelp.hidden = false;
        installAction.innerHTML = '<i class="fa-solid fa-circle-info me-2" aria-hidden="true"></i>Cara install';
        helpVisible = true;
    };

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        installAction.innerHTML = '<i class="fa-solid fa-download me-2" aria-hidden="true"></i>Install aplikasi';
    });

    window.addEventListener('appinstalled', () => {
        installPrompt.hidden = true;
        deferredPrompt = null;
    });

    installAction.addEventListener('click', async () => {
        if (!deferredPrompt) {
            if (helpVisible) {
                installHelp.hidden = true;
                helpVisible = false;
            } else {
                showInstallInstructions();
            }

            return;
        }

        const installEvent = deferredPrompt;
        deferredPrompt = null;
        await installEvent.prompt();

        const { outcome } = await installEvent.userChoice;

        if (outcome === 'accepted') {
            installPrompt.hidden = true;
            return;
        }

        installAction.innerHTML = '<i class="fa-solid fa-circle-info me-2" aria-hidden="true"></i>Cara install';
    });

    dismissButton.addEventListener('click', () => {
        installPrompt.hidden = true;
    });

    window.setTimeout(() => {
        installPrompt.hidden = false;
    }, 1200);
})();
