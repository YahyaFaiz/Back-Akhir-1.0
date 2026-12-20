<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Gedung;
use App\Models\Report;
use App\Models\ReportVote;

class DuplicateReportDetectionService
{
    public const CANDIDATE_WINDOW_DAYS = 60;

    public const DUPLICATE_SCORE_THRESHOLD = 65;

    public const MAX_CANDIDATES = 3;

    public const WEIGHT_SUBCATEGORY = 35;

    public const WEIGHT_LOCATION = 25;

    public const WEIGHT_FLOOR_ROOM = 25;

    public const WEIGHT_GPS = 10;

    public const WEIGHT_TITLE = 5;

    public const PENALTY_DIFFERENT_ROOM_OR_FLOOR = -40;

    public const PENALTY_DIFFERENT_BUILDING = -35;

    public const PENALTY_DIFFERENT_OBJECT = -45;

    public const PENALTY_CONFLICTING_POSITION_OR_UNIT = -35;

    public const INDOOR_FALLBACK_GPS_METERS = 35.0;

    public const OUTDOOR_TIGHT_GPS_METERS = 15.0;

    public const OUTDOOR_MAX_GPS_METERS = 20.0;

    public const ALLOWED_FLOORS = [
        'Dasar / Lantai 1',
        'Lantai 2',
        'Lantai 3',
        'Lantai 4',
        'Lantai 5',
        'Basement / Lantai Bawah',
        'Lantai Lainnya',
    ];

    /**
     * Common Indonesian stopwords / conjunctions ignored during title keyword matching.
     * Positional words (depan, belakang, kiri, kanan, etc.) are intentionally preserved.
     *
     * @var array<int, string>
     */
    private const TITLE_STOPWORDS = [
        'di', 'ke', 'dari', 'dan', 'atau', 'yang', 'pada', 'untuk', 'dengan',
        'oleh', 'karena', 'saat', 'ketika', 'ini', 'itu', 'tersebut', 'ada',
        'adalah', 'nya', 'sangat', 'sudah', 'masih', 'sedang', 'belum', 'agak',
        'terlalu', 'bagian', 'sebelah', 'sisi', 'arah', 'ruang', 'ruangan',
        'gedung', 'fakultas', 'prodi', 'jurusan', 'kampus', 'untan', 'lantai',
        'lt', 'kelas', 'area', 'fasilitas', 'mohon', 'tolong', 'segera',
    ];

    /**
     * Canonical facility object groups to recognize identical physical objects
     * even when one reporter uses manual "Lainnya" input.
     *
     * @var array<string, array<int, string>>
     */
    private const OBJECT_SYNONYM_GROUPS = [
        'ac' => ['ac', 'pendingin', 'air conditioner', 'blower ac'],
        'proyektor' => ['proyektor', 'projector', 'infocus', 'layar proyektor'],
        'lampu_taman' => ['lampu taman', 'penerangan outdoor', 'lampu jalan'],
        'lampu' => ['lampu', 'penerangan', 'bohlam', 'neon'],
        'stopkontak' => ['stopkontak', 'sakelar', 'saklar', 'colokan', 'panel listrik', 'mcb'],
        'audio' => ['audio', 'sound system', 'speaker', 'mikrofon', 'mic'],
        'kursi' => ['kursi', 'bangku kuliah'],
        'meja' => ['meja'],
        'papan_tulis' => ['papan tulis', 'whiteboard'],
        'podium' => ['podium', 'mimbar', 'loket'],
        'pintu' => ['pintu', 'pintu kunci', 'gagang pintu', 'kunci pintu', 'engsel pintu', 'grendel'],
        'jendela' => ['jendela', 'kaca', 'kaca jendela', 'tirai', 'gorden'],
        'plafon' => ['plafon', 'kebocoran', 'atap', 'eternit'],
        'lantai_dinding' => ['lantai dinding', 'keramik', 'ubin', 'lantai kelas', 'dinding', 'tembok'],
        'komputer' => ['komputer', 'pc', 'monitor', 'keyboard', 'mouse'],
        'alat_praktikum' => ['alat praktikum', 'instrumen lab', 'alat ukur', 'perangkat studio'],
        'jaringan' => ['internet', 'kabel lan', 'port lan', 'lan', 'wifi', 'wi-fi', 'wi fi', 'switch', 'jaringan lan'],
        'exhaust' => ['kipas', 'kipas angin', 'exhaust', 'exhaust fan', 'ventilasi', 'sirkulasi udara', 'lemari asam'],
        'lemari' => ['lemari', 'loker', 'rak penyimpanan', 'lemari arsip', 'rak'],
        'apar_k3' => ['apar', 'p3k', 'peralatan k3', 'emergency shower', 'eyewash'],
        'kloset' => ['kloset', 'flush', 'closet'],
        'wastafel' => ['wastafel', 'cermin'],
        'keran' => ['keran', 'kran', 'jet shower', 'shower'],
        'saluran_air' => ['floor drain', 'saluran air', 'mampet', 'tergenang', 'drainase', 'selokan', 'grating'],
        'koridor' => ['koridor', 'selasar'],
        'tangga' => ['tangga', 'railing', 'pegangan tangga'],
        'hall' => ['hall', 'lobby', 'area tunggu'],
        'mushola' => ['mushola', 'musala', 'tempat wudhu'],
        'lift_ramp' => ['lift', 'elevator', 'jalur disabilitas', 'ramp', 'ramp disabilitas'],
        'parkiran' => ['parkiran', 'area parkir', 'jalan', 'paving', 'aspal', 'marka'],
        'kanopi_portal' => ['kanopi', 'palang', 'portal'],
        'trotoar' => ['pedestrian', 'trotoar', 'jalur pedestrian'],
        'signage' => ['papan arah', 'papan penunjuk', 'signage', 'papan nama'],
        'taman' => ['taman', 'bangku taman', 'bangku luar', 'gazebo'],
        'tempat_sampah' => ['tempat sampah', 'bak sampah', 'tong sampah'],
    ];

