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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicReportController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;
    public function index()
    {
        $reports = Report::select('lat', 'lng', 'status', 'judul', 'lokasi_fisik')->get();

        $mappedReports = $reports->map(function ($r) {
            $shape = 'dot-outline';
            if ($r->status === 'Voting') {
                $shape = 'dot-solid';
            } elseif ($r->status === 'Perbaikan' || $r->status === 'Selesai') {
                $shape = 'diamond';
            } elseif ($r->status === 'Ditolak') {
                $shape = 'x';
            }

            return [
                'lat' => (float)$r->lat,
                'lng' => (float)$r->lng,
                'status' => $r->status,
                'shape' => $shape,
                'judul' => $r->judul,
                'lokasi_fisik' => $r->lokasi_fisik,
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

    public function create()
    {
        $untanZone = Geofence::where('scope', 'UNTAN')->first();
        $fakultasZones = Geofence::where('scope', 'Fakultas')->get();
        $gedungs = Gedung::where('is_active', true)->get();

        return view('lapor.pages.buatLaporan', compact('untanZone', 'fakultasZones', 'gedungs'));
    }

    public function validasi()
    {
        $reports = Report::where('status', 'Voting')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'title' => $r->judul,
                    'lokasi' => $r->lokasi_fisik,
                    'waktu' => $r->created_at ? $r->created_at->diffForHumans() : '-',
                    'status' => $r->status,
                    'img' => asset($r->foto_url),
                    'lat' => (float)$r->lat,
                    'lng' => (float)$r->lng,
                    'votingRadius' => 100,
                ];
            });

        return view('lapor.pages.validasi', compact('reports'));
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
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn (Report $r) => $this->formatHistoryReport($r));
        } else {
            $reporterEmail = $this->resolveReporterEmail($request, false);

            $reports = $reporterEmail
                ? Report::whereNull('user_id')
                    ->where('email_pelapor', $reporterEmail)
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
        return [
            'id' => $r->id,
            'kode' => $r->kode_laporan,
            'judul' => $r->judul,
            'kategori' => $r->kategori,
            'detail_kategori' => $r->detail_kategori ?: '-',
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
            'dukungan' => $r->voting > 0 ? $r->voting . ' Vote' : '-',
            'has_foto' => ! empty($r->foto_url),
            'img' => ! empty($r->foto_url) ? asset($r->foto_url) : null,
            'spk' => $r->nomor_spk,
        ];
    }
    public function getCategories()
    {
        $categories = Category::where('is_active', true)->get();

        $data = $categories->map(function ($cat) {
            // Mapping group name to internal/external conceptually for the form if needed
            // The form groups are 'kelas' and 'luar'. 
            // We'll map 'Fasilitas Kelas' -> 'kelas', 'Fasilitas Gedung' -> 'luar'
            $groupKey = stripos($cat->group, 'kelas') !== false ? 'kelas' : 'luar';

            $subcategories = collect($cat->subkategori)->map(function ($sub, $index) {
                return [
                    'id' => $index,
                    'name' => $sub['nama'],
                    'allow_manual' => $sub['allowManual'] ?? false,
                    'petunjuk' => $sub['petunjuk'] ?? '',
                ];
            })->toArray();

            return [
                'id' => $cat->id,
                'group' => $groupKey,
                'name' => $cat->nama,
                'hint' => $cat->hint,
                'allow_manual' => false, // Top level categories usually don't have this in this schema, only subcategories do
                'subcategories' => $subcategories,
            ];
        });

        return response()->json($data);
    }

    public function resolveLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ]);

        $spatial = $this->detectSpatialLocation(
            (float) $validated['lat'],
            (float) $validated['lng']
        );

        return response()->json([
            'faculty' => $spatial['faculty'],
            'building' => $spatial['building'],
            'in_campus' => $spatial['in_campus'],
            'geofence_name' => $spatial['geofence_name'],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:60',
            'photo_data' => 'required|string',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        $lat = (float) $request->input('lat');
        $lng = (float) $request->input('lng');

        $spatial = $this->detectSpatialLocation($lat, $lng);
        if (! $spatial['in_campus']) {
            return back()
                ->withInput()
                ->with('error', 'Anda berada di luar area kampus UNTAN. Laporan hanya dapat dibuat dari dalam area kampus UNTAN.');
        }

        // Process base64 image
        $photoData = $request->input('photo_data');
        if (preg_match('/^data:image\/(\w+);base64,/', $photoData, $type)) {
            $photoData = substr($photoData, strpos($photoData, ',') + 1);
            $type = strtolower($type[1]); // jpg, png, gif

            if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png'])) {
                return back()->withInput()->with('error', 'Format gambar tidak valid.');
            }

            $photoData = base64_decode($photoData);
            $fileName = 'reports/' . Str::random(40) . '.' . $type;
            Storage::disk('public')->put($fileName, $photoData);
            $fotoUrl = Storage::url($fileName);
        } else {
            return back()->withInput()->with('error', 'Data gambar tidak ditemukan.');
        }

        // Handle category names
        $categoryName = $request->input('category_name');
        if ($request->input('category_other')) {
            $categoryName = $request->input('category_other');
        }

        $subcategoryName = $request->input('subcategory_name');
        if ($request->input('subcategory_other')) {
            $subcategoryName = $request->input('subcategory_other');
        }

        // Handle spatial geofence & physical location logic
        $statusGeofence = $spatial['scope_geofence']
            ?: ($request->filled('faculty') ? trim((string) $request->input('faculty')) : null)
            ?: ($spatial['geofence_name'] ?: 'Kawasan Kampus UNTAN');

        $facultyLabel = $spatial['faculty'] ?: trim((string) $request->input('faculty'));
        $buildingLabel = $spatial['building'] ?: trim((string) $request->input('building'));
        $lokasiFisik = trim($facultyLabel . ' ' . $buildingLabel);
        if (empty($lokasiFisik)) {
            $lokasiFisik = $statusGeofence ?: 'Area Kampus UNTAN';
        }

        $reporterEmail = $this->resolveReporterEmail($request, true);

        Report::create([
            'user_id' => Auth::id(),
            'judul' => $request->input('judul'),
            'kategori' => $categoryName ?: 'Umum',
            'detail_kategori' => $subcategoryName,
            'lokasi_fisik' => $lokasiFisik,
            'lat' => $lat,
            'lng' => $lng,
            'email_pelapor' => $reporterEmail,
            'nama_pelapor' => auth()->check() ? auth()->user()->name : 'Anonim',
            'nim_pelapor' => '-',
            'role_pelapor' => 'Mahasiswa',
            'voting' => 0,
            'status' => 'Menunggu',
            'status_geofence' => $statusGeofence,
            'catatan_pelapor' => $request->input('catatan'),
            'foto_url' => $fotoUrl,
        ]);

        return back()->with('success', 'Laporan berhasil dikirim dan menunggu moderasi admin.');
    }

    /**
     * Resolve point (lat, lng) against UNTAN campus boundary, Fakultas/Prodi geofences, and Gedung polygons.
     *
     * @return array{faculty: ?string, building: ?string, in_campus: bool, geofence_name: ?string, scope_geofence: ?string}
     */
    private function detectSpatialLocation(float $lat, float $lng): array
    {
        $point = [$lat, $lng];

        // 1. Check Campus Boundary (scope = UNTAN)
        $untanZones = Geofence::where('scope', Geofence::SCOPE_UNTAN)
            ->where('is_active', true)
            ->get();

        $inCampus = true;
        $matchedUntanName = null;
        $hasValidUntanPolygon = false;

        foreach ($untanZones as $zone) {
            $polygon = $this->extractPolygon($zone->coordinates);
            if ($polygon) {
                $hasValidUntanPolygon = true;
                if ($this->pointInPolygon($point, $polygon)) {
                    $matchedUntanName = $zone->nama;
                    break;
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

        // If a faculty/prodi/building inside campus matched when no UNTAN polygon prevented it
        if (! $hasValidUntanPolygon && ($scopeGeofence || $buildingName)) {
            $inCampus = true;
        }

        $geofenceName = $scopeGeofence ?? ($inCampus ? $matchedUntanName : null);

        return [
            'faculty' => $matchedFacultyName,
            'building' => $buildingName,
            'in_campus' => $inCampus,
            'geofence_name' => $geofenceName,
            'scope_geofence' => $scopeGeofence,
        ];
    }

    private function extractPolygon($coordinates): ?array
    {
        $polygon = is_array($coordinates) ? $coordinates : json_decode((string) $coordinates, true);

        return (is_array($polygon) && count($polygon) >= 3) ? $polygon : null;
    }

    private function pointInPolygon($point, $polygon)
    {
        $x = $point[0];
        $y = $point[1];
        $inside = false;
        
        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i][0];
            $yi = $polygon[$i][1];
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];
            
            if (($yi > $y) != ($yj > $y)) {
                if ($yj - $yi == 0) continue;
                $intersect = $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi;
                if ($intersect) $inside = !$inside;
            }
        }
        
        return $inside;
    }

    public function vote(Request $request, Report $report): JsonResponse
    {
        $validated = $request->validate([
            'vote' => 'required|in:setuju,tidak',
            'comment' => 'nullable|string|max:1000',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'photo' => 'nullable|image|max:5120',
            'photo_data' => 'nullable|string',
        ]);

        if ($report->status !== 'Voting') {
            return response()->json([
                'message' => 'Laporan ini tidak sedang dalam tahap validasi publik (voting).',
            ], 422);
        }

        $voterLat = (float) $validated['lat'];
        $voterLng = (float) $validated['lng'];
        $distance = $this->calculateHaversineDistance(
            $voterLat,
            $voterLng,
            (float) $report->lat,
            (float) $report->lng
        );

        if ($distance > 100.0) {
            return response()->json([
                'message' => 'Anda harus berada dalam radius maksimal 100 meter dari lokasi kerusakan untuk memberikan suara.',
                'distance' => round($distance, 1),
            ], 422);
        }

        $voterIdentifier = $this->resolveVoterIdentifier($request);

        $alreadyVoted = ReportVote::where('report_id', $report->id)
            ->where('voter_identifier', $voterIdentifier)
            ->exists();

        if ($alreadyVoted) {
            return response()->json([
                'message' => 'Anda sudah memberikan suara pada laporan ini.',
            ], 422);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $storedPath = $request->file('photo')->store('votes', 'public');
            $photoPath = Storage::url($storedPath);
        } elseif (! empty($validated['photo_data']) && preg_match('/^data:image\/(\w+);base64,/', $validated['photo_data'], $type)) {
            $ext = strtolower($type[1]);
            if (in_array($ext, ['jpg', 'jpeg', 'gif', 'png'], true)) {
                $raw = base64_decode(substr($validated['photo_data'], strpos($validated['photo_data'], ',') + 1));
                $fileName = 'votes/' . Str::random(40) . '.' . $ext;
                Storage::disk('public')->put($fileName, $raw);
                $photoPath = Storage::url($fileName);
            }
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

        return response()->json([
            'message' => 'Voting berhasil disimpan.',
            'voting' => $report->fresh()->voting,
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
}
