<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Geofence;
use App\Models\StudyProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GeofenceController extends Controller
{
    /**
     * Display the pemetaan wilayah page with geofence data injected into Alpine.js.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $allowedNames = $user->getAllowedGeofenceNames();
        
        $query = Geofence::orderByDesc('created_at');
        if ($allowedNames !== null) {
            $query->whereIn('nama', $allowedNames);
        }
        $geofences = $query->get();

        $geofencesData = $geofences->map(function (Geofence $geofence) {
            return [
                'id' => $geofence->id,
                'nama' => $geofence->nama,
                'scope' => $geofence->scope,
                'luas' => $geofence->luas,
                'coordinates' => $geofence->coordinates ?? [],
                'is_active' => $geofence->is_active,
            ];
        })->values();

        $allowedScopesData = [];
        if ($user->isSuperAdmin()) {
            $allowedScopesData = [
                'UNTAN' => ['Kawasan Universitas Tanjungpura (UNTAN)'],
                'Fakultas' => Faculty::where('is_active', true)->orderBy('name')->pluck('name')->values()->toArray(),
                'Prodi' => StudyProgram::where('is_active', true)->orderBy('name')->pluck('name')->values()->toArray(),
            ];
        } elseif ($user->isAdminFakultas()) {
            $fakultasName = $user->faculty?->name;
            $prodiNames = $user->faculty ? $user->faculty->studyPrograms()->pluck('name')->toArray() : [];
            $allowedScopesData = [
                'Fakultas' => $fakultasName ? [$fakultasName] : [],
                'Prodi' => $prodiNames,
            ];
        } elseif ($user->isAdminProdi()) {
            $prodiName = $user->studyProgram?->name;
            $allowedScopesData = [
                'Prodi' => $prodiName ? [$prodiName] : [],
            ];
        }

        return view('pemetaanwilayah', [
            'geofencesData' => $geofencesData,
            'allowedScopesData' => $allowedScopesData,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'isAdminFakultas' => $user->isAdminFakultas(),
            'isAdminProdi' => $user->isAdminProdi(),
        ]);
    }

    /**
     * Check authorization for geofence CRUD based on role and scope.
     */
    private function authorizeGeofence(Request $request, string $nama, string $scope)
    {
        $user = $request->user();

        // 1. Validate Scope based on Role
        if ($user->isAdminFakultas() && $scope === Geofence::SCOPE_UNTAN) {
            abort(403, "Anda tidak memiliki akses untuk mengelola wilayah tingkat UNTAN.");
        }

        if ($user->isAdminProdi() && in_array($scope, [Geofence::SCOPE_UNTAN, Geofence::SCOPE_FAKULTAS])) {
            abort(403, "Anda hanya memiliki akses untuk mengelola wilayah tingkat Prodi.");
        }

        // 2. Validate Nama (Target Area) based on Scope rules
        $allowedNames = $user->getAllowedGeofenceNames();
        if ($allowedNames !== null && !in_array($nama, $allowedNames)) {
            abort(403, "Anda tidak memiliki akses untuk mengelola wilayah {$nama}.");
        }
    }

    /**
     * Store a new geofence polygon.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'string', Rule::in(Geofence::SCOPES)],
            'luas' => ['required', 'string', 'max:100'],
            'coordinates' => ['required', 'array', 'min:3'],
            'coordinates.*' => ['array', 'size:2'],
            'coordinates.*.0' => ['required', 'numeric'],
            'coordinates.*.1' => ['required', 'numeric'],
        ]);

        $this->authorizeGeofence($request, $validated['nama'], $validated['scope']);

        $geofence = Geofence::create([
            'nama' => $validated['nama'],
            'scope' => $validated['scope'],
            'luas' => $validated['luas'],
            'coordinates' => $validated['coordinates'],
            'is_active' => true,
            'user_id' => $request->user()->id,
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'spasial',
            'action' => "Menambahkan geofence \"{$geofence->nama}\" (Scope: {$geofence->scope}).",
            'target_type' => Geofence::class,
            'target_id' => $geofence->id,
        ]);

        return response()->json([
            'message' => 'Geofence berhasil disimpan.',
            'geofence' => [
                'id' => $geofence->id,
                'nama' => $geofence->nama,
                'scope' => $geofence->scope,
                'luas' => $geofence->luas,
                'coordinates' => $geofence->coordinates,
                'is_active' => $geofence->is_active,
            ],
        ], 201);
    }

    /**
     * Update an existing geofence polygon.
     */
    public function update(Request $request, Geofence $geofence): JsonResponse
    {
        $this->authorizeGeofence($request, $geofence->nama, $geofence->scope);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'string', Rule::in(Geofence::SCOPES)],
            'luas' => ['required', 'string', 'max:100'],
            'coordinates' => ['required', 'array', 'min:3'],
            'coordinates.*' => ['array', 'size:2'],
            'coordinates.*.0' => ['required', 'numeric'],
            'coordinates.*.1' => ['required', 'numeric'],
        ]);

        // If they try to change the name or scope, check authorization for the new values too
        $this->authorizeGeofence($request, $validated['nama'], $validated['scope']);

        $geofence->update([
            'nama' => $validated['nama'],
            'scope' => $validated['scope'],
            'luas' => $validated['luas'],
            'coordinates' => $validated['coordinates'],
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'spasial',
            'action' => "Memperbarui geofence \"{$geofence->nama}\" (Scope: {$geofence->scope}).",
            'target_type' => Geofence::class,
            'target_id' => $geofence->id,
        ]);

        return response()->json([
            'message' => 'Geofence berhasil diperbarui.',
            'geofence' => [
                'id' => $geofence->id,
                'nama' => $geofence->nama,
                'scope' => $geofence->scope,
                'luas' => $geofence->luas,
                'coordinates' => $geofence->coordinates,
                'is_active' => $geofence->is_active,
            ],
        ]);
    }

    /**
     * Delete a geofence polygon.
     */
    public function destroy(Request $request, Geofence $geofence): JsonResponse
    {
        $this->authorizeGeofence($request, $geofence->nama, $geofence->scope);

        $namaGeofence = $geofence->nama;
        $scopeGeofence = $geofence->scope;

        $geofence->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'spasial',
            'action' => "Menghapus geofence \"{$namaGeofence}\" (Scope: {$scopeGeofence}).",
            'target_type' => Geofence::class,
            'target_id' => null,
        ]);

        return response()->json([
            'message' => 'Geofence berhasil dihapus.',
        ]);
    }
}
