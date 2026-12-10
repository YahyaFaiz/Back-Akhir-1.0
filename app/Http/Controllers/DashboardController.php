<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Gedung;
use App\Models\Geofence;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $user->loadMissing(['faculty', 'studyProgram.faculty']);
        $allowedNames = $user->getAllowedGeofenceNames();

        $scopeLabel = match ($user->role) {
            User::ROLE_SUPER_ADMIN => 'Seluruh Wilayah UNTAN',
            User::ROLE_ADMIN_FAKULTAS => $user->faculty?->name ?? 'Cakupan Fakultas',
            User::ROLE_ADMIN_PRODI => $user->studyProgram?->name
                ? 'Prodi '.$user->studyProgram->name
                : 'Cakupan Program Studi',
            default => $user->instansi_label,
        };

        // 1. Admin & Real-Time Online Sessions Count (Scoped)
        $adminQuery = User::whereIn('role', User::ADMIN_ROLES);
        if ($allowedNames !== null) {
            $adminQuery->visibleTo($user);
        }
        $visibleAdminIds = (clone $adminQuery)->pluck('id');
        $totalAdmin = $visibleAdminIds->count();

        $onlineThreshold = now()->subMinutes(5)->getTimestamp();
        $onlineCount = $visibleAdminIds->isEmpty()
            ? 0
            : DB::table('sessions')
                ->whereNotNull('user_id')
                ->whereIn('user_id', $visibleAdminIds)
                ->where('last_activity', '>=', $onlineThreshold)
                ->distinct()
                ->count('user_id');

        // 2. Reports & Operational Metrics (Scoped)
        $reportQuery = Report::query()->orderByDesc('created_at');
        if ($allowedNames !== null) {
            $reportQuery->whereIn('status_geofence', $allowedNames);
        }

        $rawReports = $reportQuery->get();

        $reports = $rawReports->map(function (Report $report) {
            $statusNorm = $this->normalizeStatus($report->status);
            $effectiveSeverity = $report->effective_severity;
            $initialSeverity = $report->initial_severity;
            $hasSpk = ! empty(trim((string) $report->nomor_spk));

            $lat = is_numeric($report->lat) ? (float) $report->lat : null;
            $lng = is_numeric($report->lng) ? (float) $report->lng : null;
            $hasCoords = $lat !== null && $lng !== null && ! is_nan($lat) && ! is_nan($lng);

            $wilayah = trim((string) ($report->status_geofence ?? ''));
            if ($wilayah === '') {
                $wilayah = 'Zona Umum UNTAN';
            }

            $lokasi = trim((string) ($report->lokasi_fisik ?? ''));
            if ($lokasi === '') {
                $lokasi = $wilayah;
            }

            $subkategori = trim((string) ($report->detail_kategori ?? ''));

            return [
                'id' => $report->id,
                'kode_laporan' => $report->kode_laporan,
                'judul' => $report->judul,
                'lokasi' => $lokasi,
                'wilayah' => $wilayah,
                'status' => $statusNorm,
                'lat' => $lat,
                'lng' => $lng,
                'has_coords' => $hasCoords,
                'kategori' => trim((string) ($report->kategori ?? '')) ?: 'Umum',
                'subkategori' => $subkategori !== '' ? $subkategori : '-',
                'severity_key' => $effectiveSeverity,
                'severity_label' => Report::severityLabel($effectiveSeverity),
                'initial_severity_label' => Report::severityLabel($initialSeverity),
                'is_severity_verified' => ! empty($report->verified_severity_level),
                'nomor_spk' => $hasSpk ? trim((string) $report->nomor_spk) : null,
                'has_spk' => $hasSpk,
                'foto_url' => $report->foto_url,
                'catatan_pelapor' => trim((string) ($report->catatan_pelapor ?? '')) ?: null,
                'catatan_moderasi' => trim((string) ($report->catatan_moderasi ?? '')) ?: null,
                'catatan_teknisi' => trim((string) ($report->catatan_teknisi ?? '')) ?: null,
                'tanggal_lapor' => $report->created_at ? $report->created_at->format('d M Y, H:i') : '-',
                'tanggal_singkat' => $report->created_at ? $report->created_at->format('d M Y') : '-',
                'waktu_relatif' => $report->created_at ? $report->created_at->diffForHumans() : '-',
                'timestamp' => $report->created_at ? $report->created_at->getTimestamp() : 0,
                'manage_url' => route('laporanmasuk', [
                    'status' => $statusNorm,
                    'search' => $report->judul,
                ]),
            ];
        })->values();

        $totalLaporanCount = $reports->count();
        $pendingCount = $reports->where('status', 'Menunggu')->count();
        $votingCount = $reports->where('status', 'Voting')->count();
        $perbaikanCount = $reports->where('status', 'Perbaikan')->count();
        $selesaiCount = $reports->where('status', 'Selesai')->count();
        $ditolakCount = $reports->where('status', 'Ditolak')->count();

        $daruratAktifCount = $reports->filter(
            fn (array $r) => $r['severity_key'] === Report::SEVERITY_DARURAT
                && ! in_array($r['status'], ['Selesai', 'Ditolak'], true)
        )->count();

        $daruratPendingCount = $reports->filter(
            fn (array $r) => $r['severity_key'] === Report::SEVERITY_DARURAT
                && $r['status'] === 'Menunggu'
        )->count();

        $spkAktifCount = $reports->where('has_spk', true)->count();

        $validTotal = max(0, $totalLaporanCount - $ditolakCount);
        $rasioSelesai = $validTotal > 0 ? round(($selesaiCount / $validTotal) * 100, 1) : 0.0;
        $rasioSelesaiFormatted = $this->formatPercent($rasioSelesai);

        // 3. Region Breakdown Summary
        $regionSummary = $reports
            ->groupBy('wilayah')
            ->map(function ($items, string $wilayah) {
                $total = $items->count();
                $menunggu = $items->where('status', 'Menunggu')->count();
                $voting = $items->where('status', 'Voting')->count();
                $perbaikan = $items->where('status', 'Perbaikan')->count();
                $selesai = $items->where('status', 'Selesai')->count();
                $ditolak = $items->where('status', 'Ditolak')->count();
                $darurat = $items->filter(
                    fn (array $r) => $r['severity_key'] === Report::SEVERITY_DARURAT
                        && ! in_array($r['status'], ['Selesai', 'Ditolak'], true)
                )->count();
                $aktif = $menunggu + $voting + $perbaikan;
                $valid = max(0, $total - $ditolak);
                $pct = $valid > 0 ? round(($selesai / $valid) * 100, 1) : 0.0;

                return [
                    'wilayah' => $wilayah,
                    'total' => $total,
                    'aktif' => $aktif,
                    'menunggu' => $menunggu,
                    'voting' => $voting,
                    'perbaikan' => $perbaikan,
                    'selesai' => $selesai,
                    'ditolak' => $ditolak,
                    'darurat' => $darurat,
                    'rasio_selesai_formatted' => $this->formatPercent($pct),
                ];
            })
            ->sort(function (array $a, array $b) {
                if ($a['darurat'] !== $b['darurat']) {
                    return $b['darurat'] <=> $a['darurat'];
                }
                if ($a['aktif'] !== $b['aktif']) {
                    return $b['aktif'] <=> $a['aktif'];
                }

                return $b['total'] <=> $a['total'];
            })
            ->values();

        // 4. Geofences & Gedung Counts + Map Boundary Polygons
        $geofenceQuery = Geofence::query();
        if ($allowedNames !== null) {
            $geofenceQuery->whereIn('nama', $allowedNames);
        }
        $geofenceCount = $geofenceQuery->count();

        $gedungQuery = Gedung::query();
        if ($allowedNames !== null) {
            $gedungQuery->where(function ($q) use ($allowedNames) {
                $q->whereIn('scope', $allowedNames)
                    ->orWhereIn('nama', $allowedNames);
            });
        }
        $gedungCount = $gedungQuery->count();

        $untanPolygons = Geofence::where('scope', Geofence::SCOPE_UNTAN)
            ->where('is_active', true)
            ->get()
            ->map(fn (Geofence $g) => $this->extractPolygonCoordinates($g->coordinates))
            ->filter(fn (?array $coords) => is_array($coords) && count($coords) >= 3)
            ->values()
            ->all();

        $untanPolygon = $untanPolygons[0] ?? null;

        $scopePolygonRecords = Geofence::whereIn('scope', [Geofence::SCOPE_FAKULTAS, Geofence::SCOPE_PRODI])
            ->where('is_active', true)
            ->when($allowedNames !== null, fn ($q) => $q->whereIn('nama', $allowedNames))
            ->get();

        $scopePolygons = $scopePolygonRecords
            ->map(function (Geofence $g) {
                $coords = $this->extractPolygonCoordinates($g->coordinates);
                if (! is_array($coords) || count($coords) < 3) {
                    return null;
                }

                return [
                    'nama' => $g->nama,
                    'scope' => $g->scope,
                    'coordinates' => $coords,
                ];
            })
            ->filter()
            ->values()
            ->all();

        $statsData = [
            'totalAdmin' => $totalAdmin,
            'onlineCount' => $onlineCount,
            'geofenceCount' => $geofenceCount,
            'gedungCount' => $gedungCount,
            'totalLaporan' => $totalLaporanCount,
            'pendingCount' => $pendingCount,
            'votingCount' => $votingCount,
            'perbaikanCount' => $perbaikanCount,
            'selesaiCount' => $selesaiCount,
            'ditolakCount' => $ditolakCount,
            'daruratAktifCount' => $daruratAktifCount,
            'daruratPendingCount' => $daruratPendingCount,
            'spkAktifCount' => $spkAktifCount,
            'rasioSelesai' => $rasioSelesai,
            'rasioSelesaiFormatted' => $rasioSelesaiFormatted,
        ];

        // 5. Audit Trail Logs (Scoped)
        $logsQuery = ActivityLog::with('user')->orderByDesc('created_at')->take(25);
        if ($allowedNames !== null) {
            $logsQuery->whereHas('user', function ($q) use ($user) {
                $q->visibleTo($user);
            });
        }

        $logs = $logsQuery->get()->map(function (ActivityLog $log) {
            $rawCat = strtoupper(trim((string) ($log->category ?: 'SISTEM')));
            $katClass = match ($rawCat) {
                'MODERASI' => 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-700/50',
                'SPASIAL', 'GEOFENCE' => 'bg-indigo-50 text-indigo-700 border-indigo-300 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-700/50',
                'AKSES', 'LOGIN' => 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-700/50',
                'ASET', 'SPK BMN' => 'bg-blue-50 text-blue-700 border-blue-300 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-700/50',
                default => 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-neutral-900 dark:text-neutral-300 dark:border-neutral-700',
            };

            return [
                'id' => $log->id,
                'waktu' => $log->created_at ? $log->created_at->diffForHumans() : '-',
                'kategori_raw' => $rawCat,
                'kategori' => '['.$rawCat.']',
                'katClass' => $katClass,
                'user' => $log->user->name ?? 'System',
                'aksi' => $log->action,
            ];
        })->values();

        return view('dashboard', [
            'scopeLabel' => $scopeLabel,
            'statsData' => $statsData,
            'reportsData' => $reports,
            'regionsData' => $regionSummary,
            'logsData' => $logs,
            'untanPolygon' => $untanPolygon,
            'untanPolygons' => $untanPolygons,
            'scopePolygons' => $scopePolygons,
        ]);
    }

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

    private function formatPercent(float $value): string
    {
        $formatted = fmod($value, 1.0) === 0.0
            ? number_format($value, 0, ',', '.')
            : number_format($value, 1, ',', '.');

        return $formatted.'%';
    }

    private function extractPolygonCoordinates(mixed $raw): ?array
    {
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded) || count($decoded) < 3) {
            return null;
        }

        $points = [];
        foreach ($decoded as $pt) {
            if (is_array($pt) && isset($pt[0], $pt[1]) && is_numeric($pt[0]) && is_numeric($pt[1])) {
                $points[] = [(float) $pt[0], (float) $pt[1]];
            } elseif (is_array($pt) && isset($pt['lat'], $pt['lng']) && is_numeric($pt['lat']) && is_numeric($pt['lng'])) {
                $points[] = [(float) $pt['lat'], (float) $pt['lng']];
            }
        }

        return count($points) >= 3 ? $points : null;
    }
}
