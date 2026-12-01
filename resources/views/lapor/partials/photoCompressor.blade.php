<script>
    /**
     * LaporUNTAN Client-Side Photo Compression Engine (HTML5 Canvas)
     * Digunakan bersama oleh:
     * 1. Buat Laporan (capturePhoto dari stream kamera WebRTC)
     * 2. Validasi Voting (handleVotePhoto dari kamera / galeri file input)
     *
     * Fitur:
     * - Proportional Downscaling (sisi terpanjang maks 1600px, rasio aspek asli terjaga, tanpa crop)
     * - High-quality smoothing (imageSmoothingEnabled = true, imageSmoothingQuality = 'high')
     * - Adaptive Compression bertahap (0.82 -> 0.78 -> 0.72 -> 0.68 -> 0.65) menuju target <= 400 KB (200-400 KB)
     * - Penanganan orientasi EXIF otomatis (createImageBitmap from-image / fallback Image decode)
     * - Konsistensi MIME type, ekstensi file, dan isi biner (JPEG utama, alternatif WebP/PNG jika didukung)
     */
    (function () {
        if (typeof window === 'undefined' || window.LaporPhotoCompressor) {
            return;
        }

        const DEFAULT_MAX_DIMENSION = 1600;
        const DEFAULT_TARGET_MIN_BYTES = 200 * 1024; // 200 KB
        const DEFAULT_TARGET_MAX_BYTES = 400 * 1024; // 400 KB
        const DEFAULT_MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5 MB (batas keamanan backend)
        const DEFAULT_MAX_INPUT_BYTES = 25 * 1024 * 1024; // 25 MB (batas aman file mentah resolusi tinggi sebelum kompresi)
        const DEFAULT_QUALITY_STEPS = [0.82, 0.78, 0.72, 0.68, 0.65];

        const MIME_TO_EXT = {
            'image/jpeg': 'jpg',
            'image/jpg': 'jpg',
            'image/webp': 'webp',
            'image/png': 'png',
            'image/gif': 'gif',
        };

        const ALLOWED_INPUT_MIMES = [
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/webp',
            'image/gif',
        ];

        function normalizeMimeType(mime) {
            const clean = String(mime || '').toLowerCase().trim();
            if (clean === 'image/jpg') {
                return 'image/jpeg';
            }
            return clean;
        }

        function getExtensionForMime(mime) {
            const norm = normalizeMimeType(mime);
            return MIME_TO_EXT[norm] || 'jpg';
        }

        function formatBytes(bytes) {
            const b = Number(bytes || 0);
            if (!Number.isFinite(b) || b <= 0) return '0 KB';
            if (b < 1024) return b + ' B';
            const kb = b / 1024;
            if (kb < 1024) return Math.round(kb) + ' KB';
            return (kb / 1024).toFixed(2) + ' MB';
        }

        function calculateProportionalDimensions(srcWidth, srcHeight, maxDimension = DEFAULT_MAX_DIMENSION) {
            const w = Math.max(1, Math.round(Number(srcWidth) || 0));
            const h = Math.max(1, Math.round(Number(srcHeight) || 0));
            const limit = Math.max(100, Math.round(Number(maxDimension) || DEFAULT_MAX_DIMENSION));

            const longestSide = Math.max(w, h);
            if (longestSide <= limit) {
                return {
                    width: w,
                    height: h,
                    resized: false,
                    scale: 1,
                };
            }

            const scale = limit / longestSide;
            return {
                width: Math.max(1, Math.round(w * scale)),
                height: Math.max(1, Math.round(h * scale)),
                resized: true,
                scale: scale,
            };
        }

        function dataUrlToBlob(dataUrl) {
            if (typeof dataUrl !== 'string' || !dataUrl.startsWith('data:image/')) {
                throw new Error('Hasil konversi gambar tidak valid.');
            }
            const parts = dataUrl.split(',');
            if (parts.length < 2 || !parts[1]) {
                throw new Error('Data gambar kosong setelah proses kompresi.');
            }
            const mimeMatch = parts[0].match(/^data:(image\/[a-zA-Z0-9.+-]+);base64$/i);
            const mime = normalizeMimeType(mimeMatch ? mimeMatch[1] : 'image/jpeg');
            const binaryString = atob(parts[1]);
            const len = binaryString.length;
            if (len === 0) {
                throw new Error('Data biner gambar kosong.');
            }
            const bytes = new Uint8Array(len);
            for (let i = 0; i < len; i++) {
                bytes[i] = binaryString.charCodeAt(i);
            }
            return new Blob([bytes], { type: mime });
        }

        function blobToDataUrl(blob) {
            return new Promise((resolve, reject) => {
                if (!(blob instanceof Blob) || blob.size <= 0) {
                    return reject(new Error('Data gambar hasil kompresi kosong atau tidak valid.'));
                }
                const reader = new FileReader();
                reader.onload = () => {
                    if (typeof reader.result === 'string' && reader.result.startsWith('data:image/')) {
                        resolve(reader.result);
                    } else {
                        reject(new Error('Gagal membaca hasil kompresi foto.'));
                    }
                };
                reader.onerror = () => reject(new Error('Gagal mengonversi hasil kompresi foto.'));
                reader.readAsDataURL(blob);
            });
        }

        function canvasToBlob(canvas, mimeType = 'image/jpeg', quality = 0.82) {
            const requestedMime = normalizeMimeType(mimeType) || 'image/jpeg';

            return new Promise((resolve, reject) => {
                if (!canvas || !canvas.width || !canvas.height) {
                    return reject(new Error('Dimensi kanvas foto tidak valid.'));
                }

                const fallbackViaDataUrl = () => {
                    try {
                        const dataUrl = canvas.toDataURL(requestedMime, quality);
                        const blob = dataUrlToBlob(dataUrl);
                        if (!blob || blob.size <= 0) {
                            return reject(new Error('Hasil kompresi menghasilkan gambar kosong.'));
                        }
                        resolve(blob);
                    } catch (err) {
                        reject(new Error('Browser gagal memproses kompresi gambar pada kanvas.'));
                    }
                };

                if (typeof canvas.toBlob === 'function') {
                    try {
                        canvas.toBlob(
                            (blob) => {
                                if (blob && blob.size > 0) {
                                    resolve(blob);
                                } else {
                                    fallbackViaDataUrl();
                                }
                            },
                            requestedMime,
                            quality
                        );
                    } catch (_) {
                        fallbackViaDataUrl();
                    }
                } else {
                    fallbackViaDataUrl();
                }
            });
        }

        function yieldToMainThread() {
            return new Promise((resolve) => setTimeout(resolve, 0));
        }

        function renderSourceToCanvas(source, srcWidth, srcHeight, maxDimension, targetMime) {
            const dims = calculateProportionalDimensions(srcWidth, srcHeight, maxDimension);
            const canvas = document.createElement('canvas');
            canvas.width = dims.width;
            canvas.height = dims.height;

            const ctx = canvas.getContext('2d');
            if (!ctx) {
                throw new Error('Konteks HTML5 Canvas 2D tidak tersedia pada perangkat ini.');
            }

            ctx.imageSmoothingEnabled = true;
            if ('imageSmoothingQuality' in ctx) {
                ctx.imageSmoothingQuality = 'high';
            }

            // Isi latar putih jika target adalah JPEG agar gambar PNG/WebP transparan tidak berubah menjadi hitam
            if (normalizeMimeType(targetMime) === 'image/jpeg') {
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, dims.width, dims.height);
            }

            ctx.drawImage(source, 0, 0, dims.width, dims.height);

            return {
                canvas,
                width: dims.width,
                height: dims.height,
                resized: dims.resized,
                scale: dims.scale,
            };
        }

        /**
         * Menjalankan adaptive compression pada canvas yang sudah di-downscale secara proporsional.
         * Menggunakan kualitas bertahap (0.82 -> 0.78 -> 0.72 -> 0.68 -> 0.65) dengan batas percobaan tegas.
         */
        async function runAdaptiveCanvasCompression(source, srcWidth, srcHeight, options = {}) {
            const maxDimension = Number(options.maxDimension) || DEFAULT_MAX_DIMENSION;
            const targetMaxBytes = Number(options.targetMaxBytes) || DEFAULT_TARGET_MAX_BYTES;
            const maxUploadBytes = Number(options.maxUploadBytes) || DEFAULT_MAX_UPLOAD_BYTES;
            const qualitySteps = Array.isArray(options.qualitySteps) && options.qualitySteps.length > 0
                ? options.qualitySteps.slice(0, 6)
                : DEFAULT_QUALITY_STEPS;

            let preferredMime = normalizeMimeType(options.preferredMimeType || 'image/jpeg');
            if (!['image/jpeg', 'image/webp', 'image/png'].includes(preferredMime)) {
                preferredMime = 'image/jpeg';
            }

            const rendered = renderSourceToCanvas(source, srcWidth, srcHeight, maxDimension, preferredMime);
            let activeCanvas = rendered.canvas;
            let finalWidth = rendered.width;
            let finalHeight = rendered.height;

            let bestBlob = null;
            let bestQuality = qualitySteps[0] || 0.82;
            let attempts = 0;

            for (let i = 0; i < qualitySteps.length; i++) {
                const q = Number(qualitySteps[i]);
                attempts++;

                if (i > 0) {
                    await yieldToMainThread();
                }

                let blob = await canvasToBlob(activeCanvas, preferredMime, q);

                // Jika WebP diminta tetapi browser fallback ke image/png, beralih ke image/jpeg agar ukuran tetap optimal
                if (preferredMime === 'image/webp' && normalizeMimeType(blob.type) !== 'image/webp') {
                    preferredMime = 'image/jpeg';
                    const rerendered = renderSourceToCanvas(source, srcWidth, srcHeight, maxDimension, preferredMime);
                    activeCanvas = rerendered.canvas;
                    blob = await canvasToBlob(activeCanvas, preferredMime, q);
                }

                if (!blob || blob.size <= 0) {
                    continue;
                }

                if (!bestBlob || blob.size < bestBlob.size) {
                    bestBlob = blob;
                    bestQuality = q;
                }

                // Hentikan segera jika target <= 400 KB sudah tercapai (prioritaskan kualitas visual)
                if (blob.size <= targetMaxBytes) {
                    bestBlob = blob;
                    bestQuality = q;
                    break;
                }

                // Untuk format lossless (PNG), parameter quality tidak berpengaruh, cukup 1 kali percobaan
                if (normalizeMimeType(blob.type) === 'image/png') {
                    break;
                }
            }

            // Jika setelah seluruh tahap kualitas ukuran masih melebihi batas keamanan aplikasi (5 MB),
            // lakukan satu kali downscale pengaman ke 1280px
            if (bestBlob && bestBlob.size > maxUploadBytes && Math.max(finalWidth, finalHeight) > 1280) {
                await yieldToMainThread();
                const fallbackRender = renderSourceToCanvas(source, srcWidth, srcHeight, 1280, 'image/jpeg');
                const fallbackBlob = await canvasToBlob(fallbackRender.canvas, 'image/jpeg', 0.68);
                if (fallbackBlob && fallbackBlob.size > 0 && fallbackBlob.size < bestBlob.size) {
                    bestBlob = fallbackBlob;
                    bestQuality = 0.68;
                    finalWidth = fallbackRender.width;
                    finalHeight = fallbackRender.height;
                    attempts++;
                }
            }

            if (!bestBlob || bestBlob.size <= 0) {
                throw new Error('Gagal menghasilkan foto terkompresi yang valid.');
            }

            if (bestBlob.size > maxUploadBytes) {
                throw new Error(
                    `Ukuran foto setelah kompresi (${formatBytes(bestBlob.size)}) masih melebihi batas maksimal 5 MB.`
                );
            }

            const actualMime = normalizeMimeType(bestBlob.type || preferredMime || 'image/jpeg');
            const extension = getExtensionForMime(actualMime);

            return {
                blob: bestBlob,
                mimeType: actualMime,
                extension: extension,
                width: finalWidth,
                height: finalHeight,
                originalWidth: Math.round(Number(srcWidth) || finalWidth),
                originalHeight: Math.round(Number(srcHeight) || finalHeight),
                resized: rendered.resized || finalWidth !== srcWidth || finalHeight !== srcHeight,
                quality: bestQuality,
                attempts: attempts,
                sizeBytes: bestBlob.size,
                sizeFormatted: formatBytes(bestBlob.size),
            };
        }

        /**
         * Memuat File/Blob menjadi sumber gambar dengan mempertahankan orientasi EXIF smartphone.
         */
        async function loadImageSource(fileOrBlob) {
            if (typeof createImageBitmap === 'function') {
                try {
                    const bitmap = await createImageBitmap(fileOrBlob, {
                        imageOrientation: 'from-image',
                    });
                    if (bitmap && bitmap.width > 0 && bitmap.height > 0) {
                        return {
                            source: bitmap,
                            width: bitmap.width,
                            height: bitmap.height,
                            cleanup: () => {
                                try {
                                    if (typeof bitmap.close === 'function') bitmap.close();
                                } catch (_) {}
                            },
                        };
                    }
                } catch (_) {
                    try {
                        const bitmapFallback = await createImageBitmap(fileOrBlob);
                        if (bitmapFallback && bitmapFallback.width > 0 && bitmapFallback.height > 0) {
                            return {
                                source: bitmapFallback,
                                width: bitmapFallback.width,
                                height: bitmapFallback.height,
                                cleanup: () => {
                                    try {
                                        if (typeof bitmapFallback.close === 'function') bitmapFallback.close();
                                    } catch (_) {}
                                },
                            };
                        }
                    } catch (_) {
                        // Lanjut ke fallback HTMLImageElement di bawah
                    }
                }
            }

            return new Promise((resolve, reject) => {
                const objectUrl = URL.createObjectURL(fileOrBlob);
                const img = new Image();

                const cleanup = () => {
                    try {
                        URL.revokeObjectURL(objectUrl);
                    } catch (_) {}
                };

                img.onload = () => {
                    const w = img.naturalWidth || img.width;
                    const h = img.naturalHeight || img.height;
                    if (!w || !h) {
                        cleanup();
                        return reject(new Error('File gambar tidak memiliki dimensi yang valid atau rusak.'));
                    }
                    resolve({
                        source: img,
                        width: w,
                        height: h,
                        cleanup: cleanup,
                    });
                };

                img.onerror = () => {
                    cleanup();
                    reject(new Error('File gambar rusak atau formatnya tidak dapat dibaca oleh browser.'));
                };

                img.src = objectUrl;
            });
        }

        function buildConsistentFileName(originalName, extension) {
            const ext = String(extension || 'jpg').replace(/^\.+/, '').toLowerCase() || 'jpg';
            const rawBase = String(originalName || 'foto-bukti')
                .replace(/\.[^/.]+$/, '')
                .replace(/[^a-zA-Z0-9_-]+/g, '_')
                .replace(/^_+|_+$/g, '')
                .slice(0, 60);
            const safeBase = rawBase || 'foto_bukti';
            return `${safeBase}.${ext}`;
        }

        /**
         * 1. Kompresi frame video kamera langsung (Digunakan pada Buat Laporan - capturePhoto)
         */
        async function compressVideoFrame(videoElement, options = {}) {
            if (!videoElement) {
                throw new Error('Elemen video kamera tidak ditemukan.');
            }

            const srcWidth = Number(videoElement.videoWidth) || 1280;
            const srcHeight = Number(videoElement.videoHeight) || 720;

            if (srcWidth <= 0 || srcHeight <= 0) {
                throw new Error('Kamera belum siap mengambil gambar. Tunggu tampilan kamera muncul lalu coba lagi.');
            }

            const result = await runAdaptiveCanvasCompression(videoElement, srcWidth, srcHeight, {
                maxDimension: options.maxDimension || DEFAULT_MAX_DIMENSION,
                targetMaxBytes: options.targetMaxBytes || DEFAULT_TARGET_MAX_BYTES,
                maxUploadBytes: options.maxUploadBytes || DEFAULT_MAX_UPLOAD_BYTES,
                qualitySteps: options.qualitySteps || DEFAULT_QUALITY_STEPS,
                preferredMimeType: options.preferredMimeType || 'image/jpeg',
            });

            const dataUrl = await blobToDataUrl(result.blob);
            const fileName = buildConsistentFileName('lapor_camera_' + Date.now(), result.extension);
            let fileObj = result.blob;
            if (typeof File === 'function') {
                try {
                    fileObj = new File([result.blob], fileName, {
                        type: result.mimeType,
                        lastModified: Date.now(),
                    });
                } catch (_) {}
            }

            return {
                ...result,
                dataUrl: dataUrl,
                file: fileObj,
                fileName: fileName,
            };
        }

        /**
         * 2. Kompresi File foto dari kamera/galeri (Digunakan pada Validasi Voting - handleVotePhoto)
         */
        async function compressImageFile(file, options = {}) {
            if (!file || !(file instanceof Blob)) {
                throw new Error('File foto tidak ditemukan.');
            }

            if (file.size <= 0) {
                throw new Error('File foto kosong (0 byte). Silakan pilih file foto yang valid.');
            }

            const inputMime = normalizeMimeType(file.type);
            if (!ALLOWED_INPUT_MIMES.includes(inputMime)) {
                throw new Error('Format foto tidak didukung. Gunakan file JPG, PNG, atau WEBP.');
            }

            const maxInputBytes = Number(options.maxInputBytes) || DEFAULT_MAX_INPUT_BYTES;
            if (file.size > maxInputBytes) {
                throw new Error(
                    `Ukuran foto asli terlalu besar (${formatBytes(file.size)}). Pilih foto dengan ukuran di bawah ${formatBytes(maxInputBytes)}.`
                );
            }

            const targetMaxBytes = Number(options.targetMaxBytes) || DEFAULT_TARGET_MAX_BYTES;
            const maxDimension = Number(options.maxDimension) || DEFAULT_MAX_DIMENSION;

            const decoded = await loadImageSource(file);
            try {
                const srcWidth = decoded.width;
                const srcHeight = decoded.height;
                const needsResize = Math.max(srcWidth, srcHeight) > maxDimension;

                // Gunakan JPEG sebagai format utama hasil kompresi foto bukti kerusakan
                const preferredMime = options.preferredMimeType
                    ? normalizeMimeType(options.preferredMimeType)
                    : 'image/jpeg';

                const compressed = await runAdaptiveCanvasCompression(decoded.source, srcWidth, srcHeight, {
                    maxDimension: maxDimension,
                    targetMaxBytes: targetMaxBytes,
                    maxUploadBytes: options.maxUploadBytes || DEFAULT_MAX_UPLOAD_BYTES,
                    qualitySteps: options.qualitySteps || DEFAULT_QUALITY_STEPS,
                    preferredMimeType: preferredMime,
                });

                let finalBlob = compressed.blob;
                let finalMime = compressed.mimeType;
                let finalExt = compressed.extension;
                let finalQuality = compressed.quality;
                let wasKeptOriginal = false;

                // Pertahankan kualitas foto yang ukurannya sudah kecil (<= targetMaxBytes & dimensi <= 1600px)
                // apabila kompresi ulang justru memperbesar ukuran file
                if (
                    !needsResize &&
                    file.size <= targetMaxBytes &&
                    ['image/jpeg', 'image/png', 'image/webp'].includes(inputMime) &&
                    compressed.blob.size >= file.size
                ) {
                    finalBlob = file.slice(0, file.size, inputMime);
                    finalMime = inputMime;
                    finalExt = getExtensionForMime(inputMime);
                    finalQuality = 1.0;
                    wasKeptOriginal = true;
                }

                const fileName = buildConsistentFileName(file.name || 'vote_photo', finalExt);
                let fileObj = finalBlob;
                if (typeof File === 'function') {
                    try {
                        fileObj = new File([finalBlob], fileName, {
                            type: finalMime,
                            lastModified: Date.now(),
                        });
                    } catch (_) {}
                }

                const savingsBytes = Math.max(0, file.size - finalBlob.size);
                const savingsPercent = file.size > 0
                    ? Math.max(0, Math.round((savingsBytes / file.size) * 100))
                    : 0;

                return {
                    blob: finalBlob,
                    file: fileObj,
                    fileName: fileName,
                    mimeType: finalMime,
                    extension: finalExt,
                    width: compressed.width,
                    height: compressed.height,
                    originalWidth: srcWidth,
                    originalHeight: srcHeight,
                    originalSizeBytes: file.size,
                    originalSizeFormatted: formatBytes(file.size),
                    sizeBytes: finalBlob.size,
                    sizeFormatted: formatBytes(finalBlob.size),
                    savingsBytes: savingsBytes,
                    savingsPercent: savingsPercent,
                    quality: finalQuality,
                    attempts: compressed.attempts,
                    resized: compressed.resized,
                    wasKeptOriginal: wasKeptOriginal,
                };
            } finally {
                if (decoded && typeof decoded.cleanup === 'function') {
                    decoded.cleanup();
                }
            }
        }

        window.LaporPhotoCompressor = {
            DEFAULT_MAX_DIMENSION,
            DEFAULT_TARGET_MIN_BYTES,
            DEFAULT_TARGET_MAX_BYTES,
            DEFAULT_MAX_UPLOAD_BYTES,
            DEFAULT_QUALITY_STEPS,
            normalizeMimeType,
            getExtensionForMime,
            formatBytes,
            calculateProportionalDimensions,
            buildConsistentFileName,
            canvasToBlob,
            blobToDataUrl,
            dataUrlToBlob,
            compressVideoFrame,
            compressImageFile,
        };
    })();
</script>
