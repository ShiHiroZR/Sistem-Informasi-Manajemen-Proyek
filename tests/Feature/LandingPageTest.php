<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_access_public_landing_page_and_see_open_bidding_projects(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $openProject = Project::create([
            'title' => 'Portal Landing Page Open Tender',
            'description' => 'Deskripsi singkat proyek terbuka untuk mahasiswa TEFA.',
            'status' => 'open_bidding',
            'po_id' => $po->id,
            'target_end_date' => now()->addMonths(2),
            'bidding_deadline' => now()->addDays(10),
        ]);

        $draftProject = Project::create([
            'title' => 'Proyek Internal Rahasia Draft',
            'description' => 'Tidak boleh tampil di landing page publik.',
            'status' => 'draft',
            'po_id' => $po->id,
            'target_end_date' => now()->addMonths(2),
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('DISVA');
        $response->assertSee('Open Bidding');
        $response->assertSee($openProject->title);
        $response->assertDontSee($draftProject->title);
        $response->assertSee(route('login'));
        $response->assertSee(route('register'));
    }

    public function test_authenticated_user_can_view_landing_page_with_dashboard_cta(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('Buka Dashboard');
        $response->assertSee($user->name);
    }

    public function test_quick_demo_login_and_switch_account_drawer_are_removed(): void
    {
        $this->get('/quick-login/superadmin')->assertNotFound();

        $loginPage = $this->get(route('login'));
        $loginPage->assertOk();
        $loginPage->assertDontSee('Akses Cepat Akun Demo');
        $loginPage->assertDontSee('Password default seluruh akun demo');

        $admin = User::factory()->create(['role' => 'superadmin']);
        $dashboard = $this->actingAs($admin)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertDontSee('Demo Ganti Akun');
    }

    public function test_database_seeder_only_seeds_superadmin_account(): void
    {
        $hadAdmin = User::where('email', 'superadmin@demo.com')->exists();
        $beforeUserCount = User::count();
        $beforeProjectCount = Project::count();

        $this->seed();

        $this->assertEquals($beforeUserCount + ($hadAdmin ? 0 : 1), User::count());
        $this->assertEquals($beforeProjectCount, Project::count());
        $this->assertDatabaseHas('users', [
            'email' => 'superadmin@demo.com',
            'role' => 'superadmin',
        ]);
    }
}
