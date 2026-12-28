<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Category;
use App\Models\Gedung;
use App\Models\Geofence;
use App\Models\Report;
use App\Models\ReportVote;
use App\Models\StudyProgram;
use App\Services\DuplicateReportDetectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicReportController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;

    public const MAX_GPS_ACCURACY_METERS = 200.0;

    public const MAX_PHOTO_BYTES = 5 * 1024 * 1024; // 5 MB

    public const MAX_BASE64_PAYLOAD_CHARS = 7_100_000; // ~5 MB binary in Base64 + Data URL header

    public const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public const ALLOWED_IMAGE_EXTENSIONS = [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'gif',
    ];

    public function index()
    {
        $reports = Report::select(
            'id',
            'lat',
            'lng',
            'status',
            'judul',
            'kategori',
            'detail_kategori',
            'severity_level',
            'verified_severity_level',
            'lokasi_fisik',
            'status_geofence',
            'created_at'
        )->get();

        $mappedReports = $reports->map(function (Report $r) {
            $shape = 'dot-outline';
            if ($r->status === 'Voting') {
                $shape = 'dot-solid';
            } elseif ($r->status === 'Perbaikan' || $r->status === 'Selesai') {
                $shape = 'diamond';
            } elseif ($r->status === 'Ditolak') {
                $shape = 'x';
            }

            return [
                'id' => $r->id,
                'kode' => $r->kode_laporan,
                'lat' => (float) $r->lat,
                'lng' => (float) $r->lng,
                'status' => $r->status,
                'shape' => $shape,
                'judul' => $r->judul,
                'kategori' => $r->kategori,
                'detail_kategori' => $r->detail_kategori,
                'severity_level' => $r->initial_severity,
                'severity_label' => Report::severityLabel($r->initial_severity),
                'verified_severity_level' => $r->verified_severity_level,
                'verified_severity_label' => $r->verified_severity_level ? Report::severityLabel($r->verified_severity_level) : null,
                'effective_severity_level' => $r->effective_severity,
                'effective_severity_label' => Report::severityLabel($r->effective_severity),
                'is_severity_verified' => $r->verified_severity_level !== null,
                'lokasi_fisik' => $r->lokasi_fisik ?: ($r->status_geofence ?: null),
                'waktu' => $r->created_at ? $r->created_at->diffForHumans() : null,
            ];
        });

        $total = $reports->count();
        $validasi = $reports->where('status', 'Voting')->count();
        $proses = $reports->whereIn('status', ['Perbaikan', 'Selesai'])->count();
        $ditolak = $reports->where('status', 'Ditolak')->count();

        $stats = [
            [
                'label' => 'Total Laporan',
                'value' => $total,
                'display' => 0,
                'progress' => $total > 0 ? 100 : 0,
            ],
            [
                'label' => 'Layak Divalidasi',
                'value' => $validasi,
                'display' => 0,
                'progress' => $total > 0 ? round(($validasi / $total) * 100) : 0,
            ],
            [
                'label' => 'Sedang Diproses',
                'value' => $proses,
                'display' => 0,
                'progress' => $total > 0 ? round(($proses / $total) * 100) : 0,
            ],
            [
                'label' => 'Laporan Ditolak',
                'value' => $ditolak,
                'display' => 0,
                'progress' => $total > 0 ? round(($ditolak / $total) * 100) : 0,
            ],
        ];

        return view('welcome', compact('mappedReports', 'stats'));
    }

    public function create(Request $request)
    {
        $untanZones = Geofence::where('scope', Geofence::SCOPE_UNTAN)
            ->where('is_active', true)
            ->get();
        $untanZone = $untanZones->first();
        $untanPolygons = $untanZones
            ->map(fn (Geofence $z) => $this->extractPolygon($z->coordinates))
            ->filter()
            ->values()
            ->all();

        $fakultasZones = Geofence::where('scope', Geofence::SCOPE_FAKULTAS)
            ->where('is_active', true)
            ->get();
        $gedungs = Gedung::where('is_active', true)->get();

        $gateState = [
            'checked' => false,
            'allowed' => false,
            'status' => empty($untanPolygons) ? 'no_polygon' : 'checking',
            'title' => empty($untanPolygons) ? 'Data Zona UNTAN Belum Tersedia' : 'Memeriksa Lokasi GPS Perangkat',
            'message' => empty($untanPolygons)
                ? 'Data polygon batas wilayah kampus Universitas Tanjungpura (UNTAN) belum tersedia atau tidak valid di database. Pembuatan laporan tidak dapat dilakukan saat ini.'
                : 'Sistem sedang memeriksa posisi GPS perangkat Anda untuk memastikan Anda berada di dalam zona kampus Universitas Tanjungpura (UNTAN)...',
            'lat' => null,
            'lng' => null,
            'accuracy' => null,
            'faculty' => '',
            'building' => '',
            'building_id' => null,
        ];

        $httpStatus = 200;

        if ($request->hasAny(['lat', 'lng', 'accuracy', 'gps_error'])) {
            $gateState['checked'] = true;
            $gpsError = (string) $request->query('gps_error', '');

            if ($gpsError === 'permission_denied') {
                $gateState['status'] = 'permission_denied';
                $gateState['title'] = 'Izin Akses Lokasi Ditolak';
                $gateState['message'] = 'Anda menolak permintaan izin lokasi GPS. Fitur Buat Laporan mewajibkan akses lokasi perangkat untuk memastikan Anda berada di dalam zona kampus UNTAN.';
                $httpStatus = 403;
            } elseif ($gpsError === 'position_unavailable') {
                $gateState['status'] = 'gps_unavailable';
                $gateState['title'] = 'GPS Perangkat Tidak Aktif';
                $gateState['message'] = 'Layanan lokasi/GPS pada perangkat Anda tidak aktif atau tidak tersedia. Aktifkan GPS perangkat Anda untuk melanjutkan pelaporan.';
                $httpStatus = 403;
            } elseif ($gpsError !== '') {
                $gateState['status'] = 'gps_timeout';
                $gateState['title'] = 'Lokasi Gagal Diperoleh';
                $gateState['message'] = 'Sistem gagal memperoleh koordinat GPS perangkat Anda. Pastikan sinyal GPS memadai dan coba lagi.';
                $httpStatus = 403;
            } elseif (empty($untanPolygons)) {
                $gateState['status'] = 'no_polygon';
                $gateState['title'] = 'Data Zona UNTAN Belum Tersedia';
                $gateState['message'] = 'Data polygon batas wilayah kampus Universitas Tanjungpura (UNTAN) belum tersedia atau tidak valid di database. Pembuatan laporan tidak dapat dilanjutkan.';
                $httpStatus = 403;
            } elseif (! $request->filled('lat') || ! $request->filled('lng') || ! is_numeric($request->query('lat')) || ! is_numeric($request->query('lng'))) {
                $gateState['status'] = 'invalid_coords';
                $gateState['title'] = 'Koordinat Lokasi Tidak Valid';
                $gateState['message'] = 'Koordinat GPS tidak tersedia atau tidak valid. Proses pelaporan tidak dapat dilanjutkan.';
                $httpStatus = 403;
            } else {
                $lat = (float) $request->query('lat');
                $lng = (float) $request->query('lng');
                $accuracy = $request->filled('accuracy') && is_numeric($request->query('accuracy'))
                    ? (float) $request->query('accuracy')
                    : null;

                if (! is_finite($lat) || ! is_finite($lng) || $lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
                    $gateState['status'] = 'invalid_coords';
                    $gateState['title'] = 'Koordinat Lokasi Tidak Valid';
                    $gateState['message'] = 'Rentang koordinat GPS tidak valid. Proses pelaporan tidak dapat dilanjutkan.';
                    $httpStatus = 403;
                } elseif ($accuracy !== null && (! is_finite($accuracy) || $accuracy <= 0 || $accuracy > self::MAX_GPS_ACCURACY_METERS)) {
                    $gateState['status'] = 'low_accuracy';
                    $gateState['title'] = 'Akurasi GPS Terlalu Rendah';
                    $gateState['message'] = 'Akurasi GPS perangkat Anda saat ini terlalu rendah (±' . round(max(0, $accuracy)) . ' meter). Silakan coba mendapatkan lokasi yang lebih akurat di area terbuka (maksimal ±' . (int) self::MAX_GPS_ACCURACY_METERS . ' meter) sebelum membuat laporan.';
                    $gateState['lat'] = number_format($lat, 6, '.', '');
                    $gateState['lng'] = number_format($lng, 6, '.', '');
                    $gateState['accuracy'] = round($accuracy, 1);
                    $httpStatus = 403;
                } else {
                    $spatial = $this->detectSpatialLocation($lat, $lng);
                    $gateState['lat'] = number_format($lat, 6, '.', '');
                    $gateState['lng'] = number_format($lng, 6, '.', '');
                    $gateState['accuracy'] = $accuracy !== null ? round($accuracy, 1) : null;
                    $gateState['faculty'] = $spatial['faculty'] ?? '';
                    $gateState['building'] = $spatial['building'] ?? '';
                    $gateState['building_id'] = $spatial['building_id'] ?? null;

                    if (! $spatial['in_campus']) {
                        $gateState['status'] = 'outside_zone';
                        $gateState['title'] = 'Lokasi di Luar Zona UNTAN';
                        $gateState['message'] = 'Posisi Anda terdeteksi berada di luar zona kampus Universitas Tanjungpura (UNTAN). Anda tidak dapat mengakses halaman Buat Laporan karena fitur pelaporan hanya tersedia di dalam zona kampus UNTAN.';
                        $httpStatus = 403;
                    } else {
                        $gateState['allowed'] = true;
                        $gateState['status'] = 'inside_zone';
                        $gateState['title'] = 'Lokasi di Dalam Zona UNTAN';
                        $gateState['message'] = 'Posisi GPS Anda terverifikasi berada di dalam zona kampus Universitas Tanjungpura (UNTAN).';
                        $httpStatus = 200;
                    }
                }
            }

            if ($request->expectsJson()) {
                return response()->json($gateState, $httpStatus);
            }
        }

        $initialCategories = $this->buildActiveCategoriesPayload();

        return response()->view(
            'lapor.pages.buatLaporan',
            compact('untanZone', 'untanPolygons', 'fakultasZones', 'gedungs', 'gateState', 'initialCategories'),
            $httpStatus
        );
    }

    public function validasi(Request $request)
    {
        $userVotesByReport = collect();
        if (Auth::check()) {
            $voterIdentifier = $this->resolveVoterIdentifier($request);
            $userVotesByReport = ReportVote::where(function ($q) use ($voterIdentifier) {
                $q->where('user_id', Auth::id())
                    ->orWhere('voter_identifier', $voterIdentifier);
            })
                ->get()
                ->keyBy('report_id');
        }

        $reports = Report::where('status', 'Voting')
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->withCount([
                'votes as setuju_count' => fn ($q) => $q->where('vote', 'setuju'),
                'votes as tidak_count' => fn ($q) => $q->where('vote', 'tidak'),
            ])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function (Report $r) use ($userVotesByReport) {
                $setujuCount = max((int) $r->voting, (int) ($r->setuju_count ?? 0));
                $tidakCount = (int) ($r->tidak_count ?? 0);
                $votingRadius = (int) ($r->voting_radius ?: 20);
                $userVoteRecord = $userVotesByReport->get($r->id);

                return [
                    'id' => $r->id,
                    'kode' => $r->kode_laporan,
                    'title' => $r->judul,
                    'kategori' => $r->kategori ?: 'Umum',
                    'detail_kategori' => $r->detail_kategori ?: null,
                    'severity_level' => $r->initial_severity,
                    'severity_label' => Report::severityLabel($r->initial_severity),
                    'severity_subtitle' => Report::severitySubtitle($r->initial_severity),
                    'verified_severity_level' => $r->verified_severity_level,
                    'verified_severity_label' => $r->verified_severity_level ? Report::severityLabel($r->verified_severity_level) : null,
                    'verified_severity_subtitle' => $r->verified_severity_level ? Report::severitySubtitle($r->verified_severity_level) : null,
                    'effective_severity_level' => $r->effective_severity,
                    'effective_severity_label' => Report::severityLabel($r->effective_severity),
                    'effective_severity_subtitle' => Report::severitySubtitle($r->effective_severity),
                    'is_severity_verified' => $r->verified_severity_level !== null,
                    'lokasi' => $r->lokasi_fisik ?: ($r->status_geofence ?: '-'),
                    'waktu' => $r->created_at ? $r->created_at->diffForHumans() : '-',
                    'status' => $r->status,
                    'img' => ! empty($r->foto_url) ? asset($r->foto_url) : null,
                    'lat' => (float) $r->lat,
                    'lng' => (float) $r->lng,
                    'votingRadius' => $votingRadius,
                    'voting' => $setujuCount,
                    'setujuCount' => $setujuCount,
                    'tidakCount' => $tidakCount,
                    'hasVoted' => $userVoteRecord !== null,
                    'userVote' => $userVoteRecord?->vote,
                ];
            })
            ->values();

        $defaultVotingRadius = $reports->isNotEmpty()
            ? (int) $reports->first()['votingRadius']
            : 20;

        $highlightReportId = $request->filled('highlight') && is_numeric($request->query('highlight'))
            ? (int) $request->query('highlight')
            : null;
        $highlightedReportInfo = null;

        if ($highlightReportId !== null && $highlightReportId > 0) {
            $hlReport = Report::select('id', 'judul', 'status', 'created_at')->find($highlightReportId);
            if ($hlReport && in_array($hlReport->status, Report::ACTIVE_DUPLICATE_STATUSES, true)) {
                $highlightedReportInfo = [
                    'id' => (int) $hlReport->id,
                    'kode' => $hlReport->kode_laporan,
                    'judul' => $hlReport->judul,
                    'status' => $hlReport->status,
                ];
            }
        }

        return view('lapor.pages.validasi', compact('reports', 'defaultVotingRadius', 'highlightReportId', 'highlightedReportInfo'));
    }

    public function riwayat(Request $request, ?Report $report = null): View|JsonResponse
    {
        if ($request->filled('user_id')) {
            if (! Auth::check() || (string) $request->query('user_id') !== (string) Auth::id()) {
                abort(403, 'Anda tidak memiliki akses ke riwayat laporan pengguna lain.');
            }
        }

        if ($report !== null) {
            if (! Auth::check() || $report->user_id === null || (int) $report->user_id !== (int) Auth::id()) {
                abort(403, 'Anda tidak memiliki akses ke laporan milik pengguna lain.');
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'report' => $this->formatHistoryReport($report),
                ]);
            }
        }

        if ($request->filled('report_id') || $request->filled('id')) {
            $requestedId = (int) ($request->query('report_id') ?? $request->query('id'));
            $requestedReport = Report::find($requestedId);

            if (! $requestedReport || ! Auth::check() || $requestedReport->user_id === null || (int) $requestedReport->user_id !== (int) Auth::id()) {
                abort(403, 'Anda tidak memiliki akses ke laporan milik pengguna lain.');
            }
        }

        if (Auth::check()) {
            $reports = Auth::user()
                ->reports()
                ->withCount([
                    'votes as setuju_count' => fn ($q) => $q->where('vote', 'setuju'),
                    'votes as tidak_count' => fn ($q) => $q->where('vote', 'tidak'),
                ])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn (Report $r) => $this->formatHistoryReport($r));
        } else {
            $reporterEmail = $this->resolveReporterEmail($request, false);

            $reports = $reporterEmail
                ? Report::whereNull('user_id')
                    ->where('email_pelapor', $reporterEmail)
                    ->withCount([
                        'votes as setuju_count' => fn ($q) => $q->where('vote', 'setuju'),
                        'votes as tidak_count' => fn ($q) => $q->where('vote', 'tidak'),
                    ])
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->map(fn (Report $r) => $this->formatHistoryReport($r))
                : collect();
        }

        $selectedReportId = $report?->id;

        return view('lapor.pages.riwayatStatusLaporan', compact('reports', 'selectedReportId'));
    }

    /**
     * Display the account settings page specifically for reporter (User) role.
     */
    public function settings(): View
    {
        $user = Auth::user();
        $reportCount = $user->reports()->count();

        return view('lapor.pages.settings', compact('user', 'reportCount'));
    }

    /**
     * Update profile information for the currently authenticated User using shared Settings logic.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $this->updateAuthenticatedProfile($request->only(['name', 'email']));

        return back()->with('success_profile', 'Informasi profil akun berhasil diperbarui.');
    }

    /**
     * Update password for the currently authenticated User using shared Settings logic.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $this->updateAuthenticatedPassword($request->only([
            'current_password',
            'password',
            'password_confirmation',
        ]));

        return back()->with('success_password', 'Password akun berhasil diperbarui.');
    }

    /**
     * Format a Report model for the reporter history view and detail modal.
     *
     * @return array<string, mixed>
     */
    private function formatHistoryReport(Report $r): array
    {
        if ($r->setuju_count === null || $r->tidak_count === null) {
            $r->loadCount([
                'votes as setuju_count' => fn ($q) => $q->where('vote', 'setuju'),
                'votes as tidak_count' => fn ($q) => $q->where('vote', 'tidak'),
            ]);
        }

        $setujuCount = max((int) $r->voting, (int) ($r->setuju_count ?? 0));
        $tidakCount = (int) ($r->tidak_count ?? 0);

        return [
            'id' => $r->id,
            'kode' => $r->kode_laporan,
            'judul' => $r->judul,
            'kategori' => $r->kategori,
            'detail_kategori' => $r->detail_kategori ?: '-',
            'severity_level' => $r->initial_severity,
            'severity_label' => Report::severityLabel($r->initial_severity),
            'severity_subtitle' => Report::severitySubtitle($r->initial_severity),
            'verified_severity_level' => $r->verified_severity_level,
            'verified_severity_label' => $r->verified_severity_level ? Report::severityLabel($r->verified_severity_level) : null,
            'verified_severity_subtitle' => $r->verified_severity_level ? Report::severitySubtitle($r->verified_severity_level) : null,
            'effective_severity_level' => $r->effective_severity,
            'effective_severity_label' => Report::severityLabel($r->effective_severity),
            'effective_severity_subtitle' => Report::severitySubtitle($r->effective_severity),
            'is_severity_verified' => $r->verified_severity_level !== null,
            'severity_verified_by' => $r->severityVerifier?->name,
            'severity_verified_at' => $r->severity_verified_at ? $r->severity_verified_at->format('d/m/Y - H:i') . ' WIB' : null,
            'lokasi' => $r->lokasi_fisik ?: ($r->status_geofence ?: '-'),
            'wilayah' => $r->status_geofence ?: '-',
            'geotag' => ($r->lat !== null && $r->lng !== null) ? ('Lat: ' . $r->lat . ', Lng: ' . $r->lng) : '-',
            'lat' => $r->lat !== null ? (float) $r->lat : null,
            'lng' => $r->lng !== null ? (float) $r->lng : null,
            'catatan' => $r->catatan_pelapor ? '"' . $r->catatan_pelapor . '"' : '-',
            'catatan_moderasi' => $r->catatan_moderasi,
            'catatan_teknisi' => $r->catatan_teknisi,
            'status' => $r->status,
            'tanggal' => $r->created_at ? $r->created_at->format('d/m/Y - H:i') . ' WIB' : '-',
            'diperbarui' => $r->updated_at ? $r->updated_at->format('d/m/Y - H:i') . ' WIB' : '-',
            'dukungan' => $setujuCount > 0 ? $setujuCount . ' Vote' : '-',
            'setuju_count' => $setujuCount,
            'tidak_count' => $tidakCount,
            'has_foto' => ! empty($r->foto_url),
            'img' => ! empty($r->foto_url) ? asset($r->foto_url) : null,
            'spk' => $r->nomor_spk,
        ];
    }
    public function getCategories(): JsonResponse
    {
        return response()->json($this->buildActiveCategoriesPayload());
    }

    /**
     * Build dynamic list of active main categories and their active object chips from database.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildActiveCategoriesPayload(): array
    {
        $categories = Category::where('is_active', true)
            ->orderBy('id')
            ->get();

        return $categories->map(function (Category $cat): array {
            $activeObjects = collect($cat->activeObjects())
                ->values()
                ->map(function (array $obj, int $index): array {
                    return [
                        'id' => $index,
                        'name' => $obj['nama'],
                    ];
                })
                ->all();

            return [
                'id' => $cat->id,
                'icon' => $cat->icon ?? '',
                'name' => $cat->nama,
                'area_type' => $cat->area_type,
                'is_outdoor' => $cat->isOutdoor(),
                'group' => $cat->area_type,
                'hint' => $cat->hint ?? '',
                'objects' => $activeObjects,
                'subcategories' => $activeObjects,
            ];
        })->values()->all();
    }

    /**
     * Strictly validate that the submitted main category is active in database
     * and that the chosen single object belongs to that category and is active.
     *
     * @return array{category: Category, object_name: string}
     *
     * @throws ValidationException
     */
    private function resolveAndValidateCategoryObject(?int $categoryId, ?string $categoryName, ?string $objectName): array
    {
        $selectedCategory = null;

        if ($categoryId !== null && $categoryId > 0) {
            $selectedCategory = Category::where('is_active', true)->find($categoryId);
        } elseif ($categoryName !== null && trim($categoryName) !== '') {
            $needleCat = mb_strtolower(trim($categoryName));
            $selectedCategory = Category::where('is_active', true)
                ->get()
                ->first(fn (Category $c): bool => mb_strtolower(trim($c->nama)) === $needleCat);
        }

        if (! $selectedCategory) {
            throw ValidationException::withMessages([
                'category_id' => ['Kategori kerusakan wajib dipilih dari daftar kategori yang aktif.'],
            ]);
        }

        $trimmedObject = trim((string) ($objectName ?? ''));
        if ($trimmedObject === '') {
            throw ValidationException::withMessages([
                'subcategory_name' => ['Pilih satu objek fasilitas yang rusak pada kategori tersebut.'],
            ]);
        }

        $canonicalObject = $selectedCategory->resolveActiveObjectName($trimmedObject);
        if ($canonicalObject === null) {
            throw ValidationException::withMessages([
                'subcategory_name' => ["Objek \"{$trimmedObject}\" tidak valid atau bukan bagian dari kategori \"{$selectedCategory->nama}\"."],
            ]);
        }

        return [
            'category' => $selectedCategory,
            'object_name' => $canonicalObject,
        ];
    }

    public function resolveLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric'],
        ]);

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];
        $accuracy = $request->filled('accuracy') ? (float) $validated['accuracy'] : null;

        $spatial = $this->detectSpatialLocation($lat, $lng);
        $accuracyValid = $accuracy === null || (is_finite($accuracy) && $accuracy > 0 && $accuracy <= self::MAX_GPS_ACCURACY_METERS);

        if (! $spatial['has_untan_polygon']) {
            $status = 'no_polygon';
            $message = 'Data polygon batas wilayah kampus UNTAN belum tersedia atau tidak valid di database.';
            $canReport = false;
        } elseif (! $accuracyValid) {
            $status = 'low_accuracy';
            $message = 'Akurasi GPS perangkat Anda terlalu rendah (±' . round(max(0, (float) $accuracy)) . ' meter). Silakan coba mendapatkan lokasi yang lebih akurat di area terbuka.';
            $canReport = false;
        } elseif (! $spatial['in_campus']) {
            $status = 'outside_zone';
            $message = 'Posisi Anda terdeteksi berada di luar area kampus Universitas Tanjungpura. Pengiriman laporan tidak dapat dilanjutkan karena fitur pelaporan hanya tersedia di dalam zona kampus UNTAN.';
            $canReport = false;
        } else {
            $status = 'inside_zone';
            $message = 'Posisi Anda berada di dalam zona kampus Universitas Tanjungpura (UNTAN).';
            $canReport = true;
        }

        return response()->json([
            'faculty' => $spatial['faculty'],
            'building' => $spatial['building'],
            'building_id' => $spatial['building_id'],
            'in_campus' => $spatial['in_campus'],
            'geofence_name' => $spatial['geofence_name'],
            'has_untan_polygon' => $spatial['has_untan_polygon'],
            'accuracy_valid' => $accuracyValid,
            'max_accuracy' => self::MAX_GPS_ACCURACY_METERS,
            'can_report' => $canReport,
            'status' => $status,
            'message' => $message,
            'untan_polygons' => $spatial['untan_polygons'],
        ]);
    }

    /**
     * Check potential duplicate active reports without modifying report data (Soft-Block recommendation).
     */
    public function checkDuplicate(Request $request, DuplicateReportDetectionService $duplicateService): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'category_id' => ['nullable', 'integer'],
            'category_group' => ['nullable', 'string', 'max:100'],
            'gedung_id' => ['nullable', 'integer', 'exists:gedungs,id'],
            'building' => ['nullable', 'string', 'max:255'],
            'category_name' => ['nullable', 'string', 'max:150'],
            'subcategory_name' => ['required', 'string', 'max:150'],
            'lantai' => ['nullable', 'string', 'max:50'],
            'ruangan' => ['nullable', 'string', 'max:100'],
            'judul' => ['nullable', 'string', 'max:100'],
        ], [
            'subcategory_name.required' => 'Pilih satu objek fasilitas yang rusak terlebih dahulu.',
        ]);

        $resolvedTaxonomy = $this->resolveAndValidateCategoryObject(
            isset($validated['category_id']) ? (int) $validated['category_id'] : null,
            $validated['category_name'] ?? null,
            $validated['subcategory_name'] ?? null
        );
        $selectedCategory = $resolvedTaxonomy['category'];
        $categoryName = $selectedCategory->nama;
        $subcategoryName = $resolvedTaxonomy['object_name'];
        $areaGroup = $selectedCategory->area_type;
        $isOutdoor = $selectedCategory->isOutdoor();

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];

        // Always re-resolve spatial building polygon on backend (do not blindly trust client payload)
        $spatial = $this->detectSpatialLocation($lat, $lng);

        $gedungId = $spatial['building_id']
            ?? (isset($validated['gedung_id']) ? (int) $validated['gedung_id'] : null);
        $buildingName = $spatial['building']
            ?: trim((string) ($validated['building'] ?? ''));

        $voterIdentifier = $this->resolveVoterIdentifier($request);

        $candidates = $duplicateService->findDuplicates([
            'lat' => $lat,
            'lng' => $lng,
            'area_group' => $areaGroup,
            'gedung_id' => $gedungId,
            'building' => $buildingName,
            'category_name' => $categoryName,
            'subcategory_name' => $subcategoryName,
            'lantai' => $isOutdoor ? null : ($validated['lantai'] ?? null),
            'ruangan' => $isOutdoor ? null : ($validated['ruangan'] ?? null),
            'judul' => $validated['judul'] ?? null,
        ], Auth::id(), $voterIdentifier);

        return response()->json([
            'has_duplicates' => count($candidates) > 0,
            'threshold' => DuplicateReportDetectionService::DUPLICATE_SCORE_THRESHOLD,
            'count' => count($candidates),
            'candidates' => $candidates,
        ]);
    }

    /**
     * Support an existing duplicate candidate report (status Voting or Menunggu) and attach reporter 2's camera photo.
     */
    public function supportDuplicate(Request $request, Report $report): JsonResponse|RedirectResponse
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Silakan login terlebih dahulu untuk memberikan dukungan.',
                    'redirect' => route('login', ['redirect' => route('lapor', [], false)]),
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        $validated = $request->validate([
            'vote' => ['nullable', 'string', 'in:setuju'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'photo_data' => ['nullable', 'string'],
            'photo' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp,gif',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif',
                'max:5120',
            ],
        ], [
            'vote.in' => 'Pilihan voting pada konfirmasi kemiripan hanya mendukung suara setuju.',
            'photo.image' => 'File pendukung harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto pendukung harus berupa JPG, JPEG, PNG, atau WEBP.',
            'photo.mimetypes' => 'Tipe MIME foto pendukung tidak didukung. Gunakan JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto pendukung maksimal 5 MB.',
        ]);

        if (! in_array($report->status, ['Voting', 'Menunggu'], true)) {
            $statusMessage = $report->status === 'Perbaikan'
                ? 'Fasilitas pada laporan ini sedang dalam proses penanganan atau perbaikan BMN.'
                : 'Laporan ini sudah tidak aktif menerima voting atau dukungan.';

            return response()->json([
                'message' => $statusMessage,
            ], 422);
        }

        if ($report->lat === null || $report->lng === null) {
            return response()->json([
                'message' => 'Koordinat laporan kandidat tidak valid untuk diverifikasi radiusnya.',
            ], 422);
        }

        $voterLat = (float) $validated['lat'];
        $voterLng = (float) $validated['lng'];
        $distance = $this->calculateHaversineDistance(
            (float) $report->lat,
            (float) $report->lng,
            $voterLat,
            $voterLng
        );

        $maxRadius = (float) ($report->voting_radius ?: 20);
        if ($distance > $maxRadius) {
            return response()->json([
                'message' => 'Anda harus berada dalam radius maksimal ' . (int) $maxRadius . ' meter dari lokasi kerusakan untuk mengirim voting pada laporan ini (jarak saat ini: ' . round($distance, 1) . ' meter).',
                'distance' => round($distance, 1),
                'voting_radius' => (int) $maxRadius,
            ], 422);
        }

        $voterIdentifier = $this->resolveVoterIdentifier($request);
        $currentUserId = (int) Auth::id();

        $alreadySupported = ReportVote::where('report_id', $report->id)
            ->where(function ($q) use ($voterIdentifier, $currentUserId) {
                $q->where('voter_identifier', $voterIdentifier)
                    ->orWhere('user_id', $currentUserId);
            })
            ->exists();

        if ($alreadySupported) {
            return response()->json([
                'message' => 'Anda sudah pernah memberikan voting atau dukungan pada laporan ini.',
            ], 422);
        }

        $storedRelativePath = null;
        $photoUrl = null;

        if ($request->hasFile('photo')) {
            $photoResult = $this->storeUploadedPhoto($request->file('photo'), 'votes');
            if (! $photoResult['ok']) {
                return response()->json([
                    'message' => $photoResult['error'],
                    'errors' => ['photo' => [$photoResult['error']]],
                ], 422);
            }
            $storedRelativePath = $photoResult['path'] ?? null;
            $photoUrl = $photoResult['url'] ?? null;
        } elseif ($request->filled('photo_data')) {
            $photoResult = $this->storeBase64Photo((string) $validated['photo_data'], 'votes');
            if (! $photoResult['ok']) {
                return response()->json([
                    'message' => $photoResult['error'],
                    'errors' => ['photo' => [$photoResult['error']]],
                ], 422);
            }
            $storedRelativePath = $photoResult['path'] ?? null;
            $photoUrl = $photoResult['url'] ?? null;
        }

        $commentText = trim((string) ($validated['comment'] ?? ''));
        $voteChoice = $validated['vote'] ?? 'setuju';

        try {
            DB::transaction(function () use ($report, $currentUserId, $voterIdentifier, $voteChoice, $commentText, $photoUrl, $voterLat, $voterLng) {
                $lockedReport = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

                if (! in_array($lockedReport->status, ['Voting', 'Menunggu'], true)) {
                    throw new \RuntimeException('Status laporan telah berubah dan tidak lagi menerima voting.');
                }

                $existsInTx = ReportVote::where('report_id', $lockedReport->id)
                    ->where(function ($q) use ($voterIdentifier, $currentUserId) {
                        $q->where('voter_identifier', $voterIdentifier)
                            ->orWhere('user_id', $currentUserId);
                    })
                    ->exists();

                if ($existsInTx) {
                    throw new \RuntimeException('Anda sudah pernah memberikan voting atau dukungan pada laporan ini.');
                }

                ReportVote::create([
                    'report_id' => $lockedReport->id,
                    'user_id' => $currentUserId,
                    'voter_identifier' => $voterIdentifier,
                    'vote' => $voteChoice,
                    'source' => ReportVote::SOURCE_DUPLICATE_SUPPORT,
                    'comment' => $commentText !== '' ? $commentText : null,
                    'photo_path' => $photoUrl,
                    'lat' => $voterLat,
                    'lng' => $voterLng,
                ]);

                // Increment support count WITHOUT changing report status (Menunggu stays Menunggu, Voting stays Voting)
                $lockedReport->increment('voting');
            });
        } catch (\RuntimeException $e) {
            if ($storedRelativePath) {
                Storage::disk('public')->delete($storedRelativePath);
            }

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            if ($storedRelativePath) {
                Storage::disk('public')->delete($storedRelativePath);
            }

            throw $e;
        }

        $freshReport = $report->fresh();
        $setujuCount = max(
            (int) ($freshReport?->voting ?? 0),
            ReportVote::where('report_id', $report->id)->where('vote', 'setuju')->count()
        );
        $tidakCount = ReportVote::where('report_id', $report->id)->where('vote', 'tidak')->count();

        $successNotification = $photoUrl !== null
            ? 'Voting setuju dan foto bukti pendukung Anda berhasil dikirim ke laporan tersebut!'
            : 'Voting setuju Anda berhasil dikirim ke laporan tersebut!';
        $redirectUrl = route('validasi', ['highlight' => $report->id]);

        if ($request->hasSession()) {
            $request->session()->flash('duplicate_support_success', $successNotification);
            $request->session()->flash('duplicate_support_report', [
                'id' => (int) $report->id,
                'kode' => $report->kode_laporan,
                'judul' => $report->judul,
                'status' => $report->status,
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successNotification,
                'redirect_url' => $redirectUrl,
                'report_id' => (int) $report->id,
                'status' => $report->status,
                'voting' => $setujuCount,
                'setuju_count' => $setujuCount,
                'tidak_count' => $tidakCount,
                'has_voted' => true,
                'user_vote' => $voteChoice,
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    public function store(Request $request, DuplicateReportDetectionService $duplicateService)
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        $request->validate([
            'judul' => ['required', 'string', 'max:60'],
            'photo_data' => ['required_without:photo', 'nullable', 'string'],
            'photo' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp,gif',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif',
                'max:5120',
            ],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'initial_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'initial_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric'],
            'category_id' => ['nullable', 'integer'],
            'category_name' => ['nullable', 'string', 'max:150'],
            'subcategory_name' => ['required', 'string', 'max:150'],
            'category_group' => ['nullable', 'string', 'max:100'],
            'lantai' => ['nullable', 'string', 'max:50'],
            'ruangan' => ['nullable', 'string', 'max:100'],
            'severity_level' => ['sometimes', 'required', 'string', 'in:ringan,sedang,darurat'],
            'confirm_not_duplicate' => ['nullable', 'boolean'],
        ], [
            'photo_data.required_without' => 'Foto bukti kerusakan wajib disertakan.',
            'photo.image' => 'File bukti harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto bukti harus berupa JPG, JPEG, PNG, atau WEBP.',
            'photo.mimetypes' => 'Tipe MIME foto bukti tidak didukung. Gunakan JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto bukti maksimal 5 MB.',
            'lat.required' => 'Koordinat lokasi (latitude) wajib disertakan.',
            'lat.numeric' => 'Koordinat lokasi (latitude) tidak valid.',
            'lat.between' => 'Koordinat lokasi (latitude) berada di luar rentang yang valid.',
            'lng.required' => 'Koordinat lokasi (longitude) wajib disertakan.',
            'lng.numeric' => 'Koordinat lokasi (longitude) tidak valid.',
            'lng.between' => 'Koordinat lokasi (longitude) berada di luar rentang yang valid.',
            'subcategory_name.required' => 'Pilih satu objek fasilitas yang rusak.',
            'lantai.max' => 'Pilihan lantai tidak valid (maksimal 50 karakter).',
            'ruangan.max' => 'Nama atau kode ruangan maksimal 100 karakter.',
            'severity_level.required' => 'Tingkat dampak kerusakan wajib dipilih.',
            'severity_level.in' => 'Pilihan tingkat dampak kerusakan tidak valid. Pilih Ringan, Sedang, atau Darurat.',
            'confirm_not_duplicate.boolean' => 'Status konfirmasi laporan duplikat tidak valid.',
        ]);

        $resolvedTaxonomy = $this->resolveAndValidateCategoryObject(
            $request->filled('category_id') ? (int) $request->input('category_id') : null,
            $request->input('category_name'),
            $request->input('subcategory_name')
        );
        $selectedCategory = $resolvedTaxonomy['category'];

        $lat = (float) $request->input('lat');
        $lng = (float) $request->input('lng');

        if (! is_finite($lat) || ! is_finite($lng)) {
            return back()
                ->withInput()
                ->with('error', 'Koordinat lokasi tidak valid atau tidak dapat diverifikasi. Pengiriman laporan ditolak.');
        }

        if ($request->filled('accuracy')) {
            $accuracy = (float) $request->input('accuracy');
            if (! is_finite($accuracy) || $accuracy <= 0 || $accuracy > self::MAX_GPS_ACCURACY_METERS) {
                return back()
                    ->withInput()
                    ->with('error', 'Akurasi GPS terlalu rendah (±' . round(max(0, $accuracy)) . ' meter). Silakan coba mendapatkan lokasi yang lebih akurat sebelum mengirim laporan.');
            }
        }

        if ($request->filled('initial_lat') && $request->filled('initial_lng')) {
            $initialSpatial = $this->detectSpatialLocation(
                (float) $request->input('initial_lat'),
                (float) $request->input('initial_lng')
            );

            if (! $initialSpatial['has_untan_polygon']) {
                return back()
                    ->withInput()
                    ->with('error', 'Data polygon batas wilayah kampus UNTAN belum tersedia atau tidak valid di database. Pengiriman laporan tidak dapat dilanjutkan.');
            }

            if (! $initialSpatial['in_campus']) {
                return back()
                    ->withInput()
                    ->with('error', 'Lokasi di Luar Zona UNTAN. Posisi awal Anda terdeteksi berada di luar area kampus Universitas Tanjungpura. Pengiriman laporan tidak dapat dilanjutkan karena fitur pelaporan hanya tersedia di dalam zona kampus UNTAN.');
            }
        }

        $spatial = $this->detectSpatialLocation($lat, $lng);

        if (! $spatial['has_untan_polygon']) {
            return back()
                ->withInput()
                ->with('error', 'Data polygon batas wilayah kampus UNTAN belum tersedia atau tidak valid di database. Pengiriman laporan tidak dapat dilanjutkan.');
        }

        if (! $spatial['in_campus']) {
            return back()
                ->withInput()
                ->with('error', 'Lokasi di Luar Zona UNTAN. Posisi Anda terdeteksi berada di luar area kampus Universitas Tanjungpura. Pengiriman laporan tidak dapat dilanjutkan karena fitur pelaporan hanya tersedia di dalam zona kampus UNTAN.');
        }

        // Canonical category, single object chip, & indoor/outdoor scope derived strictly from database Category
        $categoryName = $selectedCategory->nama;
        $subcategoryName = $resolvedTaxonomy['object_name'];
        $areaGroup = $selectedCategory->area_type;
        $isOutdoor = $selectedCategory->isOutdoor();

        // Handle spatial geofence, building relation, & indoor floor/room separation
        $statusGeofence = $spatial['scope_geofence']
            ?: ($request->filled('faculty') ? trim((string) $request->input('faculty')) : null)
            ?: ($spatial['geofence_name'] ?: 'Kawasan Kampus UNTAN');

        $facultyLabel = $spatial['faculty'] ?: trim((string) $request->input('faculty'));
        $buildingLabel = $spatial['building'] ?: trim((string) $request->input('building'));
        $gedungId = $spatial['building_id'] ?? $duplicateService->resolveGedungIdByName($buildingLabel);

        $lantaiValue = $duplicateService->sanitizeFloorInput($request->input('lantai'), $isOutdoor);
        $ruanganOriginal = $isOutdoor ? null : (trim((string) $request->input('ruangan', '')) ?: null);
        $ruanganNorm = $isOutdoor ? null : $duplicateService->normalizeRoom($ruanganOriginal);

        // Soft-Block duplicate detection safeguard on backend when not yet confirmed by user
        $confirmedNotDuplicate = $request->boolean('confirm_not_duplicate');
        if (! $confirmedNotDuplicate) {
            $duplicateCandidates = $duplicateService->findDuplicates([
                'lat' => $lat,
                'lng' => $lng,
                'area_group' => $areaGroup,
                'gedung_id' => $gedungId,
                'building' => $buildingLabel,
                'category_name' => $categoryName,
                'subcategory_name' => $subcategoryName,
                'lantai' => $lantaiValue,
                'ruangan' => $ruanganOriginal,
                'judul' => (string) $request->input('judul', ''),
            ], Auth::id(), $this->resolveVoterIdentifier($request));

            if (! empty($duplicateCandidates)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Ditemukan laporan kerusakan serupa yang telah dilaporkan sebelumnya. Silakan konfirmasi terlebih dahulu.',
                        'requires_duplicate_confirmation' => true,
                        'candidates' => $duplicateCandidates,
                    ], 409);
                }

                return back()
                    ->withInput()
                    ->with('duplicate_candidates', $duplicateCandidates);
            }
        }

        // Process & validate image (Multipart file or Base64 payload)
        if ($request->hasFile('photo')) {
            $photoResult = $this->storeUploadedPhoto($request->file('photo'), 'reports');
        } else {
            $photoResult = $this->storeBase64Photo((string) $request->input('photo_data', ''), 'reports');
        }

        if (! $photoResult['ok']) {
            return back()->withInput()->with('error', $photoResult['error']);
        }

        $fotoUrl = $photoResult['url'];

        $lokasiFisik = trim($facultyLabel . ' ' . $buildingLabel);
        if (empty($lokasiFisik)) {
            $lokasiFisik = $statusGeofence ?: 'Area Kampus UNTAN';
        }

        $indoorParts = array_values(array_filter([$lantaiValue, $ruanganOriginal], fn ($v) => $v !== null && $v !== ''));
        if (! empty($indoorParts)) {
            $lokasiFisik .= ' — ' . implode(', ', $indoorParts);
        }

        $reporterEmail = $this->resolveReporterEmail($request, true);
        $severityInput = strtolower(trim((string) $request->input('severity_level', Report::SEVERITY_RINGAN)));
        $severityLevel = in_array($severityInput, Report::SEVERITY_LEVELS, true)
            ? $severityInput
            : Report::SEVERITY_RINGAN;

        Report::create([
            'user_id' => Auth::id(),
            'category_id' => $selectedCategory->id,
            'judul' => $request->input('judul'),
            'area_group' => $areaGroup,
            'kategori' => $categoryName !== '' ? $categoryName : 'Umum',
            'detail_kategori' => $subcategoryName,
            'severity_level' => $severityLevel,
            'lokasi_fisik' => $lokasiFisik,
            'lantai' => $lantaiValue,
            'ruangan' => $ruanganOriginal,
            'ruangan_norm' => $ruanganNorm,
            'lat' => $lat,
            'lng' => $lng,
            'email_pelapor' => $reporterEmail,
            'nama_pelapor' => auth()->check() ? auth()->user()->name : 'Anonim',
            'nim_pelapor' => '-',
            'role_pelapor' => 'Mahasiswa',
            'voting' => 0,
            'status' => 'Menunggu',
            'status_geofence' => $statusGeofence,
            'gedung_id' => $gedungId,
            'catatan_pelapor' => $request->input('catatan'),
            'foto_url' => $fotoUrl,
        ]);

        return back()->with('success', 'Laporan berhasil dikirim dan menunggu moderasi admin.');
    }

    /**
     * Resolve point (lat, lng) against UNTAN campus boundary, Fakultas/Prodi geofences, and Gedung polygons.
     *
     * @return array{faculty: ?string, building: ?string, in_campus: bool, geofence_name: ?string, scope_geofence: ?string, has_untan_polygon: bool, untan_polygons: array<int, array<int, array{0: float, 1: float}>>}
     */
    private function detectSpatialLocation(float $lat, float $lng): array
    {
        $point = [$lat, $lng];

        // 1. Check Campus Boundary (scope = UNTAN) from database
        $untanZones = Geofence::where('scope', Geofence::SCOPE_UNTAN)
            ->where('is_active', true)
            ->get();

        $inCampus = false;
        $matchedUntanName = null;
        $hasValidUntanPolygon = false;
        $untanPolygons = [];

        foreach ($untanZones as $zone) {
            $polygon = $this->extractPolygon($zone->coordinates);
            if ($polygon) {
                $hasValidUntanPolygon = true;
                $untanPolygons[] = $polygon;
                if ($matchedUntanName === null && $this->pointInPolygon($point, $polygon)) {
                    $matchedUntanName = $zone->nama;
                }
            }
        }

        if ($hasValidUntanPolygon) {
            $inCampus = $matchedUntanName !== null;
        }

        // 2. Check Fakultas Geofences (scope = Fakultas)
        $matchedFacultyName = null;
        $fakultasZones = Geofence::where('scope', Geofence::SCOPE_FAKULTAS)
            ->where('is_active', true)
            ->get();

        foreach ($fakultasZones as $zone) {
            $polygon = $this->extractPolygon($zone->coordinates);
            if ($polygon && $this->pointInPolygon($point, $polygon)) {
                $matchedFacultyName = $zone->nama;
                break;
            }
        }

        // 3. Check Prodi Geofences (scope = Prodi) - more granular scope for Admin Prodi & Admin Fakultas
        $matchedProdiName = null;
        $prodiZones = Geofence::where('scope', Geofence::SCOPE_PRODI)
            ->where('is_active', true)
            ->get();

        foreach ($prodiZones as $zone) {
            $polygon = $this->extractPolygon($zone->coordinates);
            if ($polygon && $this->pointInPolygon($point, $polygon)) {
                $matchedProdiName = $zone->nama;
                break;
            }
        }

        // 4. Check Gedung Polygons
        $matchedBuilding = null;
        $gedungs = Gedung::where('is_active', true)->get();

        foreach ($gedungs as $gedung) {
            $polygon = $this->extractPolygon($gedung->coordinates);
            if ($polygon && $this->pointInPolygon($point, $polygon)) {
                $matchedBuilding = $gedung;
                break;
            }
        }

        $buildingName = $matchedBuilding?->nama;
        $scopeGeofence = $matchedProdiName ?? $matchedFacultyName;

        // Enrich scope/faculty from building's linked geofence if polygon matched a building
        if ($matchedBuilding) {
            $linkedGeofence = $matchedBuilding->geofence_id
                ? Geofence::find($matchedBuilding->geofence_id)
                : null;

            if ($linkedGeofence && $linkedGeofence->scope !== Geofence::SCOPE_UNTAN) {
                if ($linkedGeofence->scope === Geofence::SCOPE_PRODI && ! $matchedProdiName) {
                    $matchedProdiName = $linkedGeofence->nama;
                    $scopeGeofence = $linkedGeofence->nama;
                } elseif ($linkedGeofence->scope === Geofence::SCOPE_FAKULTAS && ! $matchedFacultyName) {
                    $matchedFacultyName = $linkedGeofence->nama;
                    $scopeGeofence = $scopeGeofence ?? $linkedGeofence->nama;
                }
            } elseif (! $scopeGeofence && ! empty($matchedBuilding->scope)) {
                $scopeGeofence = $matchedBuilding->scope;
            }
        }

        // Resolve parent faculty name when only a study program scope was matched
        if (! $matchedFacultyName && $scopeGeofence) {
            $studyProgram = StudyProgram::with('faculty')->where('name', $scopeGeofence)->first();
            if ($studyProgram?->faculty) {
                $matchedFacultyName = $studyProgram->faculty->name;
            } else {
                $matchedFacultyName = $scopeGeofence;
            }
        }

        $geofenceName = $inCampus ? ($scopeGeofence ?? $matchedUntanName) : null;

        return [
            'faculty' => $matchedFacultyName,
            'building' => $buildingName,
            'building_id' => $matchedBuilding?->id,
            'in_campus' => $inCampus,
            'geofence_name' => $geofenceName,
            'scope_geofence' => $scopeGeofence,
            'has_untan_polygon' => $hasValidUntanPolygon,
            'untan_polygons' => $untanPolygons,
        ];
    }

    private function extractPolygon($coordinates): ?array
    {
        $raw = is_array($coordinates) ? $coordinates : json_decode((string) $coordinates, true);
        if (! is_array($raw) || count($raw) < 3) {
            return null;
        }

        $validPoints = [];
        foreach ($raw as $pt) {
            if (! is_array($pt) || count($pt) < 2 || ! is_numeric($pt[0]) || ! is_numeric($pt[1])) {
                return null;
            }

            $lat = (float) $pt[0];
            $lng = (float) $pt[1];

            if (! is_finite($lat) || ! is_finite($lng) || $lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
                return null;
            }

            $validPoints[] = [$lat, $lng];
        }

        $n = count($validPoints);
        if ($n < 3) {
            return null;
        }

        // Ensure polygon is not degenerate (collinear points / zero area)
        $twiceArea = 0.0;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $twiceArea += ($validPoints[$j][0] * $validPoints[$i][1]) - ($validPoints[$i][0] * $validPoints[$j][1]);
        }

        if (abs($twiceArea) <= 1e-12) {
            return null;
        }

        return $validPoints;
    }

    private function pointInPolygon($point, $polygon): bool
    {
        $x = (float) $point[0];
        $y = (float) $point[1];
        $inside = false;
        $epsilon = 1e-9;

        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = (float) $polygon[$i][0];
            $yi = (float) $polygon[$i][1];
            $xj = (float) $polygon[$j][0];
            $yj = (float) $polygon[$j][1];

            // 1. Point coincides with a polygon vertex
            if (abs($x - $xi) <= $epsilon && abs($y - $yi) <= $epsilon) {
                return true;
            }

            // 2. Point lies directly on a polygon boundary segment
            $minX = min($xi, $xj) - $epsilon;
            $maxX = max($xi, $xj) + $epsilon;
            $minY = min($yi, $yj) - $epsilon;
            $maxY = max($yi, $yj) + $epsilon;

            if ($x >= $minX && $x <= $maxX && $y >= $minY && $y <= $maxY) {
                $dx = $xj - $xi;
                $dy = $yj - $yi;
                $segmentLengthSq = ($dx * $dx) + ($dy * $dy);
                if ($segmentLengthSq <= ($epsilon * $epsilon)) {
                    return true;
                }

                $cross = abs(($x - $xi) * $dy - ($y - $yi) * $dx);
                $perpDist = $cross / sqrt($segmentLengthSq);
                if ($perpDist <= $epsilon) {
                    return true;
                }
            }

            // 3. Ray-Casting intersection for interior points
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

    public function vote(Request $request, Report $report): JsonResponse|RedirectResponse
    {
        if (! Auth::check()) {
            if ($request->hasSession()) {
                $request->session()->put('url.intended', route('validasi'));
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Silakan login terlebih dahulu untuk memberikan suara.',
                    'redirect' => route('login', ['redirect' => route('validasi', [], false)]),
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        $validated = $request->validate([
            'vote' => 'required|in:setuju,tidak',
            'comment' => 'nullable|string|max:1000',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'photo' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp,gif',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif',
                'max:5120',
            ],
            'photo_data' => 'nullable|string',
        ], [
            'photo.image' => 'File pendukung harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto pendukung harus berupa JPG, JPEG, PNG, atau WEBP.',
            'photo.mimetypes' => 'Tipe MIME foto pendukung tidak didukung. Gunakan JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto pendukung maksimal 5 MB.',
        ]);

        if ($report->status !== 'Voting') {
            return response()->json([
                'message' => 'Laporan ini tidak sedang dalam tahap validasi publik (voting).',
            ], 422);
        }

        $voterLat = (float) $validated['lat'];
        $voterLng = (float) $validated['lng'];
        $distance = $this->calculateHaversineDistance(
            (float) $report->lat,
            (float) $report->lng,
            $voterLat,
            $voterLng
        );

        $maxRadius = (float) ($report->voting_radius ?: 20);

        if ($distance > $maxRadius) {
            return response()->json([
                'message' => 'Anda harus berada dalam radius maksimal ' . (int) $maxRadius . ' meter dari lokasi kerusakan untuk memberikan suara.',
                'distance' => round($distance, 1),
                'voting_radius' => (int) $maxRadius,
            ], 422);
        }

        $voterIdentifier = $this->resolveVoterIdentifier($request);

        $alreadyVoted = ReportVote::where('report_id', $report->id)
            ->where(function ($q) use ($voterIdentifier) {
                $q->where('voter_identifier', $voterIdentifier);
                if (Auth::check()) {
                    $q->orWhere('user_id', Auth::id());
                }
            })
            ->exists();

        if ($alreadyVoted) {
            return response()->json([
                'message' => 'Anda sudah memberikan suara pada laporan ini.',
            ], 422);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoResult = $this->storeUploadedPhoto($request->file('photo'), 'votes');
            if (! $photoResult['ok']) {
                return response()->json([
                    'message' => $photoResult['error'],
                    'errors' => ['photo' => [$photoResult['error']]],
                ], 422);
            }
            $photoPath = $photoResult['url'];
        } elseif ($request->filled('photo_data')) {
            $photoResult = $this->storeBase64Photo((string) $validated['photo_data'], 'votes');
            if (! $photoResult['ok']) {
                return response()->json([
                    'message' => $photoResult['error'],
                    'errors' => ['photo_data' => [$photoResult['error']]],
                ], 422);
            }
            $photoPath = $photoResult['url'];
        }

        ReportVote::create([
            'report_id' => $report->id,
            'user_id' => auth()->id(),
            'voter_identifier' => $voterIdentifier,
            'vote' => $validated['vote'],
            'comment' => $validated['comment'] ?? null,
            'photo_path' => $photoPath,
            'lat' => $voterLat,
            'lng' => $voterLng,
        ]);

        if ($validated['vote'] === 'setuju') {
            $report->increment('voting');
        }

        $freshReport = $report->fresh();
        $setujuCount = max(
            (int) $freshReport->voting,
            ReportVote::where('report_id', $report->id)->where('vote', 'setuju')->count()
        );
        $tidakCount = ReportVote::where('report_id', $report->id)->where('vote', 'tidak')->count();

        return response()->json([
            'message' => 'Voting berhasil disimpan.',
            'voting' => $setujuCount,
            'setuju_count' => $setujuCount,
            'tidak_count' => $tidakCount,
            'has_voted' => true,
            'user_vote' => $validated['vote'],
        ]);
    }

    private function resolveReporterEmail(Request $request, bool $createIfMissing = false): ?string
    {
        if (auth()->check()) {
            return auth()->user()->email;
        }

        $anonId = $request->cookie('lapor_reporter_id')
            ?: ($request->hasSession() ? $request->session()->get('lapor_reporter_id') : null);

        if (! $anonId) {
            if (! $createIfMissing) {
                return null;
            }
            $anonId = (string) Str::uuid();
        }

        if ($request->hasSession()) {
            $request->session()->put('lapor_reporter_id', $anonId);
        }
        Cookie::queue(cookie('lapor_reporter_id', $anonId, 60 * 24 * 365));

        return "anon+{$anonId}@mhs.untan.ac.id";
    }

    private function resolveVoterIdentifier(Request $request): string
    {
        if (auth()->check()) {
            return 'user:' . auth()->id();
        }

        $voterId = $request->cookie('lapor_voter_id')
            ?: ($request->hasSession() ? $request->session()->get('lapor_voter_id') : null);

        if (! $voterId) {
            $voterId = (string) Str::uuid();
        }

        if ($request->hasSession()) {
            $request->session()->put('lapor_voter_id', $voterId);
        }
        Cookie::queue(cookie('lapor_voter_id', $voterId, 60 * 24 * 365));

        return 'anon:' . $voterId;
    }

    private function calculateHaversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0; // meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Validate and store an uploaded image file (Blob/File from FormData) with strict MIME & extension consistency.
     *
     * @return array{ok: bool, path?: string, url?: string, mime?: string, extension?: string, size?: int, error?: string}
     */
    private function storeUploadedPhoto(?UploadedFile $file, string $directory): array
    {
        if (! $file || ! $file->isValid()) {
            return [
                'ok' => false,
                'error' => 'File foto tidak valid atau gagal diunggah.',
            ];
        }

        $size = (int) $file->getSize();
        if ($size <= 0) {
            return [
                'ok' => false,
                'error' => 'File foto kosong (0 byte).',
            ];
        }

        if ($size > self::MAX_PHOTO_BYTES) {
            return [
                'ok' => false,
                'error' => 'Ukuran foto melebihi batas maksimal 5 MB.',
            ];
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return [
                'ok' => false,
                'error' => 'Data file foto tidak ditemukan di server.',
            ];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $actualMime = strtolower((string) $finfo->file($realPath));
        if ($actualMime === 'image/jpg') {
            $actualMime = 'image/jpeg';
        }

        if (! in_array($actualMime, self::ALLOWED_IMAGE_MIMES, true)) {
            return [
                'ok' => false,
                'error' => 'Format gambar tidak valid. Gunakan foto berformat JPEG, PNG, atau WebP.',
            ];
        }

        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false || ($imageInfo[0] ?? 0) <= 0 || ($imageInfo[1] ?? 0) <= 0) {
            return [
                'ok' => false,
                'error' => 'File gambar rusak atau tidak memiliki dimensi yang valid.',
            ];
        }

        $extension = $this->canonicalExtensionForMime($actualMime);
        $fileName = Str::random(40) . '.' . $extension;
        $storedPath = $file->storeAs(trim($directory, '/'), $fileName, 'public');

        if (! $storedPath) {
            return [
                'ok' => false,
                'error' => 'Gagal menyimpan file foto ke penyimpanan server.',
            ];
        }

        return [
            'ok' => true,
            'path' => $storedPath,
            'url' => Storage::url($storedPath),
            'mime' => $actualMime,
            'extension' => $extension,
            'size' => $size,
        ];
    }

    /**
     * Validate Base64 image payload size BEFORE decoding, verify binary MIME signature & dimensions,
     * and store with a consistent extension in the target public disk folder.
     *
     * @return array{ok: bool, path?: string, url?: string, mime?: string, extension?: string, size?: int, error?: string}
     */
    private function storeBase64Photo(string $photoData, string $directory): array
    {
        $photoData = trim($photoData);
        if ($photoData === '') {
            return [
                'ok' => false,
                'error' => 'Data gambar tidak ditemukan.',
            ];
        }

        // Check payload size BEFORE regex / base64_decode to prevent memory exhaustion
        if (strlen($photoData) > self::MAX_BASE64_PAYLOAD_CHARS) {
            return [
                'ok' => false,
                'error' => 'Ukuran foto terlalu besar (maksimal 5 MB).',
            ];
        }

        if (! preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,/i', $photoData, $matches)) {
            return [
                'ok' => false,
                'error' => 'Format gambar tidak valid.',
            ];
        }

        $declaredType = strtolower($matches[1]);
        if (! in_array($declaredType, self::ALLOWED_IMAGE_EXTENSIONS, true)) {
            return [
                'ok' => false,
                'error' => 'Format gambar tidak didukung. Gunakan format JPEG, PNG, atau WebP.',
            ];
        }

        $commaPos = strpos($photoData, ',');
        if ($commaPos === false) {
            return [
                'ok' => false,
                'error' => 'Data gambar tidak valid.',
            ];
        }

        $encoded = preg_replace('/\s+/', '', substr($photoData, $commaPos + 1)) ?? '';
        if ($encoded === '') {
            return [
                'ok' => false,
                'error' => 'Data gambar kosong atau tidak valid.',
            ];
        }

        $padding = str_ends_with($encoded, '==') ? 2 : (str_ends_with($encoded, '=') ? 1 : 0);
        $estimatedBytes = (int) floor((strlen($encoded) * 3) / 4) - $padding;

        if ($estimatedBytes <= 0) {
            return [
                'ok' => false,
                'error' => 'Data gambar kosong atau tidak valid.',
            ];
        }

        if ($estimatedBytes > self::MAX_PHOTO_BYTES) {
            return [
                'ok' => false,
                'error' => 'Ukuran foto melebihi batas maksimal 5 MB.',
            ];
        }

        $binary = base64_decode($encoded, true);
        if ($binary === false || $binary === '') {
            return [
                'ok' => false,
                'error' => 'Data gambar tidak valid atau rusak saat pendekodean.',
            ];
        }

        $binarySize = strlen($binary);
        if ($binarySize <= 0 || $binarySize > self::MAX_PHOTO_BYTES) {
            return [
                'ok' => false,
                'error' => 'Ukuran foto melebihi batas maksimal 5 MB.',
            ];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $actualMime = strtolower((string) $finfo->buffer($binary));
        if ($actualMime === 'image/jpg') {
            $actualMime = 'image/jpeg';
        }

        if (! in_array($actualMime, self::ALLOWED_IMAGE_MIMES, true)) {
            return [
                'ok' => false,
                'error' => 'Isi data bukan file gambar yang valid.',
            ];
        }

        $imageInfo = @getimagesizefromstring($binary);
        if ($imageInfo === false || ($imageInfo[0] ?? 0) <= 0 || ($imageInfo[1] ?? 0) <= 0) {
            return [
                'ok' => false,
                'error' => 'Data gambar rusak atau tidak memiliki dimensi yang valid.',
            ];
        }

        $declaredMime = in_array($declaredType, ['jpg', 'jpeg'], true)
            ? 'image/jpeg'
            : ('image/' . $declaredType);

        if ($declaredMime !== $actualMime) {
            return [
                'ok' => false,
                'error' => 'Tipe MIME gambar tidak konsisten dengan isi file sebenarnya.',
            ];
        }

        $extension = $this->canonicalExtensionForMime($actualMime, $declaredType);
        $fileName = trim($directory, '/') . '/' . Str::random(40) . '.' . $extension;
        Storage::disk('public')->put($fileName, $binary);

        return [
            'ok' => true,
            'path' => $fileName,
            'url' => Storage::url($fileName),
            'mime' => $actualMime,
            'extension' => $extension,
            'size' => $binarySize,
        ];
    }

    private function canonicalExtensionForMime(string $mime, ?string $preferredJpegExt = null): string
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => ($preferredJpegExt === 'jpeg') ? 'jpeg' : 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg',
        };
    }
}
