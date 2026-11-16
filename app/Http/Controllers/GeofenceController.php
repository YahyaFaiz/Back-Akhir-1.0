<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Gedung;
use App\Models\Geofence;
use App\Models\StudyProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

        // Sync existing Gedung records that already have valid polygon coordinates into Geofence (scope = Gedung)
        $this->syncGedungPolygonsToGeofences($user->id);

        // Preload hierarchy maps
        $faculties = Faculty::where('is_active', true)->orderBy('name')->get();
        $studyPrograms = StudyProgram::with('faculty')->where('is_active', true)->orderBy('name')->get();
        $gedungs = Gedung::orderBy('nama')->get();

        $prodiParentMap = [];
        foreach ($studyPrograms as $sp) {
            $prodiParentMap[$sp->name] = $sp->faculty?->name ?? 'Kawasan Universitas Tanjungpura (UNTAN)';
        }

        $gedungByName = $gedungs->keyBy('nama');

        // Load all geofences
        $allGeofences = Geofence::orderByDesc('created_at')->get();

        // Filter geofences visible & manageable in the user's scope, while keeping parent boundaries as reference
        $geofencesData = collect();
        $referencePolygonsData = collect();

        foreach ($allGeofences as $geofence) {
            $enriched = $this->formatGeofencePayload($geofence, $prodiParentMap, $gedungByName, $allowedNames);

            if ($enriched['can_edit']) {
                $geofencesData->push($enriched);
            } else {
                // Include UNTAN and parent Fakultas boundaries as read-only reference layers on the map
                if (in_array($geofence->scope, [Geofence::SCOPE_UNTAN, Geofence::SCOPE_FAKULTAS], true)) {
                    $referencePolygonsData->push($enriched);
                }
            }
        }

        $allowedScopesData = [];
        $parentOptionsData = [];

        if ($user->isSuperAdmin()) {
            $facultyNames = $faculties->pluck('name')->values()->toArray();
            $prodiNames = $studyPrograms->pluck('name')->values()->toArray();
            $gedungNames = $gedungs->pluck('nama')->values()->toArray();
            $untanNames = $allGeofences->where('scope', Geofence::SCOPE_UNTAN)->pluck('nama')->values()->toArray();

            $allowedScopesData = [
                Geofence::SCOPE_UNTAN => null,
                Geofence::SCOPE_FAKULTAS => $facultyNames,
                Geofence::SCOPE_PRODI => $prodiNames,
                Geofence::SCOPE_GEDUNG => $gedungNames,
            ];

            $parentOptionsData = array_values(array_unique(array_merge(
                ['Kawasan Universitas Tanjungpura (UNTAN)'],
                $untanNames,
                $facultyNames,
                $prodiNames
            )));
        } elseif ($user->isAdminFakultas()) {
            $fakultasName = $user->faculty?->name;
            $prodiNames = $user->faculty ? $user->faculty->studyPrograms()->where('is_active', true)->orderBy('name')->pluck('name')->values()->toArray() : [];
            $scopedTargets = array_values(array_filter(array_merge([$fakultasName], $prodiNames)));
            $gedungNames = $gedungs->whereIn('scope', $scopedTargets)->pluck('nama')->values()->toArray();

            $allowedScopesData = [
                Geofence::SCOPE_FAKULTAS => $fakultasName ? [$fakultasName] : [],
                Geofence::SCOPE_PRODI => $prodiNames,
                Geofence::SCOPE_GEDUNG => $gedungNames,
            ];

            $parentOptionsData = $scopedTargets;
        } elseif ($user->isAdminProdi()) {
            $prodiName = $user->studyProgram?->name;
            $scopedTargets = $prodiName ? [$prodiName] : [];
            $gedungNames = $gedungs->whereIn('scope', $scopedTargets)->pluck('nama')->values()->toArray();

            $allowedScopesData = [
                Geofence::SCOPE_PRODI => $scopedTargets,
                Geofence::SCOPE_GEDUNG => $gedungNames,
            ];

            $parentOptionsData = $scopedTargets;
        }

        $gedungMasterList = $gedungs->map(fn (Gedung $g) => [
            'id' => $g->id,
            'kode' => $g->kode,
            'nama' => $g->nama,
            'deskripsi' => $g->deskripsi,
            'scope' => $g->scope,
            'geofence_id' => $g->geofence_id,
        ])->values();

        return view('pemetaanwilayah', [
            'geofencesData' => $geofencesData->values(),
            'referencePolygonsData' => $referencePolygonsData->values(),
            'allowedScopesData' => $allowedScopesData,
            'parentOptionsData' => $parentOptionsData,
            'prodiParentMap' => $prodiParentMap,
            'gedungMasterList' => $gedungMasterList,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'isAdminFakultas' => $user->isAdminFakultas(),
            'isAdminProdi' => $user->isAdminProdi(),
        ]);
    }

    /**
     * Sync Gedung records that have valid polygon coordinates into Geofence table (scope = Gedung).
     */
    private function syncGedungPolygonsToGeofences(?int $defaultUserId = null): void
    {
        $gedungsWithPolygon = Gedung::where('is_active', true)->get();

        foreach ($gedungsWithPolygon as $gedung) {
            $coords = is_array($gedung->coordinates) ? $gedung->coordinates : [];
            if (count($coords) < 3) {
                continue;
            }

            $exists = Geofence::where('scope', Geofence::SCOPE_GEDUNG)
                ->where('nama', $gedung->nama)
                ->exists();

            if (!$exists) {
                Geofence::create([
                    'nama' => $gedung->nama,
                    'scope' => Geofence::SCOPE_GEDUNG,
                    'luas' => $gedung->luas ?: '0 m²',
                    'coordinates' => $coords,
                    'is_active' => true,
                    'user_id' => $defaultUserId,
                ]);
            }
        }
    }

    /**
     * Format a Geofence model with hierarchy & metadata for the frontend.
     */
    private function formatGeofencePayload(
        Geofence $geofence,
        array $prodiParentMap,
        $gedungByName,
        ?array $allowedNames
    ): array {
        $parentNama = null;
        $kode = null;
        $deskripsi = null;
        $geofenceIdRef = null;
        $gedungId = null;

        if ($geofence->scope === Geofence::SCOPE_UNTAN) {
            $parentNama = 'Induk Utama Kampus';
        } elseif ($geofence->scope === Geofence::SCOPE_FAKULTAS) {
            $parentNama = 'Kawasan Universitas Tanjungpura (UNTAN)';
        } elseif ($geofence->scope === Geofence::SCOPE_PRODI) {
            $parentNama = $prodiParentMap[$geofence->nama] ?? 'Kawasan Universitas Tanjungpura (UNTAN)';
        } elseif ($geofence->scope === Geofence::SCOPE_GEDUNG) {
            /** @var Gedung|null $gedung */
            $gedung = $gedungByName->get($geofence->nama);
            $parentNama = $gedung?->scope ?: 'Kawasan Universitas Tanjungpura (UNTAN)';
            $kode = $gedung?->kode;
            $deskripsi = $gedung?->deskripsi;
            $geofenceIdRef = $gedung?->geofence_id;
            $gedungId = $gedung?->id;
        }

        $canEdit = true;
        if ($allowedNames !== null) {
            if ($geofence->scope === Geofence::SCOPE_UNTAN) {
                $canEdit = false;
            } elseif ($geofence->scope === Geofence::SCOPE_GEDUNG) {
                $canEdit = in_array($parentNama, $allowedNames, true) || in_array($geofence->nama, $allowedNames, true);
            } else {
                $canEdit = in_array($geofence->nama, $allowedNames, true);
            }
        }

        return [
            'id' => $geofence->id,
            'nama' => $geofence->nama,
            'scope' => $geofence->scope,
            'luas' => $geofence->luas,
            'coordinates' => $geofence->coordinates ?? [],
            'is_active' => (bool) $geofence->is_active,
            'parent_nama' => $parentNama,
            'kode' => $kode,
            'deskripsi' => $deskripsi,
            'geofence_id' => $geofenceIdRef,
            'gedung_id' => $gedungId,
            'can_edit' => $canEdit,
        ];
    }

    /**
     * Check authorization for geofence CRUD based on role and scope.
     */
    private function authorizeGeofence(Request $request, string $nama, string $scope, ?string $parentNama = null): void
    {
        $user = $request->user();

        if ($user->isAdminFakultas() && $scope === Geofence::SCOPE_UNTAN) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola wilayah tingkat UNTAN.');
        }

        if ($user->isAdminProdi() && in_array($scope, [Geofence::SCOPE_UNTAN, Geofence::SCOPE_FAKULTAS], true)) {
            abort(403, 'Anda hanya memiliki akses untuk mengelola wilayah tingkat Prodi dan Gedung di cakupan Anda.');
        }

        $allowedNames = $user->getAllowedGeofenceNames();
        if ($allowedNames !== null) {
            if ($scope === Geofence::SCOPE_GEDUNG) {
                $existingGedungScope = Gedung::where('nama', $nama)->value('scope');
                $targetParent = $parentNama ?: $existingGedungScope;

                if (!$targetParent || !in_array($targetParent, $allowedNames, true)) {
                    abort(403, "Anda tidak memiliki akses untuk mengelola gedung pada wilayah induk {$targetParent}.");
                }
            } else {
                if (!in_array($nama, $allowedNames, true)) {
                    abort(403, "Anda tidak memiliki akses untuk mengelola wilayah {$nama}.");
                }
            }
        }
    }

    /**
     * Store a new geofence polygon.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePolygonPayload($request);

        $this->authorizeGeofence(
            $request,
            $validated['nama'],
            $validated['scope'],
            $validated['parent_nama'] ?? null
        );

        $geofence = Geofence::create([
            'nama' => $validated['nama'],
            'scope' => $validated['scope'],
            'luas' => $validated['luas'],
            'coordinates' => $validated['coordinates'],
            'is_active' => true,
            'user_id' => $request->user()->id,
        ]);

        if ($geofence->scope === Geofence::SCOPE_GEDUNG) {
            $this->syncGeofenceToGedung($geofence, $validated);
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'spasial',
            'action' => "Menambahkan geofence \"{$geofence->nama}\" (Scope: {$geofence->scope}).",
            'target_type' => Geofence::class,
            'target_id' => $geofence->id,
        ]);

        return response()->json([
            'message' => 'Polygon wilayah berhasil disimpan.',
            'geofence' => $this->buildSingleGeofenceResponse($geofence),
        ], 201);
    }

    /**
     * Update an existing geofence polygon.
     */
    public function update(Request $request, Geofence $geofence): JsonResponse
    {
        $existingParent = $geofence->scope === Geofence::SCOPE_GEDUNG
            ? Gedung::where('nama', $geofence->nama)->value('scope')
            : null;

        $this->authorizeGeofence($request, $geofence->nama, $geofence->scope, $existingParent);

        $validated = $this->validatePolygonPayload($request, $geofence->id);

        $this->authorizeGeofence(
            $request,
            $validated['nama'],
            $validated['scope'],
            $validated['parent_nama'] ?? $existingParent
        );

        $oldNama = $geofence->nama;
        $oldScope = $geofence->scope;

        $geofence->update([
            'nama' => $validated['nama'],
            'scope' => $validated['scope'],
            'luas' => $validated['luas'],
            'coordinates' => $validated['coordinates'],
        ]);

        if ($geofence->scope === Geofence::SCOPE_GEDUNG) {
            $this->syncGeofenceToGedung($geofence, $validated, $oldNama);
        } elseif ($oldScope === Geofence::SCOPE_GEDUNG && $geofence->scope !== Geofence::SCOPE_GEDUNG) {
            // Preserve Gedung master record if scope changed, clearing only its polygon
            Gedung::where('nama', $oldNama)->update([
                'coordinates' => [],
                'luas' => '0 m²',
            ]);
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'spasial',
            'action' => "Memperbarui geofence \"{$geofence->nama}\" (Scope: {$geofence->scope}).",
            'target_type' => Geofence::class,
            'target_id' => $geofence->id,
        ]);

        return response()->json([
            'message' => 'Polygon wilayah berhasil diperbarui.',
            'geofence' => $this->buildSingleGeofenceResponse($geofence),
        ]);
    }

    /**
     * Delete a geofence polygon without deleting master records (Faculty, StudyProgram, Gedung).
     */
    public function destroy(Request $request, Geofence $geofence): JsonResponse
    {
        $existingParent = $geofence->scope === Geofence::SCOPE_GEDUNG
            ? Gedung::where('nama', $geofence->nama)->value('scope')
            : null;

        $this->authorizeGeofence($request, $geofence->nama, $geofence->scope, $existingParent);

        $namaGeofence = $geofence->nama;
        $scopeGeofence = $geofence->scope;
        $geofenceId = $geofence->id;

        if ($scopeGeofence === Geofence::SCOPE_GEDUNG) {
            // Do NOT delete the master Gedung record; only clear its polygon geometry so master building data stays safe
            Gedung::where('nama', $namaGeofence)->update([
                'coordinates' => [],
                'luas' => '0 m²',
            ]);
        } else {
            // Detach any child Gedung referencing this geofence_id without deleting the Gedung, Faculty, or StudyProgram
            Gedung::where('geofence_id', $geofenceId)->update([
                'geofence_id' => null,
            ]);
        }

        $geofence->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'spasial',
            'action' => "Menghapus geofence \"{$namaGeofence}\" (Scope: {$scopeGeofence}).",
            'target_type' => Geofence::class,
            'target_id' => null,
        ]);

        return response()->json([
            'message' => "Polygon wilayah \"{$namaGeofence}\" berhasil dihapus tanpa menghapus data master induk.",
        ]);
    }

    /**
     * Synchronize a Gedung-scoped Geofence with the Gedungs table.
     */
    private function syncGeofenceToGedung(Geofence $geofence, array $validated, ?string $oldNama = null): void
    {
        $lookupName = $oldNama ?: $geofence->nama;
        $existingGedung = Gedung::where('nama', $lookupName)->first()
            ?? Gedung::where('nama', $geofence->nama)->first();

        $parentNama = $validated['parent_nama']
            ?? $existingGedung?->scope
            ?? 'Kawasan Universitas Tanjungpura (UNTAN)';

        $parentGeofence = Geofence::whereIn('scope', [Geofence::SCOPE_UNTAN, Geofence::SCOPE_FAKULTAS, Geofence::SCOPE_PRODI])
            ->where('nama', $parentNama)
            ->first();

        $kode = $validated['kode']
            ?? $existingGedung?->kode
            ?? ('GDG-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $geofence->nama), 0, 5) ?: 'UNTAN'));

        $payload = [
            'nama' => $geofence->nama,
            'kode' => $kode,
            'deskripsi' => $validated['deskripsi'] ?? $existingGedung?->deskripsi,
            'scope' => $parentNama,
            'geofence_id' => $parentGeofence?->id ?? $existingGedung?->geofence_id,
            'luas' => $geofence->luas,
            'coordinates' => $geofence->coordinates,
            'is_active' => true,
        ];

        if ($existingGedung) {
            $existingGedung->update($payload);
        } else {
            Gedung::create($payload);
        }
    }

    /**
     * Build formatted single geofence payload for JSON responses.
     */
    private function buildSingleGeofenceResponse(Geofence $geofence): array
    {
        $prodiParentMap = StudyProgram::with('faculty')
            ->get()
            ->mapWithKeys(fn (StudyProgram $sp) => [$sp->name => $sp->faculty?->name ?? 'Kawasan Universitas Tanjungpura (UNTAN)'])
            ->toArray();

        $gedungByName = Gedung::where('nama', $geofence->nama)->get()->keyBy('nama');

        return $this->formatGeofencePayload($geofence, $prodiParentMap, $gedungByName, null);
    }

    /**
     * Validate polygon request payload, geometry integrity, parent hierarchy, duplicates, and same-layer overlap.
     */
    private function validatePolygonPayload(Request $request, ?int $ignoreGeofenceId = null): array
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'string', Rule::in(Geofence::SCOPES)],
            'luas' => ['required', 'string', 'max:100'],
            'coordinates' => ['required', 'array', 'min:3'],
            'coordinates.*' => ['required', 'array', 'size:2'],
            'coordinates.*.0' => ['required', 'numeric', 'between:-90,90'],
            'coordinates.*.1' => ['required', 'numeric', 'between:-180,180'],
            'parent_nama' => ['nullable', 'string', 'max:255'],
            'kode' => ['nullable', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama.required' => 'Nama atau identitas wilayah wajib dipilih/diisi.',
            'scope.required' => 'Jenis layer wilayah wajib dipilih.',
            'scope.in' => 'Jenis layer wilayah harus salah satu dari: UNTAN, Fakultas, Prodi, atau Gedung.',
            'coordinates.required' => 'Koordinat polygon tidak boleh kosong.',
            'coordinates.min' => 'Polygon wajib memiliki minimal 3 titik sudut.',
        ]);

        $validated['nama'] = trim($validated['nama']);
        $scope = $validated['scope'];

        // 1. Normalize vertices (remove consecutive duplicate points & closing duplicate vertex)
        $coords = $this->normalizeCoordinates($validated['coordinates']);
        if (count($coords) < 3) {
            throw ValidationException::withMessages([
                'coordinates' => ['Polygon tidak valid: wajib memiliki minimal 3 titik koordinat unik yang membentuk area.'],
            ]);
        }
        $validated['coordinates'] = $coords;

        // 2. Check non-zero polygon area (not collinear / degenerate)
        $area = abs($this->calculateSignedArea($coords));
        if ($area < 1e-12) {
            throw ValidationException::withMessages([
                'coordinates' => ['Bentuk polygon tidak valid: titik-titik koordinat membentuk garis lurus atau memiliki luas nol.'],
            ]);
        }

        // 3. Check self-intersection
        if ($this->hasSelfIntersection($coords)) {
            throw ValidationException::withMessages([
                'coordinates' => ['Bentuk polygon tidak valid: garis tepi polygon tidak boleh saling berpotongan (self-intersection).'],
            ]);
        }

        // 4. Validate parent relationship according to territory layer
        if ($scope === Geofence::SCOPE_UNTAN) {
            $validated['parent_nama'] = 'Induk Utama Kampus';
        } elseif ($scope === Geofence::SCOPE_FAKULTAS) {
            $facultyExists = Faculty::where('name', $validated['nama'])->exists();
            if (!$facultyExists) {
                throw ValidationException::withMessages([
                    'nama' => ["Data induk Fakultas \"{$validated['nama']}\" tidak ditemukan di database master."],
                ]);
            }
            $validated['parent_nama'] = 'Kawasan Universitas Tanjungpura (UNTAN)';
        } elseif ($scope === Geofence::SCOPE_PRODI) {
            $prodi = StudyProgram::with('faculty')->where('name', $validated['nama'])->first();
            if (!$prodi || !$prodi->faculty) {
                throw ValidationException::withMessages([
                    'nama' => ["Data induk Program Studi \"{$validated['nama']}\" atau relasi Fakultas induknya tidak ditemukan."],
                ]);
            }
            $validated['parent_nama'] = $prodi->faculty->name;
        } elseif ($scope === Geofence::SCOPE_GEDUNG) {
            $existingGedung = Gedung::where('nama', $validated['nama'])->first();
            $parentNama = !empty($validated['parent_nama'])
                ? trim($validated['parent_nama'])
                : ($existingGedung?->scope ?: null);

            if (!$parentNama) {
                $allowed = $request->user()->getAllowedGeofenceNames();
                $parentNama = !empty($allowed) ? $allowed[0] : 'Kawasan Universitas Tanjungpura (UNTAN)';
            }

            $validParent = $parentNama === 'Kawasan Universitas Tanjungpura (UNTAN)'
                || Faculty::where('name', $parentNama)->exists()
                || StudyProgram::where('name', $parentNama)->exists()
                || Geofence::whereIn('scope', [Geofence::SCOPE_UNTAN, Geofence::SCOPE_FAKULTAS, Geofence::SCOPE_PRODI])->where('nama', $parentNama)->exists();

            if (!$validParent) {
                throw ValidationException::withMessages([
                    'parent_nama' => ["Wilayah induk gedung \"{$parentNama}\" tidak valid."],
                ]);
            }

            $validated['parent_nama'] = $parentNama;
        }

        // 5. Prevent unintended duplicate polygon in the same layer
        $duplicateQuery = Geofence::where('scope', $scope)
            ->whereRaw('LOWER(TRIM(nama)) = ?', [ mb_strtolower($validated['nama']) ]);

        if ($ignoreGeofenceId !== null) {
            $duplicateQuery->where('id', '!=', $ignoreGeofenceId);
        }

        if ($duplicateQuery->exists()) {
            throw ValidationException::withMessages([
                'nama' => ["Polygon untuk wilayah \"{$validated['nama']}\" pada layer {$scope} sudah ada. Silakan pilih dan edit polygon tersebut."],
            ]);
        }

        // 6. Boundary containment validation: Fakultas, Prodi, and Gedung must be inside UNTAN zone (if UNTAN polygon exists)
        if ($scope !== Geofence::SCOPE_UNTAN) {
            $untanPolygons = Geofence::where('scope', Geofence::SCOPE_UNTAN)
                ->where('is_active', true)
                ->get()
                ->map(fn (Geofence $g) => $this->normalizeCoordinates(is_array($g->coordinates) ? $g->coordinates : []))
                ->filter(fn (array $poly) => count($poly) >= 3)
                ->values();

            if ($untanPolygons->isNotEmpty()) {
                foreach ($coords as $point) {
                    $insideAnyUntan = false;
                    foreach ($untanPolygons as $untanPoly) {
                        // Allow 0.00025 deg (~25m) tolerance for vertices snapped right along the campus perimeter
                        if ($this->pointInOrNearPolygon($point, $untanPoly, 0.00025)) {
                            $insideAnyUntan = true;
                            break;
                        }
                    }

                    if (!$insideAnyUntan) {
                        throw ValidationException::withMessages([
                            'coordinates' => ["Sebagian atau seluruh titik koordinat polygon {$scope} berada di luar batas wilayah utama Kampus UNTAN."],
                        ]);
                    }
                }
            }
        }

        // 7. Same-layer overlap check (prevent accidental overlap between polygons on the SAME layer)
        $sameLayerGeofences = Geofence::where('scope', $scope)
            ->where('is_active', true)
            ->when($ignoreGeofenceId !== null, fn ($q) => $q->where('id', '!=', $ignoreGeofenceId))
            ->get();

        foreach ($sameLayerGeofences as $other) {
            $otherCoords = $this->normalizeCoordinates(is_array($other->coordinates) ? $other->coordinates : []);
            if (count($otherCoords) < 3) {
                continue;
            }

            if ($this->polygonsInteriorOverlap($coords, $otherCoords)) {
                throw ValidationException::withMessages([
                    'coordinates' => ["Polygon bertumpukan (overlap) dengan polygon \"{$other->nama}\" pada layer {$scope}. Pastikan batas wilayah pada layer yang sama tidak saling tumpang tindih."],
                ]);
            }
        }

        return $validated;
    }

    /**
     * Normalize polygon coordinates: strip consecutive duplicates and closing vertex if identical to first.
     *
     * @param  array<int, array<int, float|int|string>>  $rawCoords
     * @return array<int, array{0: float, 1: float}>
     */
    private function normalizeCoordinates(array $rawCoords): array
    {
        $cleaned = [];
        foreach ($rawCoords as $pt) {
            if (!is_array($pt) || count($pt) < 2) {
                continue;
            }
            $lat = (float) $pt[0];
            $lng = (float) $pt[1];

            if (!empty($cleaned)) {
                $prev = $cleaned[count($cleaned) - 1];
                if (abs($prev[0] - $lat) < 1e-9 && abs($prev[1] - $lng) < 1e-9) {
                    continue;
                }
            }
            $cleaned[] = [$lat, $lng];
        }

        if (count($cleaned) > 1) {
            $first = $cleaned[0];
            $last = $cleaned[count($cleaned) - 1];
            if (abs($first[0] - $last[0]) < 1e-9 && abs($first[1] - $last[1]) < 1e-9) {
                array_pop($cleaned);
            }
        }

        return $cleaned;
    }

    /**
     * Compute signed area of a polygon ring using the Shoelace formula.
     */
    private function calculateSignedArea(array $coords): float
    {
        $n = count($coords);
        if ($n < 3) {
            return 0.0;
        }

        $sum = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $sum += ($coords[$i][0] * $coords[$j][1]) - ($coords[$j][0] * $coords[$i][1]);
        }

        return $sum * 0.5;
    }

    /**
     * Check whether a polygon ring has any self-intersecting non-adjacent edges.
     */
    private function hasSelfIntersection(array $coords): bool
    {
        $n = count($coords);
        if ($n < 4) {
            return false;
        }

        for ($i = 0; $i < $n; $i++) {
            $a1 = $coords[$i];
            $a2 = $coords[($i + 1) % $n];

            for ($j = $i + 2; $j < $n; $j++) {
                // Skip adjacent edges (including first & last edge sharing vertex 0)
                if ($i === 0 && $j === $n - 1) {
                    continue;
                }

                $b1 = $coords[$j];
                $b2 = $coords[($j + 1) % $n];

                if ($this->segmentsIntersect($a1, $a2, $b1, $b2, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check whether two polygons in the same layer have overlapping interiors (allowing shared/snapped boundaries).
     */
    private function polygonsInteriorOverlap(array $polyA, array $polyB): bool
    {
        $nA = count($polyA);
        $nB = count($polyB);

        // 1. Bounding box quick reject
        [$minLatA, $maxLatA, $minLngA, $maxLngA] = $this->getBoundingBox($polyA);
        [$minLatB, $maxLatB, $minLngB, $maxLngB] = $this->getBoundingBox($polyB);

        if ($maxLatA <= $minLatB + 1e-7 || $maxLatB <= $minLatA + 1e-7 ||
            $maxLngA <= $minLngB + 1e-7 || $maxLngB <= $minLngA + 1e-7) {
            return false;
        }

        // 2. Check if any edge of A properly crosses any edge of B (excluding shared vertices/touching borders)
        for ($i = 0; $i < $nA; $i++) {
            $a1 = $polyA[$i];
            $a2 = $polyA[($i + 1) % $nA];

            for ($j = 0; $j < $nB; $j++) {
                $b1 = $polyB[$j];
                $b2 = $polyB[($j + 1) % $nB];

                if ($this->segmentsIntersect($a1, $a2, $b1, $b2, false)) {
                    return true;
                }
            }
        }

        // 3. Check if any vertex of A is strictly inside B (not on B's boundary within snap tolerance)
        foreach ($polyA as $ptA) {
            if ($this->pointStrictlyInPolygon($ptA, $polyB, 1e-6)) {
                return true;
            }
        }

        // 4. Check if any vertex of B is strictly inside A
        foreach ($polyB as $ptB) {
            if ($this->pointStrictlyInPolygon($ptB, $polyA, 1e-6)) {
                return true;
            }
        }

        // 5. Check polygon centroids (handles identical polygons sharing exact same vertices)
        $centroidA = $this->getPolygonCentroid($polyA);
        if ($this->pointStrictlyInPolygon($centroidA, $polyB, 1e-6)) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether two line segments AB and CD intersect.
     * When $includeTouch is false, only proper interior crossings return true (shared endpoints/boundaries are ignored).
     */
    private function segmentsIntersect(array $a, array $b, array $c, array $d, bool $includeTouch = false): bool
    {
        $eps = 1e-9;

        $o1 = $this->orientation($a, $b, $c);
        $o2 = $this->orientation($a, $b, $d);
        $o3 = $this->orientation($c, $d, $a);
        $o4 = $this->orientation($c, $d, $b);

        if (!$includeTouch) {
            // If segments share an endpoint, do not count as proper crossing
            if ($this->pointsEqual($a, $c, 1e-7) || $this->pointsEqual($a, $d, 1e-7) ||
                $this->pointsEqual($b, $c, 1e-7) || $this->pointsEqual($b, $d, 1e-7)) {
                return false;
            }

            return (($o1 > $eps && $o2 < -$eps) || ($o1 < -$eps && $o2 > $eps))
                && (($o3 > $eps && $o4 < -$eps) || ($o3 < -$eps && $o4 > $eps));
        }

        if ((($o1 > $eps && $o2 < -$eps) || ($o1 < -$eps && $o2 > $eps)) &&
            (($o3 > $eps && $o4 < -$eps) || ($o3 < -$eps && $o4 > $eps))) {
            return true;
        }

        if (abs($o1) <= $eps && $this->onSegment($a, $c, $b)) {
            return true;
        }
        if (abs($o2) <= $eps && $this->onSegment($a, $d, $b)) {
            return true;
        }
        if (abs($o3) <= $eps && $this->onSegment($c, $a, $d)) {
            return true;
        }
        if (abs($o4) <= $eps && $this->onSegment($c, $b, $d)) {
            return true;
        }

        return false;
    }

    private function orientation(array $p, array $q, array $r): float
    {
        return ($q[0] - $p[0]) * ($r[1] - $p[1]) - ($q[1] - $p[1]) * ($r[0] - $p[0]);
    }

    private function onSegment(array $p, array $q, array $r): bool
    {
        return $q[0] <= max($p[0], $r[0]) + 1e-9 && $q[0] >= min($p[0], $r[0]) - 1e-9 &&
               $q[1] <= max($p[1], $r[1]) + 1e-9 && $q[1] >= min($p[1], $r[1]) - 1e-9;
    }

    private function pointsEqual(array $p1, array $p2, float $tol = 1e-8): bool
    {
        return abs($p1[0] - $p2[0]) <= $tol && abs($p1[1] - $p2[1]) <= $tol;
    }

    private function getBoundingBox(array $poly): array
    {
        $lats = array_column($poly, 0);
        $lngs = array_column($poly, 1);

        return [min($lats), max($lats), min($lngs), max($lngs)];
    }

    private function getPolygonCentroid(array $poly): array
    {
        $n = count($poly);
        $latSum = 0.0;
        $lngSum = 0.0;
        foreach ($poly as $pt) {
            $latSum += $pt[0];
            $lngSum += $pt[1];
        }

        return [$latSum / $n, $lngSum / $n];
    }

    /**
     * Check if a point is inside or within $tolerance degrees of a polygon's boundary.
     */
    private function pointInOrNearPolygon(array $point, array $polygon, float $tolerance = 0.0002): bool
    {
        if ($this->pointInPolygon($point, $polygon)) {
            return true;
        }

        $n = count($polygon);
        for ($i = 0; $i < $n; $i++) {
            $a = $polygon[$i];
            $b = $polygon[($i + 1) % $n];
            if ($this->distancePointToSegment($point, $a, $b) <= $tolerance) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if a point is strictly inside a polygon (not on its edges within $borderTolerance).
     */
    private function pointStrictlyInPolygon(array $point, array $polygon, float $borderTolerance = 1e-6): bool
    {
        $n = count($polygon);
        for ($i = 0; $i < $n; $i++) {
            $a = $polygon[$i];
            $b = $polygon[($i + 1) % $n];
            if ($this->distancePointToSegment($point, $a, $b) <= $borderTolerance) {
                return false;
            }
        }

        return $this->pointInPolygon($point, $polygon);
    }

    /**
     * Ray-casting point-in-polygon check.
     */
    private function pointInPolygon(array $point, array $polygon): bool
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

            if (($yi > $y) !== ($yj > $y)) {
                if (abs($yj - $yi) < 1e-12) {
                    continue;
                }
                $intersect = $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi;
                if ($intersect) {
                    $inside = !$inside;
                }
            }
        }

        return $inside;
    }

    /**
     * Minimum Euclidean distance in degree space from point P to segment AB.
     */
    private function distancePointToSegment(array $p, array $a, array $b): float
    {
        $dx = $b[0] - $a[0];
        $dy = $b[1] - $a[1];
        $lenSq = ($dx * $dx) + ($dy * $dy);

        if ($lenSq < 1e-16) {
            return hypot($p[0] - $a[0], $p[1] - $a[1]);
        }

        $t = (($p[0] - $a[0]) * $dx + ($p[1] - $a[1]) * $dy) / $lenSq;
        $t = max(0.0, min(1.0, $t));

        $projX = $a[0] + $t * $dx;
        $projY = $a[1] + $t * $dy;

        return hypot($p[0] - $projX, $p[1] - $projY);
    }
}
