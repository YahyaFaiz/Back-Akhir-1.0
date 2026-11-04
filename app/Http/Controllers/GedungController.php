<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Gedung;
use App\Models\Geofence;
use Illuminate\Http\Request;

class GedungController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $allowedNames = $user->getAllowedGeofenceNames();
        
        $query = Gedung::orderBy('created_at', 'desc');
        if ($allowedNames !== null) {
            $query->whereIn('scope', $allowedNames);
        }
        $gedungsData = $query->get();

        // Load UNTAN zone for frontend validation
        $untanZone = Geofence::where('scope', 'UNTAN')->first();
        
        $allowedGeofences = [];
        if ($user->isSuperAdmin()) {
            $allowedGeofences = Geofence::whereIn('scope', ['Fakultas', 'Prodi', 'UNTAN'])->get(['id', 'nama', 'scope']);
        } else {
            $allowedGeofences = Geofence::whereIn('nama', $allowedNames)->get(['id', 'nama', 'scope']);
        }

        return view('keloladatagedung', [
            'gedungsData' => $gedungsData,
            'untanZone' => $untanZone,
            'allowedGeofences' => $allowedGeofences,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'isAdminFakultas' => $user->isAdminFakultas(),
            'isAdminProdi' => $user->isAdminProdi(),
        ]);
    }

    private function authorizeGedung(Request $request, ?string $scope)
    {
        $allowedNames = $request->user()->getAllowedGeofenceNames();
        if ($allowedNames !== null && !in_array($scope, $allowedNames)) {
            abort(403, "Anda tidak memiliki akses untuk mengelola gedung di area {$scope}.");
        }
    }

    public function store(Request $request)
    {
        $validated = $this->validateAndCheckUntanZone($request);
        $this->authorizeGedung($request, $validated['scope'] ?? null);

        $gedung = Gedung::create($validated);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menambahkan gedung \"{$gedung->nama}\"",
            'target_type' => Gedung::class,
            'target_id' => $gedung->id,
        ]);

        return response()->json([
            'message' => 'Gedung berhasil disimpan',
            'gedung' => $gedung
        ]);
    }

    public function update(Request $request, Gedung $gedung)
    {
        $this->authorizeGedung($request, $gedung->scope);

        $validated = $this->validateAndCheckUntanZone($request);
        $this->authorizeGedung($request, $validated['scope'] ?? null);

        $gedung->update($validated);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Memperbarui gedung \"{$gedung->nama}\"",
            'target_type' => Gedung::class,
            'target_id' => $gedung->id,
        ]);

        return response()->json([
            'message' => 'Gedung berhasil diupdate',
            'gedung' => $gedung
        ]);
    }

    public function destroy(Request $request, Gedung $gedung)
    {
        $this->authorizeGedung($request, $gedung->scope);

        $gedungId = $gedung->id;
        $gedungNama = $gedung->nama;

        $gedung->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menghapus gedung \"{$gedungNama}\"",
            'target_type' => Gedung::class,
            'target_id' => $gedungId,
        ]);

        return response()->json(['message' => 'Gedung berhasil dihapus']);
    }

    private function validateAndCheckUntanZone(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'scope' => 'nullable|string|max:100',
            'geofence_id' => 'nullable|integer',
            'luas' => 'nullable|string|max:100',
            'coordinates' => 'required|array',
            'is_active' => 'boolean',
        ]);

        $untanZone = Geofence::where('scope', 'UNTAN')->first();

        if ($untanZone) {
            $untanPolygon = is_array($untanZone->coordinates) ? $untanZone->coordinates : json_decode($untanZone->coordinates, true);
            if ($untanPolygon) {
                foreach ($validated['coordinates'] as $point) {
                    if (!$this->pointInPolygon($point, $untanPolygon)) {
                        abort(422, 'Sebagian atau seluruh polygon gedung berada di luar zona kampus UNTAN.');
                    }
                }
            }
        }

        return $validated;
    }

    private function pointInPolygon($point, $polygon)
    {
        $x = $point[0]; // latitude
        $y = $point[1]; // longitude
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
}
