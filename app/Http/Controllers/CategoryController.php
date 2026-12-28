<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\CategoryGroup;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private function authorizeSuperAdmin(Request $request): void
    {
        if (! $request->user()?->isSuperAdmin()) {
            abort(403, 'Hanya Super Administrator yang memiliki akses untuk mengelola kategori.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $usageMaps = $this->buildReportUsageMaps();
        $categories = Category::orderBy('id')->get();

        $categoriesData = $categories->map(function (Category $category) use ($usageMaps): array {
            return $this->formatCategoryPayload($category, $usageMaps);
        })->values();

        return view('kelolaketegori', [
            'areaTypes' => Category::AREA_TYPES,
            'categoriesData' => $categoriesData,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'icon' => ['nullable', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:150'],
            'area_type' => ['nullable', 'string', Rule::in(Category::AREA_TYPES)],
            'group' => ['nullable', 'string', Rule::in(Category::AREA_TYPES)],
            'hint' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'initial_objects' => ['nullable', 'string', 'max:1000'],
            'objects' => ['nullable', 'array'],
            'objects.*.nama' => ['required_with:objects', 'string', 'max:100'],
            'objects.*.is_active' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max' => 'Nama kategori maksimal 150 karakter.',
            'area_type.in' => 'Tipe area harus berupa Indoor atau Outdoor.',
            'group.in' => 'Tipe area harus berupa Indoor atau Outdoor.',
        ]);

        $nama = trim($validated['nama']);
        if ($nama === '') {
            return response()->json([
                'message' => 'Nama kategori tidak boleh kosong.',
            ], 422);
        }

        $areaType = $validated['area_type'] ?? $validated['group'] ?? Category::AREA_INDOOR;

        $duplicateExists = Category::query()
            ->get()
            ->contains(fn (Category $c): bool => mb_strtolower(trim($c->nama)) === mb_strtolower($nama));

        if ($duplicateExists) {
            return response()->json([
                'message' => "Kategori \"{$nama}\" sudah terdaftar.",
            ], 422);
        }

        $categoryGroup = CategoryGroup::firstOrCreate(['name' => $areaType]);

        $objects = [];
        $seenLower = [];

        if (! empty($validated['objects']) && is_array($validated['objects'])) {
            foreach ($validated['objects'] as $objItem) {
                $objName = trim((string) ($objItem['nama'] ?? ''));
                if ($objName === '') {
                    continue;
                }
                $lower = mb_strtolower($objName);
                if (isset($seenLower[$lower])) {
                    continue;
                }
                $seenLower[$lower] = true;
                $objects[] = [
                    'nama' => $objName,
                    'is_active' => array_key_exists('is_active', $objItem) ? (bool) $objItem['is_active'] : true,
                ];
            }
        } elseif (! empty($validated['initial_objects'])) {
            $parts = preg_split('/[,;\r\n]+/u', (string) $validated['initial_objects']) ?: [];
            foreach ($parts as $part) {
                $objName = trim($part);
                if ($objName === '' || mb_strlen($objName) > 100) {
                    continue;
                }
                $lower = mb_strtolower($objName);
                if (isset($seenLower[$lower])) {
                    continue;
                }
                $seenLower[$lower] = true;
                $objects[] = [
                    'nama' => $objName,
                    'is_active' => true,
                ];
            }
        }

        $category = Category::create([
            'category_group_id' => $categoryGroup->id,
            'icon' => trim((string) ($validated['icon'] ?? '')),
            'nama' => $nama,
            'group' => $areaType,
            'hint' => isset($validated['hint']) ? trim((string) $validated['hint']) : null,
            'subkategori' => $objects,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menambahkan kategori \"{$category->nama}\" ({$areaType}).",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => "Kategori \"{$category->nama}\" berhasil ditambahkan.",
            'category' => $this->formatCategoryPayload($category, $this->buildReportUsageMaps()),
        ], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'icon' => ['nullable', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:150'],
            'area_type' => ['nullable', 'string', Rule::in(Category::AREA_TYPES)],
            'group' => ['nullable', 'string', Rule::in(Category::AREA_TYPES)],
            'hint' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max' => 'Nama kategori maksimal 150 karakter.',
            'area_type.in' => 'Tipe area harus berupa Indoor atau Outdoor.',
            'group.in' => 'Tipe area harus berupa Indoor atau Outdoor.',
        ]);

        $nama = trim($validated['nama']);
        if ($nama === '') {
            return response()->json([
                'message' => 'Nama kategori tidak boleh kosong.',
            ], 422);
        }

        $areaType = $validated['area_type']
            ?? $validated['group']
            ?? $category->area_type;

        $duplicateExists = Category::where('id', '!=', $category->id)
            ->get()
            ->contains(fn (Category $c): bool => mb_strtolower(trim($c->nama)) === mb_strtolower($nama));

        if ($duplicateExists) {
            return response()->json([
                'message' => "Nama kategori \"{$nama}\" sudah digunakan oleh kategori lain.",
            ], 422);
        }

        $categoryGroup = CategoryGroup::firstOrCreate(['name' => $areaType]);

        $updatePayload = [
            'category_group_id' => $categoryGroup->id,
            'icon' => array_key_exists('icon', $validated)
                ? trim((string) ($validated['icon'] ?? ''))
                : ($category->icon ?? ''),
            'nama' => $nama,
            'group' => $areaType,
            'hint' => array_key_exists('hint', $validated)
                ? trim((string) ($validated['hint'] ?? ''))
                : $category->hint,
            'subkategori' => $category->normalizedObjects(),
        ];

        if (array_key_exists('is_active', $validated)) {
            $updatePayload['is_active'] = (bool) $validated['is_active'];
        }

        $category->update($updatePayload);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Memperbarui kategori \"{$category->nama}\" ({$areaType}).",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => 'Kategori berhasil diperbarui.',
            'category' => $this->formatCategoryPayload($category->fresh(), $this->buildReportUsageMaps()),
        ]);
    }

    public function toggleStatus(Request $request, Category $category): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $nextStatus = ! $category->is_active;
        $categoryGroup = CategoryGroup::firstOrCreate(['name' => $category->area_type]);

        $category->update([
            'category_group_id' => $categoryGroup->id,
            'is_active' => $nextStatus,
            'group' => $category->area_type,
            'subkategori' => $category->normalizedObjects(),
        ]);

        $verb = $nextStatus ? 'Mengaktifkan' : 'Menonaktifkan';
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "{$verb} kategori \"{$category->nama}\".",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => $nextStatus
                ? "Kategori \"{$category->nama}\" diaktifkan."
                : "Kategori \"{$category->nama}\" dinonaktifkan.",
            'category' => $this->formatCategoryPayload($category->fresh(), $this->buildReportUsageMaps()),
        ]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $referencedCount = $this->countReportsForCategory($category);
        if ($referencedCount > 0) {
            return response()->json([
                'message' => "Kategori \"{$category->nama}\" tercatat pada {$referencedCount} laporan. Silakan nonaktifkan kategori ini agar histori laporan tetap terjaga.",
            ], 422);
        }

        $nama = $category->nama;
        $category->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menghapus kategori \"{$nama}\".",
            'target_type' => Category::class,
            'target_id' => null,
        ]);

        return response()->json([
            'message' => "Kategori \"{$nama}\" berhasil dihapus.",
        ]);
    }

    public function storeObject(Request $request, Category $category): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama objek kerusakan wajib diisi.',
            'nama.max' => 'Input objek kerusakan maksimal 500 karakter.',
        ]);

        $rawInput = trim($validated['nama']);
        if ($rawInput === '') {
            return response()->json([
                'message' => 'Nama objek kerusakan tidak boleh kosong.',
            ], 422);
        }

        $parts = preg_split('/[,;\r\n]+/u', $rawInput) ?: [];
        $candidates = [];
        foreach ($parts as $part) {
            $clean = trim($part);
            if ($clean === '') {
                continue;
            }
            if (mb_strlen($clean) > 100) {
                return response()->json([
                    'message' => "Nama objek \"{$clean}\" melebihi batas 100 karakter.",
                ], 422);
            }
            $candidates[] = $clean;
        }

        if (empty($candidates)) {
            return response()->json([
                'message' => 'Nama objek kerusakan tidak boleh kosong.',
            ], 422);
        }

        $objects = $category->normalizedObjects();
        $existingLower = [];
        foreach ($objects as $existingObj) {
            $existingLower[mb_strtolower($existingObj['nama'])] = true;
        }

        $addedNames = [];
        foreach ($candidates as $candidate) {
            $lower = mb_strtolower($candidate);
            if (isset($existingLower[$lower])) {
                if (count($candidates) === 1) {
                    return response()->json([
                        'message' => "Objek \"{$candidate}\" sudah ada pada kategori \"{$category->nama}\".",
                    ], 422);
                }

                continue;
            }

            $existingLower[$lower] = true;
            $objects[] = [
                'nama' => $candidate,
                'is_active' => true,
            ];
            $addedNames[] = $candidate;
        }

        if (empty($addedNames)) {
            return response()->json([
                'message' => 'Seluruh objek yang dimasukkan sudah ada pada kategori ini.',
            ], 422);
        }

        $category->update([
            'subkategori' => array_values($objects),
        ]);

        $summaryLabel = count($addedNames) === 1
            ? "\"{$addedNames[0]}\""
            : (count($addedNames) . ' objek (' . implode(', ', $addedNames) . ')');

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menambahkan objek {$summaryLabel} pada kategori \"{$category->nama}\".",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => count($addedNames) === 1
                ? "Objek \"{$addedNames[0]}\" ditambahkan."
                : count($addedNames) . ' objek kerusakan berhasil ditambahkan.',
            'category' => $this->formatCategoryPayload($category->fresh(), $this->buildReportUsageMaps()),
        ], 201);
    }

    public function updateObject(Request $request, Category $category, int $objectIndex): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'target_category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ], [
            'nama.required' => 'Nama objek kerusakan wajib diisi.',
            'nama.max' => 'Nama objek kerusakan maksimal 100 karakter.',
            'target_category_id.exists' => 'Kategori tujuan tidak ditemukan.',
        ]);

        $objects = $category->normalizedObjects();
        if (! isset($objects[$objectIndex])) {
            return response()->json([
                'message' => 'Data objek tidak ditemukan pada kategori ini.',
            ], 404);
        }

        $newName = trim($validated['nama']);
        if ($newName === '') {
            return response()->json([
                'message' => 'Nama objek kerusakan tidak boleh kosong.',
            ], 422);
        }

        $oldObj = $objects[$objectIndex];
        $nextActive = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : (bool) $oldObj['is_active'];

        $targetCatId = isset($validated['target_category_id'])
            ? (int) $validated['target_category_id']
            : (int) $category->id;

        // Pindah kategori induk
        if ($targetCatId !== (int) $category->id) {
            $targetCategory = Category::findOrFail($targetCatId);
            $targetObjects = $targetCategory->normalizedObjects();

            foreach ($targetObjects as $tObj) {
                if (mb_strtolower($tObj['nama']) === mb_strtolower($newName)) {
                    return response()->json([
                        'message' => "Objek \"{$newName}\" sudah terdaftar pada kategori \"{$targetCategory->nama}\".",
                    ], 422);
                }
            }

            array_splice($objects, $objectIndex, 1);
            $targetObjects[] = [
                'nama' => $newName,
                'is_active' => $nextActive,
            ];

            $category->update(['subkategori' => array_values($objects)]);
            $targetCategory->update(['subkategori' => array_values($targetObjects)]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'category' => 'aset',
                'action' => "Memindahkan objek \"{$newName}\" dari kategori \"{$category->nama}\" ke \"{$targetCategory->nama}\".",
                'target_type' => Category::class,
                'target_id' => $targetCategory->id,
            ]);

            $usageMaps = $this->buildReportUsageMaps();

            return response()->json([
                'message' => "Objek \"{$newName}\" dipindahkan ke \"{$targetCategory->nama}\".",
                'category' => $this->formatCategoryPayload($category->fresh(), $usageMaps),
                'target_category' => $this->formatCategoryPayload($targetCategory->fresh(), $usageMaps),
            ]);
        }

        // Tetap pada kategori induk yang sama
        foreach ($objects as $idx => $existingObj) {
            if ($idx !== $objectIndex && mb_strtolower($existingObj['nama']) === mb_strtolower($newName)) {
                return response()->json([
                    'message' => "Objek \"{$newName}\" sudah ada pada kategori \"{$category->nama}\".",
                ], 422);
            }
        }

        $objects[$objectIndex] = [
            'nama' => $newName,
            'is_active' => $nextActive,
        ];

        $category->update([
            'subkategori' => array_values($objects),
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Memperbarui objek \"{$newName}\" pada kategori \"{$category->nama}\".",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => "Objek \"{$newName}\" diperbarui.",
            'category' => $this->formatCategoryPayload($category->fresh(), $this->buildReportUsageMaps()),
        ]);
    }

    public function toggleObjectStatus(Request $request, Category $category, int $objectIndex): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $objects = $category->normalizedObjects();
        if (! isset($objects[$objectIndex])) {
            return response()->json([
                'message' => 'Data objek tidak ditemukan pada kategori ini.',
            ], 404);
        }

        $nextStatus = ! $objects[$objectIndex]['is_active'];
        $objects[$objectIndex]['is_active'] = $nextStatus;
        $objName = $objects[$objectIndex]['nama'];

        $category->update([
            'subkategori' => array_values($objects),
        ]);

        $verb = $nextStatus ? 'Mengaktifkan' : 'Menonaktifkan';
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "{$verb} objek \"{$objName}\" pada kategori \"{$category->nama}\".",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => $nextStatus
                ? "Objek \"{$objName}\" diaktifkan."
                : "Objek \"{$objName}\" dinonaktifkan.",
            'category' => $this->formatCategoryPayload($category->fresh(), $this->buildReportUsageMaps()),
        ]);
    }

    public function destroyObject(Request $request, Category $category, int $objectIndex): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $objects = $category->normalizedObjects();
        if (! isset($objects[$objectIndex])) {
            return response()->json([
                'message' => 'Data objek tidak ditemukan pada kategori ini.',
            ], 404);
        }

        $objName = $objects[$objectIndex]['nama'];
        $usedByReports = $this->countReportsForObject($category, $objName);

        if ($usedByReports > 0) {
            return response()->json([
                'message' => "Objek \"{$objName}\" tercatat pada {$usedByReports} laporan. Silakan nonaktifkan saja agar histori laporan tetap terjaga.",
            ], 422);
        }

        array_splice($objects, $objectIndex, 1);

        $category->update([
            'subkategori' => array_values($objects),
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menghapus objek \"{$objName}\" dari kategori \"{$category->nama}\".",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => "Objek \"{$objName}\" dihapus.",
            'category' => $this->formatCategoryPayload($category->fresh(), $this->buildReportUsageMaps()),
        ]);
    }

    /**
     * Build case-insensitive report usage counters per category and per (category, object).
     *
     * @return array{by_id: array<int, int>, by_category: array<string, int>, by_object_id: array<string, int>, by_object: array<string, int>}
     */
    private function buildReportUsageMaps(): array
    {
        $rows = Report::query()
            ->select('category_id', 'kategori', 'detail_kategori', DB::raw('COUNT(*) as total'))
            ->groupBy('category_id', 'kategori', 'detail_kategori')
            ->get();

        $byId = [];
        $byCategory = [];
        $byObjectId = [];
        $byObject = [];

        foreach ($rows as $row) {
            $catId = $row->category_id !== null ? (int) $row->category_id : null;
            $catKey = mb_strtolower(trim((string) ($row->kategori ?? '')));
            $objKey = mb_strtolower(trim((string) ($row->detail_kategori ?? '')));
            $count = (int) ($row->total ?? 0);

            if ($catId !== null) {
                $byId[$catId] = ($byId[$catId] ?? 0) + $count;
                if ($objKey !== '') {
                    $pairIdKey = $catId . '::' . $objKey;
                    $byObjectId[$pairIdKey] = ($byObjectId[$pairIdKey] ?? 0) + $count;
                }
            } elseif ($catKey !== '') {
                $byCategory[$catKey] = ($byCategory[$catKey] ?? 0) + $count;
                if ($objKey !== '') {
                    $pairKey = $catKey . '::' . $objKey;
                    $byObject[$pairKey] = ($byObject[$pairKey] ?? 0) + $count;
                }
            }
        }

        return [
            'by_id' => $byId,
            'by_category' => $byCategory,
            'by_object_id' => $byObjectId,
            'by_object' => $byObject,
        ];
    }

    private function countReportsForCategory(Category $category): int
    {
        $target = mb_strtolower(trim((string) $category->nama));

        return Report::query()
            ->where(function ($query) use ($category, $target): void {
                $query->where('category_id', $category->id);
                if ($target !== '') {
                    $query->orWhere(function ($legacyQuery) use ($target): void {
                        $legacyQuery->whereNull('category_id')
                            ->whereRaw('LOWER(TRIM(kategori)) = ?', [$target]);
                    });
                }
            })
            ->count();
    }

    private function countReportsForObject(Category $category, string $objectName): int
    {
        $catTarget = mb_strtolower(trim((string) $category->nama));
        $objTarget = mb_strtolower(trim($objectName));
        if ($objTarget === '') {
            return 0;
        }

        return Report::query()
            ->whereRaw('LOWER(TRIM(detail_kategori)) = ?', [$objTarget])
            ->where(function ($query) use ($category, $catTarget): void {
                $query->where('category_id', $category->id);
                if ($catTarget !== '') {
                    $query->orWhere(function ($legacyQuery) use ($catTarget): void {
                        $legacyQuery->whereNull('category_id')
                            ->whereRaw('LOWER(TRIM(kategori)) = ?', [$catTarget]);
                    });
                }
            })
            ->count();
    }

    /**
     * Format a Category record and its child damage objects for the Kelola Kategori page.
     *
     * @param  array{by_id: array<int, int>, by_category: array<string, int>, by_object_id: array<string, int>, by_object: array<string, int>}  $usageMaps
     * @return array<string, mixed>
     */
    private function formatCategoryPayload(Category $category, array $usageMaps): array
    {
        $catKey = mb_strtolower(trim((string) $category->nama));
        $catReportsCount = ($usageMaps['by_id'][$category->id] ?? 0)
            + ($usageMaps['by_category'][$catKey] ?? 0);

        $normalizedObjects = $category->normalizedObjects();
        $formattedObjects = [];

        foreach ($normalizedObjects as $index => $obj) {
            $objKey = mb_strtolower($obj['nama']);
            $pairIdKey = $category->id . '::' . $objKey;
            $pairKey = $catKey . '::' . $objKey;
            $formattedObjects[] = [
                'index' => $index,
                'nama' => $obj['nama'],
                'is_active' => (bool) $obj['is_active'],
                'reports_count' => ($usageMaps['by_object_id'][$pairIdKey] ?? 0)
                    + ($usageMaps['by_object'][$pairKey] ?? 0),
            ];
        }

        return [
            'id' => $category->id,
            'category_group_id' => $category->category_group_id,
            'icon' => $category->icon ?? '',
            'nama' => $category->nama,
            'area_type' => $category->area_type,
            'group' => $category->area_type,
            'is_outdoor' => $category->isOutdoor(),
            'hint' => $category->hint ?? '',
            'is_active' => (bool) $category->is_active,
            'reports_count' => $catReportsCount,
            'objects' => $formattedObjects,
        ];
    }
}
