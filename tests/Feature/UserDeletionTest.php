<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserDeletionTest extends TestCase
{
    use DatabaseTransactions;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superadmin = User::factory()->create(['role' => 'superadmin']);
    }

    #[Test]
    public function superadmin_dapat_menghapus_user_biasa(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $user));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    #[Test]
    public function superadmin_tidak_bisa_hapus_dirinya_sendiri(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $this->superadmin));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->superadmin->id]);
    }

    #[Test]
    public function superadmin_tidak_bisa_hapus_superadmin_lain(): void
    {
        $otherAdmin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $otherAdmin));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    #[Test]
    public function superadmin_tidak_bisa_hapus_pm_yang_punya_proyek_aktif(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);

        Project::factory()->create([
            'po_id'  => $po->id,
            'pm_id'  => $pm->id,
            'status' => 'on_going',
        ]);

        $response = $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $pm));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $pm->id]);
    }

    #[Test]
    public function superadmin_tidak_bisa_hapus_tim_yang_masih_aktif(): void
    {
        $po      = User::factory()->create(['role' => 'po']);
        $pm      = User::factory()->create(['role' => 'pm']);
        $anggota = User::factory()->create(['role' => 'tim']);

        $project = Project::factory()->create([
            'po_id'  => $po->id,
            'pm_id'  => $pm->id,
            'status' => 'on_going',
        ]);

        TeamMember::factory()->create([
            'project_id' => $project->id,
            'user_id'    => $anggota->id,
            'status'     => 'accepted',
        ]);

        $response = $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $anggota));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $anggota->id]);
    }

    #[Test]
    public function superadmin_bisa_hapus_pm_setelah_proyek_selesai(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);

        Project::factory()->create([
            'po_id'  => $po->id,
            'pm_id'  => $pm->id,
            'status' => 'selesai',   // enum value dari migration
        ]);

        $response = $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $pm));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $pm->id]);
    }
}
