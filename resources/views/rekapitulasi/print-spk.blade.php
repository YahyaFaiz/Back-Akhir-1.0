<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Perintah Kerja (SPK) Perbaikan — LaporUNTAN</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 13mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 18px;
            background: #f3f4f6;
            color: #111827;
            font-family: "Instrument Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.4;
        }

        .toolbar {
            max-width: 210mm;
            margin: 0 auto 14px auto;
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
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            font-size: 9pt;
            font-weight: 800;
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

        .btn-wa {
            background: #059669;
            color: #ffffff;
            border: 1.5px solid #111827;
            padding: 5px 10px;
            font-size: 8pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            cursor: pointer;
            box-shadow: 2px 2px 0 #111827;
        }

        .btn-wa:hover {
            background: #047857;
        }

        .spk-sheet {
            max-width: 210mm;
            margin: 0 auto 22px auto;
            background: #ffffff;
            padding: 10mm 12mm;
            border: 1.5px solid #d1d5db;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        .spk-page-break {
            break-after: page;
            page-break-after: always;
        }

        .sheet-action-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 10px;
            margin-bottom: 10px;
            background: #f9fafb;
            border: 1.5px dashed #9ca3af;
            font-size: 8.2pt;
        }

        .letterhead {
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 3px double #111827;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .letterhead-logo {
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            object-fit: contain;
        }

        .letterhead-text {
            flex: 1;
            text-align: center;
            padding-right: 32px;
        }

        .letterhead-ministry {
            font-size: 8.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .letterhead-univ {
            font-size: 12.5pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .letterhead-unit {
            font-size: 9.5pt;
            font-weight: 800;
            text-transform: uppercase;
            color: #1f2937;
        }

        .letterhead-address {
            font-size: 7.8pt;
            color: #4b5563;
            margin-top: 1px;
        }

        .spk-header {
            text-align: center;
            margin-bottom: 10px;
        }

        .spk-title {
            font-size: 11.5pt;
            font-weight: 900;
            text-transform: uppercase;
            margin: 0;
            text-decoration: underline;
        }

        .spk-number {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 9.5pt;
            font-weight: 800;
            margin-top: 2px;
            color: #111827;
        }

        .dispatch-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            border: 1.5px solid #111827;
            background: #f3f4f6;
            padding: 4px 10px;
            margin-bottom: 9px;
            font-size: 8.2pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .section-box {
            border: 1.5px solid #111827;
            margin-bottom: 9px;
        }

        .section-box-title {
            background: #e5e7eb;
            border-bottom: 1.5px solid #111827;
            padding: 4px 10px;
            font-size: 8.5pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .location-qr-layout {
            display: table;
            width: 100%;
            border-collapse: collapse;
        }

        .location-col {
            display: table-cell;
            vertical-align: top;
        }

        .qr-col {
            display: table-cell;
            width: 148px;
            border-left: 1.5px solid #111827;
            padding: 8px;
            text-align: center;
            vertical-align: middle;
            background: #ffffff;
        }

        .qr-svg-box {
            width: 116px;
            height: 116px;
            margin: 0 auto;
            padding: 4px;
            border: 1.5px solid #111827;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qr-svg-box svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .qr-caption {
            margin-top: 5px;
            font-size: 7pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #111827;
            line-height: 1.25;
        }

        .qr-unavailable {
            width: 116px;
            min-height: 96px;
            margin: 0 auto;
            padding: 8px 6px;
            border: 1.5px dashed #6b7280;
            background: #f9fafb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 7.8pt;
            font-weight: 700;
            color: #4b5563;
            line-height: 1.3;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.7pt;
        }

        .info-table td {
            padding: 4.5px 9px;
            border-bottom: 1px solid #d1d5db;
            vertical-align: top;
        }

        .info-table tr:last-child td {
            border-bottom: none;
        }

        .info-label {
            width: 34%;
            font-weight: 700;
            color: #1f2937;
            background: #f9fafb;
            border-right: 1px solid #d1d5db;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .badge {
            display: inline-block;
            padding: 1.5px 7px;
            font-size: 7.8pt;
            font-weight: 900;
            text-transform: uppercase;
            border: 1.5px solid #111827;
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
            grid-template-columns: 1fr 1.15fr;
            gap: 10px;
            padding: 8px 10px;
        }

        .photo-frame {
            border: 1px dashed #6b7280;
            padding: 6px;
            text-align: center;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f9fafb;
        }

        .photo-frame img {
            max-width: 100%;
            max-height: 125px;
            object-fit: contain;
        }

        .instruction-box {
            border: 1px solid #9ca3af;
            padding: 7px 9px;
            min-height: 120px;
            font-size: 8.5pt;
            background: #ffffff;
        }

        /* Checklist & Form Pemeriksaan Lapangan */
        .inspection-body {
            padding: 8px 10px 10px 10px;
            font-size: 8.7pt;
        }

        .checklist-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
            padding: 6px 8px;
            border: 1.5px solid #111827;
            background: #f9fafb;
            margin-bottom: 9px;
        }

        .check-item {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-weight: 800;
            color: #111827;
            font-size: 8.6pt;
        }

        .check-square {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #111827;
            background: #ffffff;
            flex-shrink: 0;
        }

        .write-group {
            margin-bottom: 8px;
        }

        .write-group:last-child {
            margin-bottom: 0;
        }

        .write-label {
            font-weight: 800;
            font-size: 8.4pt;
            color: #111827;
            margin-bottom: 2px;
        }

        .write-line {
            height: 21px;
            border-bottom: 1.3px dotted #374151;
            width: 100%;
        }

        .signature-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 9px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .signature-grid td {
            width: 50%;
            border: 1.5px solid #111827;
            padding: 7px 11px;
            vertical-align: top;
            font-size: 8.6pt;
        }

        .tech-line-row {
            display: flex;
            align-items: flex-end;
            gap: 6px;
            margin-bottom: 6px;
        }

        .tech-line-label {
            font-weight: 800;
            white-space: nowrap;
            color: #111827;
        }

        .tech-line-fill {
            flex: 1;
            border-bottom: 1.3px dotted #374151;
            height: 15px;
        }

        .sig-space {
            height: 42px;
        }

        .sig-name {
            font-weight: 800;
            text-decoration: underline;
        }

        /* Daftar Urutan Tugas Bundel Kolektif */
        .dispatch-tier {
            border: 1.5px solid #111827;
            margin-bottom: 11px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .dispatch-tier-header {
            padding: 5px 10px;
            font-size: 9pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 1.5px solid #111827;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .tier-darurat {
            background: #fee2e2;
            color: #991b1b;
        }

        .tier-sedang {
            background: #fef3c7;
            color: #92400e;
        }

        .tier-ringan {
            background: #d1fae5;
            color: #065f46;
        }

        .building-block {
            border-bottom: 1px solid #d1d5db;
            padding: 6px 10px;
        }

        .building-block:last-child {
            border-bottom: none;
        }

        .building-title {
            font-size: 8.8pt;
            font-weight: 900;
            color: #111827;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .dispatch-list {
            margin: 0;
            padding-left: 18px;
            font-size: 8.4pt;
        }

        .dispatch-list li {
            margin-bottom: 3px;
        }

        .empty-state {
            max-width: 210mm;
            margin: 30px auto;
            background: #ffffff;
            border: 2px solid #111827;
            padding: 32px;
            text-align: center;
        }

        .wa-toast {
            position: fixed;
            right: 20px;
            bottom: 20px;
            z-index: 9999;
            background: #171717;
            color: #ffffff;
            border: 2px solid #10b981;
            padding: 10px 16px;
            font-size: 9pt;
            font-weight: 800;
            box-shadow: 4px 4px 0 #059669;
            display: none;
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
            .section-box,
            .inspection-box {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <div id="waToast" class="wa-toast no-print" role="status" aria-live="polite"></div>

    <div class="toolbar no-print">
        <div>
            <strong>LEMBAR TUGAS &amp; SURAT PERINTAH KERJA (SPK) TEKNISI — A4 PORTRAIT</strong>
            <div style="font-size: 8.4pt; color: #d1d5db;">
                Total SPK siap cetak: {{ $spkItems->count() }} lembar kerja (Diurutkan otomatis: Prioritas Darurat &rarr; Sedang &rarr; Ringan &amp; Gedung).
            </div>
        </div>
        <div class="toolbar-actions">
            <a href="{{ $backUrl }}" class="btn btn-back">&larr; Kembali ke Rekapitulasi</a>
            @if ($spkItems->isNotEmpty())
                <button type="button" onclick="window.print()" class="btn btn-print">Cetak Dokumen SPK</button>
            @endif
        </div>
    </div>

    {{-- RINGKASAN RUTE PENGERJAAN TEKNISI (Hanya pada cetak bundel kolektif > 1 SPK, tanpa statistik KPI manajerial) --}}
    @if (empty($isSingle) && ! empty($spkPriorityGroups) && $spkItems->count() > 1)
        <div class="spk-sheet spk-page-break">
            <header class="letterhead">
                <img src="{{ asset('icons/icon.svg') }}" alt="Logo UNTAN" class="letterhead-logo">
                <div class="letterhead-text">
                    <div class="letterhead-ministry">{{ $metadata['kementerian'] }}</div>
                    <div class="letterhead-univ">{{ $metadata['universitas'] }}</div>
                    <div class="letterhead-unit">{{ $metadata['unit_line'] }}</div>
                    <div class="letterhead-address">{{ $metadata['alamat_kampus'] }}</div>
                </div>
            </header>

            <div class="spk-header">
                <h1 class="spk-title">DAFTAR URUTAN TUGAS PERBAIKAN LAPANGAN (BUNDEL SPK)</h1>
                <div style="font-size: 8.5pt; color: #374151; margin-top: 3px;">
                    Panduan rute kerja teknisi berdasarkan <strong>Tingkat Prioritas Dampak</strong> dan <strong>Pengelompokan Gedung</strong>
                    ({{ $spkItems->count() }} Tugas SPK • Dicetak {{ $metadata['waktu_cetak_label'] }})
                </div>
            </div>

            @foreach ($spkPriorityGroups as $tier)
                @php
                    $tierHeaderClass = match ($tier['severity_key']) {
                        'darurat' => 'tier-darurat',
                        'sedang' => 'tier-sedang',
                        default => 'tier-ringan',
                    };
                @endphp
                <div class="dispatch-tier">
                    <div class="dispatch-tier-header {{ $tierHeaderClass }}">
                        <span>{{ $tier['priority_title'] }}</span>
                        <span>{{ $tier['total_items'] }} Tugas</span>
                    </div>

                    @foreach ($tier['buildings'] as $bGroup)
                        <div class="building-block">
                            <div class="building-title">
                                Gedung / Area: {{ $bGroup['gedung_label'] }} ({{ $bGroup['count'] }} Tugas)
                            </div>
                            <ol class="dispatch-list">
                                @foreach ($bGroup['items'] as $tItem)
                                    <li>
                                        <strong>[Urutan #{{ $tItem['dispatch_order'] }}]</strong>
                                        <span class="mono" style="font-weight: 700;">{{ $tItem['kode_laporan'] }}</span>
                                        — <strong>{{ $tItem['judul'] }}</strong>
                                        ({{ $tItem['kategori'] }}@if ($tItem['subkategori'] !== '-') - {{ $tItem['subkategori'] }}@endif)
                                        | Lokasi: {{ $tItem['detail_ruang'] ?? $tItem['lokasi_fisik'] }}
                                        | <span class="mono">SPK: <strong>{{ $tItem['nomor_spk'] }}</strong></span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif

    @forelse ($spkItems as $index => $item)
        @php
            $sevBadgeClass = match ($item['effective_severity_key']) {
                'darurat' => 'badge-darurat',
                'sedang' => 'badge-sedang',
                default => 'badge-ringan',
            };
        @endphp
        <div class="spk-sheet {{ ! $loop->last ? 'spk-page-break' : '' }}">
            <!-- Bar Aksi Pratinjau (Tidak ikut tercetak) -->
            <div class="sheet-action-bar no-print">
                <div>
                    <strong>Lembar SPK #{{ $item['dispatch_order'] ?? ($index + 1) }}</strong>
                    — Prioritas: <strong>{{ $item['effective_severity_label'] }}</strong>
                    — Gedung: <strong>{{ $item['gedung_group_label'] ?? $item['gedung_display'] }}</strong>
                </div>
                <button type="button"
                        class="btn-wa"
                        data-wa-summary="{{ $item['wa_summary_text'] }}"
                        onclick="copyWaSummaryFromAttr(this)">
                    Salin Ringkasan untuk WA
                </button>
            </div>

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

            <!-- 2. NOMOR SPK DAN PRIORITAS PENUGASAN -->
            <div class="spk-header">
                <h1 class="spk-title">SURAT PERINTAH KERJA (SPK) PERBAIKAN FASILITAS</h1>
                <div class="spk-number">Nomor SPK: {{ $item['nomor_spk'] }}</div>
                <div style="font-size: 8.4pt; color: #374151; margin-top: 2px;">
                    Tanggal Penerbitan SPK: <strong>{{ $item['tgl_spk'] ?? '-' }}</strong> | Status Pekerjaan: <strong>{{ $item['status'] }}</strong>
                </div>
            </div>

            <div class="dispatch-strip">
                <span>
                    Urutan Tugas #{{ $item['dispatch_order'] ?? ($index + 1) }} — Gedung: {{ $item['gedung_group_label'] ?? $item['gedung_display'] }}
                </span>
                <span>
                    Prioritas: <span class="badge {{ $sevBadgeClass }}">{{ $item['effective_severity_label'] }}</span>
                </span>
            </div>

            <!-- 3. IDENTITAS LOKASI KERUSAKAN + QR CODE GOOGLE MAPS -->
            <div class="section-box">
                <div class="section-box-title">A. Identitas Lokasi Kerusakan &amp; Navigasi Lapangan</div>
                <div class="location-qr-layout">
                    <div class="location-col">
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
                                <td class="info-label">Gedung &amp; Detail Lokasi</td>
                                <td>
                                    <strong>{{ $item['gedung_group_label'] ?? $item['gedung_display'] }}</strong>
                                    — {{ $item['detail_ruang'] ?? $item['lokasi_fisik'] }}
                                </td>
                            </tr>
                            <tr>
                                <td class="info-label">Koordinat Lokasi (GPS)</td>
                                <td>
                                    @if (! empty($item['has_valid_coordinates']))
                                        <div class="mono" style="font-weight: 700;">{{ $item['lat'] }}, {{ $item['lng'] }}</div>
                                        <div class="mono" style="font-size: 7.4pt; color: #4b5563; margin-top: 1px;">
                                            {{ $item['google_maps_url'] }}
                                        </div>
                                    @else
                                        <span style="color: #6b7280; font-style: italic;">Koordinat tidak tersedia</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="qr-col">
                        @if (! empty($item['has_valid_coordinates']) && ! empty($item['qr_code_svg']))
                            <div class="qr-svg-box">
                                {!! $item['qr_code_svg'] !!}
                            </div>
                            <div class="qr-caption">SCAN UNTUK MEMBUKA LOKASI</div>
                        @else
                            <div class="qr-unavailable">
                                Koordinat tidak tersedia
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 4. URAIAN PEKERJAAN & TINGKAT DAMPAK KERUSAKAN -->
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
                        <td class="info-label">Tingkat Dampak Efektif</td>
                        <td>
                            <span class="badge {{ $sevBadgeClass }}">{{ $item['effective_severity_label'] }}</span>
                            <span style="font-size: 8pt; color: #374151; margin-left: 5px;">
                                ({{ $item['effective_severity_subtitle'] }})
                            </span>
                            <span style="font-size: 7.8pt; color: #4b5563; display: block; margin-top: 2px;">
                                Penilaian Awal Pelapor: {{ $item['initial_severity_label'] }}
                                @if ($item['is_severity_verified'])
                                    | Hasil Verifikasi Admin: {{ $item['verified_severity_label'] }}
                                @endif
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="info-label">Uraian / Deskripsi Awal</td>
                        <td>{{ $item['catatan_pelapor'] ?? 'Sesuai temuan visual pada lokasi titik koordinat laporan.' }}</td>
                    </tr>
                </table>
            </div>

            <!-- 5. FOTO BUKTI BEFORE & INSTRUKSI TEKNIS AWAL -->
            <div class="section-box">
                <div class="section-box-title">C. Dokumentasi Bukti Awal (Before) &amp; Instruksi Teknis</div>
                <div class="evidence-grid">
                    <div class="photo-frame">
                        <div style="font-size: 7.8pt; font-weight: 800; text-transform: uppercase; margin-bottom: 4px; color: #374151;">
                            Foto Bukti Kerusakan (Before)
                        </div>
                        @if ($item['foto_url'])
                            <img src="{{ $item['foto_url'] }}"
                                 alt="Foto Bukti Before {{ $item['kode_laporan'] }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <div style="display: none; font-size: 7.8pt; color: #6b7280; padding: 12px;">
                                File foto bukti tersimpan di server ({{ $item['kode_laporan'] }}).
                            </div>
                        @else
                            <div style="font-size: 7.8pt; color: #6b7280;">Tidak ada lampiran foto.</div>
                        @endif
                    </div>

                    <div class="instruction-box">
                        <div style="font-weight: 800; text-transform: uppercase; font-size: 7.8pt; color: #374151; margin-bottom: 4px;">
                            Instruksi / Catatan Pekerjaan Awal:
                        </div>
                        @if ($item['catatan_teknisi'])
                            <div style="margin-bottom: 5px;">
                                <strong>Catatan Teknisi:</strong> {{ $item['catatan_teknisi'] }}
                            </div>
                        @endif
                        @if ($item['catatan_tindak_lanjut'] && $item['catatan_tindak_lanjut'] !== $item['catatan_teknisi'])
                            <div style="margin-bottom: 5px;">
                                <strong>Instruksi Moderasi:</strong> {{ $item['catatan_tindak_lanjut'] }}
                            </div>
                        @endif
                        @if (! $item['catatan_teknisi'] && ! $item['catatan_tindak_lanjut'])
                            <div style="color: #4b5563; font-style: italic;">
                                Lakukan pemeriksaan fisik pada titik lokasi, identifikasi kebutuhan suku cadang/tindakan perbaikan, dan isi checklist hasil pemeriksaan lapangan di bawah ini.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 6. CHECKLIST & CATATAN HASIL PEMERIKSAAN LAPANGAN (DIISI MANUAL TEKNISI) -->
            <div class="section-box inspection-box">
                <div class="section-box-title">D. Catatan Hasil Pemeriksaan Lapangan (Diisi Manual oleh Teknisi)</div>
                <div class="inspection-body">
                    <div class="checklist-row">
                        <span class="check-item">
                            <span class="check-square"></span>
                            <span>Selesai Diperbaiki</span>
                        </span>
                        <span class="check-item">
                            <span class="check-square"></span>
                            <span>Butuh Pengadaan Suku Cadang</span>
                        </span>
                        <span class="check-item">
                            <span class="check-square"></span>
                            <span>Perlu Pihak Ketiga</span>
                        </span>
                    </div>

                    <div class="write-group">
                        <div class="write-label">Material / Suku Cadang yang Digunakan:</div>
                        <div class="write-line"></div>
                        <div class="write-line"></div>
                    </div>

                    <div class="write-group">
                        <div class="write-label">Catatan Hasil Pemeriksaan:</div>
                        <div class="write-line"></div>
                        <div class="write-line"></div>
                    </div>
                </div>
            </div>

            <!-- 7. IDENTITAS PEMERIKSA TEKNISI & PENGESAHAN PEJABAT -->
            <table class="signature-grid signature-block">
                <tr>
                    <td>
                        <div style="font-weight: 900; text-transform: uppercase; font-size: 8.2pt; margin-bottom: 6px;">
                            Pelaksana / Pemeriksa Lapangan
                        </div>
                        <div class="tech-line-row">
                            <span class="tech-line-label">Nama Teknisi:</span>
                            <span class="tech-line-fill"></span>
                        </div>
                        <div class="tech-line-row">
                            <span class="tech-line-label">Tanggal Pemeriksaan:</span>
                            <span class="tech-line-fill"></span>
                        </div>
                        <div style="margin-top: 6px;">
                            <span class="tech-line-label">Paraf Teknisi:</span>
                            <div style="height: 36px; border-bottom: 1.3px dotted #374151; width: 75%;"></div>
                        </div>
                    </td>
                    <td>
                        <div>{{ $metadata['tempat_tanggal_ttd'] }}</div>
                        <div style="font-weight: 800;">Diverifikasi / Disahkan Oleh: {{ $metadata['jabatan_pejabat'] }},</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $metadata['nama_pejabat'] }}</div>
                        <div style="font-size: 8pt; color: #374151;">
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

    <script>
        function showWaToast(message) {
            const toast = document.getElementById('waToast');
            if (!toast) return;
            toast.textContent = message;
            toast.style.display = 'block';
            clearTimeout(window.__waToastTimer);
            window.__waToastTimer = setTimeout(() => {
                toast.style.display = 'none';
            }, 2600);
        }

        function fallbackCopyText(text) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            let copied = false;
            try {
                copied = document.execCommand('copy');
            } catch (err) {
                copied = false;
            }
            document.body.removeChild(ta);
            return copied;
        }

        async function copyWaSummaryFromAttr(btn) {
            const text = btn.getAttribute('data-wa-summary') || '';
            if (!text) return;

            let ok = false;
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    ok = true;
                } catch (e) {
                    ok = fallbackCopyText(text);
                }
            } else {
                ok = fallbackCopyText(text);
            }

            if (ok) {
                const orig = btn.textContent;
                btn.textContent = '✓ Ringkasan Tersalin';
                showWaToast('Ringkasan tugas berhasil disalin ke clipboard untuk WhatsApp.');
                setTimeout(() => {
                    btn.textContent = orig;
                }, 2000);
            } else {
                window.prompt('Salin manual ringkasan tugas berikut untuk WhatsApp:', text);
            }
        }
    </script>
</body>
</html>
