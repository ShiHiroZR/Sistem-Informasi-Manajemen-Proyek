<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_delete_single_notification_and_clear_all(): void
    {
        $user = User::factory()->create(['role' => 'po']);
        $otherUser = User::factory()->create(['role' => 'superadmin']);

        // Buat 3 notifikasi untuk $user
        $n1 = Notification::create([
            'user_id' => $user->id,
            'title' => 'Notif 1',
            'message' => 'Pesan 1',
            'type' => 'info',
            'is_read' => false,
        ]);

        $n2 = Notification::create([
            'user_id' => $user->id,
            'title' => 'Notif 2',
            'message' => 'Pesan 2',
            'type' => 'warning',
            'is_read' => false,
        ]);

        $n3 = Notification::create([
            'user_id' => $user->id,
            'title' => 'Notif 3',
            'message' => 'Pesan 3',
            'type' => 'success',
            'is_read' => true,
        ]);

        // Buat 1 notifikasi untuk $otherUser (tidak boleh terhapus)
        $nOther = Notification::create([
            'user_id' => $otherUser->id,
            'title' => 'Notif Admin',
            'message' => 'Pesan Admin',
            'type' => 'info',
            'is_read' => false,
        ]);

        // 1. $user menghapus satu notifikasi miliknya ($n1)
        $deleteSingleRes = $this->actingAs($user)->delete(route('notifications.destroy', $n1));
        $deleteSingleRes->assertRedirect();
        $deleteSingleRes->assertSessionHas('success');

        $this->assertDatabaseMissing('notifications', ['id' => $n1->id]);

        // 2. $user TIDAK BISA menghapus notifikasi milik user lain (403 Forbidden)
        $forbiddenRes = $this->actingAs($user)->delete(route('notifications.destroy', $nOther));
        $forbiddenRes->assertStatus(403);
        $this->assertDatabaseHas('notifications', ['id' => $nOther->id]);

        // 3. $user membersihkan semua notifikasi miliknya (Clear All)
        $clearAllRes = $this->actingAs($user)->delete(route('notifications.clear_all'));
        $clearAllRes->assertRedirect();
        $clearAllRes->assertSessionHas('success');

        // Pastikan $n2 dan $n3 milik $user sudah terhapus
        $this->assertDatabaseMissing('notifications', ['id' => $n2->id]);
        $this->assertDatabaseMissing('notifications', ['id' => $n3->id]);

        // Pastikan notifikasi milik $otherUser tetap aman
        $this->assertDatabaseHas('notifications', ['id' => $nOther->id]);
    }
}
