<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Geofence;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Display the admin management page with data injected into Alpine.js.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $currentUser = $request->user();

        // ── Admins (scope-filtered + eager-loaded) ──────────────────────
        $admins = User::with(['faculty', 'studyProgram'])
            ->whereIn('role', User::ADMIN_ROLES)
            ->visibleTo($currentUser)
            ->orderBy('name')
            ->get();

        // ── Online detection via sessions table ─────────────────────────
        $onlineThreshold = now()->subMinutes(5)->getTimestamp();

        $onlineUserIds = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $onlineThreshold)
            ->pluck('user_id')
            ->unique()
            ->toArray();

        // ── Transform admins for Alpine.js ──────────────────────────────
        $adminsData = $admins->map(function (User $admin) use ($onlineUserIds) {
            $isOnline = in_array($admin->id, $onlineUserIds);
            $lastActive = '';

            if (! $isOnline && $admin->last_login_at) {
                $lastActive = $admin->last_login_at->diffForHumans();
            }

            return [
                'id' => $admin->id,
                'nama' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role_label,
                'roleKey' => $admin->role,
                'scopeLvl' => $admin->scope_label,
                'instansi' => $admin->instansi_label,
                'faculty_id' => $admin->faculty_id,
                'study_program_id' => $admin->study_program_id,
                'isOnline' => $isOnline,
                'lastActive' => $lastActive,
                'is_active' => $admin->is_active,
            ];
        })->values();

        // ── Faculties & study programs (scoped) ─────────────────────────
        $faculties = $this->getScopedFaculties($currentUser);
        $studyPrograms = $this->getScopedStudyPrograms($currentUser);

        // ── Assignable roles ────────────────────────────────────────────
        $assignableRoles = $this->getAssignableRoles($currentUser);

        // ── Activity logs (scoped) ──────────────────────────────────────
        $logsData = $this->getScopedLogs($currentUser);

        $allowedNames = $currentUser->getAllowedGeofenceNames();
        $geofenceCount = Geofence::where('is_active', true)
            ->when($allowedNames !== null, fn ($q) => $q->whereIn('nama', $allowedNames))
            ->count();

        return view('kelolaadmin', [
            'adminsData' => $adminsData,
            'faculties' => $faculties,
            'studyPrograms' => $studyPrograms,
            'assignableRoles' => $assignableRoles,
            'logsData' => $logsData,
            'geofenceCount' => $geofenceCount,
            'currentUser' => [
                'id' => $currentUser->id,
                'role' => $currentUser->role,
                'faculty_id' => $currentUser->faculty_id,
                'study_program_id' => $currentUser->study_program_id,
            ],
        ]);
    }

    /**
     * Store a new admin.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $currentUser = $request->user();
        $assignableRoles = $this->getAssignableRoles($currentUser);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'role' => ['required', 'string', Rule::in(array_keys($assignableRoles))],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'is_active' => ['boolean'],
        ]);

        $this->validateRoleScope($validated);
        $this->validateScopeBoundaries($currentUser, $validated);
        $this->validateStudyProgramBelongsToFaculty($validated);

        // Clear scope fields for Super Admin
        if ($validated['role'] === User::ROLE_SUPER_ADMIN) {
            $validated['faculty_id'] = null;
            $validated['study_program_id'] = null;
        }

        if ($validated['role'] === User::ROLE_ADMIN_FAKULTAS) {
            $validated['study_program_id'] = null;
        }

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'faculty_id' => $validated['faculty_id'] ?? null,
            'study_program_id' => $validated['study_program_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'email_verified_at' => now(),
        ]);

        $admin->load(['faculty', 'studyProgram']);

        ActivityLog::create([
            'user_id' => $currentUser->id,
            'category' => 'akses',
            'action' => "Mendaftarkan akun {$admin->name} sebagai {$admin->role_label}.",
            'target_type' => User::class,
            'target_id' => $admin->id,
        ]);

        return response()->json([
            'message' => 'Admin berhasil ditambahkan.',
            'admin' => $this->transformAdmin($admin),
        ], 201);
    }

    /**
     * Update an existing admin.
     */
    public function update(Request $request, User $admin): JsonResponse
    {
        Gate::authorize('update', $admin);

        $currentUser = $request->user();
        $assignableRoles = $this->getAssignableRoles($currentUser);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($admin->id)],
            'role' => ['required', 'string', Rule::in(array_keys($assignableRoles))],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'is_active' => ['boolean'],
        ];

        // Password is optional on update
        if ($request->filled('password')) {
            $rules['password'] = ['string', Password::defaults(), 'confirmed'];
        }

        $validated = $request->validate($rules);

        $this->validateRoleScope($validated);
        $this->validateScopeBoundaries($currentUser, $validated);
        $this->validateStudyProgramBelongsToFaculty($validated);

        // Clear scope fields for Super Admin
        if ($validated['role'] === User::ROLE_SUPER_ADMIN) {
            $validated['faculty_id'] = null;
            $validated['study_program_id'] = null;
        }

        if ($validated['role'] === User::ROLE_ADMIN_FAKULTAS) {
            $validated['study_program_id'] = null;
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'faculty_id' => $validated['faculty_id'] ?? null,
            'study_program_id' => $validated['study_program_id'] ?? null,
            'is_active' => $validated['is_active'] ?? $admin->is_active,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $admin->update($updateData);
        $admin->load(['faculty', 'studyProgram']);

        ActivityLog::create([
            'user_id' => $currentUser->id,
            'category' => 'akses',
            'action' => "Memperbarui data akun {$admin->name} ({$admin->role_label}).",
            'target_type' => User::class,
            'target_id' => $admin->id,
        ]);

        return response()->json([
            'message' => 'Admin berhasil diperbarui.',
            'admin' => $this->transformAdmin($admin),
        ]);
    }

    /**
     * Delete an admin.
     */
    public function destroy(Request $request, User $admin): JsonResponse
    {
        Gate::authorize('delete', $admin);

        $adminName = $admin->name;
        $admin->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'akses',
            'action' => "Menghapus akun admin {$adminName}.",
            'target_type' => User::class,
            'target_id' => null,
        ]);

        return response()->json(['message' => 'Admin berhasil dihapus.']);
    }

    /**
     * Toggle admin active status.
     */
    public function toggleStatus(Request $request, User $admin): JsonResponse
    {
        Gate::authorize('toggleStatus', $admin);

        $admin->update(['is_active' => ! $admin->is_active]);

        $status = $admin->is_active ? 'mengaktifkan' : 'menonaktifkan';

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'category' => 'akses',
            'action' => "Berhasil {$status} akun {$admin->name}.",
            'target_type' => User::class,
            'target_id' => $admin->id,
        ]);

        return response()->json([
            'message' => "Status admin berhasil diubah.",
            'is_active' => $admin->is_active,
        ]);
    }

    /**
     * Get study programs for a given faculty (for dynamic form dropdown).
     */
    public function studyProgramsByFaculty(Faculty $faculty): JsonResponse
    {
        $studyPrograms = $faculty->studyPrograms()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return response()->json($studyPrograms);
    }

    // ─── Private Helpers ────────────────────────────────────────────────

    /**
     * Validate that role-scope fields are consistent.
     * Admin Fakultas must have faculty_id, Admin Prodi must have both.
     *
     * @throws ValidationException
     */
    private function validateRoleScope(array $data): void
    {
        $role = $data['role'];

        if ($role === User::ROLE_ADMIN_FAKULTAS && empty($data['faculty_id'])) {
            throw ValidationException::withMessages([
                'faculty_id' => ['Fakultas wajib dipilih untuk Admin Fakultas.'],
            ]);
        }

        if ($role === User::ROLE_ADMIN_PRODI) {
            if (empty($data['faculty_id'])) {
                throw ValidationException::withMessages([
                    'faculty_id' => ['Fakultas wajib dipilih untuk Admin Prodi.'],
                ]);
            }
            if (empty($data['study_program_id'])) {
                throw ValidationException::withMessages([
                    'study_program_id' => ['Program Studi wajib dipilih untuk Admin Prodi.'],
                ]);
            }
        }
    }

    /**
     * Validate that the current user is allowed to assign the given role & scope.
     * Prevents privilege escalation and cross-scope assignment.
     *
     * @throws ValidationException
     */
    private function validateScopeBoundaries(User $currentUser, array $data): void
    {
        // Super Admin has no scope restrictions
        if ($currentUser->isSuperAdmin()) {
            return;
        }

        if ($currentUser->isAdminFakultas()) {
            // Admin Fakultas can only create Admin Prodi
            if ($data['role'] !== User::ROLE_ADMIN_PRODI) {
                throw ValidationException::withMessages([
                    'role' => ['Anda hanya dapat membuat akun Admin Prodi.'],
                ]);
            }

            // Must be within their own faculty
            if (! empty($data['faculty_id']) && (int) $data['faculty_id'] !== $currentUser->faculty_id) {
                throw ValidationException::withMessages([
                    'faculty_id' => ['Anda hanya dapat mengelola admin dalam Fakultas Anda.'],
                ]);
            }
        }
    }

    /**
     * Validate that the study_program_id belongs to the selected faculty_id.
     *
     * @throws ValidationException
     */
    private function validateStudyProgramBelongsToFaculty(array $data): void
    {
        if (empty($data['study_program_id']) || empty($data['faculty_id'])) {
            return;
        }

        $sp = StudyProgram::find($data['study_program_id']);
        if (! $sp || $sp->faculty_id !== (int) $data['faculty_id']) {
            throw ValidationException::withMessages([
                'study_program_id' => ['Program Studi tidak sesuai dengan Fakultas yang dipilih.'],
            ]);
        }
    }

    /**
     * Get the roles the current user is allowed to assign.
     *
     * @return array<string, string> role_key => role_label
     */
    private function getAssignableRoles(User $currentUser): array
    {
        if ($currentUser->isSuperAdmin()) {
            // Super Admin can assign all admin roles
            return User::ADMIN_ROLE_LABELS;
        }

        if ($currentUser->isAdminFakultas()) {
            return [User::ROLE_ADMIN_PRODI => User::ROLE_LABELS[User::ROLE_ADMIN_PRODI]];
        }

        return [];
    }

    /**
     * Get faculties visible to the current user.
     */
    private function getScopedFaculties(User $user): \Illuminate\Support\Collection
    {
        if ($user->isSuperAdmin()) {
            return Faculty::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
        }

        if ($user->isAdminFakultas()) {
            return Faculty::where('id', $user->faculty_id)
                ->where('is_active', true)
                ->get(['id', 'name', 'code']);
        }

        return collect();
    }

    /**
     * Get study programs visible to the current user.
     */
    private function getScopedStudyPrograms(User $user): \Illuminate\Support\Collection
    {
        if ($user->isSuperAdmin()) {
            return StudyProgram::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'faculty_id', 'name', 'code']);
        }

        if ($user->isAdminFakultas()) {
            return StudyProgram::where('faculty_id', $user->faculty_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'faculty_id', 'name', 'code']);
        }

        return collect();
    }

    /**
     * Get activity logs scoped to the current user's visible scope.
     */
    private function getScopedLogs(User $user, int $limit = 15): \Illuminate\Support\Collection
    {
        $query = ActivityLog::with('user')
            ->orderByDesc('created_at')
            ->limit($limit);

        if (! $user->isSuperAdmin()) {
            $visibleUserIds = User::visibleTo($user)->pluck('id');
            $query->where(function (Builder $q) use ($visibleUserIds) {
                $q->whereIn('user_id', $visibleUserIds)
                    ->orWhereNull('user_id');
            });
        }

        return $query->get()->map(function (ActivityLog $log) {
            $categoryConfig = match ($log->category) {
                'spasial' => [
                    'label' => 'Spasial',
                    'class' => 'bg-green-50 text-green-700 ring-green-600/20 dark:bg-green-500/10 dark:text-green-400',
                ],
                'aset' => [
                    'label' => 'Aset',
                    'class' => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-400',
                ],
                default => [
                    'label' => 'Akses',
                    'class' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400',
                ],
            };

            return [
                'id' => $log->id,
                'waktu' => $log->created_at->diffForHumans(),
                'kategori' => $categoryConfig['label'],
                'katClass' => $categoryConfig['class'],
                'user' => $log->user?->name ?? 'Sistem',
                'aksi' => $log->action,
            ];
        })->values();
    }

    /**
     * Transform a User model into the Alpine.js-compatible format.
     */
    private function transformAdmin(User $admin): array
    {
        $onlineThreshold = now()->subMinutes(5)->getTimestamp();
        $session = DB::table('sessions')
            ->where('user_id', $admin->id)
            ->where('last_activity', '>=', $onlineThreshold)
            ->first();

        $isOnline = (bool) $session;
        $lastActive = '';
        if (! $isOnline && $admin->last_login_at) {
            $lastActive = $admin->last_login_at->diffForHumans();
        }

        return [
            'id' => $admin->id,
            'nama' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role_label,
            'roleKey' => $admin->role,
            'scopeLvl' => $admin->scope_label,
            'instansi' => $admin->instansi_label,
            'faculty_id' => $admin->faculty_id,
            'study_program_id' => $admin->study_program_id,
            'isOnline' => $isOnline,
            'lastActive' => $lastActive,
            'is_active' => $admin->is_active,
        ];
    }


}
