<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Geofence;
use App\Models\Report;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $allowedNames = $request->user()->getAllowedGeofenceNames();
        
        $activeTab = $request->input('status', 'Semua');
        $activeRegion = $request->input('region', 'Semua Area');
        $searchQuery = $request->input('search', '');

        $baseQuery = Report::orderBy('created_at', 'desc');
        if ($allowedNames !== null) {
            $baseQuery->whereIn('status_geofence', $allowedNames);
        }
        
        if ($activeRegion !== 'Semua Area') {
            $baseQuery->where('status_geofence', $activeRegion);
        }
        
        if (!empty($searchQuery)) {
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

        $reports = $baseQuery->get()->map(function ($report) {
            return [
                'id' => $report->id,
                'judul' => $report->judul,
                'subJudul' => 'Di ' . $report->lokasi_fisik,
                'kategori' => $report->kategori,
                'detailKategori' => $report->detail_kategori,
                'lokasiFisik' => $report->lokasi_fisik,
                'lat' => (float)$report->lat,
                'lng' => (float)$report->lng,
                'emailPelapor' => $report->email_pelapor,
                'namaPelapor' => $report->nama_pelapor,
                'nimPelapor' => $report->nim_pelapor,
                'rolePelapor' => $report->role_pelapor,
                'voting' => $report->voting,
                'status' => $report->status,
                'statusGeofence' => $report->status_geofence,
                'catatanPelapor' => $report->catatan_pelapor,
                'fotoUrl' => asset($report->foto_url),
                'nomorSPK' => $report->nomor_spk,
                'catatanTeknisi' => $report->catatan_teknisi,
                'votingRadius' => $report->voting_radius ?? 20,
                'tanggal' => $report->created_at->format('d/m/Y'),
                'tglSpk' => $report->updated_at->format('d/m/Y'),
            ];
        });

        // Filter the region list if they are restricted
        $fakultas = Geofence::where('scope', 'Fakultas')->when($allowedNames !== null, function($q) use ($allowedNames) {
            $q->whereIn('nama', $allowedNames);
        })->get();
        $prodis = Geofence::where('scope', 'Prodi')->when($allowedNames !== null, function($q) use ($allowedNames) {
            $q->whereIn('nama', $allowedNames);
        })->get();

        return view('laporanmasuk', compact('reports', 'fakultas', 'prodis', 'activeTab', 'activeRegion', 'searchQuery', 'counts'));
    }

    public function rekapitulasi(Request $request)
    {
        $allowedNames = $request->user()->getAllowedGeofenceNames();

        $query = Report::orderBy('created_at', 'desc');
        if ($allowedNames !== null) {
            $query->whereIn('status_geofence', $allowedNames);
        }

        $reports = $query->get()->map(function ($report) {
            return $this->formatReport($report);
        });

        $fakultas = Geofence::where('scope', 'Fakultas')->when($allowedNames !== null, function($q) use ($allowedNames) {
            $q->whereIn('nama', $allowedNames);
        })->get();
        $prodis = Geofence::where('scope', 'Prodi')->when($allowedNames !== null, function($q) use ($allowedNames) {
            $q->whereIn('nama', $allowedNames);
        })->get();
        $categories = Category::orderBy('nama')->get(['id', 'nama', 'group']);

        return view('rekapitulasi', compact('reports', 'fakultas', 'prodis', 'categories'));
    }

    private function authorizeReport(Request $request, ?string $scope)
    {
        $allowedNames = $request->user()->getAllowedGeofenceNames();
        if ($allowedNames !== null && !in_array($scope, $allowedNames)) {
            abort(403, "Anda tidak memiliki akses untuk mengelola laporan di area {$scope}.");
        }
    }

    public function moderate(Request $request, Report $report)
    {
        $this->authorizeReport($request, $report->status_geofence);
        $request->validate([
            'keputusan' => 'required|in:publish,bypass,reject',
            'catatan' => 'nullable|string',
            'voting_radius' => 'nullable|integer|min:5|max:1000'
        ]);

        $keputusan = $request->input('keputusan');
        $catatan = $request->input('catatan');
        $votingRadius = $request->input('voting_radius', 100);

        if ($keputusan === 'reject') {
            $report->update([
                'status' => 'Ditolak',
                'catatan_moderasi' => $catatan
            ]);
            $message = 'Laporan telah ditolak.';
        } elseif ($keputusan === 'bypass') {
            $report->update([
                'status' => 'Perbaikan',
                'catatan_moderasi' => $catatan
            ]);
            $message = 'Laporan dibypass ke proses perbaikan.';
        } else {
            // publish
            $report->update([
                'status' => 'Voting',
                'catatan_moderasi' => $catatan,
                'voting_radius' => $votingRadius
            ]);
            $message = 'Laporan diterbitkan untuk voting publik.';
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'moderasi',
            'action' => "Triage laporan #{$report->id} (\"{$report->judul}\") menjadi status {$report->status}",
            'target_type' => Report::class,
            'target_id' => $report->id,
            'metadata' => [
                'keputusan' => $keputusan,
                'status' => $report->status,
                'catatan' => $catatan,
            ],
        ]);

        return response()->json([
            'message' => $message,
            'report' => $this->formatReport($report->fresh())
        ]);
    }

    public function updateBmn(Request $request, Report $report)
    {
        $this->authorizeReport($request, $report->status_geofence);

        $request->validate([
            'status' => 'required|in:Voting,Perbaikan,Selesai',
            'nomor_spk' => 'nullable|string',
            'catatan_teknisi' => 'nullable|string'
        ]);

        $report->update([
            'status' => $request->input('status'),
            'nomor_spk' => $request->input('nomor_spk'),
            'catatan_teknisi' => $request->input('catatan_teknisi')
        ]);

        $spkNote = $report->nomor_spk ? " (SPK: {$report->nomor_spk})" : '';
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'moderasi',
            'action' => "Memperbarui status BMN laporan #{$report->id} (\"{$report->judul}\") menjadi {$report->status}{$spkNote}",
            'target_type' => Report::class,
            'target_id' => $report->id,
            'metadata' => [
                'status' => $report->status,
                'nomor_spk' => $report->nomor_spk,
            ],
        ]);

        return response()->json([
            'message' => 'Status BMN berhasil diperbarui.',
            'report' => $this->formatReport($report->fresh())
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
        return [
            'id' => $report->id,
            'judul' => $report->judul,
            'subJudul' => 'Di ' . $report->lokasi_fisik,
            'kategori' => $report->kategori,
            'detailKategori' => $report->detail_kategori,
            'lokasiFisik' => $report->lokasi_fisik,
            'lat' => (float)$report->lat,
            'lng' => (float)$report->lng,
            'emailPelapor' => $report->email_pelapor,
            'namaPelapor' => $report->nama_pelapor,
            'nimPelapor' => $report->nim_pelapor,
            'rolePelapor' => $report->role_pelapor,
            'voting' => $report->voting,
            'status' => $report->status,
            'statusGeofence' => $report->status_geofence,
            'catatanPelapor' => $report->catatan_pelapor,
            'fotoUrl' => asset($report->foto_url),
            'nomorSPK' => $report->nomor_spk,
            'catatanTeknisi' => $report->catatan_teknisi,
            'votingRadius' => $report->voting_radius ?? 20,
            'tanggal' => $report->created_at->format('d/m/Y'),
            'tglSpk' => $report->updated_at->format('d/m/Y'),
        ];
    }
}
