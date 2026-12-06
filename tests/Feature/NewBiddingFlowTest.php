<?php

namespace Tests\Feature;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NewBiddingFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_template_menu_is_restricted_from_regular_users(): void
    {
        $userBiasa = User::where('role', 'user')->first() ?? User::factory()->create(['role' => 'user']);
        $pm = User::where('role', 'pm')->first() ?? User::factory()->create(['role' => 'pm']);
        $po = User::where('role', 'po')->first() ?? User::factory()->create(['role' => 'po']);

        // User biasa dilarang mengakses template dokumen (403 Forbidden)
        $resUser = $this->actingAs($userBiasa)->get(route('templates.index'));
        $resUser->assertStatus(403);

        // PM dan PO dapat mengakses template dokumen (200 OK)
        $resPm = $this->actingAs($pm)->get(route('templates.index'));
        $resPm->assertOk();

        $resPo = $this->actingAs($po)->get(route('templates.index'));
        $resPo->assertOk();
    }

    public function test_po_creates_project_with_target_end_date_and_no_budget_or_duration(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $targetDate = now()->addDays(90)->toDateString();

        $response = $this->actingAs($po)->post(route('projects.store'), [
            'title' => 'Aplikasi Smart Farming TEFA',
            'description' => 'Sistem monitoring kelembapan tanah dan irigasi otomatis.',
            'requirements' => "Modul Sensor IoT\nModul Kontrol Pompa Air\nDashboard Mobile App",
            'target_end_date' => $targetDate,
            'bidding_deadline' => now()->addDays(14)->format('Y-m-d\TH:i'),
            'action' => 'open_bidding',
        ]);

        $response->assertRedirect();

        $project = Project::where('title', 'Aplikasi Smart Farming TEFA')->firstOrFail();
        $this->assertEquals('open_bidding', $project->status);
        $this->assertEquals(0, (int)$project->budget);
        $this->assertEquals(0, $project->estimated_duration);
        $this->assertEquals($targetDate, $project->target_end_date->toDateString());
    }

    public function test_regular_user_sees_clean_detail_and_can_submit_comprehensive_bidding(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $userBiasa = User::where('role', 'user')->first() ?? User::factory()->create(['role' => 'user']);
        $userBiasa->update(['role' => 'user']);

        $project = Project::create([
            'title' => 'Pengembangan Marketplace Kampus',
            'description' => 'Platform jual beli karya mahasiswa.',
            'requirements' => "Fitur Katalog Produk\nPayment Gateway\nChat Penjual-Pembeli",
            'budget' => 0,
            'estimated_duration' => 0,
            'target_end_date' => now()->addDays(60)->toDateString(),
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        // 1. Tampilan untuk user biasa selama open bidding: tidak melihat Kanban atau tab penuh
        $viewRes = $this->actingAs($userBiasa)->get(route('projects.show', $project));
        $viewRes->assertOk();
        $viewRes->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('permissions.show_full_tabs', false)
            ->where('permissions.can_submit_bidding', true)
            ->where('project.description', 'Platform jual beli karya mahasiswa.')
            ->where('headerAction', null)
        );

        // 2. User biasa mengajukan proposal bidding komprehensif
        $proposalFile = UploadedFile::fake()->create('Proposal_Marketplace.pdf', 300, 'application/pdf');
        $charterFile = UploadedFile::fake()->create('Draft_Charter_Marketplace.docx', 250, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $biddingRes = $this->actingAs($userBiasa)->post(route('proposals.store', $project), [
            'file' => $proposalFile,
            'charter_file' => $charterFile,
            'offered_budget' => 18000000,
            'offered_duration' => 50,
            'team_size' => 4,
            'notes' => 'Kami siap mengerjakan tepat waktu dengan arsitektur microservices.',
            'milestones' => [
                [
                    'title' => 'Milestone 1: Desain UI/UX & Mockup',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(14)->toDateString(),
                    'description' => 'Perancangan wireframe dan prototype',
                ],
                [
                    'title' => 'Milestone 2: Backend API & Database',
                    'start_date' => now()->addDays(15)->toDateString(),
                    'end_date' => now()->addDays(35)->toDateString(),
                    'description' => 'Penyusunan API modul katalog & transaksi',
                ],
                [
                    'title' => 'Milestone 3: Integrasi & UAT',
                    'start_date' => now()->addDays(36)->toDateString(),
                    'end_date' => now()->addDays(50)->toDateString(),
                    'description' => 'Testing menyeluruh dan serah terima',
                ],
            ],
        ]);

        $biddingRes->assertRedirect();
        $biddingRes->assertSessionHas('success');

        $proposal = Proposal::where('project_id', $project->id)->where('pm_id', $userBiasa->id)->firstOrFail();
        $this->assertEquals(18000000, (int)$proposal->offered_budget);
        $this->assertEquals(50, $proposal->offered_duration);
        $this->assertEquals(4, $proposal->team_size);
        $this->assertCount(3, $proposal->milestones_data);
        $this->assertEquals('submitted', $proposal->status);

        // 3. User membuka kembali detail: melihat status pengajuan dan rincian yang diajukan
        $viewAfterSubmit = $this->actingAs($userBiasa)->get(route('projects.show', $project));
        $viewAfterSubmit->assertOk();
        $viewAfterSubmit->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('myProposal.offered_budget', 18000000)
            ->where('myProposal.offered_duration', 50)
            ->where('myProposal.status', 'submitted')
        );

        // 4. PO mereview dan menetapkan userBiasa sebagai PM Pemenang (Awarded)
        $awardRes = $this->actingAs($po)->post(route('projects.award', $project), [
            'proposal_id' => $proposal->id,
        ]);
        $awardRes->assertRedirect();

        $project->refresh();
        $userBiasa->refresh();

        $this->assertEquals('on_going', $project->status);
        $this->assertEquals($userBiasa->id, $project->pm_id);
        $this->assertEquals('pm', $userBiasa->role); // Ter-upgrade jadi PM
        $this->assertEquals(18000000, (int)$project->budget); // Anggaran diadopsi dari proposal
        $this->assertEquals(50, $project->estimated_duration); // Durasi diadopsi dari proposal

        // Milestone resmi proyek otomatis dibuat dari rancangan proposal
        $this->assertEquals(3, $project->milestones()->count());
        $this->assertEquals('Milestone 1: Desain UI/UX & Mockup', $project->milestones()->first()->title);

        // Dokumen charter otomatis terdaftar & disetujui otomatis di proyek
        $this->assertNotNull($project->latestCharterDocument());
        $this->assertEquals('approved', $project->charterApproval?->status);
        $this->assertEquals('approved', $proposal->fresh()->latestApproval?->status);
        $this->assertTrue($project->hasBaseline());

        // 5. Setelah terpilih jadi PM, tombol Kanban & seluruh tab aktif untuk PM
        $pmView = $this->actingAs($userBiasa)->get(route('projects.show', $project));
        $pmView->assertOk();
        $pmView->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('permissions.show_full_tabs', true)
            ->where('permissions.is_pm', true)
            ->where('headerAction.url', fn ($url) => str_contains($url, '#section-kontrak') || str_contains($url, 'schedules'))
        );
    }

    public function test_bast_submission_is_locked_until_progress_reaches_100_percent(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);

        $project = Project::create([
            'title' => 'Sistem Rekam Medis Klinik',
            'description' => 'Rekam medis elektronik.',
            'budget' => 20000000,
            'estimated_duration' => 60,
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
        ]);

        $milestone = Milestone::create([
            'project_id' => $project->id,
            'title' => 'Milestone Modul Pasien',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'order' => 1,
            'progress' => 0,
        ]);

        $task = Task::create([
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'title' => 'Fitur Pendaftaran Pasien',
            'assigned_to' => $pm->id,
            'status' => 'in_progress', // Belum done -> progres 0%
            'progress_percent' => 50,
        ]);

        $this->assertLessThan(100, $project->calculateOverallProgress());

        // 1. PM mencoba unggah BAST saat progres belum 100% -> Harus DITOLAK
        $dummyBast = UploadedFile::fake()->create('BAST_Prematur.pdf', 300, 'application/pdf');
        $uploadFailed = $this->actingAs($pm)->post(route('bast.upload', $project), [
            'file' => $dummyBast,
            'notes' => 'Mencoba submit sebelum tuntas',
        ]);
        $uploadFailed->assertRedirect();
        $uploadFailed->assertSessionHas('error');
        $project->refresh();
        $this->assertEquals('on_going', $project->status); // Status tetap on_going

        // 2. Tuntaskan task sampai progres 100%
        $task->update(['status' => 'done', 'progress_percent' => 100]);
        $milestone->recalculateProgress();
        $this->assertEquals(100.0, $project->calculateOverallProgress());

        // 3. PM unggah BAST setelah progres 100% -> Sukses beralih ke handover
        $uploadSuccess = $this->actingAs($pm)->post(route('bast.upload', $project), [
            'file' => $dummyBast,
            'notes' => 'Seluruh task dan modul selesai 100%.',
        ]);
        $uploadSuccess->assertRedirect();
        $uploadSuccess->assertSessionHas('success');

        $project->refresh();
        $this->assertEquals('handover', $project->status);
    }

    public function test_project_detail_view_cleans_unwanted_texts_and_optimizes_po_experience(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $userBiasa = User::factory()->create(['role' => 'user']);
        $userBiasa->update(['role' => 'user']);

        $project = Project::create([
            'title' => 'Aplikasi Monitoring Laboratorium IoT',
            'description' => 'Sistem pemantauan suhu dan kelembaban IoT.',
            'budget' => 0,
            'estimated_duration' => 0,
            'target_end_date' => now()->addDays(60),
            'bidding_deadline' => now()->addDays(10),
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        // 1. Dilihat oleh user biasa: tidak ada PM terpilih
        $userView = $this->actingAs($userBiasa)->get(route('projects.show', $project));
        $userView->assertOk();
        $userView->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('project.pm', null)
            ->where('permissions.is_privileged', false)
        );
        $userView->assertDontSee('Project Manager Terpilih:');
        $userView->assertDontSee('Belum Ditentukan');
        $userView->assertDontSee('Ditentukan via Bidding');
        $userView->assertDontSee('Belum Pengajuan');

        // 2. Dilihat oleh Product Owner: melihat Mode PO & Tender Board
        $poView = $this->actingAs($po)->get(route('projects.show', $project));
        $poView->assertOk();
        $poView->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('permissions.is_privileged', true)
            ->where('project.status', 'open_bidding')
        );
        $poView->assertDontSee('Project Manager Terpilih:');
        $poView->assertDontSee('Belum Ditentukan');
        $poView->assertDontSee('Ditentukan via Bidding');
        $poView->assertDontSee('Belum Pengajuan');

        // 3. User mengajukan proposal + project charter
        $fileProposal = UploadedFile::fake()->create('Proposal_IoT.pdf', 500, 'application/pdf');
        $fileCharter = UploadedFile::fake()->create('Charter_IoT.pdf', 300, 'application/pdf');
        $this->actingAs($userBiasa)->post(route('proposals.store', $project), [
            'file' => $fileProposal,
            'charter_file' => $fileCharter,
            'offered_budget' => 12000000,
            'offered_duration' => 40,
            'team_size' => 3,
            'notes' => 'Siap mengerjakan dengan modul ESP32.',
            'milestones' => [
                [
                    'title' => 'Milestone 1: Prototype Sensor',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(15)->toDateString(),
                ]
            ],
        ]);

        // 4. PO membuka kembali detail: melihat rincian pelamar di panel evaluasi tender
        $poViewAfterProposal = $this->actingAs($po)->get(route('projects.show', $project));
        $poViewAfterProposal->assertOk();
        $poViewAfterProposal->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('proposals.0.pm_name', $userBiasa->name)
            ->where('proposals.0.offered_budget', 12000000)
            ->where('proposals.0.offered_duration', 40)
        );
        $poViewAfterProposal->assertDontSee('Simpan Penilaian');

        // 5. PO menetapkan pemenang tender
        $proposal = Proposal::where('project_id', $project->id)->where('pm_id', $userBiasa->id)->firstOrFail();
        $this->actingAs($po)->post(route('projects.award', $project), [
            'proposal_id' => $proposal->id,
        ]);

        $project->refresh();
        $this->assertEquals('on_going', $project->status);
        $this->assertEquals($userBiasa->id, $project->pm_id);
        $this->assertEquals(12000000, (int)$project->budget);

        // 6. Tampilan pasca pemenang terpilih: PM dan Budget kini muncul resmi
        $poViewAwarded = $this->actingAs($po)->get(route('projects.show', $project));
        $poViewAwarded->assertOk();
        $poViewAwarded->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('project.pm.name', $userBiasa->name)
            ->where('project.budget', 12000000)
        );
    }

    public function test_active_pm_and_team_member_can_view_open_bidding_list_but_cannot_submit_bidding(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $activePm = User::factory()->create(['role' => 'pm']);
        $activeTim = User::factory()->create(['role' => 'tim']);

        $activeUserProject = Project::create([
            'title' => 'Proyek Aktif Berjalan (Test Isolasi)',
            'description' => 'Proyek aktif agar PM dan Tim terkunci dari pengajuan bidding baru.',
            'budget' => 15000000,
            'estimated_duration' => 30,
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $activePm->id,
        ]);

        TeamMember::create([
            'project_id' => $activeUserProject->id,
            'user_id' => $activeTim->id,
            'role_in_project' => 'Developer',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        $this->assertEquals('pm', $activePm->role);
        $this->assertEquals('tim', $activeTim->role);
        $this->assertTrue($activePm->isInActiveProject());
        $this->assertTrue($activeTim->isInActiveProject());

        $openProject = Project::create([
            'title' => 'Sistem Manajemen Inventaris Lab Baru',
            'description' => 'Proyek open bidding untuk diuji oleh PM dan Tim aktif.',
            'requirements' => 'Modul inventaris barang',
            'budget' => 0,
            'estimated_duration' => 0,
            'target_end_date' => now()->addDays(60)->toDateString(),
            'bidding_deadline' => now()->addDays(10),
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        // 1. PM aktif dapat melihat daftar open bidding, namun tidak boleh mengajukan proposal
        $pmListRes = $this->actingAs($activePm)->get(route('projects.index', ['status' => 'open_bidding']));
        $pmListRes->assertOk();
        $pmListRes->assertInertia(function (Assert $page) use ($openProject) {
            $page->component('Projects/Index');
            $items = collect($page->toArray()['props']['projects']['data']);
            $found = $items->firstWhere('title', $openProject->title);
            $this->assertNotNull($found);
            $this->assertStringNotContainsString('Ajukan Proposal Bidding', $found['smart_action']['label'] ?? '');
        });

        // Dashboard PM menampilkan proyek open bidding dalam mode lihat detail (bukan Kirim Proposal)
        $pmDashRes = $this->actingAs($activePm)->get(route('dashboard'));
        $pmDashRes->assertOk();
        $pmDashRes->assertInertia(function (Assert $page) use ($openProject) {
            $page->component('Dashboards/Pm');
            $found = collect($page->toArray()['props']['availableBiddings'])->firstWhere('title', $openProject->title);
            $this->assertNotNull($found);
            $this->assertFalse($found['can_submit_bidding']);
        });

        // 2. Anggota Tim aktif dapat melihat daftar open bidding
        $timDashRes = $this->actingAs($activeTim)->get(route('dashboard'));
        $timDashRes->assertOk();
        $timDashRes->assertInertia(fn (Assert $page) => $page->component('Dashboards/Tim'));

        $timListRes = $this->actingAs($activeTim)->get(route('projects.index', ['status' => 'open_bidding']));
        $timListRes->assertOk();
        $timListRes->assertInertia(function (Assert $page) use ($openProject) {
            $page->component('Projects/Index');
            $items = collect($page->toArray()['props']['projects']['data']);
            $found = $items->firstWhere('title', $openProject->title);
            $this->assertNotNull($found);
            $this->assertStringNotContainsString('Ajukan Proposal Bidding', $found['smart_action']['label'] ?? '');
        });

        // 3. Detail proyek open bidding menampilkan info blokir bidding bagi PM & Tim aktif
        foreach ([$activePm, $activeTim] as $activeUser) {
            $detailRes = $this->actingAs($activeUser)->get(route('projects.show', $openProject));
            $detailRes->assertOk();
            $detailRes->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Show')
                ->where('project.title', $openProject->title)
                ->where('permissions.can_submit_bidding', false)
            );

            // 4. Backend menolak pengajuan proposal (403 Forbidden)
            $proposalFile = UploadedFile::fake()->create('Proposal_Ditolak.pdf', 200, 'application/pdf');
            $submitRes = $this->actingAs($activeUser)->post(route('proposals.store', $openProject), [
                'file' => $proposalFile,
                'offered_budget' => 10000000,
                'offered_duration' => 30,
                'team_size' => 2,
                'notes' => 'Mencoba submit saat masih aktif di proyek lain.',
            ]);
            $submitRes->assertStatus(403);
            $this->assertDatabaseMissing('proposals', [
                'project_id' => $openProject->id,
                'pm_id' => $activeUser->id,
            ]);
        }

        // 5. Setelah proyek aktifnya selesai, user kembali bebas dan bisa mengajukan bidding
        $activeUserProject->update(['status' => 'selesai']);
        $activePm->syncDynamicRole();
        $activePm->refresh();

        $this->assertEquals('user', $activePm->role);
        $this->assertTrue($activePm->canSubmitBidding($openProject));

        // 6. Dashboard user & detail proyek mengizinkan pengajuan bidding
        $dashRes = $this->actingAs($activePm)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertInertia(function (Assert $page) use ($openProject) {
            $page->component('Dashboards/User');
            $found = collect($page->toArray()['props']['openBiddings'])->firstWhere('id', $openProject->id);
            $this->assertNotNull($found);
        });

        $openDetailRes = $this->actingAs($activePm)->get(route('projects.show', $openProject));
        $openDetailRes->assertOk();
        $openDetailRes->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('permissions.can_submit_bidding', true)
            ->where('project.status', 'open_bidding')
        );

        $allowedFile = UploadedFile::fake()->create('Proposal_Diizinkan.pdf', 200, 'application/pdf');
        $allowedCharter = UploadedFile::fake()->create('Charter_Diizinkan.pdf', 200, 'application/pdf');
        $allowedRes = $this->actingAs($activePm)->post(route('proposals.store', $openProject), [
            'file' => $allowedFile,
            'charter_file' => $allowedCharter,
            'offered_budget' => 11000000,
            'offered_duration' => 35,
            'team_size' => 3,
            'notes' => 'Proyek sebelumnya sudah selesai, siap memimpin proyek baru.',
        ]);
        $allowedRes->assertRedirect();
        $allowedRes->assertSessionHas('success');
        $this->assertDatabaseHas('proposals', [
            'project_id' => $openProject->id,
            'pm_id' => $activePm->id,
        ]);
    }

    public function test_bidding_proposal_milestones_cannot_exceed_offered_duration_or_project_target_end_date(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $calonPm = User::factory()->create(['role' => 'user']);

        $project = Project::create([
            'title' => 'Proyek Tender Batas Waktu',
            'description' => 'Proyek untuk menguji batas durasi milestone saat bidding.',
            'budget' => 0,
            'estimated_duration' => 0,
            'target_end_date' => now()->addDays(20)->toDateString(),
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        // 1. Durasi 10 hari, tapi rentang milestone sampai hari ke-15 (> 10 hari) -> Ditolak
        $file1 = UploadedFile::fake()->create('Proposal_Over_Duration.pdf', 200, 'application/pdf');
        $charter1 = UploadedFile::fake()->create('Charter_1.pdf', 200, 'application/pdf');
        $overDurRes = $this->actingAs($calonPm)->post(route('proposals.store', $project), [
            'file' => $file1,
            'charter_file' => $charter1,
            'offered_budget' => 2000000,
            'offered_duration' => 10,
            'team_size' => 1,
            'milestones' => [
                [
                    'title' => 'Milestone 1',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(4)->toDateString(),
                ],
                [
                    'title' => 'Milestone 2',
                    'start_date' => now()->addDays(5)->toDateString(),
                    'end_date' => now()->addDays(15)->toDateString(),
                ],
            ],
        ]);
        $overDurRes->assertSessionHasErrors('milestones');
        $this->assertDatabaseMissing('proposals', [
            'project_id' => $project->id,
            'pm_id' => $calonPm->id,
        ]);

        // 2. Durasi atau milestone melewati target_end_date proyek (+20 hari) -> Ditolak
        $file2 = UploadedFile::fake()->create('Proposal_Over_Target.pdf', 200, 'application/pdf');
        $charter2 = UploadedFile::fake()->create('Charter_2.pdf', 200, 'application/pdf');
        $overTargetRes = $this->actingAs($calonPm)->post(route('proposals.store', $project), [
            'file' => $file2,
            'charter_file' => $charter2,
            'offered_budget' => 2000000,
            'offered_duration' => 25,
            'team_size' => 1,
            'milestones' => [
                [
                    'title' => 'Milestone Melebihi Target',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(25)->toDateString(),
                ],
            ],
        ]);
        $overTargetRes->assertSessionHasErrors('offered_duration');
        $this->assertDatabaseMissing('proposals', [
            'project_id' => $project->id,
            'pm_id' => $calonPm->id,
        ]);

        // 3. Durasi 10 hari dan seluruh milestone berada di rentang 0..10 hari (<= +20 hari) -> Sukses
        $file3 = UploadedFile::fake()->create('Proposal_Valid.pdf', 200, 'application/pdf');
        $charter3 = UploadedFile::fake()->create('Charter_3.pdf', 200, 'application/pdf');
        $validRes = $this->actingAs($calonPm)->post(route('proposals.store', $project), [
            'file' => $file3,
            'charter_file' => $charter3,
            'offered_budget' => 2000000,
            'offered_duration' => 10,
            'team_size' => 1,
            'milestones' => [
                [
                    'title' => 'Milestone 1',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(4)->toDateString(),
                ],
                [
                    'title' => 'Milestone 2',
                    'start_date' => now()->addDays(5)->toDateString(),
                    'end_date' => now()->addDays(10)->toDateString(),
                ],
            ],
        ]);
        $validRes->assertRedirect();
        $validRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('proposals', [
            'project_id' => $project->id,
            'pm_id' => $calonPm->id,
        ]);

        // 4. Pengajuan bidding tanpa input offered_duration -> otomatis dihitung dari milestone awal s/d akhir
        $calonPm2 = User::factory()->create(['role' => 'user']);
        $autoDurRes = $this->actingAs($calonPm2)->post(route('proposals.store', $project), [
            'file' => UploadedFile::fake()->create('Proposal_Auto.pdf', 200, 'application/pdf'),
            'charter_file' => UploadedFile::fake()->create('Charter_Auto.pdf', 200, 'application/pdf'),
            'offered_budget' => 3000000,
            'team_size' => 2,
            'milestones' => [
                [
                    'title' => 'Milestone A',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(6)->toDateString(),
                ],
                [
                    'title' => 'Milestone B',
                    'start_date' => now()->addDays(7)->toDateString(),
                    'end_date' => now()->addDays(14)->toDateString(),
                ],
            ],
        ]);
        $autoDurRes->assertRedirect();
        $autoDurRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('proposals', [
            'project_id' => $project->id,
            'pm_id' => $calonPm2->id,
            'offered_duration' => 14,
        ]);
    }

    public function test_project_charter_is_required_during_bidding_and_auto_approved_on_award(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $calonPm = User::factory()->create(['role' => 'user']);

        $project = Project::create([
            'title' => 'Proyek Wajib Charter Bidding',
            'description' => 'Testing wajib project charter saat bidding.',
            'budget' => 0,
            'estimated_duration' => 0,
            'target_end_date' => now()->addDays(30)->toDateString(),
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        // 1. Pengajuan bidding tanpa berkas Project Charter harus DITOLAK
        $proposalFile = UploadedFile::fake()->create('Proposal_Tanpa_Charter.pdf', 200, 'application/pdf');
        $missingCharterRes = $this->actingAs($calonPm)->post(route('proposals.store', $project), [
            'file' => $proposalFile,
            'offered_budget' => 5000000,
            'offered_duration' => 15,
            'team_size' => 2,
        ]);
        $missingCharterRes->assertSessionHasErrors('charter_file');
        $this->assertDatabaseMissing('proposals', [
            'project_id' => $project->id,
            'pm_id' => $calonPm->id,
        ]);

        // 2. Pengajuan dengan berkas Proposal & Project Charter + Milestone berhasil
        $charterFile = UploadedFile::fake()->create('Charter_Lengkap.pdf', 200, 'application/pdf');
        $completeRes = $this->actingAs($calonPm)->post(route('proposals.store', $project), [
            'file' => $proposalFile,
            'charter_file' => $charterFile,
            'offered_budget' => 5000000,
            'offered_duration' => 15,
            'team_size' => 2,
            'milestones' => [
                [
                    'title' => 'Milestone 1: Implementasi',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(15)->toDateString(),
                ],
            ],
        ]);
        $completeRes->assertRedirect();
        $completeRes->assertSessionHasNoErrors();

        $proposal = Proposal::where('project_id', $project->id)->where('pm_id', $calonPm->id)->firstOrFail();

        // 3. PO menetapkan PM pemenang -> Proposal, Charter, dan Baseline V1 otomatis approved
        $awardRes = $this->actingAs($po)->post(route('projects.award', $project), [
            'proposal_id' => $proposal->id,
        ]);
        $awardRes->assertRedirect();

        $project->refresh();
        $this->assertEquals('accepted', $proposal->fresh()->status);
        $this->assertEquals('approved', $proposal->fresh()->latestApproval?->status);
        $this->assertNotNull($project->latestCharterDocument);
        $this->assertEquals('Charter_Lengkap.pdf', $project->latestCharterDocument->original_name);
        $this->assertEquals('approved', $project->charterApproval?->status);
        $this->assertEquals($po->id, $project->charterApproval?->reviewed_by);
        $this->assertTrue($project->hasBaseline());
    }

    public function test_charter_approval_status_remains_approved_after_bast_submission_and_accordion_opens_active_phase(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $calonPm = User::factory()->create(['role' => 'user']);

        $project = Project::create([
            'title' => 'Proyek Uji Charter & BAST Terpisah',
            'description' => 'Memastikan status charter tetap approved saat BAST diunggah.',
            'budget' => 0,
            'estimated_duration' => 0,
            'target_end_date' => now()->addDays(30)->toDateString(),
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        $proposalFile = UploadedFile::fake()->create('Prop.pdf', 200, 'application/pdf');
        $charterFile = UploadedFile::fake()->create('Charter_Resmi.pdf', 200, 'application/pdf');
        $this->actingAs($calonPm)->post(route('proposals.store', $project), [
            'file' => $proposalFile,
            'charter_file' => $charterFile,
            'offered_budget' => 5000000,
            'offered_duration' => 15,
            'team_size' => 1,
            'milestones' => [
                [
                    'title' => 'Milestone 1',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(15)->toDateString(),
                ],
            ],
        ])->assertRedirect();

        $proposal = Proposal::where('project_id', $project->id)->where('pm_id', $calonPm->id)->firstOrFail();
        $this->actingAs($po)->post(route('projects.award', $project), ['proposal_id' => $proposal->id])->assertRedirect();

        $project->refresh();
        $this->assertEquals('approved', $project->charterApproval?->status);

        // Fase aktif saat on_going & progress < 100% -> Kartu Kontrak terbuka otomatis
        $onGoingView = $this->actingAs($calonPm)->get(route('projects.show', $project));
        $onGoingView->assertOk();
        $onGoingView->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('activeDocSection', 'kontrak')
        );

        // Selesaikan task hingga 100% lalu unggah BAST
        $ms = $project->milestones()->firstOrFail();
        $task = Task::create([
            'project_id' => $project->id,
            'milestone_id' => $ms->id,
            'title' => 'Task Final',
            'assigned_to' => $calonPm->id,
            'status' => 'done',
            'progress_percent' => 100,
        ]);
        $ms->recalculateProgress();

        $bastFile = UploadedFile::fake()->create('BAST_Resmi.pdf', 200, 'application/pdf');
        $this->actingAs($calonPm)->post(route('bast.upload', $project), [
            'file' => $bastFile,
            'notes' => 'Pengajuan BAST akhir proyek',
        ])->assertRedirect();

        $project->refresh();
        $project->load(['approvals', 'documents', 'charterApproval', 'bastApproval', 'latestCharterDocument', 'latestBastDocument']);

        // BUG FIX: Status Charter HARUS TETAP approved & dokumen charter tetap Charter_Resmi.pdf!
        $this->assertEquals('handover', $project->status);
        $this->assertEquals('submitted', $project->bastApproval?->status);
        $this->assertEquals('BAST_Resmi.pdf', $project->latestBastDocument?->original_name);
        $this->assertEquals('approved', $project->charterApproval?->status);
        $this->assertEquals('Charter_Resmi.pdf', $project->latestCharterDocument?->original_name);

        // Saat handover, kartu BAST otomatis terbuka
        $handoverView = $this->actingAs($po)->get(route('projects.show', $project));
        $handoverView->assertOk();
        $handoverView->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('activeDocSection', 'bast')
        );

        // PO meminta revisi BAST -> PM melihat keterangan revisi yang jelas beserta catatan PO
        $this->actingAs($po)->post(route('bast.review', $project), [
            'status' => 'revision',
            'notes' => 'Tanda tangan basah pada halaman pengesahan belum lengkap.',
        ])->assertRedirect();

        $project->refresh();
        $this->assertStringContainsString('Revisi Dokumen BAST', $project->smartAction($calonPm)['label']);

        $pmRevisionView = $this->actingAs($calonPm)->get(route('projects.show', $project));
        $pmRevisionView->assertOk();
        $pmRevisionView->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('project.bast_approval.status', 'revision')
            ->where('project.bast_approval.notes', 'Tanda tangan basah pada halaman pengesahan belum lengkap.')
            ->where('project.latest_bast_document.version', 1)
        );
    }

    public function test_candidate_bidding_notes_are_not_shown_as_po_notes(): void
    {
        Storage::fake('public');

        $po = User::factory()->create(['role' => 'po']);
        $candidate = User::factory()->create(['role' => 'user']);

        $project = Project::create([
            'title' => 'Proyek Uji Catatan Bidding',
            'description' => 'Memastikan catatan calon PM terpisah dari catatan review PO.',
            'budget' => 15000000,
            'estimated_duration' => 30,
            'target_end_date' => now()->addDays(45)->toDateString(),
            'bidding_deadline' => now()->addDays(5),
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        // Calon PM mengirim proposal dengan catatan penawaran miliknya sendiri
        $this->actingAs($candidate)->post(route('proposals.store', $project), [
            'file' => UploadedFile::fake()->create('Proposal.pdf', 200, 'application/pdf'),
            'charter_file' => UploadedFile::fake()->create('Charter.pdf', 200, 'application/pdf'),
            'offered_budget' => 14000000,
            'offered_duration' => 25,
            'team_size' => 2,
            'notes' => 'catatan pengajuan dari user',
            'milestones' => [
                [
                    'title' => 'Milestone 1',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(15)->toDateString(),
                ],
            ],
        ])->assertRedirect();

        // Dashboard user sebelum PO memberi review: notes = catatan user, po_notes = null
        $this->actingAs($candidate)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/User')
                ->where('myProposals.0.notes', 'catatan pengajuan dari user')
                ->where('myProposals.0.po_notes', null)
            );

        $proposal = Proposal::where('project_id', $project->id)->where('pm_id', $candidate->id)->firstOrFail();

        // PO langsung menetapkan sebagai PM pemenang tanpa meninggalkan catatan PO
        $this->actingAs($po)->post(route('projects.award', $project), [
            'proposal_id' => $proposal->id,
        ])->assertRedirect();

        // Dashboard PM setelah menang tanpa catatan PO: po_notes tetap null, catatan user tetap terjaga
        $this->actingAs($candidate->fresh())->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Pm')
                ->where('myProposals.0.notes', 'catatan pengajuan dari user')
                ->where('myProposals.0.po_notes', null)
            );

        // Bila PO memberikan review & catatan khusus, po_notes terisi tanpa menimpa notes calon PM
        $this->actingAs($po)->post(route('proposals.review', $proposal), [
            'score' => 92,
            'notes' => 'Catatan resmi dari PO',
            'status' => 'accepted',
        ])->assertRedirect();

        $this->actingAs($candidate->fresh())->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Pm')
                ->where('myProposals.0.notes', 'catatan pengajuan dari user')
                ->where('myProposals.0.po_notes', 'Catatan resmi dari PO')
            );
    }
}