    /**
     * Mutually exclusive positional / gender modifiers that distinguish separate objects in the same area.
     *
     * @var array<int, array{0: array<int, string>, 1: array<int, string>}>
     */
    private const CONFLICTING_MODIFIER_PAIRS = [
        [['depan'], ['belakang']],
        [['kiri'], ['kanan']],
        [['utara'], ['selatan']],
        [['timur'], ['barat']],
        [['atas'], ['bawah']],
        [['dalam'], ['luar']],
        [['pria', 'cowok', 'putra', 'laki'], ['wanita', 'cewek', 'putri', 'perempuan']],
    ];

    /**
     * Cached map of lowercase category name => group name.
     *
     * @var array<string, string>|null
     */
    private ?array $categoryGroupLookup = null;

    /**
     * Cached list of active Gedung models with extracted polygons.
     *
     * @var array<int, array{id: int, nama: string, nama_norm: string, polygon: ?array}>|null
     */
    private ?array $activeGedungsCache = null;

    /**
     * Determine whether the facility area group belongs to Outdoor area.
     */
    public function isOutdoorArea(?string $areaGroup, ?string $categoryName = null): bool
    {
        $resolvedGroup = $this->resolveAreaGroup($areaGroup, $categoryName);

        return Category::isOutdoorGroup($resolvedGroup, $categoryName);
    }

    /**
     * Resolve area group from explicit input or fallback via Category table lookup.
     */
    public function resolveAreaGroup(?string $areaGroup, ?string $categoryName = null): ?string
    {
        $trimmed = trim((string) ($areaGroup ?? ''));
        if ($trimmed !== '') {
            return $trimmed;
        }

        $catTrimmed = mb_strtolower(trim((string) ($categoryName ?? '')));
        if ($catTrimmed === '') {
            return null;
        }

        if ($this->categoryGroupLookup === null) {
            $this->categoryGroupLookup = [];
            foreach (Category::select('nama', 'group')->get() as $cat) {
                $key = mb_strtolower(trim((string) $cat->nama));
                if ($key !== '') {
                    $this->categoryGroupLookup[$key] = trim((string) $cat->group);
                }
            }
        }

        return $this->categoryGroupLookup[$catTrimmed] ?? null;
    }

    /**
     * Normalize room name or code for matching without modifying the original display text.
     *
     * Examples:
     * - "Ruang B-203" -> "B203"
     * - "R. B 203"    -> "B203"
     * - "b203"        -> "B203"
     * - "B 203"       -> "B203"
     */
    public function normalizeRoom(?string $rawRoom): ?string
    {
        $text = trim((string) ($rawRoom ?? ''));
        if ($text === '') {
            return null;
        }

        $upper = mb_strtoupper($text);

        // Strip accidental floor mentions if typed inside room input (e.g. "Lt. 2 / Ruang B-203")
        $withoutFloor = preg_replace('/\b(?:LANTAI|LT\.?)\s*(?:DASAR|[0-9]+)\b/u', ' ', $upper) ?? $upper;
        $withoutFloor = trim((string) preg_replace('/^[\s,\/\-–—]+|[\s,\/\-–—]+$/u', '', $withoutFloor));
        if ($withoutFloor !== '') {
            $upper = $withoutFloor;
        }

        // Standardize common campus room synonyms before stripping punctuation
        $upper = preg_replace('/\bLABORATORIUM\b/u', 'LAB', $upper) ?? $upper;
        $upper = preg_replace('/\b(?:KAMAR\s+MANDI|WC)\b/u', 'TOILET', $upper) ?? $upper;
        $upper = preg_replace('/\b(?:LAKI\s*-\s*LAKI|LAKI\s+LAKI|COWOK)\b/u', 'PRIA', $upper) ?? $upper;
        $upper = preg_replace('/\b(?:PEREMPUAN|CEWEK)\b/u', 'WANITA', $upper) ?? $upper;

        // Strip leading room prefixes ("Ruang ", "Ruangan ", "Room ", "R. ", "R.B203", "R B203")
        $stripped = preg_replace('/^(?:(?:RUANGAN|RUANG|ROOM)\s+|R\.\s*|R\s+)+/u', '', $upper) ?? $upper;

        // If followed by "KELAS" + alphanumeric code containing digits (e.g. "Kelas B-203"), strip "KELAS"
        if (preg_match('/^(?:KELAS|KLS\.?)\s+([A-Z0-9\s.\-]*\d[A-Z0-9\s.\-]*)$/u', $stripped, $m)) {
            $stripped = $m[1];
        }

        $alnum = preg_replace('/[^A-Z0-9]/u', '', $stripped) ?? '';
        if ($alnum === '') {
            // Fallback in case the user literally only typed "Ruang" or "Kelas"
            $fallback = preg_replace('/[^A-Z0-9]/u', '', $upper) ?? '';

            return $fallback !== '' ? $fallback : null;
        }

        return $alnum;
    }

