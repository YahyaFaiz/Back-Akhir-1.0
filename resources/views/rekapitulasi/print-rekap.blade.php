<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekapitulasi Kerusakan Fasilitas — {{ $metadata['kode_cetak'] }}</title>
    <style>
        @page {
            size: A4 landscape;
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
            font-size: 10.5pt;
            line-height: 1.4;
        }

        .toolbar {
            max-width: 277mm;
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
            background: #dc2626;
            color: #ffffff;
            border-color: #fca5a5;
        }

        .sheet-container {
            max-width: 277mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 12mm 14mm;
            border: 1px solid #d1d5db;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        /* Blok 1: Kop Surat */
        .letterhead {
            display: flex;
            align-items: center;
            gap: 16px;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .letterhead-logo {
            width: 64px;
            height: 64px;
            flex-shrink: 0;
            object-fit: contain;
        }

        .letterhead-text {
            flex: 1;
            text-align: center;
            padding-right: 48px;
        }

        .letterhead-ministry {
            font-size: 10pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .letterhead-univ {
            font-size: 14pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 1px 0;
        }

        .letterhead-unit {
            font-size: 11pt;
            font-weight: 800;
            text-transform: uppercase;
            color: #1f2937;
        }

        .letterhead-address {
            font-size: 8.5pt;
            color: #4b5563;
            margin-top: 2px;
        }

        /* Blok 2: Judul & Metadata */
        .doc-title-block {
            text-align: center;
            margin-bottom: 12px;
        }

        .doc-title {
            font-size: 12.5pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 0;
            text-decoration: underline;
        }

        .doc-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 9pt;
            font-weight: 700;
            color: #374151;
            margin-top: 3px;
        }

        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.8pt;
        }

        .meta-grid td {
            padding: 3px 8px;
            border: 1px solid #d1d5db;
            vertical-align: top;
        }

        .meta-label {
            width: 15%;
            font-weight: 700;
            background: #f9fafb;
            color: #374151;
        }

        .meta-val {
            width: 35%;
            color: #111827;
        }

        /* Blok 3: Ringkasan Eksekutif */
        .kpi-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            border: 2px solid #111827;
        }

        .kpi-strip td {
            width: 16.66%;
            border: 1px solid #111827;
            padding: 6px 8px;
            text-align: center;
        }

        .kpi-label {
            display: block;
            font-size: 7.5pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #374151;
        }

        .kpi-value {
            display: block;
            font-size: 12pt;
            font-weight: 900;
            color: #111827;
            margin-top: 2px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        /* Blok 4: Tabel */
        .section-heading {
            font-size: 9.5pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 14px 0 6px 0;
            color: #111827;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 14px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #374151;
            padding: 5px 6px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }

        .data-table thead th {
            background: #e5e7eb;
            color: #111827;
            font-size: 8pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .data-table tfoot td {
            background: #f3f4f6;
            font-weight: 900;
            border-top: 2px solid #111827;
        }

        .group-subheader td {
            background: #f3f4f6;
            font-weight: 800;
            text-transform: uppercase;
            color: #111827;
            font-size: 8.3pt;
            padding: 5px 8px;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .bold {
            font-weight: 700;
        }

        .subtext {
            font-size: 7.8pt;
            color: #4b5563;
            margin-top: 2px;
        }

        .badge {
            display: inline-block;
            padding: 1.5px 6px;
            font-size: 7.5pt;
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

        .badge-status {
            background: #f3f4f6;
            color: #111827;
            border-color: #4b5563;
        }

        .followup-item {
            margin-bottom: 3px;
        }

        .followup-item:last-child {
            margin-bottom: 0;
        }

        .table-note {
            font-size: 7.8pt;
            color: #4b5563;
            margin-top: -8px;
            margin-bottom: 12px;
            font-style: italic;
        }

        /* Blok 5: Pengesahan & Tanda Tangan */
        .signature-wrapper {
            margin-top: 18px;
            display: flex;
            justify-content: flex-end;
        }

        .signature-block {
            width: 280px;
            font-size: 9pt;
            color: #111827;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .signature-space {
            height: 62px;
        }

        .signature-name {
            font-weight: 800;
            text-decoration: underline;
        }

        .print-only {
            display: none;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .print-only {
                display: block !important;
            }

            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .sheet-container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }

            thead {
                display: table-header-group;
            }

            tfoot {
                display: table-footer-group;
            }

            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .signature-block {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <div class="toolbar no-print">
        <div>
            <strong>PRATINJAU DOKUMEN RESMI (A4 LANDSCAPE)</strong>
            <div style="font-size: 8.5pt; color: #d1d5db;">
                Memuat seluruh {{ $summary['total'] }} laporan hasil filter tanpa batas paginasi.
            </div>
        </div>
        <div class="toolbar-actions">
            <a href="{{ $backUrl }}" class="btn btn-back">&larr; Kembali ke Dashboard</a>
            <button type="button" onclick="window.print()" class="btn btn-print">🖨️ Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet-container">
        <!-- BLOK 1: KOP SURAT DINAMIS -->
        <header class="letterhead">
            <img src="{{ asset('icons/icon.svg') }}" alt="Logo UNTAN" class="letterhead-logo">
            <div class="letterhead-text">
                <div class="letterhead-ministry">{{ $metadata['kementerian'] }}</div>
                <div class="letterhead-univ">{{ $metadata['universitas'] }}</div>
                <div class="letterhead-unit">{{ $metadata['unit_line'] }}</div>
                <div class="letterhead-address">{{ $metadata['alamat_kampus'] }}</div>
            </div>
        </header>

        <!-- BLOK 2: JUDUL & METADATA -->
        <div class="doc-title-block">
            <h1 class="doc-title">LAPORAN REKAPITULASI KERUSAKAN FASILITAS</h1>
            <div class="doc-code">Nomor / Kode Cetak: {{ $metadata['kode_cetak'] }}</div>
        </div>

        <table class="meta-grid">
            <tr>
                <td class="meta-label">Periode Laporan</td>
                <td class="meta-val">{{ $metadata['periode_label'] }}</td>
                <td class="meta-label">Kategori</td>
                <td class="meta-val">{{ $metadata['kategori_label'] }}</td>
            </tr>
            <tr>
                <td class="meta-label">Cakupan Wilayah</td>
                <td class="meta-val">{{ $metadata['cakupan_wilayah_label'] }}</td>
                <td class="meta-label">Status &amp; Dampak</td>
                <td class="meta-val">
                    {{ $metadata['status_label'] }} | {{ $metadata['dampak_label'] }}
                    @if ($metadata['extra_filter_label'])
                        ({{ $metadata['extra_filter_label'] }})
                    @endif
                </td>
            </tr>
            <tr>
                <td class="meta-label">Dicetak Oleh</td>
                <td class="meta-val">{{ $metadata['nama_pejabat'] }} ({{ $user->role_label }})</td>
                <td class="meta-label">Waktu Pencetakan</td>
                <td class="meta-val">{{ $metadata['waktu_cetak_label'] }}</td>
            </tr>
        </table>

        <!-- BLOK 3: RINGKASAN EKSEKUTIF -->
        <table class="kpi-strip">
            <tr>
                <td>
                    <span class="kpi-label">Total Laporan</span>
                    <span class="kpi-value">{{ $summary['total'] }}</span>
                </td>
                <td>
                    <span class="kpi-label">Darurat</span>
                    <span class="kpi-value">{{ $summary['darurat'] }}</span>
                </td>
                <td>
                    <span class="kpi-label">Dalam Perbaikan (SPK)</span>
                    <span class="kpi-value">{{ $summary['perbaikan'] }}</span>
                </td>
                <td>
                    <span class="kpi-label">Selesai</span>
                    <span class="kpi-value">{{ $summary['selesai'] }}</span>
                </td>
                <td>
                    <span class="kpi-label">Rasio Penyelesaian</span>
                    <span class="kpi-value">{{ $summary['rasio_selesai_formatted'] }}</span>
                </td>
                <td>
                    <span class="kpi-label">Ditolak</span>
                    <span class="kpi-value">{{ $summary['ditolak'] }}</span>
                </td>
            </tr>
        </table>

        <!-- BLOK 4A: TABEL 1 — MATRIKS RINGKASAN PER WILAYAH -->
        <h2 class="section-heading">I. Matriks Ringkasan Wilayah / Unit</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 34px;">No</th>
                    <th>Wilayah / Unit</th>
                    <th class="text-right" style="width: 58px;">Total</th>
                    <th class="text-center" style="width: 165px;">Dampak (Darurat / Sedang / Ringan)</th>
                    <th class="text-right" style="width: 96px;">Menunggu &amp; Voting</th>
                    <th class="text-right" style="width: 90px;">Perbaikan (SPK)</th>
                    <th class="text-right" style="width: 68px;">Selesai</th>
                    <th class="text-right" style="width: 68px;">Ditolak</th>
                    <th class="text-right" style="width: 78px;">% Selesai</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($matrix['rows'] as $row)
                    <tr>
                        <td class="text-center mono">{{ $row['no'] }}</td>
                        <td class="bold">{{ $row['wilayah'] }}</td>
                        <td class="text-right mono bold">{{ $row['total'] }}</td>
                        <td class="text-center mono">{{ $row['darurat'] }} / {{ $row['sedang'] }} / {{ $row['ringan'] }}</td>
                        <td class="text-right mono">{{ $row['menunggu_voting'] }}</td>
                        <td class="text-right mono">{{ $row['perbaikan'] }}</td>
                        <td class="text-right mono">{{ $row['selesai'] }}</td>
                        <td class="text-right mono">{{ $row['ditolak'] }}</td>
                        <td class="text-right mono bold">{{ $row['rasio_selesai_formatted'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">Tidak ada data laporan pada cakupan dan filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
            @if (! empty($matrix['rows']))
                <tfoot>
                    <tr>
                        <td colspan="2">TOTAL</td>
                        <td class="text-right mono">{{ $matrix['total']['total'] }}</td>
                        <td class="text-center mono">{{ $matrix['total']['darurat'] }} / {{ $matrix['total']['sedang'] }} / {{ $matrix['total']['ringan'] }}</td>
                        <td class="text-right mono">{{ $matrix['total']['menunggu_voting'] }}</td>
                        <td class="text-right mono">{{ $matrix['total']['perbaikan'] }}</td>
                        <td class="text-right mono">{{ $matrix['total']['selesai'] }}</td>
                        <td class="text-right mono">{{ $matrix['total']['ditolak'] }}</td>
                        <td class="text-right mono">{{ $matrix['total']['rasio_selesai_formatted'] }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
        <div class="table-note">
            * Keterangan: Kolom Menunggu &amp; Voting menunjukkan jumlah laporan yang sedang berada pada tahapan status Menunggu atau Voting.
        </div>

        <!-- BLOK 4B: TABEL 2 — RINCIAN LAPORAN DENGAN GROUP HEADER -->
        <h2 class="section-heading">II. Rincian Laporan Kerusakan Fasilitas</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 30px;">No</th>
                    <th style="width: 118px;">Kode &amp; Tanggal</th>
                    <th style="width: 155px;">Lokasi Spesifik</th>
                    <th style="width: 175px;">Judul &amp; Kategori</th>
                    <th style="width: 105px;">Tingkat Dampak</th>
                    <th style="width: 112px;">Nomor SPK &amp; Tanggal</th>
                    <th style="width: 96px;">Status &amp; Durasi</th>
                    <th>Keterangan &amp; Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($groupedDetails as $group)
                    <tr class="group-subheader">
                        <td colspan="8">
                            Wilayah / Unit: {{ $group['group_label'] }} ({{ $group['count'] }} Laporan)
                        </td>
                    </tr>

                    @foreach ($group['items'] as $item)
                        @php
                            $sevBadgeClass = match ($item['effective_severity_key']) {
                                'darurat' => 'badge-darurat',
                                'sedang' => 'badge-sedang',
                                default => 'badge-ringan',
                            };
                        @endphp
                        <tr>
                            <td class="text-center mono">{{ $item['row_number'] }}</td>
                            <td>
                                <div class="mono bold">{{ $item['kode_laporan'] }}</div>
                                <div class="subtext">{{ $item['tanggal_lapor'] }}</div>
                            </td>
                            <td>
                                <div class="bold">{{ $item['lokasi_baris_1'] }}</div>
                                <div class="subtext">{{ $item['lokasi_baris_2'] }}</div>
                            </td>
                            <td>
                                <div class="bold">{{ $item['judul'] }}</div>
                                <div class="subtext">
                                    {{ $item['category_group'] }} — {{ $item['kategori'] }}
                                    @if ($item['subkategori'] !== '-')
                                        / {{ $item['subkategori'] }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $sevBadgeClass }}">{{ $item['effective_severity_label'] }}</span>
                                <div class="subtext">
                                    @if ($item['is_severity_verified'])
                                        Awal: {{ $item['initial_severity_label'] }}<br>
                                        Verifikasi: {{ $item['verified_severity_label'] }}
                                    @else
                                        Awal: {{ $item['initial_severity_label'] }}
                                    @endif
                                </div>
                            </td>
                            <td class="mono">
                                @if ($item['has_spk'])
                                    <div class="bold">{{ $item['nomor_spk'] }}</div>
                                    <div class="subtext">{{ $item['tgl_spk'] ?? '-' }}</div>
                                @else
                                    <span>-</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-status">{{ $item['status'] }}</span>
                                <div class="subtext">{{ $item['durasi'] }}</div>
                            </td>
                            <td>
                                @if (! empty($item['follow_up_entries']))
                                    @foreach ($item['follow_up_entries'] as $entry)
                                        <div class="followup-item">
                                            <strong>{{ $entry['label'] }}:</strong> {{ $entry['text'] }}
                                        </div>
                                    @endforeach
                                @else
                                    <span>-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Tidak terdapat rincian laporan yang sesuai dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- BLOK 5: PENGESAHAN DAN TANDA TANGAN -->
        <div class="signature-wrapper">
            <div class="signature-block">
                <div>{{ $metadata['tempat_tanggal_ttd'] }}</div>
                <div class="bold">{{ $metadata['jabatan_pejabat'] }},</div>
                <div class="signature-space"></div>
                <div class="signature-name">{{ $metadata['nama_pejabat'] }}</div>
                @if ($metadata['nip_pejabat'])
                    <div>NIP. {{ $metadata['nip_pejabat'] }}</div>
                @else
                    <div>NIP. -</div>
                @endif
            </div>
        </div>
    </div>

</body>
</html>
