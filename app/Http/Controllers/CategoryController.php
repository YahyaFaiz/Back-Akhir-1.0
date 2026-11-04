<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\CategoryGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $groups = CategoryGroup::orderBy('name')->pluck('name')->toArray();
        $categories = Category::orderByDesc('created_at')->get();

        $categoriesData = $categories->map(function (Category $category) {
            return [
                'id' => $category->id,
                'icon' => $category->icon,
                'nama' => $category->nama,
                'group' => $category->group,
                'hint' => $category->hint ?? '',
                'subkategori' => $category->subkategori ?? [],
                'is_active' => $category->is_active,
            ];
        })->values();

        return view('kelolaketegori', [
            'groupsData' => $groups,
            'categoriesData' => $categoriesData,
        ]);
    }

    public function storeGroup(Request $request): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:category_groups,name'],
        ]);

        CategoryGroup::create(['name' => $validated['name']]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menambahkan kelompok group kategori \"{$validated['name']}\".",
            'target_type' => CategoryGroup::class,
            'target_id' => null,
        ]);

        return response()->json([
            'message' => 'Group berhasil ditambahkan.',
            'group' => $validated['name'],
        ], 201);
    }

    public function destroyGroup(Request $request, string $name): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        CategoryGroup::where('name', $name)->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menghapus kelompok group kategori \"{$name}\".",
            'target_type' => CategoryGroup::class,
            'target_id' => null,
        ]);

        return response()->json([
            'message' => 'Group berhasil dihapus.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'icon' => ['nullable', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:255'],
            'group' => ['required', 'string', 'max:255'],
            'hint' => ['nullable', 'string', 'max:255'],
            'subkategori' => ['nullable', 'array'],
            'subkategori.*.nama' => ['required', 'string', 'max:255'],
            'subkategori.*.allowManual' => ['boolean'],
            'subkategori.*.petunjuk' => ['nullable', 'string', 'max:500'],
        ]);

        // Default allowManual to false if missing
        if (!empty($validated['subkategori'])) {
            foreach ($validated['subkategori'] as &$sub) {
                $sub['allowManual'] = $sub['allowManual'] ?? false;
            }
        }

        $category = Category::create([
            'icon' => $validated['icon'] ?? '',
            'nama' => $validated['nama'],
            'group' => $validated['group'],
            'hint' => $validated['hint'],
            'subkategori' => $validated['subkategori'] ?? [],
            'is_active' => true,
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Menambahkan kategori \"{$category->nama}\".",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => 'Kategori berhasil disimpan.',
            'category' => [
                'id' => $category->id,
                'icon' => $category->icon,
                'nama' => $category->nama,
                'group' => $category->group,
                'hint' => $category->hint ?? '',
                'subkategori' => $category->subkategori,
                'is_active' => $category->is_active,
            ],
        ], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'icon' => ['nullable', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:255'],
            'group' => ['required', 'string', 'max:255'],
            'hint' => ['nullable', 'string', 'max:255'],
            'subkategori' => ['nullable', 'array'],
            'subkategori.*.nama' => ['required', 'string', 'max:255'],
            'subkategori.*.allowManual' => ['boolean'],
            'subkategori.*.petunjuk' => ['nullable', 'string', 'max:500'],
        ]);

        if (!empty($validated['subkategori'])) {
            foreach ($validated['subkategori'] as &$sub) {
                $sub['allowManual'] = $sub['allowManual'] ?? false;
            }
        }

        $category->update([
            'icon' => $validated['icon'] ?? ($category->icon ?? ''),
            'nama' => $validated['nama'],
            'group' => $validated['group'],
            'hint' => $validated['hint'],
            'subkategori' => $validated['subkategori'] ?? [],
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'aset',
            'action' => "Memperbarui kategori \"{$category->nama}\".",
            'target_type' => Category::class,
            'target_id' => $category->id,
        ]);

        return response()->json([
            'message' => 'Kategori berhasil diperbarui.',
            'category' => [
                'id' => $category->id,
                'icon' => $category->icon,
                'nama' => $category->nama,
                'group' => $category->group,
                'hint' => $category->hint ?? '',
                'subkategori' => $category->subkategori,
                'is_active' => $category->is_active,
            ],
        ]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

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
            'message' => 'Kategori berhasil dihapus.',
        ]);
    }
}
