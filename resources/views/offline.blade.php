<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />

    <title>Koneksi Internet Terputus - LaporUNTAN</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#171717">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="LaporUNTAN">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Fallback styles mandiri agar tampilan Controlled Comic / Neo-Brutalist tetap utuh 100% tanpa request jaringan */
        *, *::before, *::after {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            min-height: 100vh;
            background-color: #fafafa;
            color: #171717;
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        .offline-navbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background-color: #ffffff;
            border-bottom: 2px solid #d4d4d4;
        }
        .offline-navbar-inner {
            max-width: 80rem;
            margin: 0 auto;
            padding: 0.875rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .offline-brand {
            font-size: 1.25rem;
            font-weight: 900;
            color: #171717;
            text-decoration: none;
            letter-spacing: 0.05em;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .offline-main {
            padding: 1.5rem 1rem 2.5rem;
        }
        .offline-fallback-wrap {
            max-width: 44rem;
            margin: 1rem auto;
            color: #171717;
        }
        .offline-card {
            background-color: #ffffff;
            border: 2px solid #171717;
            box-shadow: 6px 6px 0 #171717;
            border-radius: 0.375rem;
            overflow: hidden;
        }
        .offline-header-bar {
            background-color: #171717;
            color: #ffffff;
            padding: 0.85rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            border-bottom: 2px solid #171717;
        }
        .offline-body {
            padding: 1.5rem;
        }
        @media (min-width: 640px) {
            .offline-body {
                padding: 2rem;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-neutral-50 text-neutral-900">
    <!-- Header Mandiri Tanpa Data Sesi / Tanpa Token CSRF -->
    <header class="offline-navbar sticky top-0 z-50 bg-white border-b-2 border-neutral-300">
        <div class="offline-navbar-inner mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-3.5 sm:py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="offline-brand text-xl font-black text-neutral-900 tracking-wider flex items-center gap-2">
                    <img src="/icons/icon.svg" alt="LaporUNTAN" class="w-7 h-7 rounded-sm border-2 border-neutral-900 bg-white">
                    <span>TA</span>
                </a>
                <span class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-black uppercase tracking-widest border-2 border-neutral-900 bg-neutral-100 text-neutral-900 rounded-sm">
                    LaporUNTAN WebGIS
                </span>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}"
                    class="px-3 py-1.5 rounded-md border-2 border-neutral-400 bg-white text-neutral-900 text-xs font-extrabold uppercase tracking-wider shadow-[2px_2px_0_#9ca3af] hover:border-neutral-900 transition">
                    Beranda
                </a>
            </div>
        </div>
    </header>

    <main class="offline-main px-4 py-6">
        <div class="offline-fallback-wrap mx-auto max-w-2xl py-2 sm:py-8 px-1 sm:px-4">
            <div class="offline-card bg-white border-2 border-neutral-900 shadow-[6px_6px_0_#171717] rounded-md overflow-hidden">
                <!-- Top Bar (Controlled Comic Window Header) -->
                <div class="offline-header-bar bg-neutral-900 text-white px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 border-b-2 border-neutral-900">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-block w-3 h-3 rounded-full bg-red-500 border border-white"></span>
                        <span class="inline-block w-3 h-3 rounded-full bg-amber-400 border border-neutral-900"></span>
                        <span class="text-xs font-black uppercase tracking-widest text-white">LaporUNTAN • Mode Offline</span>
                    </div>

                    <!-- Indikator Status Koneksi Real-Time -->
                    <div id="offline-status-badge"
                        class="inline-flex items-center gap-2 px-2.5 py-1 rounded-sm border-2 border-white bg-red-600 text-white text-[11px] font-black uppercase tracking-wider">
                        <span id="offline-status-dot" class="inline-block w-2 h-2 rounded-full bg-white animate-pulse"></span>
                        <span id="offline-status-text">Status: Offline</span>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="offline-body p-6 sm:p-8 space-y-6">
                    <!-- Icon + Heading -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
                        <div class="w-16 h-16 shrink-0 rounded-md border-2 border-neutral-900 bg-amber-400 text-neutral-900 shadow-[4px_4px_0_#171717] flex items-center justify-center">
                            <!-- Offline Wi-Fi / Cloud Slash Icon -->
                            <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587a2 2 0 002.828 2.83M9.363 5.365A9.466 9.466 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-2.132 3.825m-2.797 2.182A9.578 9.578 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 012.563-4.306" />
                            </svg>
                        </div>
                        <div class="space-y-1.5">
                            <span class="inline-block px-2.5 py-0.5 text-[11px] font-black uppercase tracking-widest border-2 border-neutral-900 bg-neutral-100 text-neutral-900 rounded-sm">
                                Gangguan Jaringan
                            </span>
                            <h1 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-neutral-900 leading-tight">
                                Koneksi Internet Terputus
                            </h1>
                        </div>
                    </div>

                    <!-- Deskripsi Wajib -->
                    <p class="text-sm sm:text-base font-medium text-neutral-700 leading-relaxed">
                        Koneksi internet sedang tidak tersedia. Beberapa fitur LaporUNTAN membutuhkan koneksi server untuk mengambil dan mengirim data.
                    </p>

                    <!-- Kotak Peringatan Penting: Laporan & Voting Belum Tersimpan -->
                    <div class="rounded-md border-2 border-neutral-900 bg-red-50 p-4 sm:p-5 shadow-[4px_4px_0_#171717] space-y-3">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-red-600 text-white font-black text-xs">
                                !
                            </span>
                            <div class="space-y-1">
                                <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-red-900">
                                    Informasi Penting Pelaporan &amp; Voting
                                </h2>
                                <p class="text-xs sm:text-sm font-semibold text-red-800 leading-relaxed">
                                    Laporan kerusakan baru dan pemberian suara (voting) <strong>belum dapat dikirim saat perangkat offline</strong>. Data yang belum dikirim ke server <strong>belum tersimpan</strong>.
                                </p>
                            </div>
                        </div>

                        <ul class="pl-9 space-y-1.5 text-xs font-bold text-neutral-800 list-disc">
                            <li><strong>Buat Laporan &amp; Foto Kamera:</strong> Membutuhkan koneksi server untuk memverifikasi lokasi zona kampus UNTAN dan menyimpan bukti foto.</li>
                            <li><strong>Radar Validasi &amp; Voting:</strong> Membutuhkan koneksi server untuk memeriksa radius jarak Haversine dan mencatat suara Anda.</li>
                            <li><strong>Riwayat &amp; Status Laporan:</strong> Membutuhkan koneksi server untuk memuat pembaruan moderasi dan SPK terbaru.</li>
                        </ul>
                    </div>

                    <!-- Pesan Umpan Balik Pemeriksaan Koneksi -->
                    <div id="offline-feedback-box"
                        class="hidden rounded-md border-2 border-neutral-900 bg-amber-50 p-3.5 text-xs font-bold text-neutral-900 shadow-[3px_3px_0_#9ca3af]">
                        <span id="offline-feedback-text">Memeriksa status jaringan dan keterhubungan ke server LaporUNTAN...</span>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5">
                        <button type="button" id="btn-retry-connection" onclick="checkAndReconnect()"
                            class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-md border-2 border-neutral-900 bg-neutral-900 text-white text-xs sm:text-sm font-black uppercase tracking-wider shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all cursor-pointer">
                            <svg id="retry-icon" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span id="retry-btn-text">Coba Hubungkan Kembali</span>
                        </button>

                        <a href="{{ route('home') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-md border-2 border-neutral-400 bg-white text-neutral-900 text-xs sm:text-sm font-extrabold uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 transition-all">
                            <span>Ke Beranda Utama</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        (function () {
            const badge = document.getElementById('offline-status-badge');
            const statusText = document.getElementById('offline-status-text');
            const feedbackBox = document.getElementById('offline-feedback-box');
            const feedbackText = document.getElementById('offline-feedback-text');
            const retryBtn = document.getElementById('btn-retry-connection');
            const retryBtnText = document.getElementById('retry-btn-text');
            let isChecking = false;

            function setUiState(state, message) {
                if (!badge || !statusText) return;

                if (state === 'online') {
                    badge.className = 'inline-flex items-center gap-2 px-2.5 py-1 rounded-sm border-2 border-white bg-emerald-600 text-white text-[11px] font-black uppercase tracking-wider';
                    statusText.textContent = 'Status: Online';
                } else if (state === 'reconnecting') {
                    badge.className = 'inline-flex items-center gap-2 px-2.5 py-1 rounded-sm border-2 border-neutral-900 bg-amber-400 text-neutral-900 text-[11px] font-black uppercase tracking-wider';
                    statusText.textContent = 'Status: Memeriksa Koneksi...';
                } else {
                    badge.className = 'inline-flex items-center gap-2 px-2.5 py-1 rounded-sm border-2 border-white bg-red-600 text-white text-[11px] font-black uppercase tracking-wider';
                    statusText.textContent = 'Status: Offline';
                }

                if (feedbackBox && feedbackText) {
                    if (message) {
                        feedbackBox.classList.remove('hidden');
                        feedbackText.textContent = message;
                    } else {
                        feedbackBox.classList.add('hidden');
                    }
                }
            }

            window.checkAndReconnect = async function () {
                if (isChecking) return;
                isChecking = true;

                if (retryBtn) retryBtn.disabled = true;
                if (retryBtnText) retryBtnText.textContent = 'Memeriksa Koneksi...';
                setUiState('reconnecting', 'Sedang memeriksa keterhubungan ke server LaporUNTAN...');

                if (!navigator.onLine) {
                    setUiState('offline', 'Perangkat Anda masih terdeteksi offline. Periksa Wi-Fi atau data seluler Anda terlebih dahulu.');
                    if (retryBtn) retryBtn.disabled = false;
                    if (retryBtnText) retryBtnText.textContent = 'Coba Hubungkan Kembali';
                    isChecking = false;
                    return;
                }

                try {
                    const controller = new AbortController();
                    const timer = setTimeout(() => controller.abort(), 6000);

                    const response = await fetch('/manifest.webmanifest?ping=' + Date.now(), {
                        method: 'GET',
                        cache: 'no-store',
                        headers: {
                            'Cache-Control': 'no-cache'
                        },
                        signal: controller.signal
                    });

                    clearTimeout(timer);

                    if (response.ok) {
                        setUiState('online', 'Koneksi internet telah pulih! Memuat ulang halaman...');
                        setTimeout(() => {
                            if (window.location.pathname === '/offline') {
                                window.location.href = '/';
                            } else {
                                window.location.reload();
                            }
                        }, 350);
                        return;
                    }
                    throw new Error('Server unreachable');
                } catch (err) {
                    setUiState('offline', 'Server LaporUNTAN belum dapat dijangkau. Pastikan koneksi internet Anda stabil lalu coba kembali.');
                } finally {
                    if (retryBtn) retryBtn.disabled = false;
                    if (retryBtnText) retryBtnText.textContent = 'Coba Hubungkan Kembali';
                    isChecking = false;
                }
            };

            window.addEventListener('online', () => {
                setUiState('reconnecting', 'Sinyal jaringan terdeteksi. Memeriksa koneksi ke server...');
                window.checkAndReconnect();
            });

            window.addEventListener('offline', () => {
                setUiState('offline', 'Koneksi internet terputus.');
            });

            if (navigator.onLine && window.location.pathname === '/offline') {
                setUiState('online', 'Perangkat saat ini terhubung ke jaringan. Tekan tombol di bawah untuk kembali ke aplikasi.');
            } else {
                setUiState('offline', '');
            }
        })();
    </script>
</body>

</html>
