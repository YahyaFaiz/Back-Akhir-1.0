<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportVote;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\FacultyStudyProgramSeeder;
use Database\Seeders\GeofenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DuplicateReportVotingTest extends TestCase
{
    use RefreshDatabase;

    private function sampleBase64Png(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    }

    public function test_buat_laporan_duplicate_modal_renders_voting_setuju_and_kirim_voting_controls(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
            CategorySeeder::class,
        ]);

        $pelapor = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        $response = $this->actingAs($pelapor)->get(route('lapor', [
            'lat' => -0.056000,
            'lng' => 109.345000,
            'accuracy' => 12,
        ]));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Konfirmasi Kemiripan Laporan', $html);
        $this->assertStringContainsString('Kerusakan Serupa Telah Dilaporkan!', $html);
        $this->assertStringContainsString('Voting Setuju', $html);
        $this->assertStringContainsString('Kirim Voting', $html);
        $this->assertStringContainsString('toggleSelectDuplicateVote', $html);
        $this->assertStringContainsString('submitDuplicateVote', $html);
    }

    public function test_duplicate_modal_check_and_send_voting_setuju_end_to_end(): void
    {
        Storage::fake('public');

        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
            CategorySeeder::class,
        ]);

        $reporter1 = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $reporter2 = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        $existingReport = Report::create([
            'user_id' => $reporter1->id,
            'judul' => 'Papan Tulis (Whiteboard) Rusak (d41)',
            'area_group' => 'Ruang Kuliah / Kelas',
            'kategori' => 'Perabotan & Inventaris Kelas',
            'detail_kategori' => 'Papan Tulis (Whiteboard)',
            'severity_level' => Report::SEVERITY_SEDANG,
            'lokasi_fisik' => 'Fakultas Teknik — Dasar / Lantai 1, d41',
            'lantai' => 'Dasar / Lantai 1',
            'ruangan' => 'd41',
            'ruangan_norm' => 'D41',
            'lat' => -0.056000,
            'lng' => 109.345000,
            'email_pelapor' => $reporter1->email,
            'nama_pelapor' => $reporter1->name,
            'nim_pelapor' => '-',
            'role_pelapor' => 'Mahasiswa',
            'voting' => 0,
            'voting_radius' => 25,
            'status' => 'Voting',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/sample.jpg',
        ]);

        // 1. Reporter 2 checks duplicate -> receives candidate with can_support = true
        $checkResponse = $this->actingAs($reporter2)->postJson(route('lapor.check-duplicate'), [
            'lat' => -0.056040,
            'lng' => 109.345040,
            'category_group' => 'Ruang Kuliah / Kelas',
            'category_name' => 'Perabotan & Inventaris Kelas',
            'subcategory_name' => 'Papan Tulis (Whiteboard)',
            'lantai' => 'Dasar / Lantai 1',
            'ruangan' => 'Ruang D-41',
            'judul' => 'Papan Tulis Rusak di D41',
        ]);

        $checkResponse->assertOk()
            ->assertJson([
                'has_duplicates' => true,
            ]);

        $candidates = $checkResponse->json('candidates');
        $this->assertNotEmpty($candidates);
        $this->assertSame($existingReport->id, $candidates[0]['id']);
        $this->assertTrue($candidates[0]['can_support']);
        $this->assertFalse($candidates[0]['already_supported']);

        // 2. Reporter 2 selects "Voting Setuju" and sends "Kirim Voting"
        $voteResponse = $this->actingAs($reporter2)->postJson(route('lapor.duplicate.support', $existingReport), [
            'vote' => 'setuju',
            'lat' => -0.056040,
            'lng' => 109.345040,
            'comment' => 'Benar papan tulis di ruang D41 retak dan tidak bisa dihapus.',
            'photo_data' => $this->sampleBase64Png(),
        ]);

        $voteResponse->assertOk()
            ->assertJson([
                'report_id' => $existingReport->id,
                'status' => 'Voting',
                'voting' => 1,
                'setuju_count' => 1,
                'tidak_count' => 0,
                'has_voted' => true,
                'user_vote' => 'setuju',
            ]);

        $this->assertDatabaseHas('report_votes', [
            'report_id' => $existingReport->id,
            'user_id' => $reporter2->id,
            'vote' => 'setuju',
            'source' => ReportVote::SOURCE_DUPLICATE_SUPPORT,
        ]);

        $this->assertSame(1, $existingReport->fresh()->voting);

        $savedVote = ReportVote::where('report_id', $existingReport->id)
            ->where('user_id', $reporter2->id)
            ->firstOrFail();
        $this->assertNotNull($savedVote->photo_path);
        $relativeVotePath = ltrim(str_replace('/storage/', '', (string) $savedVote->photo_path), '/');
        Storage::disk('public')->assertExists($relativeVotePath);

        // 3. Anti-duplicate vote: Reporter 2 cannot vote a second time
        $secondVote = $this->actingAs($reporter2)->postJson(route('lapor.duplicate.support', $existingReport), [
            'vote' => 'setuju',
            'lat' => -0.056040,
            'lng' => 109.345040,
        ]);
        $secondVote->assertStatus(422);

        // 4. Reporter 1 (who hasn't cast their 1-account-1-vote yet) can also cast 1 vote if within radius
        $creatorCheck = $this->actingAs($reporter1)->postJson(route('lapor.check-duplicate'), [
            'lat' => -0.056010,
            'lng' => 109.345010,
            'category_group' => 'Ruang Kuliah / Kelas',
            'category_name' => 'Perabotan & Inventaris Kelas',
            'subcategory_name' => 'Papan Tulis (Whiteboard)',
            'lantai' => 'Dasar / Lantai 1',
            'ruangan' => 'd41',
            'judul' => 'Papan Tulis (Whiteboard) Rusak (d41)',
        ]);
        $creatorCheck->assertOk();
        $this->assertTrue($creatorCheck->json('candidates.0.can_support'));

        $creatorVote = $this->actingAs($reporter1)->postJson(route('lapor.duplicate.support', $existingReport), [
            'vote' => 'setuju',
            'lat' => -0.056010,
            'lng' => 109.345010,
            'comment' => 'Konfirmasi kondisi masih belum diperbaiki.',
        ]);
        $creatorVote->assertOk()
            ->assertJson([
                'voting' => 2,
                'setuju_count' => 2,
                'has_voted' => true,
                'user_vote' => 'setuju',
            ]);

        // 5. Radius enforcement: voter outside voting_radius (e.g. ~80m away > 25m) is rejected with 422
        $outsideVoter = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $outsideVote = $this->actingAs($outsideVoter)->postJson(route('lapor.duplicate.support', $existingReport), [
            'vote' => 'setuju',
            'lat' => -0.056800,
            'lng' => 109.345000,
        ]);
        $outsideVote->assertStatus(422);
    }
}
