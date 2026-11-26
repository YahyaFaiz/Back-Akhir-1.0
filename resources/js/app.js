/**
 * LaporUNTAN Native PWA Client Manager
 * Mengelola:
 * 1. Registrasi & Pembaruan Service Worker (/sw.js) secara aman
 * 2. Prompt Instalasi PWA (Android/Chrome/Edge) & Panduan Add to Home Screen (iOS/Safari)
 * 3. Status Koneksi Real-Time (Online / Offline / Sedang Mencoba Terhubung Kembali)
 */

(function () {
    if (typeof window === 'undefined') {
        return;
    }

    if (!window.__laporUntanPwaInitialized) {
        window.__laporUntanPwaInitialized = true;

        const state = {
            deferredPrompt: null,
            canInstall: false,
            isStandalone: false,
            isIos: false,
            isIosInstallable: false,
            showIosModal: false,
            installOutcome: null,
            swRegistered: false,
            swUpdateAvailable: false,
            waitingWorker: null,
            connectionStatus: navigator.onLine ? 'online' : 'offline', // 'online' | 'offline' | 'reconnecting'
            checkingConnection: false,
        };

        function detectStandalone() {
            const matchStandalone =
                typeof window.matchMedia === 'function' &&
                (window.matchMedia('(display-mode: standalone)').matches ||
                    window.matchMedia('(display-mode: fullscreen)').matches);
            const iosStandalone = window.navigator.standalone === true;
            return Boolean(matchStandalone || iosStandalone);
        }

        function detectIosDevice() {
            const ua = window.navigator.userAgent || '';
            const isIphoneIpadIpod = /iphone|ipad|ipod/i.test(ua);
            const isIpadOs =
                window.navigator.platform === 'MacIntel' && Number(window.navigator.maxTouchPoints) > 1;
            return Boolean(isIphoneIpadIpod || isIpadOs);
        }

        function syncEnvironmentFlags() {
            state.isStandalone = detectStandalone();
            state.isIos = detectIosDevice();
            state.isIosInstallable = Boolean(state.isIos && !state.isStandalone);
            if (state.isStandalone) {
                state.canInstall = false;
                state.deferredPrompt = null;
                state.isIosInstallable = false;
            }
        }

        function broadcastState() {
            window.dispatchEvent(
                new CustomEvent('laporuntan:pwa-state', {
                    detail: {
                        canInstall: state.canInstall,
                        isStandalone: state.isStandalone,
                        isIos: state.isIos,
                        isIosInstallable: state.isIosInstallable,
                        showIosModal: state.showIosModal,
                        installOutcome: state.installOutcome,
                        swRegistered: state.swRegistered,
                        swUpdateAvailable: state.swUpdateAvailable,
                        connectionStatus: state.connectionStatus,
                    },
                })
            );
        }

        function isUserBusyWithSensitiveForm() {
            const path = window.location.pathname || '';
            if (path.startsWith('/lapor') || path.startsWith('/validasi')) {
                return true;
            }
            const active = document.activeElement;
            if (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName)) {
                return true;
            }
            return false;
        }

        async function verifyServerReachability() {
            if (state.checkingConnection) {
                return state.connectionStatus === 'online';
            }

            if (!navigator.onLine) {
                state.connectionStatus = 'offline';
                broadcastState();
                return false;
            }

            state.checkingConnection = true;
            state.connectionStatus = 'reconnecting';
            broadcastState();

            try {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 5000);

                const response = await fetch(`/manifest.webmanifest?ping=${Date.now()}`, {
                    method: 'GET',
                    cache: 'no-store',
                    headers: {
                        'Cache-Control': 'no-cache',
                    },
                    signal: controller.signal,
                });

                clearTimeout(timeoutId);

                if (response && response.ok) {
                    state.connectionStatus = 'online';
                    broadcastState();
                    return true;
                }
                state.connectionStatus = 'offline';
                broadcastState();
                return false;
            } catch (_) {
                state.connectionStatus = 'offline';
                broadcastState();
                return false;
            } finally {
                state.checkingConnection = false;
            }
        }

        function isSecureForServiceWorker() {
            if (window.isSecureContext) {
                return true;
            }
            const proto = window.location.protocol;
            const host = window.location.hostname;
            return (
                proto === 'https:' ||
                host === 'localhost' ||
                host === '127.0.0.1' ||
                host === '[::1]'
            );
        }

        async function registerServiceWorker() {
            if (!('serviceWorker' in navigator) || !isSecureForServiceWorker()) {
                return;
            }

            try {
                const existingReg = await navigator.serviceWorker.getRegistration('/');
                const registration =
                    existingReg ||
                    (await navigator.serviceWorker.register('/sw.js', {
                        scope: '/',
                    }));

                state.swRegistered = true;

                if (registration.waiting) {
                    state.waitingWorker = registration.waiting;
                    state.swUpdateAvailable = true;
                }

                registration.addEventListener('updatefound', () => {
                    const newWorker = registration.installing;
                    if (!newWorker) {
                        return;
                    }

                    newWorker.addEventListener('statechange', () => {
                        if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                            state.waitingWorker = newWorker;
                            state.swUpdateAvailable = true;
                            broadcastState();

                            // Jangan pernah memaksa reload ketika pengguna sedang mengisi laporan atau voting
                            if (!isUserBusyWithSensitiveForm()) {
                                newWorker.postMessage({ type: 'SKIP_WAITING' });
                            }
                        }
                    });
                });

                broadcastState();
            } catch (err) {
                console.warn('[LaporUNTAN PWA] Registrasi Service Worker dilewati:', err?.message || err);
            }
        }

        async function triggerInstall() {
            syncEnvironmentFlags();

            if (state.isStandalone) {
                return 'already_installed';
            }

            if (state.deferredPrompt) {
                try {
                    const promptEvent = state.deferredPrompt;
                    state.deferredPrompt = null;
                    await promptEvent.prompt();
                    const choiceResult = await promptEvent.userChoice;
                    const outcome = choiceResult?.outcome || 'dismissed';
                    state.installOutcome = outcome;
                    state.canInstall = false;
                    broadcastState();
                    return outcome;
                } catch (_) {
                    state.canInstall = false;
                    broadcastState();
                    return 'error';
                }
            }

            if (state.isIosInstallable) {
                state.showIosModal = true;
                broadcastState();
                return 'ios_guide';
            }

            return 'unavailable';
        }

        function openIosGuide() {
            state.showIosModal = true;
            broadcastState();
        }

        function closeIosGuide() {
            state.showIosModal = false;
            broadcastState();
        }

        // Event: beforeinstallprompt (Android / Chrome / Edge)
        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            syncEnvironmentFlags();
            if (state.isStandalone) {
                return;
            }
            state.deferredPrompt = event;
            state.canInstall = true;
            broadcastState();
        });

        // Event: appinstalled
        window.addEventListener('appinstalled', () => {
            state.deferredPrompt = null;
            state.canInstall = false;
            state.isStandalone = true;
            state.isIosInstallable = false;
            state.showIosModal = false;
            state.installOutcome = 'accepted';
            broadcastState();
        });

        // Event: Online & Offline
        window.addEventListener('online', () => {
            verifyServerReachability();
        });

        window.addEventListener('offline', () => {
            state.connectionStatus = 'offline';
            broadcastState();
        });

        if (typeof window.matchMedia === 'function') {
            const mediaQuery = window.matchMedia('(display-mode: standalone)');
            if (typeof mediaQuery.addEventListener === 'function') {
                mediaQuery.addEventListener('change', () => {
                    syncEnvironmentFlags();
                    broadcastState();
                });
            }
        }

        syncEnvironmentFlags();

        if (document.readyState === 'complete') {
            registerServiceWorker();
        } else {
            window.addEventListener('load', () => {
                registerServiceWorker();
            });
        }

        window.LaporUntanPWA = {
            getState() {
                syncEnvironmentFlags();
                return { ...state };
            },
            triggerInstall,
            openIosGuide,
            closeIosGuide,
            verifyServerReachability,
            applyPendingUpdate() {
                if (state.waitingWorker) {
                    state.waitingWorker.postMessage({ type: 'SKIP_WAITING' });
                }
            },
        };
    }

    // Alpine.js Component Factory untuk Navbar & Status Koneksi
    window.pwaNavbarWidget = function () {
        const initial = window.LaporUntanPWA ? window.LaporUntanPWA.getState() : {
            canInstall: false,
            isStandalone: false,
            isIos: false,
            isIosInstallable: false,
            showIosModal: false,
            installOutcome: null,
            connectionStatus: navigator.onLine ? 'online' : 'offline',
        };

        return {
            canInstall: initial.canInstall,
            isStandalone: initial.isStandalone,
            isIos: initial.isIos,
            isIosInstallable: initial.isIosInstallable,
            showIosModal: initial.showIosModal,
            installOutcome: initial.installOutcome,
            connectionStatus: initial.connectionStatus,
            pwaHandler: null,

            initPwaWidget() {
                if (window.LaporUntanPWA) {
                    this.syncFromState(window.LaporUntanPWA.getState());
                }

                this.pwaHandler = (e) => {
                    if (e && e.detail) {
                        this.syncFromState(e.detail);
                    }
                };
                window.addEventListener('laporuntan:pwa-state', this.pwaHandler);
            },

            syncFromState(s) {
                this.canInstall = Boolean(s.canInstall);
                this.isStandalone = Boolean(s.isStandalone);
                this.isIos = Boolean(s.isIos);
                this.isIosInstallable = Boolean(s.isIosInstallable);
                this.showIosModal = Boolean(s.showIosModal);
                this.installOutcome = s.installOutcome || null;
                this.connectionStatus = s.connectionStatus || (navigator.onLine ? 'online' : 'offline');
            },

            get showInstallButton() {
                return !this.isStandalone && (this.canInstall || this.isIosInstallable);
            },

            async installApp() {
                if (window.LaporUntanPWA) {
                    await window.LaporUntanPWA.triggerInstall();
                }
            },

            closeIosModal() {
                this.showIosModal = false;
                if (window.LaporUntanPWA) {
                    window.LaporUntanPWA.closeIosGuide();
                }
            },

            async retryConnection() {
                if (window.LaporUntanPWA) {
                    await window.LaporUntanPWA.verifyServerReachability();
                }
            },
        };
    };

    document.addEventListener('alpine:init', () => {
        if (window.Alpine && typeof window.Alpine.data === 'function') {
            window.Alpine.data('pwaNavbarWidget', window.pwaNavbarWidget);
        }
    });
})();
