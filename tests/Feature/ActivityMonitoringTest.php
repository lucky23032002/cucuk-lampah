<?php

namespace Tests\Feature;

use App\Models\{ActivityLog, EditorTask, Invoice, InvoiceTeam, User};
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($role) . ' User',
            'email' => $role . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => $role,
            'roles' => [$role],
            'is_active' => true,
        ], $overrides));
    }

    public function test_only_admin_and_owner_can_access_activity_monitoring(): void
    {
        $owner = $this->makeUser('owner');
        $admin = $this->makeUser('admin');
        $penari = $this->makeUser('penari');
        $konten = $this->makeUser('konten');
        $accounting = $this->makeUser('accounting');

        $this->get('/aktivitas-tim')->assertRedirect('/login');

        $this->actingAs($penari)->get('/aktivitas-tim')->assertForbidden();
        $this->actingAs($konten)->get('/aktivitas-tim')->assertForbidden();
        $this->actingAs($accounting)->get('/aktivitas-tim')->assertForbidden();

        $this->actingAs($penari)->get('/dashboard')->assertOk()->assertDontSee('Aktivitas Tim');
        $this->actingAs($konten)->get('/dashboard')->assertOk()->assertDontSee('Aktivitas Tim');

        $this->actingAs($owner)->get('/aktivitas-tim')->assertOk();
        $this->actingAs($admin)->get('/aktivitas-tim')->assertOk()->assertSee('Kartu Ringkas Kru');
    }

    public function test_crew_login_page_visits_and_editor_actions_are_logged_and_filterable(): void
    {
        $admin = $this->makeUser('admin', ['name' => 'Admin Utama']);
        $dancer = $this->makeUser('penari', ['name' => 'Sari Penari']);
        $creator = $this->makeUser('konten', ['name' => 'Andi Konten']);

        // Login penari + akses halaman Jadwal
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/126.0 Mobile Safari/537.36'])
            ->post('/login', ['email' => $dancer->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->actingAs($dancer)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/126.0 Mobile Safari/537.36'])
            ->get('/jadwal')
            ->assertOk();

        // Konten kreator klaim dan update job editor
        $invoice = Invoice::create([
            'number' => Invoice::nextNumber(),
            'invoice_date' => today(),
            'client_name' => 'Raka & Dinda',
            'client_phone' => '081200001111',
            'event_type' => 'wedding',
            'event_date' => now()->addDays(5)->toDateString(),
            'subtotal' => 1000000,
            'total' => 1000000,
        ]);
        $task = EditorTask::create([
            'invoice_id' => $invoice->id,
            'photo_status' => 'belum',
            'video_status' => 'belum',
        ]);

        $this->actingAs($creator)->post('/editor/' . $task->id . '/claim')->assertRedirect('/editor');
        $this->actingAs($creator)->put('/editor/' . $task->id, [
            'photo_status' => 'belum',
            'video_status' => 'selesai',
        ])->assertRedirect('/editor');

        // Cek penari mengakses kuitansi honor
        $member = InvoiceTeam::create([
            'invoice_id' => $invoice->id,
            'user_id' => $dancer->id,
            'role' => 'penari',
            'fee' => 300000,
            'paid_at' => today(),
        ]);
        $this->actingAs($dancer)->get('/receipts/team/' . $member->id)->assertOk();

        // Admin melihat kartu ringkas & timeline lengkap
        $this->actingAs($admin)->get('/aktivitas-tim')
            ->assertOk()
            ->assertSee('Sari Penari')
            ->assertSee('Andi Konten')
            ->assertSee('● Online')
            ->assertSee('Chrome · Android')
            ->assertSee('membuka halaman Jadwal (/jadwal)')
            ->assertSee('mengambil job acara "Raka & Dinda"')
            ->assertSee('memperbarui status Video acara "Raka & Dinda" menjadi Selesai')
            ->assertSee('membuka kuitansi honor acara "Raka & Dinda"');

        // Filter Role = konten menyembunyikan log khusus penari
        $this->actingAs($admin)->get('/aktivitas-tim?role=konten')
            ->assertOk()
            ->assertSee('Andi Konten')
            ->assertDontSee('membuka halaman Jadwal (/jadwal)');
    }

    public function test_prune_command_removes_old_logs_and_is_scheduled_daily(): void
    {
        $dancer = $this->makeUser('penari', ['name' => 'Penari Lama']);

        $old = ActivityLog::create([
            'user_id' => $dancer->id,
            'action' => 'login',
            'description' => 'Log lama',
            'created_at' => now()->subDays(95),
        ]);
        $recent = ActivityLog::create([
            'user_id' => $dancer->id,
            'action' => 'login',
            'description' => 'Log baru',
            'created_at' => now()->subDays(10),
        ]);

        $this->artisan('activity:prune', ['--days' => 90])->assertExitCode(0);

        $this->assertDatabaseMissing('activity_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $recent->id]);

        $events = collect(app(Schedule::class)->events());
        $pruneEvent = $events->first(fn ($event) => str_contains((string) $event->command, 'activity:prune'));
        $this->assertNotNull($pruneEvent);
        $this->assertSame('0 2 * * *', $pruneEvent->expression);
        $this->assertSame('Asia/Jakarta', $pruneEvent->timezone);
    }
}
