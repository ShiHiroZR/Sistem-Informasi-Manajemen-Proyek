<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Proposal;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DynamicRoleLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dynamic_role_lifecycle_from_user_to_pm_and_team_and_back_to_user(): void
    {
        Storage::fake('public');

        $po = User::factory()->create(['role' => 'po']);

        // 1. MAHASISWA BARU DAFTAR AKUN (Role otomatis 'user')
        $registerRes = $this->post(route('register'), [
            'name' => 'Bintang Mahasiswa Baru',
            'email' => 'bintang.mhs@demo.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '08987654321',
        ]);
        $registerRes->assertRedirect(route('dashboard'));

        $calonPM = User::where('email', 'bintang.mhs@demo.com')->firstOrFail();
        $this->assertEquals('user', $calonPM->role);

        // Calon PM mengakses dashboard dan melihat dashboard Mahasiswa (User Biasa)
        $dashRes = $this->actingAs($calonPM)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertInertia(fn (Assert $page) => $page->component('Dashboards/User'));

        // Buat calon anggota tim kedua (role otomatis 'user')
        $calonTim = User::create([
            'name' => 'Dinda Calon Tim',
            'email' => 'dinda.calon@demo.com',
            'password' => bcrypt('password123'),
            'role' => 'user',
        ]);
        $this->assertEquals('user', $calonTim->role);

        // 2. PO MEMBUAT PROYEK OPEN BIDDING
        $project = Project::create([
            'title' => 'Sistem Rekomendasi Skripsi AI',
            'description' => 'Proyek TEFA kecerdasan buatan',
            'status' => 'open_bidding',
            'po_id' => $po->id,
            'budget' => 10000000,
        ]);

        // 3. MAHASISWA (USER BIASA) MENGAJUKAN DIRI SEBAGAI PM DENGAN KIRIM PROPOSAL & CHARTER
        $dummyProposal = UploadedFile::fake()->create('Proposal_Bintang_AI.docx', 300, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $dummyCharter = UploadedFile::fake()->create('Charter_Bintang_AI.pdf', 200, 'application/pdf');
        $proposalRes = $this->actingAs($calonPM)->post(route('proposals.store', $project), [
            'file' => $dummyProposal,
            'charter_file' => $dummyCharter,
            'notes' => 'Saya mengajukan diri memimpin proyek ini dengan stack Next.js dan Python FastAPI.',
        ]);
        $proposalRes->assertRedirect();

        $proposal = Proposal::where('project_id', $project->id)->where('pm_id', $calonPM->id)->firstOrFail();
        $this->assertEquals('submitted', $proposal->status);

        // 4. PO MEMILIH PROPOSAL CALON PM SEBAGAI PEMENANG BIDDING
        $awardRes = $this->actingAs($po)->post(route('projects.award', $project), [
            'proposal_id' => $proposal->id,
        ]);
        $awardRes->assertRedirect();

        $project->refresh();
        $calonPM->refresh();
        $this->assertEquals('on_going', $project->status);
        $this->assertEquals($calonPM->id, $project->pm_id);

        // PERAN BINTANG OTOMATIS NAIK MENJADI 'pm'
        $this->assertEquals('pm', $calonPM->role);

        // Saat mengakses dashboard, tampil dashboard PM
        $pmDash = $this->actingAs($calonPM)->get(route('dashboard'));
        $pmDash->assertOk();
        $pmDash->assertInertia(fn (Assert $page) => $page->component('Dashboards/Pm'));

        // 5. PM MENGUNDANG CALON TIM (DINDA) DENGAN KONTRAK KERJA
        $dummyKontrak = UploadedFile::fake()->create('Kontrak_Dinda_AI.pdf', 200, 'application/pdf');
        $inviteRes = $this->actingAs($calonPM)->post(route('team.invite', $project), [
            'user_id' => $calonTim->id,
            'role_in_project' => 'AI Engineer',
            'contract_file' => $dummyKontrak,
        ]);
        $inviteRes->assertRedirect();

        $member = TeamMember::where('project_id', $project->id)->where('user_id', $calonTim->id)->firstOrFail();
        $this->assertEquals('invited', $member->status);

        // DINDA MENERIMA UNDANGAN & MENYETUJUI KONTRAK (WAJIB UNGGAH KONTRAK BERTANDATANGAN)
        $acceptRes = $this->actingAs($calonTim)->post(route('team.respond', $member), [
            'response' => 'accepted',
            'signed_contract' => UploadedFile::fake()->create('Kontrak_Dinda_Signed.pdf', 150, 'application/pdf'),
        ]);
        $acceptRes->assertRedirect(route('dashboard'));

        $calonTim->refresh();
        // PERAN DINDA OTOMATIS NAIK MENJADI 'tim'
        $this->assertEquals('tim', $calonTim->role);

        // Saat Dinda mengakses dashboard, tampil dashboard Tim
        $timDash = $this->actingAs($calonTim)->get(route('dashboard'));
        $timDash->assertOk();
        $timDash->assertInertia(fn (Assert $page) => $page->component('Dashboards/Tim'));

        // 6. PROYEK BERJALAN HINGGA SERAH TERIMA BAST (SELESAI)
        $project->update(['status' => 'handover']);

        // PO MENYETUJUI BAST (WAJIB UNGGAH BAST BERTANDATANGAN)
        $bastRes = $this->actingAs($po)->post(route('bast.review', $project), [
            'status' => 'approved',
            'notes' => 'Hasil pekerjaan sangat memuaskan dan memenuhi seluruh standar industri.',
            'signed_file' => UploadedFile::fake()->create('BAST_Signed_PO.pdf', 200, 'application/pdf'),
        ]);
        $bastRes->assertRedirect();

        $project->refresh();
        $calonPM->refresh();
        $calonTim->refresh();

        $this->assertEquals('selesai', $project->status);

        // SETELAH PROYEK SELESAI, PERAN PM DAN ANGGOTA TIM OTOMATIS KEMBALI JADI 'user' BIASA!
        $this->assertEquals('user', $calonPM->role);
        $this->assertEquals('user', $calonTim->role);

        // Keduanya saat membuka dashboard kembali melihat dashboard Mahasiswa (User Biasa) dengan portofolio proyek selesai
        $finalPmDash = $this->actingAs($calonPM)->get(route('dashboard'));
        $finalPmDash->assertOk();
        $finalPmDash->assertInertia(fn (Assert $page) => $page
            ->component('Dashboards/User')
            ->where('completedProjects.0.title', 'Sistem Rekomendasi Skripsi AI')
        );

        $finalTimDash = $this->actingAs($calonTim)->get(route('dashboard'));
        $finalTimDash->assertOk();
        $finalTimDash->assertInertia(fn (Assert $page) => $page
            ->component('Dashboards/User')
            ->where('completedProjects.0.title', 'Sistem Rekomendasi Skripsi AI')
        );
    }
}