    /**
     * Normalize floor selection or legacy floor text into canonical floor token.
     */
    public function normalizeFloor(?string $rawFloor, ?string $fallbackContext = null): ?string
    {
        $source = trim((string) ($rawFloor ?? ''));

        if ($source !== '') {
            $lower = mb_strtolower($source);

            if (str_contains($lower, 'basement') || str_contains($lower, 'bawah')) {
                return 'B';
            }

            if (preg_match('/\b(?:lantai|lt\.?)\s*([1-9]\d?)\b/u', $lower, $m)) {
                return (string) ((int) $m[1]);
            }

            if (str_contains($lower, 'dasar')) {
                return '1';
            }

            if (preg_match('/^\s*0*([1-9]\d?)\s*$/', $lower, $m)) {
                return (string) ((int) $m[1]);
            }

            if (str_contains($lower, 'atap') || str_contains($lower, 'rooftop')) {
                return 'ROOF';
            }

            if (str_contains($lower, 'lainnya')) {
                return 'OTHER';
            }
        }

        // Fallback extraction from legacy lokasi_fisik string if floor column was empty
        $fallback = trim((string) ($fallbackContext ?? ''));
        if ($fallback !== '') {
            $lowerFallback = mb_strtolower($fallback);
            if (preg_match('/\b(?:lantai|lt\.?)\s*(dasar|[1-9]\d?)\b/u', $lowerFallback, $m)) {
                return $m[1] === 'dasar' ? '1' : (string) ((int) $m[1]);
            }
            if (preg_match('/\bbasement\b/u', $lowerFallback)) {
                return 'B';
            }
        }

        return null;
    }

    /**
     * Validate and sanitize floor label against indoor/outdoor context.
     */
    public function sanitizeFloorInput(?string $rawFloor, bool $isOutdoor): ?string
    {
        if ($isOutdoor) {
            return null;
        }

        $trimmed = trim((string) ($rawFloor ?? ''));
        if ($trimmed === '') {
            return null;
        }

        foreach (self::ALLOWED_FLOORS as $allowed) {
            if (strcasecmp($trimmed, $allowed) === 0) {
                return $allowed;
            }
        }

        $norm = $this->normalizeFloor($trimmed);

        return match ($norm) {
            '1' => 'Dasar / Lantai 1',
            '2' => 'Lantai 2',
            '3' => 'Lantai 3',
            '4' => 'Lantai 4',
            '5' => 'Lantai 5',
            'B' => 'Basement / Lantai Bawah',
            default => 'Lantai Lainnya',
        };
    }

