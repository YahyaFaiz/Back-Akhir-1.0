<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Perintah Kerja (SPK) Perbaikan — LaporUNTAN</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            background: #f3f4f6;
            color: #111827;
            font-family: "Instrument Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
        }

        .toolbar {
            max-width: 210mm;
            margin: 0 auto 16px auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #171717;
            color: #ffffff;
            padding: 12px 16px;
            border: 2px solid #171717;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            font-size: 9.5pt;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 2px solid #ffffff;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .btn-back {
            background: transparent;
            color: #ffffff;
        }

        .btn-print {
            background: #4f46e5;
            color: #ffffff;
            border-color: #c7d2fe;
        }

        .spk-sheet {
            max-width: 210mm;
            margin: 0 auto 24px auto;
            background: #ffffff;
            padding: 12mm 14mm;
            border: 1px solid #d1d5db;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        .spk-page-break {
            break-after: page;
            page-break-after: always;
        }

        .letterhead {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .letterhead-logo {
            width: 58px;
            height: 58px;
            flex-shrink: 0;
            object-fit: contain;
        }

        .letterhead-text {
            flex: 1;
            text-align: center;
            padding-right: 36px;
        }

        .letterhead-ministry {
            font-size: 9pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .letterhead-univ {
            font-size: 13pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .letterhead-unit {
            font-size: 10pt;
            font-weight: 800;
            text-transform: uppercase;
            color: #1f2937;
        }

        .letterhead-address {
            font-size: 8pt;
            color: #4b5563;
            margin-top: 2px;
        }

        .spk-header {
            text-align: center;
            margin-bottom: 14px;
        }

        .spk-title {
            font-size: 12pt;
            font-weight: 900;
            text-transform: uppercase;
            margin: 0;
            text-decoration: underline;
        }

        .spk-number {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 10pt;
            font-weight: 800;
            margin-top: 3px;
            color: #111827;
        }

        .section-box {
            border: 1.5px solid #111827;
            margin-bottom: 12px;
        }

        .section-box-title {
            background: #e5e7eb;
            border-bottom: 1px solid #111827;
            padding: 5px 10px;
            font-size: 8.8pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        .info-table td {
            padding: 5px 10px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }

        .info-table tr:last-child td {
            border-bottom: none;
        }

        .info-label {
            width: 34%;
            font-weight: 700;
            color: #374151;
            background: #f9fafb;
            border-right: 1px solid #e5e7eb;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .badge {
            display: inline-block;
            padding: 2px 7px;
            font-size: 8pt;
            font-weight: 800;
            text-transform: uppercase;
            border: 1px solid #111827;
            border-radius: 2px;
        }

        .badge-darurat {
            background: #fee2e2;
            color: #991b1b;
            border-color: #991b1b;
        }

        .badge-sedang {
            background: #fef3c7;
            color: #92400e;
            border-color: #92400e;
        }

        .badge-ringan {
            background: #d1fae5;
            color: #065f46;
            border-color: #065f46;
        }

        .evidence-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 10px;
        }

        .photo-frame {
            border: 1px dashed #6b7280;
            padding: 6px;
            text-align: center;
            min-height: 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f9fafb;
        }

        .photo-frame img {
            max-width: 100%;
            max-height: 165px;
            object-fit: contain;
        }

        .field-notes-box {
            border: 1px solid #9ca3af;
            padding: 8px 10px;
            min-height: 150px;
            font-size: 8.8pt;
            background: #ffffff;
        }

        .signature-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .signature-grid td {
            width: 50%;
            border: 1px solid #111827;
            padding: 8px 12px;
            vertical-align: top;
            font-size: 9pt;
        }

        .sig-space {
            height: 58px;
        }

        .sig-name {
            font-weight: 800;
            text-decoration: underline;
        }

        .empty-state {
            max-width: 210mm;
            margin: 30px auto;
            background: #ffffff;
            border: 2px solid #111827;
            padding: 32px;
            text-align: center;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .spk-sheet {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }

            .signature-grid,
            .section-box {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <div class="toolbar no-print">
        <div>
            <strong>DOKUMEN SURAT PERINTAH KERJA (SPK) PERBAIKAN — A4 PORTRAIT</strong>
            <div style="font-size: 8.5pt; color: #d1d5db;">
                Total dokumen SPK siap cetak: {{ $spkItems->count() }} lembar kerja operasional.
            </div>
        </div>
        <div class="toolbar-actions">
            <a href="{{ $backUrl }}" class="btn btn-back">&larr; Kembali ke Dashboard</a>
            @if ($spkItems->isNotEmpty())
                <button type="button" onclick="window.print()" class="btn btn-print">🖨️ Cetak Dokumen SPK</button>
            @endif
        </div>
    </div>

    @forelse ($spkItems as $index => $item)
        @php
            $sevBadgeClass = match ($item['effective_severity_key']) {
                'darurat' => 'badge-darurat',
                'sedang' => 'badge-sedang',
                default => 'badge-ringan',
            };
        @endphp
        <div class="spk-sheet {{ ! $loop->last ? 'spk-page-break' : '' }}">
            <!-- 1. KOP SURAT / IDENTITAS UNIT PENERBIT -->
            <header class="letterhead">
                <img src="{{ asset('icons/icon.svg') }}" alt="Logo UNTAN" class="letterhead-logo">
                <div class="letterhead-text">
                    <div class="letterhead-ministry">{{ $metadata['kementerian'] }}</div>
                    <div class="letterhead-univ">{{ $metadata['universitas'] }}</div>
                    <div class="letterhead-unit">{{ $metadata['unit_line'] }}</div>
                    <div class="letterhead-address">{{ $metadata['alamat_kampus'] }}</div>
                </div>
            </header>

            <!-- 2 & 3. NOMOR SPK DAN TANGGAL PENERBITAN -->
            <div class="spk-header">
                <h1 class="spk-title">SURAT PERINTAH KERJA (SPK) PERBAIKAN FASILITAS</h1>
                <div class="spk-number">Nomor SPK: {{ $item['nomor_spk'] }}</div>
                <div style="font-size: 8.8pt; color: #374151; margin-top: 2px;">
                    Tanggal Penerbitan SPK: <strong>{{ $item['tgl_spk'] ?? '-' }}</strong> | Status Pekerjaan: <strong>{{ $item['status'] }}</strong>
                </div>
            </div>

            <!-- 4 & 7. IDENTITAS LOKASI KERUSAKAN & KOORDINAT -->
            <div class="section-box">
                <div class="section-box-title">A. Identitas Lokasi Kerusakan</div>
                <table class="info-table">
                    <tr>
                        <td class="info-label">Kode &amp; Tanggal Laporan</td>
                        <td><strong class="mono">{{ $item['kode_laporan'] }}</strong> ({{ $item['tanggal_lapor_waktu'] }})</td>
                    </tr>
                    <tr>
                        <td class="info-label">Fakultas / Wilayah</td>
                        <td>{{ $item['fakultas_display'] }} ({{ $item['wilayah_scope'] }})</td>
                    </tr>
                    <tr>
                        <td class="info-label">Program Studi / Unit</td>
                        <td>{{ $item['prodi_display'] }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Gedung &amp; Detail Ruangan</td>
                        <td>
                            <strong>{{ $item['gedung_display'] }}</strong>
                            — {{ $item['detail_ruang'] ?? $item['lokasi_fisik'] }}
                        </td>
                    </tr>
                    <tr>
                        <td class="info-label">Koordinat Lokasi (GPS)</td>
                        <td class="mono">
                            {{ ($item['lat'] && $item['lng']) ? ($item['lat'] . ', ' . $item['lng']) : '-' }}
                        </td>
                    </tr>
                </table>
            </div>

            <!-- 5 & 6. URAIAN PEKERJAAN & TINGKAT DAMPAK KERUSAKAN -->
            <div class="section-box">
                <div class="section-box-title">B. Uraian Pekerjaan &amp; Tingkat Dampak Kerusakan</div>
                <table class="info-table">
                    <tr>
                        <td class="info-label">Judul Kerusakan / Pekerjaan</td>
                        <td><strong>{{ $item['judul'] }}</strong></td>
                    </tr>
                    <tr>
                        <td class="info-label">Kelompok &amp; Kategori Fasilitas</td>
                        <td>
                            {{ $item['category_group'] }} — {{ $item['kategori'] }}
                            @if ($item['subkategori'] !== '-')
                                ({{ $item['subkategori'] }})
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="info-label">Tingkat Dampak Kerusakan</td>
                        <td>
                            <span class="badge {{ $sevBadgeClass }}">{{ $item['effective_severity_label'] }}</span>
                            <span style="font-size: 8.3pt; color: #4b5563; margin-left: 6px;">
                                ({{ $item['effective_severity_subtitle'] }})
                            </span>
                            <div style="font-size: 8pt; color: #4b5563; margin-top: 2px;">
                                Penilaian Awal Pelapor: {{ $item['initial_severity_label'] }}
                                @if ($item['is_severity_verified'])
                                    | Hasil Verifikasi Admin: {{ $item['verified_severity_label'] }}
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="info-label">Uraian / Deskripsi Awal</td>
                        <td>{{ $item['catatan_pelapor'] ?? 'Sesuai temuan visual pada lokasi titik koordinat laporan.' }}</td>
                    </tr>
                </table>
            </div>

            <!-- 8 & 9. FOTO BUKTI BEFORE & CATATAN PEKERJAAN -->
            <div class="section-box">
                <div class="section-box-title">C. Dokumentasi Bukti Awal (Before) &amp; Catatan Pekerjaan</div>
                <div class="evidence-grid">
                    <div class="photo-frame">
                        <div style="font-size: 8pt; font-weight: 800; text-transform: uppercase; margin-bottom: 6px; color: #374151;">
                            Foto Bukti Kerusakan (Before)
                        </div>
                        @if ($item['foto_url'])
                            <img src="{{ $item['foto_url'] }}"
                                 alt="Foto Bukti Before {{ $item['kode_laporan'] }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <div style="display: none; font-size: 8pt; color: #6b7280; padding: 16px;">
                                File foto bukti tersimpan di server ({{ $item['kode_laporan'] }}).
                            </div>
                        @else
                            <div style="font-size: 8pt; color: #6b7280;">Tidak ada lampiran foto.</div>
                        @endif
                    </div>

                    <div class="field-notes-box">
                        <div style="font-weight: 800; text-transform: uppercase; font-size: 8pt; color: #374151; margin-bottom: 4px;">
                            Catatan Pekerjaan / Instruksi Teknis:
                        </div>
                        @if ($item['catatan_teknisi'])
                            <div style="margin-bottom: 6px;">
                                <strong>Catatan Teknisi:</strong> {{ $item['catatan_teknisi'] }}
                            </div>
                        @endif
                        @if ($item['catatan_tindak_lanjut'] && $item['catatan_tindak_lanjut'] !== $item['catatan_teknisi'])
                            <div style="margin-bottom: 6px;">
                                <strong>Instruksi Moderasi:</strong> {{ $item['catatan_tindak_lanjut'] }}
                            </div>
                        @endif
                        @if (! $item['catatan_teknisi'] && ! $item['catatan_tindak_lanjut'])
                            <div style="color: #6b7280; font-style: italic; margin-bottom: 8px;">
                                Lakukan pemeriksaan dan perbaikan sesuai standar teknis pemeliharaan sarana prasarana kampus.
                            </div>
                        @endif
                        <hr style="border: none; border-top: 1px dashed #d1d5db; margin: 8px 0;">
                        <div style="font-size: 8pt; color: #4b5563;">
                            <strong>Catatan Hasil Pemeriksaan Lapangan (Diisi Teknisi):</strong>
                            <div style="height: 48px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 10 & 11. KOLOM NAMA & PARAF TEKNISI + KOLOM VERIFIKASI / PENGESAHAN -->
            <table class="signature-grid signature-block">
                <tr>
                    <td>
                        <div style="font-weight: 800;">Pelaksana Teknis / Teknisi Perbaikan</div>
                        <div style="font-size: 8pt; color: #4b5563;">Tanggal Pelaksanaan: ....../....../20....</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">( .................................................... )</div>
                        <div style="font-size: 8.2pt; color: #374151;">Nama Terang &amp; Paraf Teknisi</div>
                    </td>
                    <td>
                        <div>{{ $metadata['tempat_tanggal_ttd'] }}</div>
                        <div style="font-weight: 800;">Diverifikasi / Disahkan Oleh: {{ $metadata['jabatan_pejabat'] }},</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $metadata['nama_pejabat'] }}</div>
                        <div style="font-size: 8.2pt; color: #374151;">
                            @if ($metadata['nip_pejabat'])
                                NIP. {{ $metadata['nip_pejabat'] }}
                            @else
                                NIP. -
                            @endif
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    @empty
        <div class="empty-state">
            <h2 style="margin-top: 0;">Belum Ada Dokumen SPK Aktif</h2>
            <p style="color: #4b5563; font-size: 9.5pt;">
                Tidak ditemukan laporan yang telah memiliki Nomor SPK pada cakupan wilayah dan filter saat ini.
                Pencetakan dokumen tidak menerbitkan SPK baru secara otomatis.
            </p>
            <a href="{{ $backUrl }}" class="btn btn-print" style="margin-top: 12px;">&larr; Kembali ke Dashboard Rekapitulasi</a>
        </div>
    @endforelse

</body>
</html>
