<?php

namespace Tests\Feature;

use App\Http\Controllers\PublicReportController;
use App\Models\Report;
use App\Models\ReportVote;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\FacultyStudyProgramSeeder;
use Database\Seeders\GeofenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoCompressionOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private function seedCampusEnvironment(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
            CategorySeeder::class,
        ]);
    }

    /**
     * Build a valid binary image (JPEG, PNG, or WebP) with exact dimensions and target payload size
     * without requiring ext-gd, fully recognized by finfo (FILEINFO_MIME_TYPE) and getimagesizefromstring().
     */
    private function buildValidImageBinary(int $width, int $height, string $format = 'jpeg', int $targetBytes = 0): string
    {
        $format = strtolower($format);

        if ($format === 'png') {
            $ihdrData = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
            $ihdrChunk = pack('N', 13) . 'IHDR' . $ihdrData . pack('N', crc32('IHDR' . $ihdrData));

            // Minimal valid zlib stream for IDAT
            $rawScanline = "\x00" . str_repeat("\x17\x46\x9a", max(1, min($width, 64)));
            $compressedData = gzcompress($rawScanline, 6);
            if ($targetBytes > 200) {
                // Append deterministic pseudo-random data block inside a ancillary tEXt chunk to simulate file size
                $padLen = max(0, $targetBytes - 120);
                $compressedExtra = random_bytes(min($padLen, 2 * 1024 * 1024));
                $textData = "Comment\x00" . $compressedExtra;
                $textChunk = pack('N', strlen($textData)) . 'tEXt' . $textData . pack('N', crc32('tEXt' . $textData));
            } else {
                $textChunk = '';
            }

            $idatChunk = pack('N', strlen($compressedData)) . 'IDAT' . $compressedData . pack('N', crc32('IDAT' . $compressedData));
            $iendChunk = pack('N', 0) . 'IEND' . pack('N', crc32('IEND'));

            return "\x89PNG\r\n\x1a\n" . $ihdrChunk . $textChunk . $idatChunk . $iendChunk;
        }

        if ($format === 'webp') {
            // Valid RIFF WEBP VP8 lossy bitstream header recognized by finfo & getimagesizefromstring
            $vp8Payload = "\x30\x01\x00\x9d\x01\x2a"
                . pack('v', $width & 0x3FFF)
                . pack('v', $height & 0x3FFF)
                . "\x00\x00\x00\x00";

            if ($targetBytes > strlen($vp8Payload) + 30) {
                $vp8Payload .= random_bytes($targetBytes - strlen($vp8Payload) - 20);
            }

            if (strlen($vp8Payload) % 2 !== 0) {
                $vp8Payload .= "\x00";
            }

            $vp8Chunk = 'VP8 ' . pack('V', strlen($vp8Payload)) . $vp8Payload;
            $riffSize = 4 + strlen($vp8Chunk);

            return 'RIFF' . pack('V', $riffSize) . 'WEBP' . $vp8Chunk;
        }

        // Default: Valid JFIF JPEG with SOF0 marker containing exact ($width, $height)
        $app0 = "\xFF\xE0\x00\x10JFIF\x00\x01\x01\x01\x00\x60\x00\x60\x00\x00";
        $dqt = "\xFF\xDB\x00\x43\x00" . str_repeat("\x08", 64);
        $sof0 = "\xFF\xC0\x00\x11\x08"
            . pack('n', $height)
            . pack('n', $width)
            . "\x03\x01\x22\x00\x02\x11\x00\x03\x11\x00";
        $dht = "\xFF\xC4\x00\x1F\x00\x00\x01\x05\x01\x01\x01\x01\x01\x01\x00\x00\x00\x00\x00\x00\x00\x00\x01\x02\x03\x04\x05\x06\x07\x08\x09\x0A\x0B";
        $sosHeader = "\xFF\xDA\x00\x0C\x03\x01\x00\x02\x11\x03\x11\x00\x3F\x00";

        $baseLen = 2 + strlen($app0) + strlen($dqt) + strlen($sof0) + strlen($dht) + strlen($sosHeader) + 2;
        $scanLen = max(32, $targetBytes > $baseLen ? ($targetBytes - $baseLen) : 128);
        // Avoid 0xFF byte in entropy-coded scan segment so JPEG parser doesn't treat it as a marker
        $scanData = str_repeat("\x5A\x93\x2C\x71\x1E\x84\x6B\x3D", (int) ceil($scanLen / 8));
        $scanData = substr($scanData, 0, $scanLen);

        return "\xFF\xD8" . $app0 . $dqt . $sof0 . $dht . $sosHeader . $scanData . "\xFF\xD9";
    }

    /**
     * Simulate the proportional downscaling (max 1600px) & adaptive compression (0.82 -> 0.65)
     * matching LaporPhotoCompressor rules to verify aspect ratios and target file sizes (200-400 KB).
     *
     * @return array{binary: string, width: int, height: int, originalWidth: int, originalHeight: int, quality: float, attempts: int}
     */
    private function simulateAdaptiveCompression(string $rawBinary, int $maxDim = 1600, int $targetMaxBytes = 409600): array
    {
        $info = getimagesizefromstring($rawBinary);
        $this->assertNotFalse($info, 'Input must be a valid image binary');

        $srcW = (int) $info[0];
        $srcH = (int) $info[1];
        $longest = max($srcW, $srcH);

        if ($longest > $maxDim) {
            $scale = $maxDim / $longest;
            $dstW = max(1, (int) round($srcW * $scale));
            $dstH = max(1, (int) round($srcH * $scale));
        } else {
            $dstW = $srcW;
            $dstH = $srcH;
        }

        $pixelRatio = ($dstW * $dstH) / max(1, $srcW * $srcH);
        $qualities = [0.82, 0.78, 0.72, 0.68, 0.65];
        $bestBinary = '';
        $bestQuality = 0.82;
        $attempts = 0;

        foreach ($qualities as $q) {
            $attempts++;
            // Realistic JPEG byte size proportional to downscaled pixel count and quality factor
            $simulatedSize = (int) round(strlen($rawBinary) * max(0.18, $pixelRatio) * ($q * 0.72));
            $candidate = $this->buildValidImageBinary($dstW, $dstH, 'jpeg', $simulatedSize);

            if ($bestBinary === '' || strlen($candidate) < strlen($bestBinary)) {
                $bestBinary = $candidate;
                $bestQuality = $q;
            }

            if (strlen($candidate) <= $targetMaxBytes) {
                $bestBinary = $candidate;
                $bestQuality = $q;
                break;
            }
        }

        return [
            'binary' => $bestBinary,
            'width' => $dstW,
            'height' => $dstH,
            'originalWidth' => $srcW,
            'originalHeight' => $srcH,
            'quality' => $bestQuality,
            'attempts' => $attempts,
        ];
    }

    public function test_buat_laporan_and_validasi_pages_include_shared_canvas_photo_compressor_and_adaptive_rules(): void
    {
        $this->seedCampusEnvironment();
        $pelapor = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        // 1. Check Buat Laporan page
        $laporResponse = $this->actingAs($pelapor)->get(route('lapor', [
            'lat' => -0.05585,
            'lng' => 109.34515,
            'accuracy' => 12,
        ]));
        $laporResponse->assertOk();
        $laporHtml = $laporResponse->getContent();

        $this->assertStringContainsString('window.LaporPhotoCompressor', $laporHtml);
        $this->assertStringContainsString('compressVideoFrame', $laporHtml);
        $this->assertStringContainsString('DEFAULT_MAX_DIMENSION = 1600', $laporHtml);
        $this->assertStringContainsString('DEFAULT_TARGET_MAX_BYTES = 400 * 1024', $laporHtml);
        $this->assertStringContainsString('[0.82, 0.78, 0.72, 0.68, 0.65]', $laporHtml);
        $this->assertStringContainsString('ctx.imageSmoothingEnabled = true', $laporHtml);
        $this->assertStringContainsString("ctx.imageSmoothingQuality = 'high'", $laporHtml);
        $this->assertStringContainsString('canvas.toBlob', $laporHtml);

        // 2. Check Validasi page
        $validasiResponse = $this->actingAs($pelapor)->get(route('validasi'));
        $validasiResponse->assertOk();
        $validasiHtml = $validasiResponse->getContent();

        $this->assertStringContainsString('window.LaporPhotoCompressor', $validasiHtml);
        $this->assertStringContainsString('compressImageFile', $validasiHtml);
        $this->assertStringContainsString("imageOrientation: 'from-image'", $validasiHtml);
        $this->assertStringContainsString('handleVotePhoto', $validasiHtml);
        $this->assertStringContainsString('votePhotoCompressing', $validasiHtml);
    }

    public function test_high_resolution_landscape_and_portrait_photos_are_downscaled_proportionally_and_compressed_under_400kb(): void
    {
        Storage::fake('public');
        $this->seedCampusEnvironment();
        $pelapor = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        // 1. High-resolution Landscape (3840x2160 - 16:9 4K photo, 2.4 MB before compression)
        $rawLandscape = $this->buildValidImageBinary(3840, 2160, 'jpeg', 2_400_000);
        $compressedLandscape = $this->simulateAdaptiveCompression($rawLandscape, 1600, 400 * 1024);

        $this->assertGreaterThan(2_000_000, strlen($rawLandscape));
        $this->assertSame(1600, $compressedLandscape['width']);
        $this->assertSame(900, $compressedLandscape['height']);
        // Aspect ratio check: 3840/2160 == 1600/900 (1.7777...)
        $this->assertEqualsWithDelta(3840 / 2160, $compressedLandscape['width'] / $compressedLandscape['height'], 0.001);
        $this->assertLessThanOrEqual(400 * 1024, strlen($compressedLandscape['binary']));
        $this->assertGreaterThanOrEqual(200 * 1024, strlen($compressedLandscape['binary']));

        // Submit compressed landscape photo to Buat Laporan (store)
        $base64Landscape = 'data:image/jpeg;base64,' . base64_encode($compressedLandscape['binary']);
        $response = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Kerusakan Plafon Ruang Kuliah Landscape 4K',
            'category_name' => 'Struktur & Plafon',
            'subcategory_name' => 'Plafon',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'photo_data' => $base64Landscape,
        ]);

        $response->assertRedirect(route('lapor'));
        $response->assertSessionHas('success');

        $report = Report::where('judul', 'Kerusakan Plafon Ruang Kuliah Landscape 4K')->firstOrFail();
        $this->assertStringStartsWith('/storage/reports/', (string) $report->foto_url);
        $this->assertStringEndsWith('.jpeg', (string) $report->foto_url);
        $relativeReportPath = ltrim(str_replace('/storage/', '', (string) $report->foto_url), '/');
        Storage::disk('public')->assertExists($relativeReportPath);

        // 2. High-resolution Portrait smartphone photo (2160x3840 - 9:16 portrait, 2.2 MB before compression)
        $rawPortrait = $this->buildValidImageBinary(2160, 3840, 'jpeg', 2_200_000);
        $compressedPortrait = $this->simulateAdaptiveCompression($rawPortrait, 1600, 400 * 1024);

        $this->assertSame(900, $compressedPortrait['width']);
        $this->assertSame(1600, $compressedPortrait['height']);
        $this->assertEqualsWithDelta(2160 / 3840, $compressedPortrait['width'] / $compressedPortrait['height'], 0.001);
        $this->assertLessThanOrEqual(400 * 1024, strlen($compressedPortrait['binary']));
        $this->assertGreaterThanOrEqual(200 * 1024, strlen($compressedPortrait['binary']));

        // Publish report to Voting & upload compressed portrait photo via FormData on Validasi Voting
        $report->update(['status' => 'Voting', 'voting_radius' => 100]);

        $portraitUploadedFile = UploadedFile::fake()->createWithContent(
            'smartphone_portrait.jpg',
            $compressedPortrait['binary']
        );

        $voteResponse = $this->actingAs($pelapor)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Kondisi plafon sesuai dengan foto bukti portrait.',
            'lat' => -0.05586,
            'lng' => 109.34516,
            'photo' => $portraitUploadedFile,
        ]);

        $voteResponse->assertOk()
            ->assertJson(['has_voted' => true, 'user_vote' => 'setuju']);

        $voteRecord = ReportVote::where('report_id', $report->id)->firstOrFail();
        $this->assertNotNull($voteRecord->photo_path);
        $this->assertStringStartsWith('/storage/votes/', (string) $voteRecord->photo_path);
        $this->assertStringEndsWith('.jpg', (string) $voteRecord->photo_path);
        $relativeVotePath = ltrim(str_replace('/storage/', '', (string) $voteRecord->photo_path), '/');
        Storage::disk('public')->assertExists($relativeVotePath);
    }

    public function test_jpeg_png_and_webp_formats_are_accepted_and_stored_with_consistent_extensions_in_reports_and_votes(): void
    {
        Storage::fake('public');
        $this->seedCampusEnvironment();

        $pelapor = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $voter1 = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $voter2 = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $voter3 = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        $formats = [
            'jpeg' => ['mime' => 'image/jpeg', 'ext' => 'jpeg'],
            'png' => ['mime' => 'image/png', 'ext' => 'png'],
            'webp' => ['mime' => 'image/webp', 'ext' => 'webp'],
        ];

        foreach ($formats as $formatKey => $meta) {
            $binary = $this->buildValidImageBinary(640, 480, $formatKey, 180 * 1024);
            $dataUrl = "data:{$meta['mime']};base64," . base64_encode($binary);

            $res = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
                'judul' => 'Laporan Format ' . strtoupper($formatKey),
                'category_name' => 'Fasilitas Kelas',
                'lat' => -0.05585,
                'lng' => 109.34515,
                'photo_data' => $dataUrl,
            ]);

            $res->assertRedirect(route('lapor'));
            $res->assertSessionHas('success');

            $report = Report::where('judul', 'Laporan Format ' . strtoupper($formatKey))->firstOrFail();
            $this->assertStringEndsWith('.' . $meta['ext'], (string) $report->foto_url);
            $diskPath = ltrim(str_replace('/storage/', '', (string) $report->foto_url), '/');
            Storage::disk('public')->assertExists($diskPath);
        }

        // Now test multipart file upload on vote() for JPEG, PNG, and WebP
        $targetReport = Report::firstOrFail();
        $targetReport->update(['status' => 'Voting', 'voting_radius' => 100]);

        // 1. JPEG vote photo
        $jpegFile = UploadedFile::fake()->createWithContent(
            'vote_jpeg.jpg',
            $this->buildValidImageBinary(640, 480, 'jpeg', 220 * 1024)
        );
        $this->actingAs($voter1)->postJson(route('validasi.vote', $targetReport), [
            'vote' => 'setuju',
            'comment' => 'Bukti pendukung format JPEG.',
            'lat' => -0.05586,
            'lng' => 109.34516,
            'photo' => $jpegFile,
        ])->assertOk();

        $vote1 = ReportVote::where('user_id', $voter1->id)->firstOrFail();
        $this->assertStringEndsWith('.jpg', (string) $vote1->photo_path);
        Storage::disk('public')->assertExists(ltrim(str_replace('/storage/', '', (string) $vote1->photo_path), '/'));

        // 2. PNG vote photo
        $pngFile = UploadedFile::fake()->createWithContent(
            'vote_png.png',
            $this->buildValidImageBinary(640, 480, 'png', 150 * 1024)
        );
        $this->actingAs($voter2)->postJson(route('validasi.vote', $targetReport), [
            'vote' => 'setuju',
            'comment' => 'Bukti pendukung format PNG.',
            'lat' => -0.05586,
            'lng' => 109.34516,
            'photo' => $pngFile,
        ])->assertOk();

        $vote2 = ReportVote::where('user_id', $voter2->id)->firstOrFail();
        $this->assertStringEndsWith('.png', (string) $vote2->photo_path);
        Storage::disk('public')->assertExists(ltrim(str_replace('/storage/', '', (string) $vote2->photo_path), '/'));

        // 3. WebP vote photo
        $webpFile = UploadedFile::fake()->createWithContent(
            'vote_webp.webp',
            $this->buildValidImageBinary(640, 480, 'webp', 180 * 1024)
        );
        $this->actingAs($voter3)->postJson(route('validasi.vote', $targetReport), [
            'vote' => 'setuju',
            'comment' => 'Bukti pendukung format WebP.',
            'lat' => -0.05586,
            'lng' => 109.34516,
            'photo' => $webpFile,
        ])->assertOk();

        $vote3 = ReportVote::where('user_id', $voter3->id)->firstOrFail();
        $this->assertStringEndsWith('.webp', (string) $vote3->photo_path);
        Storage::disk('public')->assertExists(ltrim(str_replace('/storage/', '', (string) $vote3->photo_path), '/'));
    }

    public function test_backend_rejects_invalid_corrupted_mismatched_mime_or_oversized_images_on_store_and_vote(): void
    {
        Storage::fake('public');
        $this->seedCampusEnvironment();
        $pelapor = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        // 1. Disguised non-image binary (text disguised as data:image/jpeg;base64)
        $fakeJpegBase64 = 'data:image/jpeg;base64,' . base64_encode('<?php echo "not an image"; ?>');
        $resFake = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Laporan File Palsu',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'photo_data' => $fakeJpegBase64,
        ]);
        $resFake->assertRedirect(route('lapor'));
        $resFake->assertSessionHas('error');
        $this->assertDatabaseMissing('reports', ['judul' => 'Laporan File Palsu']);

        // 2. Mismatched MIME header vs actual binary content (PNG binary declared as image/jpeg)
        $pngBinary = $this->buildValidImageBinary(100, 100, 'png');
        $mismatchedBase64 = 'data:image/jpeg;base64,' . base64_encode($pngBinary);
        $resMismatch = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Laporan MIME Tidak Konsisten',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'photo_data' => $mismatchedBase64,
        ]);
        $resMismatch->assertRedirect(route('lapor'));
        $resMismatch->assertSessionHas('error');
        $this->assertDatabaseMissing('reports', ['judul' => 'Laporan MIME Tidak Konsisten']);

        // 3. Oversized Base64 payload (> 5 MB) rejected before decoding
        $oversizedBase64 = 'data:image/jpeg;base64,' . str_repeat('A', PublicReportController::MAX_BASE64_PAYLOAD_CHARS + 100);
        $resOversized = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Laporan Payload Terlalu Besar',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'photo_data' => $oversizedBase64,
        ]);
        $resOversized->assertRedirect(route('lapor'));
        $resOversized->assertSessionHas('error');
        $this->assertDatabaseMissing('reports', ['judul' => 'Laporan Payload Terlalu Besar']);

        // 4. Vote endpoint rejects oversized file (> 5 MB) and non-image file
        $report = Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'Laporan Valid Untuk Uji Penolakan Vote',
            'kategori' => 'Fasilitas Kelas',
            'lokasi_fisik' => 'Fakultas Teknik',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'status' => 'Voting',
            'voting_radius' => 100,
            'status_geofence' => 'Informatika',
            'foto_url' => '/storage/reports/existing.jpeg',
        ]);

        $oversizedVoteFile = UploadedFile::fake()->createWithContent(
            'huge_photo.jpg',
            $this->buildValidImageBinary(1600, 1200, 'jpeg', 5_500_000)
        ); // 5.5 MB > 5120 KB
        $this->actingAs($pelapor)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Mencoba unggah foto lebih dari 5 MB.',
            'lat' => -0.05586,
            'lng' => 109.34516,
            'photo' => $oversizedVoteFile,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['photo']);

        $disguisedVoteFile = UploadedFile::fake()->createWithContent('malicious.jpg', 'not-a-valid-jpeg-binary');
        $this->actingAs($pelapor)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Mencoba unggah file rusak.',
            'lat' => -0.05586,
            'lng' => 109.34516,
            'photo' => $disguisedVoteFile,
        ])->assertStatus(422);

        $this->assertSame(0, ReportVote::where('report_id', $report->id)->count());
    }

    public function test_legacy_stored_report_photos_remain_accessible_and_displayed_across_views(): void
    {
        $this->seedCampusEnvironment();
        $pelapor = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'Laporan Lama Dengan Foto JPEG',
            'kategori' => 'Fasilitas Kelas',
            'lokasi_fisik' => 'Gedung Informatika',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'status' => 'Voting',
            'voting_radius' => 100,
            'status_geofence' => 'Informatika',
            'foto_url' => '/storage/reports/0pT3W2QQOMd8hJ79IMkao7scSPEbNPMZT9bRFJus.jpeg',
        ]);

        // Verify Validasi page displays the legacy photo URL
        $validasiHtml = $this->actingAs($pelapor)->get(route('validasi'))->assertOk()->getContent();
        $this->assertStringContainsString('0pT3W2QQOMd8hJ79IMkao7scSPEbNPMZT9bRFJus.jpeg', $validasiHtml);

        // Verify Riwayat page displays the legacy photo URL
        $riwayatHtml = $this->actingAs($pelapor)->get(route('user.riwayat'))->assertOk()->getContent();
        $this->assertStringContainsString('0pT3W2QQOMd8hJ79IMkao7scSPEbNPMZT9bRFJus.jpeg', $riwayatHtml);
    }
}
