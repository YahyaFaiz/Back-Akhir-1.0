<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_group_id', 'icon', 'nama', 'group', 'hint', 'subkategori', 'is_active'])]
class Category extends Model
{
    use HasFactory;

    public const AREA_INDOOR = 'Indoor';

    public const AREA_OUTDOOR = 'Outdoor';

    public const AREA_TYPES = [
        self::AREA_INDOOR,
        self::AREA_OUTDOOR,
    ];

    /**
     * Old room-based category group names removed in the streamlined taxonomy.
     *
     * @var array<int, string>
     */
    public const LEGACY_GROUPS = [
        'Ruang Kuliah / Kelas',
        'Laboratorium / Studio',
        'Fasilitas Umum / Servis',
        'Ruang Kantor / Administrasi',
        'Area Luar / Outdoor Gedung',
        'Fasilitas Kelas',
        'Fasilitas Gedung',
    ];

    /**
     * Old archive category names replaced by the consolidated 6-category taxonomy.
     *
     * @var array<int, string>
     */
    public const LEGACY_CATEGORY_NAMES = [
        'Perabotan & Inventaris Kelas',
        'Multimedia & Kelistrikan Kelas',
        'Fisik & Bangunan Ruang Kelas',
        'Komputer & Alat Praktikum',
        'AC Lab & Utilitas Laboratorium',
        'Perabotan & Keselamatan Lab (K3)',
        'Toilet & Sanitasi Gedung',
        'Koridor, Tangga & Hall Gedung',
        'Fasilitas Ruang Dosen & Prodi',
        'Ruang Tata Usaha (TU) & Administrasi',
        'Ruang Senat, Rapat & Ruang Sidang',
        'Area Parkiran & Akses Luar Gedung',
        'Taman Gedung, Papan Arah & Penerangan Luar',
        'Fasilitas Kelas',
        'Kelistrikan & Pencahayaan',
        'Sanitasi & Infrastruktur',
        'Listrik, Lampu & AC',
        'Perabotan Ruangan',
        'Fisik Bangunan (Indoor)',
        'Toilet & Air (Sanitasi)',
        'Area Luar (Outdoor)',
    ];

    protected function casts(): array
    {
        return [
            'category_group_id' => 'integer',
            'subkategori' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function categoryGroup(): BelongsTo
    {
        return $this->belongsTo(CategoryGroup::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public static function isOutdoorGroup(?string $group, ?string $categoryName = null): bool
    {
        $g = mb_strtolower(trim((string) ($group ?? '')));
        if ($g !== '') {
            return $g === 'outdoor'
                || str_contains($g, 'outdoor')
                || str_contains($g, 'area luar');
        }

        $c = mb_strtolower(trim((string) ($categoryName ?? '')));

        return $c !== '' && (str_contains($c, 'outdoor') || str_contains($c, 'area luar'));
    }

    public function isOutdoor(): bool
    {
        return self::isOutdoorGroup($this->group, $this->nama);
    }

    public function isLegacy(): bool
    {
        $g = trim((string) ($this->group ?? ''));
        if ($g === '') {
            return false;
        }

        foreach (self::AREA_TYPES as $areaType) {
            if (strcasecmp($g, $areaType) === 0) {
                return false;
            }
        }

        return true;
    }

    public function getAreaTypeAttribute(): string
    {
        return $this->isOutdoor() ? self::AREA_OUTDOOR : self::AREA_INDOOR;
    }

    /**
     * Return normalized damage object (subkategori) list belonging to this category.
     *
     * @return array<int, array{nama: string, is_active: bool}>
     */
    public function normalizedObjects(): array
    {
        $raw = is_array($this->subkategori) ? $this->subkategori : [];
        $objects = [];
        $seenLower = [];

        foreach ($raw as $item) {
            if (is_string($item)) {
                $name = trim($item);
                $isActive = true;
                $allowManual = false;
            } elseif (is_array($item)) {
                $name = trim((string) ($item['nama'] ?? $item['name'] ?? ''));
                $isActive = array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true;
                $allowManual = (bool) ($item['allowManual'] ?? $item['allow_manual'] ?? false);
            } else {
                continue;
            }

            if ($name === '') {
                continue;
            }

            if ($allowManual || strcasecmp($name, 'Lainnya (Sebutkan)') === 0) {
                continue;
            }

            $key = mb_strtolower($name);
            if (isset($seenLower[$key])) {
                continue;
            }

            $seenLower[$key] = true;
            $objects[] = [
                'nama' => $name,
                'is_active' => $isActive,
            ];
        }

        return $objects;
    }

    /**
     * Return only active damage objects for this category.
     *
     * @return array<int, array{nama: string, is_active: bool}>
     */
    public function activeObjects(): array
    {
        return array_values(array_filter(
            $this->normalizedObjects(),
            fn (array $obj): bool => $obj['is_active'] === true
        ));
    }

    /**
     * Return active object names for validation and chip rendering.
     *
     * @return array<int, string>
     */
    public function activeObjectNames(): array
    {
        return array_map(
            fn (array $obj): string => $obj['nama'],
            $this->activeObjects()
        );
    }

    /**
     * Resolve canonical active object name if $objectName belongs to this category and is active.
     */
    public function resolveActiveObjectName(?string $objectName): ?string
    {
        $needle = mb_strtolower(trim((string) ($objectName ?? '')));
        if ($needle === '') {
            return null;
        }

        foreach ($this->activeObjects() as $obj) {
            if (mb_strtolower($obj['nama']) === $needle) {
                return $obj['nama'];
            }
        }

        return null;
    }
}
