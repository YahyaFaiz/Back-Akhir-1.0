<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Geofence;
use App\Models\Report;
use App\Services\ReportRecapService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $allowedNames = $request->user()->getAllowedGeofenceNames();

        $activeTab = $request->input('status', 'Semua');
        $activeRegion = $request->input('region', 'Semua Area');
        $searchQuery = $request->input('search', '');

        $baseQuery = Report::with('severityVerifier:id,name')->orderBy('created_at', 'desc');
        if ($allowedNames !== null) {
            $baseQuery->whereIn('status_geofence', $allowedNames);
        }

        if ($activeRegion !== 'Semua Area') {
            $baseQuery->where('status_geofence', $activeRegion);
        }

        if (! empty($searchQuery)) {
            $baseQuery->where(function ($q) use ($searchQuery) {
                $q->where('judul', 'like', "%{$searchQuery}%")
                    ->orWhere('lokasi_fisik', 'like', "%{$searchQuery}%")
                    ->orWhere('email_pelapor', 'like', "%{$searchQuery}%");
            });
        }

        $counts = [
            'Semua' => (clone $baseQuery)->count(),
            'Menunggu' => (clone $baseQuery)->where('status', 'Menunggu')->count(),
            'Voting' => (clone $baseQuery)->where('status', 'Voting')->count(),
            'Perbaikan' => (clone $baseQuery)->where('status', 'Perbaikan')->count(),
            'Ditolak' => (clone $baseQuery)->where('status', 'Ditolak')->count(),
            'Selesai' => (clone $baseQuery)->where('status', 'Selesai')->count(),
        ];

        if ($activeTab !== 'Semua') {
            $baseQuery->where('status', $activeTab);
        }

        $reports = $baseQuery->withCount([
            'votes as setuju_count' => fn ($q) => $q->where('vote', 'setuju'),
            'votes as tidak_count' => fn ($q) => $q->where('vote', 'tidak'),
        ])->get()->map(function ($report) {
            return $this->formatReport($report);
        });

        // Filter the region list if they are restricted
        $fakultas = Geofence::where('scope', 'Fakultas')->when($allowedNames !== null, function ($q) use ($allowedNames) {
            $q->whereIn('nama', $allowedNames);
        })->get();
        $prodis = Geofence::where('scope', 'Prodi')->when($allowedNames !== null, function ($q) use ($allowedNames) {
            $q->whereIn('nama', $allowedNames);
        })->get();

        return view('laporanmasuk', compact('reports', 'fakultas', 'prodis', 'activeTab', 'activeRegion', 'searchQuery', 'counts'));
    }

    public function rekapitulasi(Request $request, ReportRecapService $recapService): View
    {
        $user = $request->user();
        $filters = $recapService->validateAndNormalizeFilters($request, $user);
        $dataset = $recapService->buildRecapDataset($user, $filters);
        $pagination = $recapService->paginateRecords($dataset['records'], $request, (int) $filters['per_page']);

        $master = $dataset['master'];
        $categoryNames = array_values(array_unique(array_merge(
            $master['categories']->pluck('nama')->all(),
            array_keys($master['subcategories_by_category'])
        )));
        sort($categoryNames);

        return view('rekapitulasi', [
            'user' => $user,
            'filters' => $filters,
            'activeQuery' => $dataset['active_query'],
            'summary' => $dataset['summary'],
            'matrix' => $dataset['matrix'],
            'paginator' => $pagination['paginator'],
            'pageGroups' => $pagination['page_groups'],
            'roleInsights' => $dataset['role_insights'],
            'metadata' => $dataset['metadata'],
            'faculties' => $master['scoped_faculties'],
            'prodis' => $master['scoped_prodis'],
            'prodiOptionsByFaculty' => $master['prodi_options_by_faculty'],
            'gedungOptions' => $dataset['gedung_options'],
            'categories' => $master['categories'],
            'categoryNames' => $categoryNames,
            'subcategoriesByCategory' => $master['subcategories_by_category'],
        ]);
    }

    public function cetakRekapitulasi(Request $request, ReportRecapService $recapService): View
    {
        $user = $request->user();
        $filters = $recapService->validateAndNormalizeFilters($request, $user);
        $dataset = $recapService->buildRecapDataset($user, $filters);

        return view('rekapitulasi.print-rekap', [
            'user' => $user,
            'filters' => $filters,
            'summary' => $dataset['summary'],
            'matrix' => $dataset['matrix'],
            'groupedDetails' => $dataset['grouped_details'],
            'metadata' => $dataset['metadata'],
            'backUrl' => route('rekapitulasi', $dataset['active_query']),
        ]);
    }

    public function cetakSpkKolektif(Request $request, ReportRecapService $recapService): View
    {
        $user = $request->user();
        $filters = $recapService->validateAndNormalizeFilters($request, $user);
        $dataset = $recapService->buildRecapDataset($user, $filters);

        $spkItems = $dataset['records']->where('has_spk', true)->values();

        return view('rekapitulasi.print-spk', [
            'user' => $user,
            'spkItems' => $spkItems,
            'metadata' => $dataset['metadata'],
            'isSingle' => false,
            'backUrl' => route('rekapitulasi', $dataset['active_query']),
        ]);
    }

    public function cetakSpkSatuan(Request $request, Report $report, ReportRecapService $recapService): View
    {
        $user = $request->user();
        $recapService->authorizeReportAccess($user, $report);

        if (trim((string) ($report->nomor_spk ?? '')) === '') {
            abort(422, 'Laporan ini belum memiliki Nomor SPK perbaikan yang diterbitkan.');
        }

        $singleData = $recapService->buildSingleSpkData($user, $report);

        return view('rekapitulasi.print-spk', [
            'user' => $user,
            'spkItems' => collect([$singleData['item']]),
            'metadata' => $singleData['metadata'],
            'isSingle' => true,
            'backUrl' => route('rekapitulasi'),
        ]);
    }

    public function exportRekapitulasi(Request $request, ReportRecapService $recapService): StreamedResponse
    {
        $user = $request->user();
        $filters = $recapService->validateAndNormalizeFilters($request, $user);
        $dataset = $recapService->buildRecapDataset($user, $filters);

        $filename = 'rekapitulasi-laporuntan-'.now()->format('Ymd-His').'.csv';
        $headers = $recapService->csvHeaders();
        $records = $dataset['records'];

        return response()->streamDownload(function () use ($headers, $records, $recapService) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for proper Excel character decoding
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ',', '"', '');

            foreach ($records as $item) {
                fputcsv($handle, $recapService->formatCsvRow($item), ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function authorizeReport(Request $request, ?string $scope)
    {
        $allowedNames = $request->user()->getAllowedGeofenceNames();
        if ($allowedNames !== null && ! in_array($scope, $allowedNames)) {
            abort(403, "Anda tidak memiliki akses untuk mengelola laporan di area {$scope}.");
        }
    }

    public function moderate(Request $request, Report $report)
    {
        $this->authorizeReport($request, $report->status_geofence);
        $request->validate([
            'keputusan' => 'required|in:publish,bypass,reject',
            'catatan' => 'nullable|string',
            'voting_radius' => 'nullable|integer|min:5|max:1000',
            'verified_severity_level' => 'nullable|string|in:ringan,sedang,darurat',
        ]);

        $keputusan = $request->input('keputusan');
        $catatan = $request->input('catatan');
        $votingRadius = $request->input('voting_radius', 100);
        $verifiedSeverity = $request->input('verified_severity_level');

        $updatePayload = [
            'catatan_moderasi' => $catatan,
        ];

        if ($keputusan === 'reject') {
            $updatePayload['status'] = 'Ditolak';
            $message = 'Laporan telah ditolak.';
        } elseif ($keputusan === 'bypass') {
            $updatePayload['status'] = 'Perbaikan';
            $message = 'Laporan dibypass ke proses perbaikan.';
        } else {
            $updatePayload['status'] = 'Voting';
            $updatePayload['voting_radius'] = $votingRadius;
            $message = 'Laporan diterbitkan untuk voting publik.';
        }

        if ($verifiedSeverity !== null && in_array($verifiedSeverity, Report::SEVERITY_LEVELS, true)) {
            $updatePayload['verified_severity_level'] = $verifiedSeverity;
            $updatePayload['severity_verified_by'] = $request->user()->id;
            $updatePayload['severity_verified_at'] = now();
        }

        $report->update($updatePayload);

        $severityLogText = $report->verified_severity_level
            ? ' (Dampak Awal: '.Report::severityLabel($report->initial_severity).' -> Verifikasi Admin: '.Report::severityLabel($report->verified_severity_level).')'
            : '';

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'moderasi',
            'action' => "Triage laporan #{$report->id} (\"{$report->judul}\") menjadi status {$report->status}{$severityLogText}",
            'target_type' => Report::class,
            'target_id' => $report->id,
            'metadata' => [
                'keputusan' => $keputusan,
                'status' => $report->status,
                'catatan' => $catatan,
                'initial_severity_level' => $report->initial_severity,
                'verified_severity_level' => $report->verified_severity_level,
                'severity_verified_by' => $report->severity_verified_by,
                'severity_verified_at' => $report->severity_verified_at?->toIso8601String(),
            ],
        ]);

        return response()->json([
            'message' => $message,
            'report' => $this->formatReport($report->fresh(['severityVerifier:id,name'])),
        ]);
    }

    public function updateBmn(Request $request, Report $report)
    {
        $this->authorizeReport($request, $report->status_geofence);

        $request->validate([
            'status' => 'required|in:Voting,Perbaikan,Selesai',
            'nomor_spk' => 'nullable|string',
            'catatan_teknisi' => 'nullable|string',
            'verified_severity_level' => 'nullable|string|in:ringan,sedang,darurat',
        ]);

        $updatePayload = [
            'status' => $request->input('status'),
            'nomor_spk' => $request->input('nomor_spk'),
            'catatan_teknisi' => $request->input('catatan_teknisi'),
        ];

        $verifiedSeverity = $request->input('verified_severity_level');
        $severityUpdated = false;
        if ($verifiedSeverity !== null && in_array($verifiedSeverity, Report::SEVERITY_LEVELS, true)) {
            if ($report->verified_severity_level !== $verifiedSeverity || $report->severity_verified_by === null) {
                $severityUpdated = true;
            }
            $updatePayload['verified_severity_level'] = $verifiedSeverity;
            $updatePayload['severity_verified_by'] = $request->user()->id;
            $updatePayload['severity_verified_at'] = now();
        }

        $report->update($updatePayload);

        $spkNote = $report->nomor_spk ? " (SPK: {$report->nomor_spk})" : '';
        $severityNote = $severityUpdated
            ? ' | Verifikasi Dampak: '.Report::severityLabel($report->verified_severity_level)
            : '';

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'moderasi',
            'action' => "Memperbarui status BMN laporan #{$report->id} (\"{$report->judul}\") menjadi {$report->status}{$spkNote}{$severityNote}",
            'target_type' => Report::class,
            'target_id' => $report->id,
            'metadata' => [
                'status' => $report->status,
                'nomor_spk' => $report->nomor_spk,
                'initial_severity_level' => $report->initial_severity,
                'verified_severity_level' => $report->verified_severity_level,
                'severity_verified_by' => $report->severity_verified_by,
                'severity_verified_at' => $report->severity_verified_at?->toIso8601String(),
            ],
        ]);

        return response()->json([
            'message' => 'Status BMN berhasil diperbarui.',
            'report' => $this->formatReport($report->fresh(['severityVerifier:id,name'])),
        ]);
    }

    public function destroy(Request $request, Report $report)
    {
        $this->authorizeReport($request, $report->status_geofence);

        $reportId = $report->id;
        $reportJudul = $report->judul;

        $report->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'moderasi',
            'action' => "Menghapus laporan #{$reportId} (\"{$reportJudul}\")",
            'target_type' => Report::class,
            'target_id' => $reportId,
        ]);

        return response()->json([
            'message' => 'Laporan berhasil dihapus.',
        ]);
    }

    private function formatReport(Report $report)
    {
        if ($report->setuju_count === null || $report->tidak_count === null) {
            $report->loadCount([
                'votes as setuju_count' => fn ($q) => $q->where('vote', 'setuju'),
                'votes as tidak_count' => fn ($q) => $q->where('vote', 'tidak'),
            ]);
        }

        if ($report->severity_verified_by !== null && ! $report->relationLoaded('severityVerifier')) {
            $report->load('severityVerifier:id,name');
        }

        $setujuCount = max((int) $report->voting, (int) ($report->setuju_count ?? 0));
        $tidakCount = (int) ($report->tidak_count ?? 0);

        $initialSeverity = $report->initial_severity;
        $verifiedSeverity = $report->verified_severity_level;
        $effectiveSeverity = $report->effective_severity;

        return [
            'id' => $report->id,
            'kode' => $report->kode_laporan,
            'judul' => $report->judul,
            'subJudul' => 'Di '.$report->lokasi_fisik,
            'kategori' => $report->kategori,
            'detailKategori' => $report->detail_kategori,
            'severityLevel' => $initialSeverity,
            'severityLabel' => Report::severityLabel($initialSeverity),
            'severitySubtitle' => Report::severitySubtitle($initialSeverity),
            'verifiedSeverityLevel' => $verifiedSeverity,
            'verifiedSeverityLabel' => $verifiedSeverity ? Report::severityLabel($verifiedSeverity) : null,
            'verifiedSeveritySubtitle' => $verifiedSeverity ? Report::severitySubtitle($verifiedSeverity) : null,
            'effectiveSeverityLevel' => $effectiveSeverity,
            'effectiveSeverityLabel' => Report::severityLabel($effectiveSeverity),
            'effectiveSeveritySubtitle' => Report::severitySubtitle($effectiveSeverity),
            'isSeverityVerified' => $verifiedSeverity !== null,
            'severityVerifiedBy' => $report->severityVerifier?->name,
            'severityVerifiedAt' => $report->severity_verified_at ? $report->severity_verified_at->format('d/m/Y H:i') : null,
            'hasLegacySeverity' => $report->severity_level === null || $report->severity_level === '',
            'lokasiFisik' => $report->lokasi_fisik,
            'lat' => (float) $report->lat,
            'lng' => (float) $report->lng,
            'emailPelapor' => $report->email_pelapor,
            'namaPelapor' => $report->nama_pelapor,
            'nimPelapor' => $report->nim_pelapor,
            'rolePelapor' => $report->role_pelapor,
            'voting' => $setujuCount,
            'setujuCount' => $setujuCount,
            'tidakCount' => $tidakCount,
            'status' => $report->status,
            'statusGeofence' => $report->status_geofence,
            'catatanPelapor' => $report->catatan_pelapor,
            'fotoUrl' => asset($report->foto_url),
            'nomorSPK' => $report->nomor_spk,
            'catatanTeknisi' => $report->catatan_teknisi,
            'votingRadius' => (int) ($report->voting_radius ?? 20),
            'tanggal' => $report->created_at ? $report->created_at->format('d/m/Y') : '-',
            'tglSpk' => $report->updated_at ? $report->updated_at->format('d/m/Y') : '-',
        ];
    }
}