    /**
     * Find up to 3 potential duplicate report candidates with similarity score >= 65.
     *
     * @param  array{
     *     lat: float,
     *     lng: float,
     *     area_group?: ?string,
     *     gedung_id?: ?int,
     *     building?: ?string,
     *     category_name?: ?string,
     *     subcategory_name?: ?string,
     *     lantai?: ?string,
     *     ruangan?: ?string,
     *     judul?: ?string
     * }  $input
     * @return array<int, array<string, mixed>>
     */
    public function findDuplicates(array $input, ?int $currentUserId = null, ?string $voterIdentifier = null): array
    {
        $lat = (float) $input['lat'];
        $lng = (float) $input['lng'];
        $categoryName = trim((string) ($input['category_name'] ?? ''));
        $subcategoryName = trim((string) ($input['subcategory_name'] ?? ''));
        $areaGroup = $this->resolveAreaGroup($input['area_group'] ?? null, $categoryName);
        $isOutdoor = $this->isOutdoorArea($areaGroup, $categoryName);

        $gedungId = isset($input['gedung_id']) && $input['gedung_id'] !== null
            ? (int) $input['gedung_id']
            : null;
        $buildingName = trim((string) ($input['building'] ?? ''));

        if ($gedungId === null && $buildingName !== '') {
            $gedungId = $this->resolveGedungIdByName($buildingName);
        } elseif ($gedungId !== null && $buildingName === '') {
            $buildingName = $this->resolveGedungNameById($gedungId) ?? '';
        }

        $lantaiRaw = $isOutdoor ? null : (trim((string) ($input['lantai'] ?? '')) ?: null);
        $ruanganRaw = $isOutdoor ? null : (trim((string) ($input['ruangan'] ?? '')) ?: null);
        $floorNorm = $isOutdoor ? null : $this->normalizeFloor($lantaiRaw, $ruanganRaw);
        $roomNorm = $isOutdoor ? null : $this->normalizeRoom($ruanganRaw);
        $judul = trim((string) ($input['judul'] ?? ''));

        // Pre-filter active candidates in the last 60 days (excluding Selesai and Ditolak)
        // Use bounding box (~330m) OR matching gedung_id / building name so SQLite scans stay fast.
        $latDelta = 0.003;
        $lngDelta = 0.003;

        $candidatesQuery = Report::query()
            ->with('gedung:id,nama,kode')
            ->withCount([
                'votes as setuju_count' => fn ($q) => $q->where('vote', 'setuju'),
            ])
            ->whereIn('status', Report::ACTIVE_DUPLICATE_STATUSES)
            ->where('created_at', '>=', now()->subDays(self::CANDIDATE_WINDOW_DAYS))
            ->where(function ($q) use ($lat, $lng, $latDelta, $lngDelta, $gedungId, $buildingName) {
                $q->where(function ($coordQ) use ($lat, $lng, $latDelta, $lngDelta) {
                    $coordQ->whereNotNull('lat')
                        ->whereNotNull('lng')
                        ->whereBetween('lat', [$lat - $latDelta, $lat + $latDelta])
                        ->whereBetween('lng', [$lng - $lngDelta, $lng + $lngDelta]);
                });

                if ($gedungId !== null) {
                    $q->orWhere('gedung_id', $gedungId);
                }

                if ($buildingName !== '') {
                    $q->orWhere('lokasi_fisik', 'like', '%' . $buildingName . '%');
                }
            })
            ->orderByDesc('created_at');

        $rawCandidates = $candidatesQuery->get();

        if ($rawCandidates->isEmpty()) {
            return [];
        }

        // Batch-check which candidate reports the current user has already voted/supported
        $supportedReportIds = [];
        if ($currentUserId !== null || ($voterIdentifier !== null && $voterIdentifier !== '')) {
            $candidateIds = $rawCandidates->pluck('id')->all();
            $supportedReportIds = ReportVote::whereIn('report_id', $candidateIds)
                ->where(function ($q) use ($currentUserId, $voterIdentifier) {
                    if ($voterIdentifier !== null && $voterIdentifier !== '') {
                        $q->where('voter_identifier', $voterIdentifier);
                    }
                    if ($currentUserId !== null) {
                        $q->orWhere('user_id', $currentUserId);
                    }
                })
                ->pluck('report_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }
        $supportedLookup = array_flip($supportedReportIds);

        $scoredCandidates = [];

        foreach ($rawCandidates as $candidate) {
            $candAreaGroup = $this->resolveAreaGroup($candidate->area_group, $candidate->kategori);
            $candIsOutdoor = $this->isOutdoorArea($candAreaGroup, $candidate->kategori);

            // Filter Awal: Do not match Indoor facility reports against Outdoor area reports
            if ($isOutdoor !== $candIsOutdoor) {
                continue;
            }

            $scoring = $this->calculateSimilarityScore(
                input: [
                    'lat' => $lat,
                    'lng' => $lng,
                    'is_outdoor' => $isOutdoor,
                    'gedung_id' => $gedungId,
                    'building_name' => $buildingName,
                    'category_name' => $categoryName,
                    'subcategory_name' => $subcategoryName,
                    'floor_norm' => $floorNorm,
                    'room_norm' => $roomNorm,
                    'judul' => $judul,
                ],
                candidate: $candidate
            );

            if ($scoring['score'] < self::DUPLICATE_SCORE_THRESHOLD) {
                continue;
            }

            $distance = $scoring['distance_meters'];
            $votingRadius = (int) ($candidate->voting_radius ?: 20);
            $withinRadius = $distance !== null && $distance <= (float) $votingRadius;
            $isOwnReport = $currentUserId !== null
                && $candidate->user_id !== null
                && (int) $candidate->user_id === $currentUserId;
            $alreadySupported = isset($supportedLookup[(int) $candidate->id]);
            $canSupportStatus = in_array($candidate->status, ['Voting', 'Menunggu'], true);
            $supportCount = max((int) $candidate->voting, (int) ($candidate->setuju_count ?? 0));

            $candGedungName = $scoring['candidate_building_name'];
            $candLantai = $candidate->lantai ?: $this->extractLegacyFloorDisplay($candidate->lokasi_fisik);
            $candRuangan = $candidate->ruangan ?: $this->extractLegacyRoomDisplay($candidate->lokasi_fisik);

            // Privacy guarantee: NEVER include reporter name, NIM, email, user_id, or personal identifiers
            $scoredCandidates[] = [
                'id' => (int) $candidate->id,
                'kode' => $candidate->kode_laporan,
                'judul' => $candidate->judul,
                'foto_url' => ! empty($candidate->foto_url) ? asset($candidate->foto_url) : null,
                'area_group' => $candAreaGroup,
                'kategori' => $candidate->kategori ?: 'Umum',
                'subkategori' => $candidate->detail_kategori ?: ($candidate->kategori ?: 'Fasilitas Kampus'),
                'gedung' => $candGedungName,
                'lantai' => $candLantai,
                'ruangan' => $candRuangan,
                'lokasi_fisik' => $candidate->lokasi_fisik ?: ($candidate->status_geofence ?: 'Kawasan Kampus UNTAN'),
                'tanggal' => $candidate->created_at ? $candidate->created_at->format('d/m/Y H:i') . ' WIB' : '-',
                'waktu_relatif' => $candidate->created_at ? $candidate->created_at->diffForHumans() : '-',
                'status' => $candidate->status,
                'status_notice' => $this->statusNoticeForCandidate($candidate->status),
                'score' => $scoring['score'],
                'distance_meters' => $distance !== null ? round($distance, 1) : null,
                'voting_radius' => $votingRadius,
                'within_voting_radius' => $withinRadius,
                'support_count' => $supportCount,
                'can_support' => $canSupportStatus && ! $alreadySupported && $withinRadius,
                'can_support_status' => $canSupportStatus,
                'already_supported' => $alreadySupported,
                'is_own_report' => $isOwnReport,
                '_sort_distance' => $distance ?? 999999.0,
                '_sort_timestamp' => $candidate->created_at ? $candidate->created_at->getTimestamp() : 0,
            ];
        }

        usort($scoredCandidates, function (array $a, array $b): int {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }

            if (abs($a['_sort_distance'] - $b['_sort_distance']) > 0.5) {
                return $a['_sort_distance'] <=> $b['_sort_distance'];
            }

            return $b['_sort_timestamp'] <=> $a['_sort_timestamp'];
        });

        $topCandidates = array_slice($scoredCandidates, 0, self::MAX_CANDIDATES);

        return array_map(function (array $item): array {
            unset($item['_sort_distance'], $item['_sort_timestamp']);

            return $item;
        }, $topCandidates);
    }

    /**
     * Compute similarity score (0-100) between incoming report input and an existing candidate Report.
     *
     * @param  array{
     *     lat: float,
     *     lng: float,
     *     is_outdoor: bool,
     *     gedung_id: ?int,
     *     building_name: string,
     *     category_name: string,
     *     subcategory_name: string,
     *     floor_norm: ?string,
     *     room_norm: ?string,
     *     judul: string
     * }  $input
     * @return array{score: int, distance_meters: ?float, candidate_building_name: ?string, breakdown: array<string, int>}
     */
    public function calculateSimilarityScore(array $input, Report $candidate): array
    {
        $distance = ($candidate->lat !== null && $candidate->lng !== null)
            ? $this->calculateHaversineDistance(
                $input['lat'],
                $input['lng'],
                (float) $candidate->lat,
                (float) $candidate->lng
            )
            : null;

        // 1. Subkategori / Objek Fasilitas (+35 max, -45 if clearly different object)
        $objectPoints = $this->scoreObjectSimilarity(
            $input['category_name'],
            $input['subcategory_name'],
            $input['judul'],
            (string) ($candidate->kategori ?? ''),
            (string) ($candidate->detail_kategori ?? ''),
            (string) ($candidate->judul ?? '')
        );

        // 2. Lokasi Gedung (Indoor) atau Kedekatan Lokasi Outdoor (+25 max)
        $candResolution = $this->resolveCandidateBuilding($candidate);
        $candGedungId = $candResolution['id'];
        $candBuildingName = $candResolution['nama'];

        $locationPoints = $this->scoreLocationSimilarity(
            isOutdoor: $input['is_outdoor'],
            inputGedungId: $input['gedung_id'],
            inputBuildingName: $input['building_name'],
            candGedungId: $candGedungId,
            candBuildingName: $candBuildingName,
            distanceMeters: $distance
        );

        // 3. Lantai dan Nomor Ruangan (+25 max, -40 if conflicting room or floor)
        $floorRoomPoints = 0;
        if (! $input['is_outdoor']) {
            $candFloorNorm = $this->normalizeFloor($candidate->lantai, $candidate->lokasi_fisik);
            $candRoomNorm = $candidate->ruangan_norm
                ?: $this->normalizeRoom($candidate->ruangan ?: $this->extractLegacyRoomDisplay($candidate->lokasi_fisik));

            $floorRoomPoints = $this->scoreFloorAndRoomSimilarity(
                $input['floor_norm'],
                $input['room_norm'],
                $candFloorNorm,
                $candRoomNorm
            );
        }

        // 4. Kedekatan Koordinat GPS (+10 for <=15m, +5 for 16-30m, 0 for >30m)
        $gpsPoints = 0;
        if ($distance !== null) {
            if ($distance <= 15.0) {
                $gpsPoints = self::WEIGHT_GPS;
            } elseif ($distance <= 30.0) {
                $gpsPoints = 5;
            }
        }

        // 5. Kemiripan Kata Kunci Judul (+5 max, -35 if explicitly conflicting object position/unit)
        $titlePoints = $this->scoreTitleSimilarity(
            $input['judul'],
            (string) ($candidate->judul ?? '')
        );

        $rawTotal = $objectPoints + $locationPoints + $floorRoomPoints + $gpsPoints + $titlePoints;
        $clampedScore = max(0, min(100, (int) round($rawTotal)));

        return [
            'score' => $clampedScore,
            'distance_meters' => $distance,
            'candidate_building_name' => $candBuildingName,
            'breakdown' => [
                'object' => $objectPoints,
                'location' => $locationPoints,
                'floor_room' => $floorRoomPoints,
                'gps' => $gpsPoints,
                'title' => $titlePoints,
            ],
        ];
    }

    /**
     * Status-specific explanatory message as specified in Section 8.
     */
    public function statusNoticeForCandidate(string $status): string
    {
        return match ($status) {
            'Voting' => 'Kerusakan serupa sedang dalam proses Voting Publik.',
            'Menunggu' => 'Kerusakan serupa baru saja dilaporkan dan sedang menunggu verifikasi Admin.',
            'Perbaikan' => 'Fasilitas ini sedang dalam proses penanganan atau perbaikan BMN.',
            default => 'Laporan kerusakan serupa ditemukan pada sistem.',
        };
    }

    /**
     * Calculate Haversine distance in meters between two GPS coordinates.
     */
    public function calculateHaversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    private function scoreObjectSimilarity(
        string $catA,
        string $subA,
        string $titleA,
        string $catB,
        string $subB,
        string $titleB
    ): int {
        $normSubA = $this->normalizeBasicText($subA);
        $normSubB = $this->normalizeBasicText($subB);
        $normCatA = $this->normalizeBasicText($catA);
        $normCatB = $this->normalizeBasicText($catB);

        $isManualPlaceholderA = $normSubA === '' || str_contains($normSubA, 'lainnya');
        $isManualPlaceholderB = $normSubB === '' || str_contains($normSubB, 'lainnya');

        if (! $isManualPlaceholderA && ! $isManualPlaceholderB && $normSubA === $normSubB) {
            return self::WEIGHT_SUBCATEGORY;
        }

        // If both selected non-manual subcategories within the exact same category and picked different items
        // (e.g. "Wastafel & Cermin Toilet" vs "Toilet / Kloset & Flush", or "Meja Kuliah" vs "Kursi Kuliah"),
        // treat them strictly as different facility objects.
        if (! $isManualPlaceholderA && ! $isManualPlaceholderB && $normCatA !== '' && $normCatA === $normCatB && $normSubA !== $normSubB) {
            return self::PENALTY_DIFFERENT_OBJECT;
        }

        // Resolve canonical physical object group from subcategory (or title when manual "Lainnya" is selected)
        $groupsA = $this->detectCanonicalObjectGroups(
            ! $isManualPlaceholderA ? $subA : ($subA . ' ' . $titleA)
        );
        $groupsB = $this->detectCanonicalObjectGroups(
            ! $isManualPlaceholderB ? $subB : ($subB . ' ' . $titleB)
        );

        if (! empty($groupsA) && ! empty($groupsB)) {
            $sharedGroups = array_intersect($groupsA, $groupsB);
            if (! empty($sharedGroups)) {
                return self::WEIGHT_SUBCATEGORY;
            }

            // Both reports clearly point to different facility object types (e.g. AC vs Proyektor)
            return self::PENALTY_DIFFERENT_OBJECT;
        }

        // Token similarity fallback for custom manual subcategory names
        if ($normSubA !== '' && $normSubB !== '' && ! $isManualPlaceholderA && ! $isManualPlaceholderB) {
            $tokensA = array_values(array_filter(explode(' ', $normSubA), fn (string $t) => mb_strlen($t) >= 2));
            $tokensB = array_values(array_filter(explode(' ', $normSubB), fn (string $t) => mb_strlen($t) >= 2));

            if (! empty($tokensA) && ! empty($tokensB)) {
                $common = count(array_intersect($tokensA, $tokensB));
                $dice = (2.0 * $common) / (count($tokensA) + count($tokensB));
                if ($dice >= 0.6) {
                    return 30;
                }
            }

            return self::PENALTY_DIFFERENT_OBJECT;
        }

        // Legacy fallback when one report lacks detail_kategori but shares the exact same category
        if ($normCatA !== '' && $normCatA === $normCatB && ($isManualPlaceholderA || $isManualPlaceholderB)) {
            return 20;
        }

        return self::PENALTY_DIFFERENT_OBJECT;
    }

    private function scoreLocationSimilarity(
        bool $isOutdoor,
        ?int $inputGedungId,
        string $inputBuildingName,
        ?int $candGedungId,
        ?string $candBuildingName,
        ?float $distanceMeters
    ): int {
        if ($isOutdoor) {
            if ($distanceMeters === null) {
                return 0;
            }
            if ($distanceMeters <= self::OUTDOOR_TIGHT_GPS_METERS) {
                return self::WEIGHT_LOCATION;
            }
            if ($distanceMeters <= self::OUTDOOR_MAX_GPS_METERS) {
                return 20;
            }

            return 0;
        }

        // Indoor: prioritize building equality
        if ($inputGedungId !== null && $candGedungId !== null) {
            return $inputGedungId === $candGedungId
                ? self::WEIGHT_LOCATION
                : self::PENALTY_DIFFERENT_BUILDING;
        }

        $normBuildA = $this->normalizeBuildingName($inputBuildingName);
        $normBuildB = $this->normalizeBuildingName((string) ($candBuildingName ?? ''));

        if ($normBuildA !== '' && $normBuildB !== '') {
            if ($normBuildA === $normBuildB) {
                return self::WEIGHT_LOCATION;
            }

            return self::PENALTY_DIFFERENT_BUILDING;
        }

        // Fallback when building has no polygon yet: use ~35m GPS tolerance
        if ($distanceMeters !== null) {
            if ($distanceMeters <= 25.0) {
                return self::WEIGHT_LOCATION;
            }
            if ($distanceMeters <= self::INDOOR_FALLBACK_GPS_METERS) {
                return 20;
            }
        }

        return 0;
    }

    private function scoreFloorAndRoomSimilarity(
        ?string $floorA,
        ?string $roomA,
        ?string $floorB,
        ?string $roomB
    ): int {
        $hasFloorA = $floorA !== null && $floorA !== '' && $floorA !== 'OTHER';
        $hasFloorB = $floorB !== null && $floorB !== '' && $floorB !== 'OTHER';
        $hasRoomA = $roomA !== null && $roomA !== '';
        $hasRoomB = $roomB !== null && $roomB !== '';

        // Explicit floor mismatch (e.g. AC Lantai 1 vs AC Lantai 3) must NEVER be considered duplicate
        if ($hasFloorA && $hasFloorB && $floorA !== $floorB) {
            return self::PENALTY_DIFFERENT_ROOM_OR_FLOOR;
        }

        // Both reports have room information
        if ($hasRoomA && $hasRoomB) {
            if ($roomA === $roomB) {
                if ($hasFloorA && $hasFloorB && $floorA === $floorB) {
                    return self::WEIGHT_FLOOR_ROOM;
                }

                // Exact alphanumeric room code with digits (e.g. B203) is unambiguous within a building
                if (preg_match('/\d/', $roomA)) {
                    return self::WEIGHT_FLOOR_ROOM;
                }

                // Generic shared room name per floor (e.g. TOILETPRIA) without both floors confirmed
                return 20;
            }

            // Both have room information, and the normalized rooms are different -> -40 penalty
            return self::PENALTY_DIFFERENT_ROOM_OR_FLOOR;
        }

        // Neither or only one report specified room, check floor match
        if ($hasFloorA && $hasFloorB && $floorA === $floorB) {
            return ($hasRoomA || $hasRoomB) ? 8 : 12;
        }

        return 0;
    }

    private function scoreTitleSimilarity(string $titleA, string $titleB): int
    {
        $cleanA = trim($titleA);
        $cleanB = trim($titleB);

        if ($cleanA === '' || $cleanB === '') {
            return 0;
        }

        if ($this->hasConflictingPositionOrUnit($cleanA, $cleanB)) {
            return self::PENALTY_CONFLICTING_POSITION_OR_UNIT;
        }

        $tokensA = $this->extractTitleKeywords($cleanA);
        $tokensB = $this->extractTitleKeywords($cleanB);

        if (empty($tokensA) || empty($tokensB)) {
            return 0;
        }

        $common = count(array_intersect($tokensA, $tokensB));
        if ($common === 0) {
            return 0;
        }

        $dice = (2.0 * $common) / (count($tokensA) + count($tokensB));

        return min(self::WEIGHT_TITLE, max(0, (int) round($dice * self::WEIGHT_TITLE)));
    }

    /**
     * Detect explicit positional or unit-number contradictions (e.g. "AC Bagian Depan" vs "AC Bagian Belakang",
     * or "PC 01" vs "PC 05") to avoid false positives on identical multi-unit objects in the same room.
     */
    private function hasConflictingPositionOrUnit(string $titleA, string $titleB): bool
    {
        $normA = ' ' . $this->normalizeBasicText($titleA) . ' ';
        $normB = ' ' . $this->normalizeBasicText($titleB) . ' ';

        foreach (self::CONFLICTING_MODIFIER_PAIRS as [$sideOne, $sideTwo]) {
            $aHasOne = $this->containsAnyWholeWord($normA, $sideOne);
            $aHasTwo = $this->containsAnyWholeWord($normA, $sideTwo);
            $bHasOne = $this->containsAnyWholeWord($normB, $sideOne);
            $bHasTwo = $this->containsAnyWholeWord($normB, $sideTwo);

            if (($aHasOne && ! $aHasTwo && $bHasTwo && ! $bHasOne)
                || ($aHasTwo && ! $aHasOne && $bHasOne && ! $bHasTwo)) {
                return true;
            }
        }

        $unitA = $this->extractExplicitObjectUnitNumber($titleA);
        $unitB = $this->extractExplicitObjectUnitNumber($titleB);

        if ($unitA !== null && $unitB !== null && $unitA !== $unitB) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<int, string>  $words
     */
    private function containsAnyWholeWord(string $paddedNormalizedText, array $words): bool
    {
        foreach ($words as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/u', $paddedNormalizedText)) {
                return true;
            }
        }

        return false;
    }

    private function extractExplicitObjectUnitNumber(string $title): ?string
    {
        $lower = mb_strtolower($title);

        // Match explicit unit designators (e.g. "Unit 1", "No. 3", "AC 2", "PC 04", "Bilik 2")
        // while avoiding room codes like "B203" or floor numbers like "Lantai 2" / "Lt 2".
        if (preg_match('/\b(?:unit|nomor|no\.?|ac|pc|komputer|kipas|lampu|bilik|wastafel|kloset)\s*#?\s*0*([1-9]\d?)\b/u', $lower, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Normalize title and extract meaningful keywords + shared damage-symptom context token.
     *
     * @return array<int, string>
     */
    private function extractTitleKeywords(string $title): array
    {
        $lower = mb_strtolower($title);

        // Unify hyphenated/spaced room codes like "b-203" or "b.203" -> "b203"
        $lower = preg_replace('/\b([a-z])\s*[-.]\s*(\d{2,4}[a-z]?)\b/u', '$1$2', $lower) ?? $lower;

        $hasDamageContext = (bool) preg_match(
            '/\b(?:rusak|mati|padam|bocor|rembes|patah|pecah|retak|macet|mampet|tersumbat|korslet|longgar|lepas|goyang|buram|tidak\s+dingin|tidak\s+menyala|tidak\s+berfungsi|tidak\s+hidup|bermasalah)\b/u',
            $lower
        );

        // Remove punctuation
        $cleaned = preg_replace('/[^a-z0-9\s]/u', ' ', $lower) ?? $lower;
        $rawTokens = preg_split('/\s+/u', trim($cleaned)) ?: [];

        $stopLookup = array_flip(self::TITLE_STOPWORDS);
        $keywords = [];

        foreach ($rawTokens as $token) {
            if ($token === '' || mb_strlen($token) < 2) {
                continue;
            }
            if ($token === 'tidak' || $token === 'tak' || isset($stopLookup[$token])) {
                continue;
            }
            $keywords[$token] = true;
        }

        if ($hasDamageContext) {
            $keywords['__ctx_kerusakan__'] = true;
        }

        return array_keys($keywords);
    }

    /**
     * @return array<int, string>
     */
    private function detectCanonicalObjectGroups(string $text): array
    {
        $norm = ' ' . $this->normalizeBasicText($text) . ' ';
        if (trim($norm) === '') {
            return [];
        }

        // Prevent "Lampu Taman" from simultaneously matching standalone "Taman" or indoor "Lampu"
        $hasLampuTaman = (bool) preg_match('/\blampu\s+taman\b/u', $norm);
        $normWithoutLampuTaman = $hasLampuTaman
            ? (' ' . trim((string) preg_replace('/\blampu\s+taman\b/u', ' ', $norm)) . ' ')
            : $norm;

        $matched = [];
        foreach (self::OBJECT_SYNONYM_GROUPS as $groupKey => $phrases) {
            $haystack = in_array($groupKey, ['taman', 'lampu'], true)
                ? $normWithoutLampuTaman
                : $norm;

            if (trim($haystack) === '') {
                continue;
            }

            foreach ($phrases as $phrase) {
                $normPhrase = $this->normalizeBasicText($phrase);
                if ($normPhrase !== '' && preg_match('/\b' . preg_quote($normPhrase, '/') . '\b/u', $haystack)) {
                    $matched[] = $groupKey;
                    break;
                }
            }
        }

        return array_values(array_unique($matched));
    }

    private function normalizeBasicText(string $text): string
    {
        $lower = mb_strtolower(trim($text));
        $cleaned = preg_replace('/[^a-z0-9\s\-]/u', ' ', $lower) ?? $lower;
        $cleaned = str_replace('-', ' ', $cleaned);

        return trim((string) preg_replace('/\s+/u', ' ', $cleaned));
    }

    private function normalizeBuildingName(string $name): string
    {
        $norm = $this->normalizeBasicText($name);
        if ($norm === '') {
            return '';
        }

        $norm = preg_replace('/^(?:gedung|gd)\s+/u', '', $norm) ?? $norm;

        return trim($norm);
    }

    /**
     * Resolve building ID & display name for an existing candidate report
     * (via relation, polygon containment on coordinates, or lokasi_fisik text match).
     *
     * @return array{id: ?int, nama: ?string}
     */
    private function resolveCandidateBuilding(Report $candidate): array
    {
        if ($candidate->gedung_id !== null) {
            $nama = $candidate->relationLoaded('gedung') && $candidate->gedung
                ? $candidate->gedung->nama
                : $this->resolveGedungNameById((int) $candidate->gedung_id);

            return [
                'id' => (int) $candidate->gedung_id,
                'nama' => $nama,
            ];
        }

        $gedungs = $this->getActiveGedungs();

        // 1. Spatial Point-in-Polygon against active Gedung polygons for legacy reports
        if ($candidate->lat !== null && $candidate->lng !== null) {
            $point = [(float) $candidate->lat, (float) $candidate->lng];
            foreach ($gedungs as $g) {
                if ($g['polygon'] !== null && $this->pointInPolygon($point, $g['polygon'])) {
                    return [
                        'id' => $g['id'],
                        'nama' => $g['nama'],
                    ];
                }
            }
        }

        // 2. Fallback match against lokasi_fisik prefix (before " — ")
        $lokasiPrefix = $this->extractLokasiPrefix($candidate->lokasi_fisik);
        if ($lokasiPrefix !== '') {
            $lowerLokasi = mb_strtolower($lokasiPrefix);
            foreach ($gedungs as $g) {
                if ($g['nama'] !== '' && str_contains($lowerLokasi, mb_strtolower($g['nama']))) {
                    return [
                        'id' => $g['id'],
                        'nama' => $g['nama'],
                    ];
                }
            }
        }

        return [
            'id' => null,
            'nama' => null,
        ];
    }

    public function resolveGedungIdByName(?string $buildingName): ?int
    {
        $normTarget = $this->normalizeBuildingName((string) ($buildingName ?? ''));
        if ($normTarget === '') {
            return null;
        }

        foreach ($this->getActiveGedungs() as $g) {
            if ($g['nama_norm'] === $normTarget || mb_strtolower($g['nama']) === mb_strtolower(trim((string) $buildingName))) {
                return $g['id'];
            }
        }

        return null;
    }

    private function resolveGedungNameById(int $id): ?string
    {
        foreach ($this->getActiveGedungs() as $g) {
            if ($g['id'] === $id) {
                return $g['nama'];
            }
        }

        return Gedung::whereKey($id)->value('nama');
    }

    /**
     * @return array<int, array{id: int, nama: string, nama_norm: string, polygon: ?array}>
     */
    private function getActiveGedungs(): array
    {
        if ($this->activeGedungsCache !== null) {
            return $this->activeGedungsCache;
        }

        $this->activeGedungsCache = [];
        foreach (Gedung::where('is_active', true)->get() as $g) {
            $this->activeGedungsCache[] = [
                'id' => (int) $g->id,
                'nama' => trim((string) $g->nama),
                'nama_norm' => $this->normalizeBuildingName((string) $g->nama),
                'polygon' => $this->extractPolygon($g->coordinates),
            ];
        }

        return $this->activeGedungsCache;
    }

    private function extractLokasiPrefix(?string $lokasiFisik): string
    {
        $text = trim((string) ($lokasiFisik ?? ''));
        if ($text === '') {
            return '';
        }

        $parts = explode(' — ', $text, 2);

        return trim($parts[0]);
    }

    private function extractLegacyFloorDisplay(?string $lokasiFisik): ?string
    {
        $norm = $this->normalizeFloor(null, $lokasiFisik);

        return match ($norm) {
            '1' => 'Dasar / Lantai 1',
            '2' => 'Lantai 2',
            '3' => 'Lantai 3',
            '4' => 'Lantai 4',
            '5' => 'Lantai 5',
            'B' => 'Basement / Lantai Bawah',
            default => null,
        };
    }

    private function extractLegacyRoomDisplay(?string $lokasiFisik): ?string
    {
        $text = trim((string) ($lokasiFisik ?? ''));
        if (! str_contains($text, ' — ')) {
            return null;
        }

        [, $suffix] = explode(' — ', $text, 2);
        $cleaned = preg_replace('/\b(?:Lantai|Lt\.?)\s*(?:Dasar|[0-9]+)\b[\s,\/\-]*/iu', '', trim($suffix)) ?? trim($suffix);
        $cleaned = trim($cleaned, " \t\n\r\0\x0B,/|-");

        return $cleaned !== '' ? $cleaned : null;
    }

    /**
     * @return array<int, array{0: float, 1: float}>|null
     */
    private function extractPolygon(mixed $coordinates): ?array
    {
        $raw = is_array($coordinates) ? $coordinates : json_decode((string) $coordinates, true);
        if (! is_array($raw) || count($raw) < 3) {
            return null;
        }

        $points = [];
        foreach ($raw as $pt) {
            if (! is_array($pt) || count($pt) < 2 || ! is_numeric($pt[0]) || ! is_numeric($pt[1])) {
                return null;
            }
            $points[] = [(float) $pt[0], (float) $pt[1]];
        }

        return count($points) >= 3 ? $points : null;
    }

    /**
     * @param  array{0: float, 1: float}  $point
     * @param  array<int, array{0: float, 1: float}>  $polygon
     */
    private function pointInPolygon(array $point, array $polygon): bool
    {
        $x = $point[0];
        $y = $point[1];
        $inside = false;
        $epsilon = 1e-9;
        $n = count($polygon);

        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i][0];
            $yi = $polygon[$i][1];
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];

            if (abs($x - $xi) <= $epsilon && abs($y - $yi) <= $epsilon) {
                return true;
            }

            if (($yi > $y) !== ($yj > $y)) {
                if (abs($yj - $yi) <= $epsilon) {
                    continue;
                }
                $intersect = $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi;
                if ($intersect) {
                    $inside = ! $inside;
                }
            }
        }

        return $inside;
    }
}
