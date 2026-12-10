<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Faculty;
use App\Models\Gedung;
use App\Models\Geofence;
use App\Models\Report;
use App\Models\StudyProgram;
use App\Models\User;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportRecapService
{
    public const FILTER_ZONA_UMUM = '__ZONA_UMUM__';

    public const FILTER_FASILITAS_FAKULTAS = '__FASILITAS_FAKULTAS__';

    public const LABEL_ZONA_UMUM = 'Zona Umum / Fasilitas Bersama UNTAN';

    public const LABEL_LOKASI_LAINNYA = 'Lokasi Lainnya';

    private const INDONESIAN_MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Validate request parameters and enforce strict RBAC scope boundaries.
     *
     * @return array<string, mixed>
     */
    public function validateAndNormalizeFilters(Request $request, User $user): array
    {
        if (! $user->isAdmin()) {
            abort(403, 'Akses ditolak. Fitur rekapitulasi khusus untuk administrator.');
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'fakultas' => ['nullable', 'string', 'max:255'],
            'prodi' => ['nullable', 'string', 'max:255'],
            'gedung' => ['nullable', 'string', 'max:255'],
            'kategori' => ['nullable', 'string', 'max:255'],
            'subkategori' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:Semua,Menunggu,Voting,Menunggu & Voting,Perbaikan,Selesai,Ditolak'],
            'dampak' => ['nullable', 'string', 'in:Semua,ringan,sedang,darurat,Ringan,Sedang,Darurat'],
            'nomor_spk' => ['nullable', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:255'],
            'group_by' => ['nullable', 'string', 'in:default,gedung,kategori_group'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50'],
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            'status.in' => 'Pilihan filter status laporan tidak valid.',
            'dampak.in' => 'Pilihan filter tingkat dampak tidak valid.',
        ]);

        $user->loadMissing(['faculty.studyPrograms', 'studyProgram.faculty']);

        $fakultasInput = trim((string) ($validated['fakultas'] ?? 'Semua'));
        $prodiInput = trim((string) ($validated['prodi'] ?? 'Semua'));
        $gedungInput = trim((string) ($validated['gedung'] ?? 'Semua'));
        $kategoriInput = trim((string) ($validated['kategori'] ?? 'Semua'));
        $subkategoriInput = trim((string) ($validated['subkategori'] ?? 'Semua'));
        $statusInput = trim((string) ($validated['status'] ?? 'Semua'));
        $dampakRaw = strtolower(trim((string) ($validated['dampak'] ?? 'semua')));
        $dampakInput = in_array($dampakRaw, Report::SEVERITY_LEVELS, true) ? $dampakRaw : 'Semua';
        $nomorSpkInput = trim((string) ($validated['nomor_spk'] ?? ''));
        $searchInput = trim((string) ($validated['q'] ?? ''));
        $groupByInput = trim((string) ($validated['group_by'] ?? 'default'));
        $perPage = (int) ($validated['per_page'] ?? 5);

        if ($fakultasInput === '') {
            $fakultasInput = 'Semua';
        }
        if ($prodiInput === '') {
            $prodiInput = 'Semua';
        }
        if ($gedungInput === '') {
            $gedungInput = 'Semua';
        }
        if ($kategoriInput === '') {
            $kategoriInput = 'Semua';
        }
        if ($subkategoriInput === '') {
            $subkategoriInput = 'Semua';
        }
        if ($statusInput === '') {
            $statusInput = 'Semua';
        }

        // Enforce strict RBAC boundaries so URL/request manipulation cannot widen scope
        if ($user->isAdminFakultas()) {
            $lockedFaculty = $user->faculty?->name;
            if (! $lockedFaculty) {
                abort(403, 'Akun Admin Fakultas tidak memiliki cakupan fakultas yang valid.');
            }

            if ($fakultasInput !== 'Semua' && strcasecmp($fakultasInput, $lockedFaculty) !== 0) {
                abort(403, 'Anda tidak memiliki kewenangan mengakses rekapitulasi fakultas lain.');
            }

            $allowedProdiNames = $user->faculty->studyPrograms->pluck('name')->all();
            if ($prodiInput !== 'Semua' && $prodiInput !== self::FILTER_FASILITAS_FAKULTAS) {
                $matchedProdi = collect($allowedProdiNames)->first(
                    fn (string $name) => strcasecmp($name, $prodiInput) === 0
                );
                if ($matchedProdi === null) {
                    abort(403, 'Anda tidak memiliki kewenangan mengakses program studi di luar fakultas Anda.');
                }
                $prodiInput = $matchedProdi;
            }

            $fakultasInput = $lockedFaculty;
        } elseif ($user->isAdminProdi()) {
            $lockedProdi = $user->studyProgram?->name;
            $lockedFaculty = $user->studyProgram?->faculty?->name ?? $user->faculty?->name;

            if (! $lockedProdi) {
                abort(403, 'Akun Admin Prodi tidak memiliki cakupan program studi yang valid.');
            }

            if ($fakultasInput !== 'Semua') {
                if (! $lockedFaculty || strcasecmp($fakultasInput, $lockedFaculty) !== 0) {
                    abort(403, 'Anda tidak memiliki kewenangan mengakses wilayah di luar program studi Anda.');
                }
            }

            if ($prodiInput !== 'Semua' && strcasecmp($prodiInput, $lockedProdi) !== 0) {
                abort(403, 'Anda tidak memiliki kewenangan mengakses rekapitulasi program studi lain.');
            }

            // If Admin Prodi attempts to pass parent faculty without prodi to widen scope, keep strictly locked to prodi
            $fakultasInput = $lockedFaculty ?? 'Semua';
            $prodiInput = $lockedProdi;
        }

        return [
            'start_date' => $validated['start_date'] ?? '',
            'end_date' => $validated['end_date'] ?? '',
            'fakultas' => $fakultasInput,
            'prodi' => $prodiInput,
            'gedung' => $gedungInput,
            'kategori' => $kategoriInput,
            'subkategori' => $subkategoriInput,
            'status' => $statusInput,
            'dampak' => $dampakInput,
            'nomor_spk' => $nomorSpkInput,
            'q' => $searchInput,
            'group_by' => $groupByInput,
            'per_page' => $perPage,
        ];
    }

    /**
     * Authorize access to a single Report based on the authenticated admin's RBAC scope.
     */
    public function authorizeReportAccess(User $user, Report $report): void
    {
        if (! $user->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $allowedNames = $user->getAllowedGeofenceNames();
        if ($allowedNames !== null && ! in_array($report->status_geofence, $allowedNames, true)) {
            abort(403, 'Anda tidak memiliki kewenangan atas laporan di wilayah ini.');
        }
    }

    /**
     * Build complete recap dataset shared by Dashboard, Official Print, Bulk SPK, and CSV Export.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildRecapDataset(User $user, array $filters): array
    {
        $user->loadMissing(['faculty.studyPrograms', 'studyProgram.faculty']);
        $master = $this->loadMasterReference($user);

        // 1. Base query with mandatory RBAC scope applied FIRST (no voting counts loaded!)
        $query = Report::with(['severityVerifier:id,name'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        $allowedNames = $user->getAllowedGeofenceNames();
        if ($allowedNames !== null) {
            $query->whereIn('status_geofence', $allowedNames);
        }

        // 2. Apply SQL-level filters
        if (! empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        if ($filters['status'] !== 'Semua') {
            if ($filters['status'] === 'Menunggu & Voting') {
                $query->whereIn('status', ['Menunggu', 'Voting']);
            } else {
                $query->where('status', $filters['status']);
            }
        }

        if ($filters['kategori'] !== 'Semua') {
            $query->where('kategori', $filters['kategori']);
        }

        if ($filters['subkategori'] !== 'Semua') {
            $query->where('detail_kategori', $filters['subkategori']);
        }

        if ($filters['nomor_spk'] !== '') {
            $query->where('nomor_spk', 'like', '%'.$filters['nomor_spk'].'%');
        }

        // Territory filter at SQL level
        if ($user->isSuperAdmin()) {
            if ($filters['prodi'] !== 'Semua') {
                if ($filters['prodi'] === self::FILTER_FASILITAS_FAKULTAS) {
                    if ($filters['fakultas'] !== 'Semua' && $filters['fakultas'] !== self::FILTER_ZONA_UMUM) {
                        $query->where('status_geofence', $filters['fakultas']);
                    } else {
                        $query->whereIn('status_geofence', $master['all_faculty_names']);
                    }
                } else {
                    $query->where('status_geofence', $filters['prodi']);
                }
            } elseif ($filters['fakultas'] !== 'Semua') {
                if ($filters['fakultas'] === self::FILTER_ZONA_UMUM) {
                    $knownOrgNames = $master['all_org_names'];
                    $query->where(function ($q) use ($knownOrgNames) {
                        $q->whereNull('status_geofence')
                            ->orWhereNotIn('status_geofence', $knownOrgNames);
                    });
                } else {
                    $facultyModel = $master['faculty_by_lower'][mb_strtolower($filters['fakultas'])] ?? null;
                    if ($facultyModel) {
                        $scopes = array_merge(
                            [$facultyModel->name],
                            $facultyModel->studyPrograms->pluck('name')->all()
                        );
                        $query->whereIn('status_geofence', $scopes);
                    } else {
                        $query->where('status_geofence', $filters['fakultas']);
                    }
                }
            }
        } elseif ($user->isAdminFakultas()) {
            if ($filters['prodi'] !== 'Semua') {
                if ($filters['prodi'] === self::FILTER_FASILITAS_FAKULTAS) {
                    $query->where('status_geofence', $user->faculty->name);
                } else {
                    $query->where('status_geofence', $filters['prodi']);
                }
            }
        }

        $rawReports = $query->get();

        // Preload ActivityLogs for SPK issue dates, completion dates, and rejection dates (avoids N+1)
        $reportIds = $rawReports->pluck('id')->all();
        $logsByReportId = empty($reportIds)
            ? collect()
            : ActivityLog::where('target_type', Report::class)
                ->whereIn('target_id', $reportIds)
                ->orderBy('created_at', 'asc')
                ->get()
                ->groupBy('target_id');

        $now = now();

        // 3. Enrich reports & apply computed filters (effective severity, resolved gedung, search keyword)
        $enriched = $rawReports
            ->map(function (Report $report) use ($master, $logsByReportId, $user, $filters, $now) {
                $reportLogs = $logsByReportId->get($report->id, collect());

                return $this->enrichReport($report, $master, $reportLogs, $user, $filters, $now);
            })
            ->filter(function (array $item) use ($filters) {
                if ($filters['dampak'] !== 'Semua' && $item['effective_severity_key'] !== $filters['dampak']) {
                    return false;
                }

                if ($filters['gedung'] !== 'Semua') {
                    $targetGedung = mb_strtolower($filters['gedung']);
                    $resolvedGedung = mb_strtolower((string) ($item['gedung'] ?? ''));
                    $lokasiLower = mb_strtolower((string) $item['lokasi_fisik']);

                    if ($resolvedGedung !== $targetGedung && ! str_contains($lokasiLower, $targetGedung)) {
                        return false;
                    }
                }

                if ($filters['q'] !== '') {
                    $needle = mb_strtolower($filters['q']);
                    $haystack = implode(' ', [
                        $item['kode_laporan'],
                        $item['judul'],
                        $item['lokasi_fisik'],
                        $item['gedung'] ?? '',
                        $item['wilayah_scope'],
                        $item['kategori'],
                        $item['subkategori'],
                        $item['nomor_spk'] ?? '',
                    ]);

                    if (! str_contains(mb_strtolower($haystack), $needle)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();

        // 4. Compute executive summary, hierarchical matrix, grouped detail records, and technician dispatch bundles
        $summary = $this->calculateExecutiveSummary($enriched);
        $matrix = $this->buildTerritoryMatrix($enriched);
        $groupedDetails = $this->groupDetailRecords($enriched);
        $roleInsights = $this->buildRoleSpecificInsights($user, $enriched);
        $officialMetadata = $this->buildDocumentMetadata($user, $filters, $now);

        $spkDispatch = $this->sortAndGroupTasksByPriorityAndBuilding(
            $enriched->where('has_spk', true)->values()
        );
        $operationalDispatch = $this->sortAndGroupTasksByPriorityAndBuilding(
            $enriched->where('status', '!=', 'Ditolak')->values()
        );

        $gedungOptions = collect($master['gedung_dropdown_options'])
            ->merge($enriched->pluck('gedung'))
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'records' => $enriched,
            'summary' => $summary,
            'matrix' => $matrix,
            'grouped_details' => $groupedDetails,
            'spk_dispatch' => $spkDispatch,
            'operational_dispatch' => $operationalDispatch,
            'role_insights' => $roleInsights,
            'metadata' => $officialMetadata,
            'master' => $master,
            'gedung_options' => $gedungOptions,
            'active_query' => $this->buildActiveFilterQuery($user, $filters),
            'printed_at' => $now,
        ];
    }

    /**
     * Enrich a single Report for individual SPK printing.
     *
     * @return array<string, mixed>
     */
    public function buildSingleSpkData(User $user, Report $report): array
    {
        $this->authorizeReportAccess($user, $report);

        $user->loadMissing(['faculty.studyPrograms', 'studyProgram.faculty']);
        $report->loadMissing(['severityVerifier:id,name']);

        $master = $this->loadMasterReference($user);
        $logs = ActivityLog::where('target_type', Report::class)
            ->where('target_id', $report->id)
            ->orderBy('created_at', 'asc')
            ->get();

        $now = now();
        $defaultFilters = [
            'start_date' => '',
            'end_date' => '',
            'fakultas' => $user->isAdminFakultas() ? ($user->faculty?->name ?? 'Semua') : 'Semua',
            'prodi' => $user->isAdminProdi() ? ($user->studyProgram?->name ?? 'Semua') : 'Semua',
            'gedung' => 'Semua',
            'kategori' => 'Semua',
            'subkategori' => 'Semua',
            'status' => 'Semua',
            'dampak' => 'Semua',
            'nomor_spk' => '',
            'q' => '',
            'group_by' => 'default',
            'per_page' => 5,
        ];

        $item = $this->enrichReport($report, $master, $logs, $user, $defaultFilters, $now);
        $item['qr_code_svg'] = $this->generateGoogleMapsQrSvg($item['google_maps_url']);
        $item['dispatch_order'] = 1;
        $metadata = $this->buildDocumentMetadata($user, $defaultFilters, $now);

        return [
            'item' => $item,
            'metadata' => $metadata,
            'printed_at' => $now,
        ];
    }

    /**
     * Sort and group SPK / field technician tasks strictly by:
     * 1. Effective Priority: Darurat -> Sedang -> Ringan
     * 2. Building Name (A-Z), with reports lacking a building grouped under "Lokasi Lainnya" at the end of each priority tier.
     *
     * Does NOT mutate the main report dataset order.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return array{sorted_items: Collection<int, array<string, mixed>>, priority_groups: array<int, array<string, mixed>>}
     */
    public function sortAndGroupTasksByPriorityAndBuilding(Collection $items): array
    {
        $priorityTiers = [
            Report::SEVERITY_DARURAT => [
                'title' => 'PRIORITAS DARURAT',
                'label' => Report::severityLabel(Report::SEVERITY_DARURAT),
            ],
            Report::SEVERITY_SEDANG => [
                'title' => 'PRIORITAS SEDANG',
                'label' => Report::severityLabel(Report::SEVERITY_SEDANG),
            ],
            Report::SEVERITY_RINGAN => [
                'title' => 'PRIORITAS RINGAN',
                'label' => Report::severityLabel(Report::SEVERITY_RINGAN),
            ],
        ];

        $priorityGroups = [];
        $sortedFlat = [];
        $dispatchOrder = 1;

        foreach ($priorityTiers as $sevKey => $tierMeta) {
            $tierItems = $items->filter(
                fn (array $item) => ($item['effective_severity_key'] ?? Report::SEVERITY_RINGAN) === $sevKey
            );

            if ($tierItems->isEmpty()) {
                continue;
            }

            $byBuilding = [];
            foreach ($tierItems as $item) {
                $bLabel = $item['gedung_group_label'] ?? self::LABEL_LOKASI_LAINNYA;
                $byBuilding[$bLabel][] = $item;
            }

            $buildingNames = array_keys($byBuilding);
            usort($buildingNames, function (string $a, string $b): int {
                $aFallback = $a === self::LABEL_LOKASI_LAINNYA;
                $bFallback = $b === self::LABEL_LOKASI_LAINNYA;

                if ($aFallback && ! $bFallback) {
                    return 1;
                }
                if ($bFallback && ! $aFallback) {
                    return -1;
                }

                return strnatcasecmp($a, $b);
            });

            $buildingsPayload = [];
            foreach ($buildingNames as $bName) {
                $bItems = [];
                foreach ($byBuilding[$bName] as $taskItem) {
                    $taskItem['dispatch_order'] = $dispatchOrder++;
                    $bItems[] = $taskItem;
                    $sortedFlat[] = $taskItem;
                }

                $buildingsPayload[] = [
                    'gedung_label' => $bName,
                    'is_fallback' => $bName === self::LABEL_LOKASI_LAINNYA,
                    'count' => count($bItems),
                    'items' => $bItems,
                ];
            }

            $priorityGroups[] = [
                'severity_key' => $sevKey,
                'priority_title' => $tierMeta['title'],
                'severity_label' => $tierMeta['label'],
                'total_items' => $tierItems->count(),
                'buildings' => $buildingsPayload,
            ];
        }

        return [
            'sorted_items' => collect($sortedFlat),
            'priority_groups' => $priorityGroups,
        ];
    }

    /**
     * Attach locally generated SVG QR Codes (Google Maps URL) to SPK items ready for printing.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    public function attachQrCodesToSpkItems(Collection $items): Collection
    {
        return $items->map(function (array $item): array {
            $item['qr_code_svg'] = $this->generateGoogleMapsQrSvg($item['google_maps_url'] ?? null);

            return $item;
        });
    }

    /**
     * Generate pure black-and-white vector SVG QR Code locally using BaconQrCode (no external third-party calls).
     */
    public function generateGoogleMapsQrSvg(?string $googleMapsUrl): ?string
    {
        if ($googleMapsUrl === null || trim($googleMapsUrl) === '') {
            return null;
        }

        try {
            $svg = (new Writer(
                new ImageRenderer(
                    new RendererStyle(
                        136,
                        1,
                        null,
                        null,
                        Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 0, 0))
                    ),
                    new SvgImageBackEnd
                )
            ))->writeString($googleMapsUrl);

            $newlinePos = strpos($svg, "\n");

            return $newlinePos !== false ? trim(substr($svg, $newlinePos + 1)) : trim($svg);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Paginate enriched records while keeping full query string and providing grouped items for the active page.
     *
     * @param  Collection<int, array<string, mixed>>  $records
     * @return array{paginator: LengthAwarePaginator, page_groups: array<int, array<string, mixed>>}
     */
    public function paginateRecords(Collection $records, Request $request, int $perPage): array
    {
        $currentPage = max(1, (int) $request->query('page', 1));
        $total = $records->count();
        $maxPage = max(1, (int) ceil($total / $perPage));
        if ($currentPage > $maxPage) {
            $currentPage = $maxPage;
        }

        $offset = ($currentPage - 1) * $perPage;
        $slice = $records->slice($offset, $perPage)->values()->map(function (array $item, int $idx) use ($offset) {
            $item['row_number'] = $offset + $idx + 1;

            return $item;
        });

        $paginator = new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $pageGroups = $this->groupDetailRecords($slice, false);

        return [
            'paginator' => $paginator,
            'page_groups' => $pageGroups,
        ];
    }

    /**
     * Sanitize cell string for CSV/Excel export:
     * - Single line only (strip newlines/tabs)
     * - Consistent '-' for empty values
     * - Neutralize spreadsheet formula injection (=, +, -, @) for non-coordinate strings
     */
    public function sanitizeCsvCell(mixed $value, bool $isCoordinate = false): string
    {
        if ($value === null) {
            return '-';
        }

        $clean = preg_replace('/[\r\n\t]+/u', ' ', (string) $value) ?? '';
        $clean = trim(preg_replace('/ {2,}/u', ' ', $clean) ?? '');

        if ($clean === '' || $clean === '-') {
            return '-';
        }

        if ($isCoordinate && is_numeric($clean)) {
            return number_format((float) $clean, 8, '.', '');
        }

        if (preg_match('/^[=+\-@]/u', $clean) === 1) {
            return "'".$clean;
        }

        return $clean;
    }

    /**
     * Build the exact 22-column CSV header list (strictly NO voting columns).
     *
     * @return array<int, string>
     */
    public function csvHeaders(): array
    {
        return [
            'Kode Laporan',
            'Tanggal Lapor',
            'Wilayah / Scope',
            'Fakultas',
            'Program Studi',
            'Gedung',
            'Detail Lokasi / Ruang',
            'Kategori',
            'Subkategori',
            'Judul Laporan',
            'Dampak Awal',
            'Dampak Verifikasi Admin',
            'Dampak Efektif',
            'Nomor SPK',
            'Tanggal SPK',
            'Status',
            'Durasi Penanganan',
            'Catatan Teknisi',
            'Keterangan Penyelesaian',
            'Alasan Penolakan',
            'Latitude',
            'Longitude',
        ];
    }

    /**
     * Format a single enriched record into a 22-column CSV row (strictly NO voting columns).
     *
     * @param  array<string, mixed>  $item
     * @return array<int, string>
     */
    public function formatCsvRow(array $item): array
    {
        return [
            $this->sanitizeCsvCell($item['kode_laporan']),
            $this->sanitizeCsvCell($item['tanggal_lapor']),
            $this->sanitizeCsvCell($item['wilayah_scope']),
            $this->sanitizeCsvCell($item['fakultas']),
            $this->sanitizeCsvCell($item['prodi']),
            $this->sanitizeCsvCell($item['gedung']),
            $this->sanitizeCsvCell($item['detail_lokasi_export']),
            $this->sanitizeCsvCell($item['kategori']),
            $this->sanitizeCsvCell($item['subkategori'] === '-' ? null : $item['subkategori']),
            $this->sanitizeCsvCell($item['judul']),
            $this->sanitizeCsvCell($item['initial_severity_label']),
            $this->sanitizeCsvCell($item['verified_severity_label']),
            $this->sanitizeCsvCell($item['effective_severity_label']),
            $this->sanitizeCsvCell($item['nomor_spk']),
            $this->sanitizeCsvCell($item['tgl_spk']),
            $this->sanitizeCsvCell($item['status']),
            $this->sanitizeCsvCell($item['durasi']),
            $this->sanitizeCsvCell($item['catatan_teknisi']),
            $this->sanitizeCsvCell($item['keterangan_penyelesaian']),
            $this->sanitizeCsvCell($item['alasan_penolakan']),
            $this->sanitizeCsvCell($item['lat'], true),
            $this->sanitizeCsvCell($item['lng'], true),
        ];
    }

    /**
     * Build clean query array for print/SPK/export links preserving active filters without pagination page.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildActiveFilterQuery(User $user, array $filters): array
    {
        $query = [];

        if ($filters['start_date'] !== '') {
            $query['start_date'] = $filters['start_date'];
        }
        if ($filters['end_date'] !== '') {
            $query['end_date'] = $filters['end_date'];
        }
        if ($user->isSuperAdmin() && $filters['fakultas'] !== 'Semua') {
            $query['fakultas'] = $filters['fakultas'];
        }
        if (($user->isSuperAdmin() || $user->isAdminFakultas()) && $filters['prodi'] !== 'Semua') {
            $query['prodi'] = $filters['prodi'];
        }
        if ($filters['gedung'] !== 'Semua') {
            $query['gedung'] = $filters['gedung'];
        }
        if ($filters['kategori'] !== 'Semua') {
            $query['kategori'] = $filters['kategori'];
        }
        if ($filters['subkategori'] !== 'Semua') {
            $query['subkategori'] = $filters['subkategori'];
        }
        if ($filters['status'] !== 'Semua') {
            $query['status'] = $filters['status'];
        }
        if ($filters['dampak'] !== 'Semua') {
            $query['dampak'] = $filters['dampak'];
        }
        if ($filters['nomor_spk'] !== '') {
            $query['nomor_spk'] = $filters['nomor_spk'];
        }
        if ($filters['q'] !== '') {
            $query['q'] = $filters['q'];
        }
        if ($filters['group_by'] !== 'default') {
            $query['group_by'] = $filters['group_by'];
        }

        return $query;
    }

    /**
     * Format date in Indonesian (e.g. "06 Desember 2026") without relying on ext-intl.
     */
    public function formatTanggalIndonesia(CarbonInterface $date): string
    {
        $monthName = self::INDONESIAN_MONTHS[(int) $date->format('n')] ?? $date->format('F');

        return $date->format('d').' '.$monthName.' '.$date->format('Y');
    }

    /**
     * Load faculties, study programs, buildings, geofences, and categories for fast in-memory resolution.
     *
     * @return array<string, mixed>
     */
    private function loadMasterReference(User $user): array
    {
        $allFaculties = Faculty::with(['studyPrograms' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        $facultyByLower = [];
        $prodiByLower = [];
        $allFacultyNames = [];
        $allOrgNames = [];
        $prodiOptionsByFaculty = [];

        foreach ($allFaculties as $faculty) {
            $facultyByLower[mb_strtolower($faculty->name)] = $faculty;
            $allFacultyNames[] = $faculty->name;
            $allOrgNames[] = $faculty->name;
            $prodiOptionsByFaculty[$faculty->name] = [];

            foreach ($faculty->studyPrograms as $sp) {
                $sp->setRelation('faculty', $faculty);
                $prodiByLower[mb_strtolower($sp->name)] = $sp;
                $allOrgNames[] = $sp->name;
                $prodiOptionsByFaculty[$faculty->name][] = $sp->name;
            }
        }

        $geofencesAll = Geofence::all();
        $geofencesById = $geofencesAll->keyBy('id');

        $gedungs = Gedung::where('is_active', true)->orderBy('nama')->get();
        $gedungPolygons = [];
        $seenPolygonBuildingLower = [];

        foreach ($gedungs as $gedung) {
            $poly = $this->extractPolygon($gedung->coordinates);
            if ($poly !== null) {
                $gedungPolygons[] = [
                    'nama' => $gedung->nama,
                    'polygon' => $poly,
                ];
                if ($gedung->nama) {
                    $seenPolygonBuildingLower[mb_strtolower($gedung->nama)] = true;
                }
            }
        }

        // Also include active building polygons stored in geofences (scope = Gedung) from Pemetaan Wilayah
        $geofenceGedungs = $geofencesAll
            ->where('scope', Geofence::SCOPE_GEDUNG)
            ->where('is_active', true)
            ->sortBy('nama');

        $knownBuildingNames = $gedungs->pluck('nama')->filter()->values()->all();
        foreach ($geofenceGedungs as $geoGedung) {
            $gName = trim((string) $geoGedung->nama);
            if ($gName === '') {
                continue;
            }
            $knownBuildingNames[] = $gName;
            $lower = mb_strtolower($gName);
            if (! isset($seenPolygonBuildingLower[$lower])) {
                $poly = $this->extractPolygon($geoGedung->coordinates);
                if ($poly !== null) {
                    $gedungPolygons[] = [
                        'nama' => $gName,
                        'polygon' => $poly,
                    ];
                    $seenPolygonBuildingLower[$lower] = true;
                }
            }
        }
        $knownBuildingNames = array_values(array_unique($knownBuildingNames));

        $allowedNames = $user->getAllowedGeofenceNames();

        // Scoped dropdown options for UI
        if ($user->isSuperAdmin()) {
            $scopedFaculties = $allFaculties;
            $scopedProdis = StudyProgram::orderBy('name')->get();
            $scopedGedungs = $gedungs;
        } elseif ($user->isAdminFakultas()) {
            $scopedFaculties = $allFaculties->where('id', $user->faculty_id)->values();
            $scopedProdis = $user->faculty ? $user->faculty->studyPrograms()->orderBy('name')->get() : collect();
            $scopedGedungs = $gedungs->filter(function (Gedung $g) use ($allowedNames, $geofencesById) {
                if ($allowedNames === null) {
                    return true;
                }
                if ($g->scope && in_array($g->scope, $allowedNames, true)) {
                    return true;
                }
                if ($g->geofence_id && isset($geofencesById[$g->geofence_id])) {
                    return in_array($geofencesById[$g->geofence_id]->nama, $allowedNames, true);
                }

                return false;
            })->values();
        } else {
            $scopedFaculties = $user->studyProgram?->faculty
                ? collect([$user->studyProgram->faculty])
                : ($user->faculty ? collect([$user->faculty]) : collect());
            $scopedProdis = $user->studyProgram ? collect([$user->studyProgram]) : collect();
            $scopedGedungs = $gedungs->filter(function (Gedung $g) use ($allowedNames, $geofencesById) {
                if ($allowedNames === null) {
                    return true;
                }
                if ($g->scope && in_array($g->scope, $allowedNames, true)) {
                    return true;
                }
                if ($g->geofence_id && isset($geofencesById[$g->geofence_id])) {
                    return in_array($geofencesById[$g->geofence_id]->nama, $allowedNames, true);
                }

                return false;
            })->values();
        }

        $categories = Category::orderBy('group')->orderBy('nama')->get();
        $categoryGroupMap = [];
        $subcategoriesByCategory = [];

        foreach ($categories as $cat) {
            $categoryGroupMap[mb_strtolower($cat->nama)] = $cat->group ?: 'Fasilitas Umum';
            $subs = [];
            if (is_array($cat->subkategori)) {
                foreach ($cat->subkategori as $sub) {
                    $subName = is_array($sub) ? ($sub['nama'] ?? null) : (is_string($sub) ? $sub : null);
                    if ($subName && $subName !== 'Lainnya (Sebutkan)') {
                        $subs[] = $subName;
                    }
                }
            }
            $subcategoriesByCategory[$cat->nama] = array_values(array_unique($subs));
        }

        // Include distinct kategori, detail_kategori, & lokasi_fisik that already exist on scoped reports
        $existingReportMeta = Report::query()
            ->select(['kategori', 'detail_kategori', 'lokasi_fisik', 'status_geofence'])
            ->when($allowedNames !== null, fn ($q) => $q->whereIn('status_geofence', $allowedNames))
            ->distinct()
            ->get();

        $inferredGedungNames = [];
        foreach ($existingReportMeta as $row) {
            $katName = trim((string) ($row->kategori ?? ''));
            $subName = trim((string) ($row->detail_kategori ?? ''));
            if ($katName !== '') {
                if (! isset($subcategoriesByCategory[$katName])) {
                    $subcategoriesByCategory[$katName] = [];
                }
                if ($subName !== '' && ! in_array($subName, $subcategoriesByCategory[$katName], true)) {
                    $subcategoriesByCategory[$katName][] = $subName;
                }
            }

            $lok = trim((string) ($row->lokasi_fisik ?? ''));
            if ($lok !== '') {
                $baseLok = str_contains($lok, ' — ') ? trim(explode(' — ', $lok, 2)[0]) : $lok;
                foreach ($knownBuildingNames as $bName) {
                    if ($bName !== '' && str_contains(mb_strtolower($baseLok), mb_strtolower($bName))) {
                        $inferredGedungNames[] = $bName;
                    }
                }
            }
        }

        $gedungDropdownOptions = $scopedGedungs->pluck('nama')
            ->merge($inferredGedungNames)
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'all_faculties' => $allFaculties,
            'faculty_by_lower' => $facultyByLower,
            'prodi_by_lower' => $prodiByLower,
            'all_faculty_names' => $allFacultyNames,
            'all_org_names' => $allOrgNames,
            'prodi_options_by_faculty' => $prodiOptionsByFaculty,
            'gedungs_all' => $gedungs,
            'known_building_names' => $knownBuildingNames,
            'gedung_polygons' => $gedungPolygons,
            'scoped_faculties' => $scopedFaculties,
            'scoped_prodis' => $scopedProdis,
            'scoped_gedungs' => $scopedGedungs,
            'gedung_dropdown_options' => $gedungDropdownOptions,
            'categories' => $categories,
            'category_group_map' => $categoryGroupMap,
            'subcategories_by_category' => $subcategoriesByCategory,
        ];
    }

    /**
     * Transform a Report model into a complete, voting-free recap array.
     *
     * @param  array<string, mixed>  $master
     * @param  Collection<int, ActivityLog>  $logs
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function enrichReport(
        Report $report,
        array $master,
        Collection $logs,
        User $user,
        array $filters,
        CarbonInterface $now
    ): array {
        $scopeRaw = trim((string) ($report->status_geofence ?? ''));
        $scopeLower = mb_strtolower($scopeRaw);

        $facultyName = null;
        $prodiName = null;

        if ($scopeLower !== '' && isset($master['prodi_by_lower'][$scopeLower])) {
            /** @var StudyProgram $sp */
            $sp = $master['prodi_by_lower'][$scopeLower];
            $prodiName = $sp->name;
            $facultyName = $sp->faculty?->name;
        } elseif ($scopeLower !== '' && isset($master['faculty_by_lower'][$scopeLower])) {
            /** @var Faculty $fac */
            $fac = $master['faculty_by_lower'][$scopeLower];
            $facultyName = $fac->name;
        }

        // Resolve Gedung & Detail Ruangan / Lantai
        $lokasiFisik = trim((string) ($report->lokasi_fisik ?? ''));
        $baseLokasi = $lokasiFisik;
        $detailRuang = null;

        if (str_contains($lokasiFisik, ' — ')) {
            [$baseLokasi, $detailRuang] = array_map('trim', explode(' — ', $lokasiFisik, 2));
        }

        $coordInfo = $this->resolveValidCoordinates($report->lat, $report->lng);

        $gedungName = null;
        if ($coordInfo !== null) {
            $pt = [$coordInfo['lat_float'], $coordInfo['lng_float']];
            foreach ($master['gedung_polygons'] as $entry) {
                if ($this->pointInPolygon($pt, $entry['polygon'])) {
                    $gedungName = $entry['nama'];
                    break;
                }
            }
        }

        // Fallback gedung matching from master gedung/geofence names or baseLokasi text
        if ($gedungName === null && $baseLokasi !== '') {
            $baseLower = mb_strtolower($baseLokasi);
            foreach ($master['known_building_names'] as $bName) {
                if ($bName !== '' && str_contains($baseLower, mb_strtolower($bName))) {
                    $gedungName = $bName;
                    break;
                }
            }

            if ($gedungName === null) {
                $candidate = $baseLokasi;
                if ($facultyName !== null && str_starts_with(mb_strtolower($candidate), mb_strtolower($facultyName))) {
                    $candidate = trim(mb_substr($candidate, mb_strlen($facultyName)));
                }
                if ($prodiName !== null && str_starts_with(mb_strtolower($candidate), mb_strtolower($prodiName))) {
                    $candidate = trim(mb_substr($candidate, mb_strlen($prodiName)));
                }

                $genericLabels = [
                    '',
                    'area kampus',
                    'area kampus untan',
                    'kawasan kampus untan',
                    'kawasan universitas tanjungpura (untan)',
                    'dalam zona kampus untan',
                    mb_strtolower($scopeRaw),
                ];

                if (! in_array(mb_strtolower($candidate), $genericLabels, true)) {
                    $gedungName = $candidate;
                }
            }
        }

        // Category & Group
        $kategori = trim((string) ($report->kategori ?? '')) ?: 'Umum';
        $subkategori = trim((string) ($report->detail_kategori ?? '')) ?: '-';
        $categoryGroup = $master['category_group_map'][mb_strtolower($kategori)] ?? 'Fasilitas Umum & Lainnya';

        // Severity (initial, admin-verified, effective)
        $initialSeverity = $report->initial_severity;
        $verifiedSeverity = $report->verified_severity_level;
        $effectiveSeverity = $report->effective_severity;

        // Normalize Status strictly to Indonesian labels
        $statusNorm = $this->normalizeStatus($report->status);

        // SPK & Dates resolution via ActivityLogs + timestamps
        $nomorSpkRaw = trim((string) ($report->nomor_spk ?? ''));
        $hasSpk = $nomorSpkRaw !== '';
        $nomorSpk = $hasSpk ? $nomorSpkRaw : null;

        $spkIssuedAt = null;
        if ($hasSpk) {
            $spkLog = $logs->first(function (ActivityLog $log) {
                $meta = is_array($log->metadata) ? $log->metadata : [];

                return ! empty($meta['nomor_spk']);
            });
            $spkIssuedAt = $spkLog?->created_at ?? $report->updated_at ?? $report->created_at;
        }

        $completedAt = null;
        if ($statusNorm === 'Selesai') {
            $selesaiLog = $logs->last(function (ActivityLog $log) {
                $meta = is_array($log->metadata) ? $log->metadata : [];

                return ($meta['status'] ?? null) === 'Selesai';
            });
            $completedAt = $selesaiLog?->created_at ?? $report->updated_at;
        }

        $rejectedAt = null;
        if ($statusNorm === 'Ditolak') {
            $rejectLog = $logs->last(function (ActivityLog $log) {
                $meta = is_array($log->metadata) ? $log->metadata : [];

                return ($meta['status'] ?? null) === 'Ditolak' || ($meta['keputusan'] ?? null) === 'reject';
            });
            $rejectedAt = $rejectLog?->created_at ?? $report->updated_at;
        }

        $durasi = $this->formatDuration($report->created_at, $statusNorm, $completedAt, $rejectedAt, $now);

        // Follow-up & technical notes
        $catatanPelapor = trim((string) ($report->catatan_pelapor ?? '')) ?: null;
        $catatanTeknisi = trim((string) ($report->catatan_teknisi ?? '')) ?: null;
        $catatanModerasi = trim((string) ($report->catatan_moderasi ?? '')) ?: null;

        $keteranganPenyelesaian = $statusNorm === 'Selesai'
            ? ($catatanTeknisi ?? $catatanModerasi)
            : null;
        $alasanPenolakan = $statusNorm === 'Ditolak'
            ? ($catatanModerasi ?? $catatanTeknisi)
            : null;
        $catatanTindakLanjut = $statusNorm !== 'Ditolak' ? $catatanModerasi : null;

        $followUpEntries = $this->buildFollowUpEntries(
            $statusNorm,
            $catatanTeknisi,
            $keteranganPenyelesaian,
            $alasanPenolakan,
            $catatanTindakLanjut
        );

        // Role-based Hierarchy Keys & Non-Redundant Location Lines
        $hierarchy = $this->resolveRoleHierarchy(
            $user,
            $filters,
            $facultyName,
            $prodiName,
            $gedungName,
            $detailRuang,
            $lokasiFisik,
            $scopeRaw,
            $categoryGroup,
            $kategori
        );

        $effectiveSeverityLabel = Report::severityLabel($effectiveSeverity);
        $gedungGroupLabel = ($gedungName !== null && trim($gedungName) !== '')
            ? trim($gedungName)
            : self::LABEL_LOKASI_LAINNYA;
        $googleMapsUrl = $coordInfo['google_maps_url'] ?? null;

        $detailLokasiWa = $lokasiFisik !== ''
            ? $lokasiFisik
            : ($detailRuang ?? ($scopeRaw !== '' ? $scopeRaw : '-'));
        $kategoriWa = ($subkategori !== '' && $subkategori !== '-')
            ? "{$kategori} - {$subkategori}"
            : "{$kategori} - -";

        $waSummaryText = implode("\n", [
            'TUGAS PERBAIKAN LaporUNTAN',
            '',
            "Kode Laporan: {$report->kode_laporan}",
            "Prioritas: {$effectiveSeverityLabel}",
            "Gedung: {$gedungGroupLabel}",
            "Lokasi: {$detailLokasiWa}",
            "Judul: {$report->judul}",
            "Kategori: {$kategoriWa}",
            '',
            'Lokasi Google Maps:',
            $googleMapsUrl ?? 'Lokasi Maps tidak tersedia',
            '',
            'Nomor SPK: '.($nomorSpk ?? '-'),
        ]);

        return [
            'id' => (int) $report->id,
            'kode_laporan' => $report->kode_laporan,
            'tanggal_lapor' => $report->created_at ? $report->created_at->format('d/m/Y') : '-',
            'tanggal_lapor_waktu' => $report->created_at ? $report->created_at->format('d/m/Y H:i') : '-',
            'judul' => (string) $report->judul,
            'wilayah_scope' => $scopeRaw !== '' ? $scopeRaw : 'Kawasan Kampus UNTAN',
            'fakultas' => $facultyName,
            'fakultas_display' => $facultyName ?? self::LABEL_ZONA_UMUM,
            'prodi' => $prodiName,
            'prodi_display' => $prodiName ?? ($facultyName ? "Fasilitas Bersama {$facultyName}" : '-'),
            'gedung' => $gedungName,
            'gedung_display' => $gedungName ?? '-',
            'gedung_group_label' => $gedungGroupLabel,
            'detail_ruang' => $detailRuang,
            'lokasi_fisik' => $lokasiFisik !== '' ? $lokasiFisik : ($scopeRaw !== '' ? $scopeRaw : '-'),
            'detail_lokasi_export' => $detailRuang ?? ($lokasiFisik !== '' ? $lokasiFisik : '-'),
            'group_key' => $hierarchy['group_key'],
            'group_label' => $hierarchy['group_label'],
            'sub_group_label' => $hierarchy['sub_group_label'],
            'lokasi_baris_1' => $hierarchy['lokasi_baris_1'],
            'lokasi_baris_2' => $hierarchy['lokasi_baris_2'],
            'category_group' => $categoryGroup,
            'kategori' => $kategori,
            'subkategori' => $subkategori,
            'initial_severity_key' => $initialSeverity,
            'initial_severity_label' => Report::severityLabel($initialSeverity),
            'verified_severity_key' => $verifiedSeverity,
            'verified_severity_label' => $verifiedSeverity ? Report::severityLabel($verifiedSeverity) : null,
            'effective_severity_key' => $effectiveSeverity,
            'effective_severity_label' => $effectiveSeverityLabel,
            'effective_severity_subtitle' => Report::severitySubtitle($effectiveSeverity),
            'is_severity_verified' => $verifiedSeverity !== null,
            'severity_verified_by' => $report->severityVerifier?->name,
            'severity_verified_at' => $report->severity_verified_at ? $report->severity_verified_at->format('d/m/Y H:i') : null,
            'has_spk' => $hasSpk,
            'nomor_spk' => $nomorSpk,
            'tgl_spk' => $spkIssuedAt ? $spkIssuedAt->format('d/m/Y') : null,
            'status' => $statusNorm,
            'durasi' => $durasi,
            'catatan_pelapor' => $catatanPelapor,
            'catatan_teknisi' => $catatanTeknisi,
            'keterangan_penyelesaian' => $keteranganPenyelesaian,
            'alasan_penolakan' => $alasanPenolakan,
            'catatan_tindak_lanjut' => $catatanTindakLanjut,
            'follow_up_entries' => $followUpEntries,
            'follow_up_summary' => $this->summarizeFollowUp($followUpEntries),
            'lat' => $report->lat !== null ? number_format((float) $report->lat, 8, '.', '') : null,
            'lng' => $report->lng !== null ? number_format((float) $report->lng, 8, '.', '') : null,
            'has_valid_coordinates' => $coordInfo !== null,
            'lat_clean' => $coordInfo['lat_clean'] ?? null,
            'lng_clean' => $coordInfo['lng_clean'] ?? null,
            'google_maps_url' => $googleMapsUrl,
            'wa_summary_text' => $waSummaryText,
            'foto_url' => ! empty($report->foto_url) ? asset($report->foto_url) : null,
            'foto_raw_path' => $report->foto_url,
        ];
    }

    /**
     * Resolve hierarchical group label, secondary drilldown label, and non-redundant location lines per admin role.
     *
     * @param  array<string, mixed>  $filters
     * @return array{group_key: string, group_label: string, sub_group_label: string, lokasi_baris_1: string, lokasi_baris_2: string}
     */
    private function resolveRoleHierarchy(
        User $user,
        array $filters,
        ?string $facultyName,
        ?string $prodiName,
        ?string $gedungName,
        ?string $detailRuang,
        string $lokasiFisik,
        string $scopeRaw,
        string $categoryGroup,
        string $kategori
    ): array {
        $fallbackDetail = $detailRuang ?: ($lokasiFisik !== '' ? $lokasiFisik : ($scopeRaw !== '' ? $scopeRaw : '-'));

        if ($user->isSuperAdmin()) {
            $groupLabel = $facultyName ?? self::LABEL_ZONA_UMUM;
            $subGroupLabel = $prodiName
                ? "Program Studi {$prodiName}"
                : ($facultyName ? "Fasilitas Bersama {$facultyName}" : ($scopeRaw !== '' ? $scopeRaw : 'Kawasan Umum Kampus'));

            if ($prodiName && $gedungName) {
                $line1 = "Prodi {$prodiName} — {$gedungName}";
            } elseif ($prodiName) {
                $line1 = "Prodi {$prodiName}";
            } elseif ($gedungName) {
                $line1 = $gedungName;
            } elseif ($facultyName) {
                $line1 = 'Fasilitas Bersama Fakultas';
            } else {
                $line1 = $scopeRaw !== '' ? $scopeRaw : 'Area Umum Kampus';
            }

            return [
                'group_key' => 'sup_'.mb_strtolower($groupLabel),
                'group_label' => $groupLabel,
                'sub_group_label' => $subGroupLabel,
                'lokasi_baris_1' => $line1,
                'lokasi_baris_2' => $fallbackDetail,
            ];
        }

        if ($user->isAdminFakultas()) {
            $lockedFaculty = $user->faculty?->name ?? ($facultyName ?? 'Fakultas');
            $groupLabel = $prodiName
                ? "Program Studi {$prodiName}"
                : "Fasilitas Bersama {$lockedFaculty}";
            $subGroupLabel = $gedungName ?? 'Area Fasilitas & Lingkungan Unit';
            $line1 = $gedungName ?? ($prodiName ? 'Area Lingkungan Prodi' : 'Area Fasilitas Bersama Fakultas');

            return [
                'group_key' => 'fak_'.mb_strtolower($groupLabel),
                'group_label' => $groupLabel,
                'sub_group_label' => $subGroupLabel,
                'lokasi_baris_1' => $line1,
                'lokasi_baris_2' => $fallbackDetail,
            ];
        }

        // Admin Prodi: Gedung / Ruangan -> Kelompok Kategori Fasilitas (or pivoted by kategori_group)
        $lockedProdi = $user->studyProgram?->name ?? ($prodiName ?? 'Program Studi');
        if (($filters['group_by'] ?? 'default') === 'kategori_group') {
            $groupLabel = $categoryGroup;
            $subGroupLabel = $gedungName ?? ($detailRuang ?: "Area Prodi {$lockedProdi}");
        } else {
            $groupLabel = $gedungName ?? ($detailRuang ? "Area / Ruang: {$detailRuang}" : "Fasilitas Umum Prodi {$lockedProdi}");
            $subGroupLabel = "{$categoryGroup} ({$kategori})";
        }

        $line1 = $gedungName ?? "Lingkungan Prodi {$lockedProdi}";

        return [
            'group_key' => 'prd_'.mb_strtolower($groupLabel),
            'group_label' => $groupLabel,
            'sub_group_label' => $subGroupLabel,
            'lokasi_baris_1' => $line1,
            'lokasi_baris_2' => $fallbackDetail,
        ];
    }

    /**
     * Normalize report status into one of the 5 standard Indonesian statuses without overlap.
     */
    private function normalizeStatus(?string $status): string
    {
        return match (mb_strtolower(trim((string) $status))) {
            'voting' => 'Voting',
            'perbaikan', 'in progress' => 'Perbaikan',
            'selesai', 'completed' => 'Selesai',
            'ditolak', 'rejected' => 'Ditolak',
            default => 'Menunggu',
        };
    }

    /**
     * Format duration cleanly in Indonesian:
     * - Selesai: created_at -> completed_at
     * - Menunggu / Voting / Perbaikan: created_at -> now
     * - Ditolak: created_at -> rejected_at (if available)
     */
    private function formatDuration(
        ?CarbonInterface $createdAt,
        string $statusNorm,
        ?CarbonInterface $completedAt,
        ?CarbonInterface $rejectedAt,
        CarbonInterface $now
    ): string {
        if (! $createdAt) {
            return '-';
        }

        if ($statusNorm === 'Selesai') {
            $endAt = $completedAt;
        } elseif ($statusNorm === 'Ditolak') {
            $endAt = $rejectedAt;
        } else {
            $endAt = $now;
        }

        if (! $endAt) {
            return '-';
        }

        $minutes = max(0, (int) floor($createdAt->diffInMinutes($endAt, false)));
        $hours = intdiv($minutes, 60);
        $days = intdiv($hours, 24);

        if ($days >= 1) {
            $base = "{$days} hari";
        } elseif ($hours >= 1) {
            $base = "{$hours} jam";
        } else {
            $base = '< 1 jam';
        }

        if (in_array($statusNorm, ['Menunggu', 'Voting', 'Perbaikan'], true)) {
            return "{$base} (berjalan)";
        }

        return $base;
    }

    /**
     * Build structured follow-up notes (Catatan Teknisi, Keterangan Penyelesaian, Alasan Penolakan, Tindak Lanjut).
     *
     * @return array<int, array{label: string, text: string}>
     */
    private function buildFollowUpEntries(
        string $statusNorm,
        ?string $catatanTeknisi,
        ?string $keteranganPenyelesaian,
        ?string $alasanPenolakan,
        ?string $catatanTindakLanjut
    ): array {
        $entries = [];

        if ($statusNorm === 'Ditolak' && $alasanPenolakan !== null) {
            $entries[] = [
                'label' => 'Alasan Penolakan',
                'text' => $alasanPenolakan,
            ];
        }

        if ($statusNorm === 'Selesai' && $keteranganPenyelesaian !== null) {
            $entries[] = [
                'label' => 'Keterangan Penyelesaian',
                'text' => $keteranganPenyelesaian,
            ];
            if ($catatanTeknisi !== null && $catatanTeknisi !== $keteranganPenyelesaian) {
                $entries[] = [
                    'label' => 'Catatan Teknisi',
                    'text' => $catatanTeknisi,
                ];
            }
        } elseif ($catatanTeknisi !== null) {
            $entries[] = [
                'label' => 'Catatan Teknisi',
                'text' => $catatanTeknisi,
            ];
        }

        if ($catatanTindakLanjut !== null && $catatanTindakLanjut !== $keteranganPenyelesaian) {
            $entries[] = [
                'label' => 'Catatan Tindak Lanjut',
                'text' => $catatanTindakLanjut,
            ];
        }

        return $entries;
    }

    /**
     * Summarize follow-up entries into a concise single-line preview for dashboard table cells.
     *
     * @param  array<int, array{label: string, text: string}>  $entries
     */
    private function summarizeFollowUp(array $entries): string
    {
        if (empty($entries)) {
            return '-';
        }

        $first = $entries[0];

        return $first['label'].': '.$first['text'];
    }

    /**
     * Calculate Executive Summary KPI metrics (strictly NO voting numbers, no double counting).
     *
     * @param  Collection<int, array<string, mixed>>  $records
     * @return array<string, mixed>
     */
    private function calculateExecutiveSummary(Collection $records): array
    {
        $total = $records->count();
        $darurat = $records->where('effective_severity_key', Report::SEVERITY_DARURAT)->count();
        $sedang = $records->where('effective_severity_key', Report::SEVERITY_SEDANG)->count();
        $ringan = $records->where('effective_severity_key', Report::SEVERITY_RINGAN)->count();

        $menunggu = $records->where('status', 'Menunggu')->count();
        $votingStatusCount = $records->where('status', 'Voting')->count();
        $menungguVoting = $menunggu + $votingStatusCount;
        $perbaikan = $records->where('status', 'Perbaikan')->count();
        $selesai = $records->where('status', 'Selesai')->count();
        $ditolak = $records->where('status', 'Ditolak')->count();
        $spkAktifCount = $records->where('has_spk', true)->count();

        $rasioSelesai = $total > 0 ? round(($selesai / $total) * 100, 1) : 0.0;

        return [
            'total' => $total,
            'darurat' => $darurat,
            'sedang' => $sedang,
            'ringan' => $ringan,
            'menunggu' => $menunggu,
            'voting_status' => $votingStatusCount,
            'menunggu_voting' => $menungguVoting,
            'perbaikan' => $perbaikan,
            'selesai' => $selesai,
            'ditolak' => $ditolak,
            'spk_aktif_count' => $spkAktifCount,
            'rasio_selesai' => $rasioSelesai,
            'rasio_selesai_formatted' => number_format($rasioSelesai, 1, ',', '.').'%',
        ];
    }

    /**
     * Build Tabel 1: Matriks Ringkasan Per Wilayah + child drill-down rows + accurate TOTAL footer.
     *
     * @param  Collection<int, array<string, mixed>>  $records
     * @return array{rows: array<int, array<string, mixed>>, total: array<string, mixed>}
     */
    private function buildTerritoryMatrix(Collection $records): array
    {
        $grouped = $records->groupBy('group_label');

        $rows = [];
        foreach ($grouped as $groupLabel => $items) {
            $metrics = $this->calculateExecutiveSummary($items);

            // Build child breakdown for interactive dashboard hierarchy
            $children = [];
            foreach ($items->groupBy('sub_group_label') as $subLabel => $subItems) {
                $subMetrics = $this->calculateExecutiveSummary($subItems);
                $children[] = array_merge(['label' => (string) $subLabel], $subMetrics);
            }

            usort($children, fn (array $a, array $b) => $b['total'] <=> $a['total']);

            $rows[] = array_merge([
                'wilayah' => (string) $groupLabel,
                'children' => $children,
            ], $metrics);
        }

        // Order primary rows: highest report count first, keeping Zona Umum at bottom when tied
        usort($rows, function (array $a, array $b) {
            if ($a['wilayah'] === self::LABEL_ZONA_UMUM && $b['wilayah'] !== self::LABEL_ZONA_UMUM) {
                return 1;
            }
            if ($b['wilayah'] === self::LABEL_ZONA_UMUM && $a['wilayah'] !== self::LABEL_ZONA_UMUM) {
                return -1;
            }

            return $b['total'] <=> $a['total'];
        });

        // Re-index sequential numbers
        foreach ($rows as $idx => &$row) {
            $row['no'] = $idx + 1;
        }
        unset($row);

        return [
            'rows' => $rows,
            'total' => $this->calculateExecutiveSummary($records),
        ];
    }

    /**
     * Group detail records by Wilayah for Tabel 2 (with sequential numbering if not already paginated).
     *
     * @param  Collection<int, array<string, mixed>>  $records
     * @return array<int, array{group_label: string, count: int, items: array<int, array<string, mixed>>}>
     */
    private function groupDetailRecords(Collection $records, bool $assignSequentialNumbers = true): array
    {
        $groups = [];
        $counter = 1;

        foreach ($records->groupBy('group_label') as $groupLabel => $items) {
            $formattedItems = [];
            foreach ($items as $item) {
                if ($assignSequentialNumbers) {
                    $item['row_number'] = $counter++;
                }
                $formattedItems[] = $item;
            }

            $groups[] = [
                'group_label' => (string) $groupLabel,
                'count' => count($formattedItems),
                'items' => $formattedItems,
            ];
        }

        return $groups;
    }

    /**
     * Role-specific operational insights (e.g. top damaged category & escalation candidates for Admin Prodi).
     *
     * @param  Collection<int, array<string, mixed>>  $records
     * @return array<string, mixed>
     */
    private function buildRoleSpecificInsights(User $user, Collection $records): array
    {
        $topCategories = $records
            ->groupBy('kategori')
            ->map(fn (Collection $items, string $kat) => [
                'kategori' => $kat,
                'total' => $items->count(),
                'darurat' => $items->where('effective_severity_key', Report::SEVERITY_DARURAT)->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->take(3)
            ->all();

        $needsEscalationCount = $records->filter(function (array $item) {
            return in_array($item['status'], ['Menunggu', 'Voting'], true) && ! $item['has_spk'];
        })->count();

        $hierarchyPath = match ($user->role) {
            User::ROLE_SUPER_ADMIN => 'Universitas → Fakultas / Zona Umum → Prodi → Gedung / Ruangan',
            User::ROLE_ADMIN_FAKULTAS => 'Fakultas (Terkunci) → Prodi / Fasilitas Bersama Fakultas → Gedung / Ruangan',
            User::ROLE_ADMIN_PRODI => 'Prodi (Terkunci) → Gedung / Ruangan → Kelompok Kategori Fasilitas',
            default => '-',
        };

        return [
            'hierarchy_path' => $hierarchyPath,
            'top_categories' => $topCategories,
            'needs_escalation_count' => $needsEscalationCount,
        ];
    }

    /**
     * Build dynamic official letterhead (Kop Surat), print metadata, and signatory block info.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildDocumentMetadata(User $user, array $filters, CarbonInterface $now): array
    {
        if ($user->isSuperAdmin()) {
            $unitLine = 'SUBBAGIAN BMN & SARPRAS';
            $unitCode = 'BMN';
            $jabatanPejabat = 'Subbagian BMN & Sarpras';
            $scopeBaseLabel = 'Seluruh Wilayah Kampus UNTAN';
        } elseif ($user->isAdminFakultas()) {
            $facName = $user->faculty?->name ?? 'Fakultas';
            $unitLine = mb_strtoupper($facName);
            $unitCode = $user->faculty?->code ?: 'FAK';
            $jabatanPejabat = "Administrator {$facName}";
            $scopeBaseLabel = "{$facName} (Terkunci)";
        } else {
            $prodiName = $user->studyProgram?->name ?? 'Program Studi';
            $facName = $user->studyProgram?->faculty?->name ?? $user->faculty?->name;
            $unitLine = $facName
                ? mb_strtoupper($facName).' — PROGRAM STUDI '.mb_strtoupper($prodiName)
                : 'PROGRAM STUDI '.mb_strtoupper($prodiName);
            $unitCode = $user->studyProgram?->code ?: 'PRD';
            $jabatanPejabat = "Administrator Program Studi {$prodiName}";
            $scopeBaseLabel = "Program Studi {$prodiName}".($facName ? " — {$facName}" : '').' (Terkunci)';
        }

        // Compose accurate metadata reflecting actual backend filters
        if ($filters['start_date'] !== '' && $filters['end_date'] !== '') {
            $periodeLabel = Carbon::parse($filters['start_date'])->format('d/m/Y').' s/d '.Carbon::parse($filters['end_date'])->format('d/m/Y');
        } elseif ($filters['start_date'] !== '') {
            $periodeLabel = 'Mulai '.Carbon::parse($filters['start_date'])->format('d/m/Y');
        } elseif ($filters['end_date'] !== '') {
            $periodeLabel = 'Sampai '.Carbon::parse($filters['end_date'])->format('d/m/Y');
        } else {
            $periodeLabel = 'Semua Periode';
        }

        $wilayahParts = [$scopeBaseLabel];
        if ($user->isSuperAdmin()) {
            if ($filters['fakultas'] === self::FILTER_ZONA_UMUM) {
                $wilayahParts = [self::LABEL_ZONA_UMUM];
            } elseif ($filters['fakultas'] !== 'Semua') {
                $wilayahParts = [$filters['fakultas']];
            }
            if ($filters['prodi'] === self::FILTER_FASILITAS_FAKULTAS) {
                $wilayahParts[] = 'Fasilitas Bersama Fakultas';
            } elseif ($filters['prodi'] !== 'Semua') {
                $wilayahParts[] = 'Prodi '.$filters['prodi'];
            }
        } elseif ($user->isAdminFakultas()) {
            if ($filters['prodi'] === self::FILTER_FASILITAS_FAKULTAS) {
                $wilayahParts[] = 'Khusus Fasilitas Bersama Fakultas';
            } elseif ($filters['prodi'] !== 'Semua') {
                $wilayahParts[] = 'Prodi '.$filters['prodi'];
            }
        }

        if ($filters['gedung'] !== 'Semua') {
            $wilayahParts[] = 'Gedung: '.$filters['gedung'];
        }

        $kategoriLabel = $filters['kategori'] === 'Semua' ? 'Semua Kategori' : $filters['kategori'];
        if ($filters['subkategori'] !== 'Semua') {
            $kategoriLabel .= ' / '.$filters['subkategori'];
        }

        $statusLabel = $filters['status'] === 'Semua' ? 'Semua Status' : $filters['status'];
        $dampakLabel = $filters['dampak'] === 'Semua'
            ? 'Semua Tingkat Dampak'
            : Report::severityLabel($filters['dampak']);

        $extraFilters = [];
        if ($filters['nomor_spk'] !== '') {
            $extraFilters[] = 'No. SPK: '.$filters['nomor_spk'];
        }
        if ($filters['q'] !== '') {
            $extraFilters[] = 'Kata Kunci: "'.$filters['q'].'"';
        }

        $rawNip = $user->getAttribute('nip');
        $nip = is_string($rawNip) && trim($rawNip) !== '' ? trim($rawNip) : null;

        return [
            'kementerian' => 'KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI',
            'universitas' => 'UNIVERSITAS TANJUNGPURA',
            'unit_line' => $unitLine,
            'alamat_kampus' => 'Jl. Prof. Dr. H. Hadari Nawawi, Pontianak 78124 — Sistem Informasi LaporUNTAN',
            'kode_cetak' => sprintf('RKP/%s/%s/%03d', strtoupper($unitCode), $now->format('Ymd'), (int) $user->id),
            'periode_label' => $periodeLabel,
            'cakupan_wilayah_label' => implode(' • ', $wilayahParts),
            'kategori_label' => $kategoriLabel,
            'status_label' => $statusLabel,
            'dampak_label' => $dampakLabel,
            'extra_filter_label' => ! empty($extraFilters) ? implode(' | ', $extraFilters) : null,
            'waktu_cetak_label' => $now->format('d/m/Y H:i').' WIB',
            'tempat_tanggal_ttd' => 'Pontianak, '.$this->formatTanggalIndonesia($now),
            'jabatan_pejabat' => $jabatanPejabat,
            'nama_pejabat' => $user->name,
            'nip_pejabat' => $nip,
        ];
    }

    /**
     * Validate report coordinates strictly and compose a verified Google Maps URL.
     * Returns null when coordinates are missing, non-numeric, out of bounds, or (0, 0).
     *
     * @return array{lat_float: float, lng_float: float, lat_clean: string, lng_clean: string, google_maps_url: string}|null
     */
    private function resolveValidCoordinates(mixed $lat, mixed $lng): ?array
    {
        if ($lat === null || $lng === null || $lat === '' || $lng === '' || ! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        $latFloat = (float) $lat;
        $lngFloat = (float) $lng;

        if (! is_finite($latFloat) || ! is_finite($lngFloat)) {
            return null;
        }

        if ($latFloat < -90.0 || $latFloat > 90.0 || $lngFloat < -180.0 || $lngFloat > 180.0) {
            return null;
        }

        // Reject dummy (0, 0) null-island coordinates
        if (abs($latFloat) < 0.000001 && abs($lngFloat) < 0.000001) {
            return null;
        }

        $latClean = rtrim(rtrim(number_format($latFloat, 8, '.', ''), '0'), '.');
        $lngClean = rtrim(rtrim(number_format($lngFloat, 8, '.', ''), '0'), '.');

        if ($latClean === '' || $latClean === '-') {
            $latClean = '0';
        }
        if ($lngClean === '' || $lngClean === '-') {
            $lngClean = '0';
        }

        return [
            'lat_float' => $latFloat,
            'lng_float' => $lngFloat,
            'lat_clean' => $latClean,
            'lng_clean' => $lngClean,
            'google_maps_url' => "https://maps.google.com/?q={$latClean},{$lngClean}",
        ];
    }

    /**
     * Extract valid polygon points from coordinates array/JSON.
     *
     * @return array<int, array{0: float, 1: float}>|null
     */
    private function extractPolygon(mixed $coordinates): ?array
    {
        $raw = is_array($coordinates) ? $coordinates : json_decode((string) $coordinates, true);
        if (! is_array($raw) || count($raw) < 3) {
            return null;
        }

        $points = [];
        foreach ($raw as $pt) {
            if (! is_array($pt) || count($pt) < 2 || ! is_numeric($pt[0]) || ! is_numeric($pt[1])) {
                return null;
            }
            $points[] = [(float) $pt[0], (float) $pt[1]];
        }

        return count($points) >= 3 ? $points : null;
    }

    /**
     * Ray-casting + boundary check for point-in-polygon.
     *
     * @param  array{0: float, 1: float}  $point
     * @param  array<int, array{0: float, 1: float}>  $polygon
     */
    private function pointInPolygon(array $point, array $polygon): bool
    {
        $x = $point[0];
        $y = $point[1];
        $inside = false;
        $epsilon = 1e-9;
        $n = count($polygon);

        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i][0];
            $yi = $polygon[$i][1];
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];

            if (abs($x - $xi) <= $epsilon && abs($y - $yi) <= $epsilon) {
                return true;
            }

            if (($yi > $y) !== ($yj > $y)) {
                if (abs($yj - $yi) <= $epsilon) {
                    continue;
                }
                $intersect = $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi;
                if ($intersect) {
                    $inside = ! $inside;
                }
            }
        }

        return $inside;
    }
}
