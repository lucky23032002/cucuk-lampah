<?php

namespace Tests\Feature;

use App\Models\{Account, Booking, BookingSettlement, Costume, EditorTask, Invoice, InvoiceTeam, Package, PushLog, PushSubscription, Testimonial, User, VendorProfile, WaReminder};
use App\Services\{WebPushService, WhatsAppService};
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Http, Storage};
use Tests\TestCase;

class SystemFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::create([
            'name' => 'Admin Utama',
            'email' => 'owner@example.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'roles' => ['owner'],
            'phone' => '081111111111',
            'is_active' => true,
        ]);
    }

    public function test_same_date_and_time_booking_is_allowed_with_warning_for_multiple_teams(): void
    {
        $admin = $this->adminUser();
        $date = now()->addDays(14)->toDateString();

        $this->post('/booking', [
            'client_name' => 'Acara Pertama',
            'client_phone' => '081200000001',
            'event_date' => $date,
            'event_time' => '09:00',
            'event_location' => 'Pendopo',
            'package_price' => 1000000,
            'dp_amount' => 500000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        $first = Booking::where('client_name', 'Acara Pertama')->firstOrFail();
        $this->actingAs($admin)->put('/bookings/' . $first->id, ['status' => 'diterima'])->assertRedirect();

        // Booking di tanggal dan jam yang sama sekarang DIPERBOLEHKAN (hanya peringatan)
        $this->post('/booking', [
            'client_name' => 'Acara Kedua Jam Sama',
            'client_phone' => '081200000002',
            'event_date' => $date,
            'event_time' => '09:00',
            'event_location' => 'Gedung B',
            'package_price' => 1000000,
            'payment_choice' => 'booking',
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('booking_warning');

        $second = Booking::where('client_name', 'Acara Kedua Jam Sama')->firstOrFail();
        $this->actingAs($admin)->get('/bookings/' . $second->id)
            ->assertOk()
            ->assertSee('Peringatan Jadwal Bersamaan');

        // Admin juga bisa menerima booking jam sama tanpa error blokir
        $this->actingAs($admin)->put('/bookings/' . $second->id, ['status' => 'diterima'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('diterima', $second->fresh()->status);
    }

    public function test_team_member_cannot_be_assigned_at_same_date_and_time_while_different_time_is_allowed(): void
    {
        $admin = $this->adminUser();
        $date = now()->addDays(15)->toDateString();

        $penariA = User::create([
            'name' => 'Penari Tim A',
            'email' => 'tim.a@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'is_active' => true,
        ]);
        $penariB = User::create([
            'name' => 'Penari Tim B',
            'email' => 'tim.b@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'is_active' => true,
        ]);

        // Invoice 1 jam 09:00 dengan Penari Tim A -> berhasil
        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Pagi 1',
            'event_date' => $date,
            'event_time' => '09:00',
            'event_location' => 'Gedung 1',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 500000]],
            'team' => [['user_id' => $penariA->id, 'fee' => 250000]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Invoice 2 di tanggal & jam sama (09:00) dengan Penari Tim B -> berhasil
        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Pagi 2 Tim B',
            'event_date' => $date,
            'event_time' => '09:00',
            'event_location' => 'Gedung 2',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 500000]],
            'team' => [['user_id' => $penariB->id, 'fee' => 250000]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Invoice 3 di tanggal & jam sama (09:00) mencoba menugaskan Penari Tim A lagi -> DITOLAK
        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Pagi 3 Bentrok Tim A',
            'event_date' => $date,
            'event_time' => '09:00',
            'event_location' => 'Gedung 3',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 500000]],
            'team' => [['user_id' => $penariA->id, 'fee' => 250000]],
        ])->assertSessionHasErrors('team');

        // Invoice 4 di tanggal sama tapi jam berbeda (16:00) dengan Penari Tim A -> berhasil
        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Sore Tim A',
            'event_date' => $date,
            'event_time' => '16:00',
            'event_location' => 'Gedung 4',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 500000]],
            'team' => [['user_id' => $penariA->id, 'fee' => 250000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_deleting_invoice_removes_linked_booking_without_leaving_orphan(): void
    {
        $admin = $this->adminUser();

        $this->post('/booking', [
            'client_name' => 'Client Hapus Invoice',
            'client_phone' => '081233344455',
            'event_date' => now()->addDays(18)->toDateString(),
            'event_location' => 'Lokasi X',
            'package_price' => 500000,
            'payment_choice' => 'lunas',
        ])->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->actingAs($admin)->put('/bookings/' . $booking->id, ['status' => 'diterima'])->assertRedirect();

        $this->delete('/invoices/' . $booking->invoice_id)->assertRedirect();

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Booking::count());
    }

    public function test_freelance_role_filter_matches_secondary_roles_in_multi_role_array(): void
    {
        $admin = $this->adminUser();

        User::create([
            'name' => 'Budi Multi Role',
            'email' => 'budi@example.com',
            'password' => bcrypt('password'),
            'role' => 'fotografer',
            'roles' => ['fotografer', 'penari'],
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/freelance?role=penari')
            ->assertOk()
            ->assertSee('Budi Multi Role');
    }

    public function test_pricelist_uses_database_packages_and_costumes_crud(): void
    {
        Storage::fake('public');
        $admin = $this->adminUser();

        Package::create([
            'name' => 'Paket Spesial 4 Penari',
            'category' => 'penari',
            'price' => 2000000,
            'description' => 'Formasi 4 penari kraton',
            'items' => "4 Penari\nKostum Lengkap",
            'is_published' => true,
            'sort' => 1,
        ]);

        $this->actingAs($admin)->post('/costumes', [
            'name' => 'Gatotkaca',
            'category' => 'lakon',
            'description' => 'Tokoh pewayangan gagah berwibawa.',
            'photo' => UploadedFile::fake()->image('gatotkaca.png', 300, 300),
            'is_published' => '1',
            'sort' => 1,
        ])->assertRedirect('/costumes');

        $costume = Costume::firstOrFail();
        $this->assertNotNull($costume->photo);

        $this->get('/')
            ->assertOk()
            ->assertSee('Paket Spesial 4 Penari')
            ->assertSee('Gatotkaca');

        $this->get('/company-profile')
            ->assertOk()
            ->assertSee('Paket Spesial 4 Penari')
            ->assertSee('Gatotkaca');

        $this->get('/price-list')->assertRedirect('/company-profile');
    }

    public function test_h1_whatsapp_reminder_sends_to_assigned_dancer_and_admin_and_is_scheduled_at_1800(): void
    {
        $admin = $this->adminUser();
        VendorProfile::create([
            'name' => 'Cucuk Lampah IJ Art',
            'whatsapp' => '081111111111',
            'wa_gateway_url' => 'https://api.fonnte.com/send',
            'wa_gateway_token' => 'test-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $dancer = User::create([
            'name' => 'Siti Penari',
            'email' => 'siti@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'phone' => '081299998888',
            'is_active' => true,
        ]);

        $invoice = Invoice::create([
            'number' => Invoice::nextNumber(),
            'invoice_date' => today(),
            'client_name' => 'Acara Besok',
            'client_phone' => '081277776666',
            'event_type' => 'wedding',
            'event_date' => today()->addDay(),
            'event_time' => '09:00',
            'event_location' => 'Gedung Kesenian',
            'subtotal' => 1000000,
            'total' => 1000000,
        ]);
        EditorTask::create(['invoice_id' => $invoice->id]);
        InvoiceTeam::create([
            'invoice_id' => $invoice->id,
            'user_id' => $dancer->id,
            'role' => 'penari',
            'fee' => 250000,
        ]);

        $this->artisan('reminders:send-h1')->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertSame(2, WaReminder::where('status', 'sent')->count());
        $this->assertDatabaseHas('wa_reminders', [
            'invoice_id' => $invoice->id,
            'recipient_type' => 'penari',
            'phone' => '6281299998888',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('wa_reminders', [
            'invoice_id' => $invoice->id,
            'recipient_type' => 'admin',
            'phone' => '6281111111111',
            'status' => 'sent',
        ]);

        // Cek jadwal cron Laravel pada pukul 18:00 WIB
        $events = collect(app(Schedule::class)->events());
        $match = $events->first(fn ($e) => str_contains($e->command ?? '', 'reminders:send-h1'));
        $this->assertNotNull($match);
        $this->assertSame('0 18 * * *', $match->expression);
        $this->assertSame('Asia/Jakarta', $match->timezone);
    }

    public function test_public_booking_saves_ig_pengantin_to_booking_and_editor_task(): void
    {
        $admin = $this->adminUser();

        $this->get('/booking')
            ->assertOk()
            ->assertSee('IG Pengantin');

        $this->post('/booking', [
            'client_name' => 'Raka & Dinda',
            'client_phone' => '081234567890',
            'ig_pengantin' => '@raka_dinda',
            'event_date' => now()->addDays(10)->toDateString(),
            'event_time' => '10:00',
            'event_location' => 'Gedung Graha Pena',
            'package_price' => 1500000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertSame('@raka_dinda', $booking->ig_pengantin);
        $this->assertSame('@raka_dinda', $booking->invoice?->editorTask?->vendor_instagrams['ig_pengantin'] ?? null);

        $this->actingAs($admin)
            ->get('/bookings/' . $booking->id)
            ->assertOk()
            ->assertSee('@raka_dinda');
    }

    public function test_booking_invoice_item_uses_tokoh_count_and_names_instead_of_dancer_pricelist(): void
    {
        $this->post('/booking', [
            'client_name' => 'Acara Satu Tokoh',
            'client_phone' => '081211110001',
            'event_date' => now()->addDays(11)->toDateString(),
            'event_time' => '09:00',
            'event_location' => 'Pendopo 1',
            'tokoh_lakon' => 'Gatotkaca',
            'package_price' => 600000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $one = Booking::where('client_name', 'Acara Satu Tokoh')->firstOrFail();
        $this->assertSame(1, $one->dancer_count);
        $this->assertSame('1 tokoh - Gatotkaca', $one->invoice->items()->first()->description);

        $this->post('/booking', [
            'client_name' => 'Acara Dua Tokoh',
            'client_phone' => '081211110002',
            'event_date' => now()->addDays(12)->toDateString(),
            'event_time' => '10:00',
            'event_location' => 'Pendopo 2',
            'tokoh_lakon' => 'Gatotkaca, Anoman',
            'package_price' => 1200000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $two = Booking::where('client_name', 'Acara Dua Tokoh')->firstOrFail();
        $this->assertSame(2, $two->dancer_count);
        $this->assertSame('2 tokoh - Gatotkaca dan Anoman', $two->invoice->items()->first()->description);

        $this->post('/booking', [
            'client_name' => 'Acara Tiga Tokoh',
            'client_phone' => '081211110003',
            'event_date' => now()->addDays(13)->toDateString(),
            'event_time' => '11:00',
            'event_location' => 'Pendopo 3',
            'tokoh_lakon' => 'Gatotkaca, Anoman, Rama',
            'package_price' => 1800000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $three = Booking::where('client_name', 'Acara Tiga Tokoh')->firstOrFail();
        $this->assertSame(3, $three->dancer_count);
        $this->assertSame('3 tokoh - Gatotkaca, Anoman dan Rama', $three->invoice->items()->first()->description);
    }

    public function test_team_assignment_appears_in_receipts_with_unpaid_then_paid_status(): void
    {
        Account::create(['code' => '1102', 'name' => 'Bank', 'type' => 'asset', 'is_cash' => true]);
        Account::create(['code' => '5101', 'name' => 'Honor Freelance', 'type' => 'expense', 'is_cash' => false]);

        $admin = $this->adminUser();
        $dancer = User::create([
            'name' => 'Dewi Penari',
            'email' => 'dewi@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'is_active' => true,
        ]);

        $invoice = Invoice::create([
            'number' => Invoice::nextNumber(),
            'invoice_date' => today(),
            'client_name' => 'Acara Dewi',
            'client_phone' => '081233334444',
            'event_type' => 'wedding',
            'event_date' => now()->addDays(7)->toDateString(),
            'subtotal' => 1000000,
            'total' => 1000000,
        ]);
        $member = InvoiceTeam::create([
            'invoice_id' => $invoice->id,
            'user_id' => $dancer->id,
            'role' => 'penari',
            'fee' => 350000,
        ]);

        // Penugasan belum dibayar langsung muncul di /receipts dengan status Belum Dibayar
        $this->actingAs($admin)->get('/receipts')
            ->assertOk()
            ->assertSee('Dewi Penari')
            ->assertSee('Acara Dewi')
            ->assertSee('Belum Dibayar');

        $this->actingAs($dancer)->get('/receipts')
            ->assertOk()
            ->assertSee('Dewi Penari')
            ->assertSee('Belum Dibayar');

        // Setelah dibayar, status berubah menjadi Sudah Dibayar dan kuitansi bisa dicetak
        $this->actingAs($admin)->post("/invoices/{$invoice->id}/team/{$member->id}/pay", [
            'method' => 'transfer',
        ])->assertRedirect();

        $this->actingAs($admin)->get('/receipts?status=paid')
            ->assertOk()
            ->assertSee('Dewi Penari')
            ->assertSee('Sudah Dibayar')
            ->assertSee($member->receipt_number);
    }

    public function test_admin_invoice_assignment_only_adds_penari_and_excludes_penari_tasks_from_editor_sections(): void
    {
        $admin = $this->adminUser();
        $dualUser = User::create([
            'name' => 'Rina Penari Konten',
            'email' => 'rina@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari', 'konten'],
            'is_active' => true,
        ]);
        $kontenOnly = User::create([
            'name' => 'Budi Kreator Saja',
            'email' => 'budi.kreator@example.com',
            'password' => bcrypt('password'),
            'role' => 'konten',
            'roles' => ['konten'],
            'is_active' => true,
        ]);

        // Dropdown penugasan di form invoice hanya berisi Tim Penari, tidak termasuk Tim Konten saja
        $this->actingAs($admin)->get('/invoices/create')
            ->assertOk()
            ->assertSee('Rina Penari Konten')
            ->assertDontSee('Budi Kreator Saja');

        // Admin menugaskan melalui invoice -> tersimpan sebagai role penari saja (tanpa konten kreator)
        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Khusus Penari',
            'client_phone' => '081255556666',
            'event_date' => now()->addDays(9)->toDateString(),
            'event_time' => '09:00',
            'event_location' => 'Pendopo',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 600000]],
            'team' => [
                ['user_id' => $dualUser->id, 'fee' => 300000],
                ['user_id' => $kontenOnly->id, 'fee' => 250000],
            ],
        ])->assertRedirect();

        $invoice = Invoice::where('client_name', 'Acara Khusus Penari')->firstOrFail();
        $this->assertDatabaseHas('invoice_team', [
            'invoice_id' => $invoice->id,
            'user_id' => $dualUser->id,
            'role' => 'penari',
        ]);
        $this->assertDatabaseMissing('invoice_team', [
            'invoice_id' => $invoice->id,
            'role' => 'konten',
        ]);

        // Pada dashboard & editor konten milik Rina, penugasan sebagai penari TIDAK masuk ke Editan Belum Selesai / Editor Konten
        $this->actingAs($dualUser)->get('/dashboard')
            ->assertOk()
            ->assertSee('Tugas Saya')
            ->assertSee('Acara Khusus Penari')
            ->assertSee('Semua editan beres');

        $this->actingAs($dualUser)->get('/editor')
            ->assertOk()
            ->assertDontSee('Acara Khusus Penari');

        $task = EditorTask::where('invoice_id', $invoice->id)->firstOrFail();
        $this->actingAs($dualUser)->get('/editor/' . $task->id . '/edit')->assertForbidden();
    }

    public function test_vendor_dana_payment_info_appears_on_booking_invoice_print_and_wa_link(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->put('/vendor', [
            'name' => 'Cucuk Lampah IJ Art',
            'bank_name' => 'BCA',
            'bank_account' => '1234567890',
            'bank_holder' => 'Cucuk Lampah',
            'dana_number' => '081299990000',
            'dana_holder' => 'Admin Dana',
        ])->assertRedirect();

        $vendor = VendorProfile::current()->fresh();
        $this->assertSame('081299990000', $vendor->dana_number);
        $this->assertSame('Admin Dana', $vendor->dana_holder);

        $this->get('/booking')
            ->assertOk()
            ->assertSee('DANA (Dompet Digital)')
            ->assertSee('081299990000')
            ->assertSee('Admin Dana');

        $invoice = Invoice::create([
            'number' => Invoice::nextNumber(),
            'invoice_date' => today(),
            'client_name' => 'Test Dana',
            'client_phone' => '081233330000',
            'subtotal' => 500000,
            'total' => 500000,
        ]);

        $this->actingAs($admin)->get('/invoices/' . $invoice->id . '/print')
            ->assertOk()
            ->assertSee('DANA — 081299990000')
            ->assertSee('Admin Dana');

        $this->assertStringContainsString(rawurlencode('DANA 081299990000 a.n. Admin Dana'), $invoice->wa_document_url);
    }

    public function test_booking_next_code_does_not_collide_after_deleting_earlier_booking(): void
    {
        $admin = $this->adminUser();

        $this->post('/booking', [
            'client_name' => 'Booking Satu',
            'client_phone' => '081200001001',
            'event_date' => now()->addDays(20)->toDateString(),
            'event_time' => '08:00',
            'event_location' => 'Lokasi 1',
            'package_price' => 500000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $this->post('/booking', [
            'client_name' => 'Booking Dua',
            'client_phone' => '081200001002',
            'event_date' => now()->addDays(21)->toDateString(),
            'event_time' => '08:00',
            'event_location' => 'Lokasi 2',
            'package_price' => 500000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $first = Booking::where('client_name', 'Booking Satu')->firstOrFail();
        $this->actingAs($admin)->delete('/invoices/' . $first->invoice_id)->assertRedirect();

        // Buat booking ke-3 setelah booking ke-1 dihapus -> kode harus 003, bukan duplikat 002
        $this->post('/booking', [
            'client_name' => 'Booking Tiga',
            'client_phone' => '081200001003',
            'event_date' => now()->addDays(22)->toDateString(),
            'event_time' => '08:00',
            'event_location' => 'Lokasi 3',
            'package_price' => 500000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $third = Booking::where('client_name', 'Booking Tiga')->firstOrFail();
        $this->assertStringEndsWith('-003', $third->code);
    }

    public function test_seo_tags_sitemap_robots_and_private_noindex(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('application/ld+json', false);

        $this->get('/booking')
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<link rel="canonical"', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('/booking');

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /dashboard')
            ->assertSee('Disallow: /dokumen')
            ->assertSee('/sitemap.xml');

        $this->get('/login')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_dual_role_user_assigned_as_penari_can_be_paid_without_content_upload(): void
    {
        Account::create(['code' => '1101', 'name' => 'Kas', 'type' => 'asset', 'is_cash' => true]);
        Account::create(['code' => '1102', 'name' => 'Bank', 'type' => 'asset', 'is_cash' => true]);
        Account::create(['code' => '5101', 'name' => 'Honor Freelance', 'type' => 'expense', 'is_cash' => false]);

        $admin = $this->adminUser();
        $dualUser = User::create([
            'name' => 'Dancer Plus Konten',
            'email' => 'dualpay@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari', 'konten'],
            'is_active' => true,
        ]);

        $invoice = Invoice::create([
            'number' => Invoice::nextNumber(),
            'invoice_date' => today(),
            'client_name' => 'Event Bayar Penari',
            'client_phone' => '081200009999',
            'event_date' => now()->addDays(3)->toDateString(),
            'subtotal' => 500000,
            'total' => 500000,
        ]);
        EditorTask::create(['invoice_id' => $invoice->id]);

        $penariAssignment = InvoiceTeam::create([
            'invoice_id' => $invoice->id,
            'user_id' => $dualUser->id,
            'role' => 'penari',
            'fee' => 500000,
        ]);

        $this->actingAs($admin)->post("/invoices/{$invoice->id}/team/{$penariAssignment->id}/pay", [
            'method' => 'transfer',
        ])->assertRedirect();

        $this->assertNotNull($penariAssignment->fresh()->paid_at);

        $kontenAssignment = InvoiceTeam::create([
            'invoice_id' => $invoice->id,
            'user_id' => $dualUser->id,
            'role' => 'konten',
            'fee' => 200000,
        ]);

        $this->actingAs($admin)->post("/invoices/{$invoice->id}/team/{$kontenAssignment->id}/pay", [
            'method' => 'transfer',
        ])->assertStatus(422);

        $this->assertNull($kontenAssignment->fresh()->paid_at);
    }

    public function test_optional_gmaps_url_shows_button_when_filled_and_hides_when_empty(): void
    {
        $admin = $this->adminUser();

        $this->post('/booking', [
            'client_name' => 'Acara Dengan Gmaps',
            'client_phone' => '081200001111',
            'event_date' => now()->addDays(4)->toDateString(),
            'event_time' => '09:00',
            'event_location' => 'Gedung Serbaguna',
            'gmaps_url' => 'https://maps.app.goo.gl/contoh123',
            'package_price' => 1000000,
            'dp_amount' => 500000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        $withMaps = Booking::where('client_name', 'Acara Dengan Gmaps')->firstOrFail();
        $this->actingAs($admin)->put('/bookings/' . $withMaps->id, ['status' => 'diterima'])->assertRedirect();

        $this->assertSame('https://maps.app.goo.gl/contoh123', $withMaps->fresh()->gmaps_url);
        $this->assertSame('https://maps.app.goo.gl/contoh123', $withMaps->invoice->fresh()->gmaps_url);

        $this->actingAs($admin)->get('/bookings')
            ->assertOk()
            ->assertSee('https://maps.app.goo.gl/contoh123')
            ->assertSee('Gmaps');
        $this->actingAs($admin)->get('/bookings/' . $withMaps->id)
            ->assertOk()
            ->assertSee('Buka Google Maps');
        $this->actingAs($admin)->get('/invoices/' . $withMaps->invoice_id)
            ->assertOk()
            ->assertSee('Buka Google Maps');
        $this->actingAs($admin)->get('/jadwal')
            ->assertOk()
            ->assertSee('Buka Google Maps')
            ->assertSee('https://maps.app.goo.gl/contoh123');

        // Booking tanpa URL Google Maps tidak menampilkan tombol Google Maps
        $this->post('/booking', [
            'client_name' => 'Acara Tanpa Gmaps',
            'client_phone' => '081200002222',
            'event_date' => now()->addDays(5)->toDateString(),
            'event_time' => '10:00',
            'event_location' => 'Pendopo Desa',
            'package_price' => 1000000,
            'dp_amount' => 500000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        $withoutMaps = Booking::where('client_name', 'Acara Tanpa Gmaps')->firstOrFail();
        $this->actingAs($admin)->put('/bookings/' . $withoutMaps->id, ['status' => 'diterima'])->assertRedirect();

        $this->actingAs($admin)->get('/bookings/' . $withoutMaps->id)
            ->assertOk()
            ->assertDontSee('Buka Google Maps');
        $this->actingAs($admin)->get('/invoices/' . $withoutMaps->invoice_id)
            ->assertOk()
            ->assertDontSee('Buka Google Maps');
        $this->actingAs($admin)->get('/jadwal?q=Acara+Tanpa+Gmaps')
            ->assertOk()
            ->assertDontSee('Buka Google Maps');
    }

    public function test_dual_role_penari_konten_assigned_as_penari_cannot_see_or_claim_that_event_content_job(): void
    {
        $admin = $this->adminUser();
        $dualUser = User::create([
            'name' => 'Sari Penari Konten',
            'email' => 'sari.dual@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari', 'konten'],
            'is_active' => true,
        ]);
        $kontenOnly = User::create([
            'name' => 'Dedi Konten Murni',
            'email' => 'dedi.konten@example.com',
            'password' => bcrypt('password'),
            'role' => 'konten',
            'roles' => ['konten'],
            'is_active' => true,
        ]);

        // Invoice A: dualUser ditugaskan sebagai penari
        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Penari Saja',
            'client_phone' => '081255550001',
            'event_date' => now()->addDays(6)->toDateString(),
            'event_time' => '09:00',
            'event_location' => 'Pendopo A',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 600000]],
            'team' => [
                ['user_id' => $dualUser->id, 'fee' => 300000],
            ],
        ])->assertRedirect();

        // Invoice B: dualUser tidak ditugaskan sama sekali (boleh diambil job kontennya)
        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Terbuka Konten',
            'client_phone' => '081255550002',
            'event_date' => now()->addDays(7)->toDateString(),
            'event_time' => '13:00',
            'event_location' => 'Pendopo B',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 600000]],
        ])->assertRedirect();

        $invoiceA = Invoice::where('client_name', 'Acara Penari Saja')->firstOrFail();
        $taskA = EditorTask::where('invoice_id', $invoiceA->id)->firstOrFail();

        // Di /bookings milik dualUser, Acara Penari Saja tidak muncul di Job Konten yang Diambil & tersedia hanya 1 job (Invoice B)
        $this->actingAs($dualUser)->get('/bookings')
            ->assertOk()
            ->assertDontSee('Acara Penari Saja')
            ->assertSee('0 job')
            ->assertSee('Ambil Job Tersedia (1)');

        // Di /editor?tab=available, Acara Penari Saja tidak tampil bagi dualUser, tapi tampil bagi kontenOnly
        $this->actingAs($dualUser)->get('/editor?tab=available')
            ->assertOk()
            ->assertDontSee('Acara Penari Saja')
            ->assertSee('Acara Terbuka Konten');

        $this->actingAs($kontenOnly)->get('/editor?tab=available')
            ->assertOk()
            ->assertSee('Acara Penari Saja')
            ->assertSee('Acara Terbuka Konten');

        // Jika dualUser mencoba claim langsung endpoint, ditolak & tidak menambah role konten
        $this->actingAs($dualUser)->post('/editor/' . $taskA->id . '/claim')
            ->assertSessionHasErrors();
        $this->assertDatabaseMissing('invoice_team', [
            'invoice_id' => $invoiceA->id,
            'user_id' => $dualUser->id,
            'role' => 'konten',
        ]);
    }

    public function test_penari_only_role_sees_booking_masuk_menu_and_read_only_pages(): void
    {
        $penariOnly = User::create([
            'name' => 'Ani Penari Murni',
            'email' => 'ani.penari@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'is_active' => true,
        ]);

        $this->post('/booking', [
            'client_name' => 'Acara Untuk Dilihat Penari',
            'client_phone' => '081233334444',
            'event_date' => now()->addDays(10)->toDateString(),
            'event_time' => '10:00',
            'event_location' => 'Balai Kota',
            'package_price' => 1000000,
            'dp_amount' => 500000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        $booking = Booking::where('client_name', 'Acara Untuk Dilihat Penari')->firstOrFail();

        $this->actingAs($penariOnly)->get('/dashboard')
            ->assertOk()
            ->assertSee('Booking Masuk');

        $this->actingAs($penariOnly)->get('/bookings')
            ->assertOk()
            ->assertSee('Hanya Lihat (Informasi)')
            ->assertSee('Acara Untuk Dilihat Penari')
            ->assertDontSee('Job Konten yang Diambil');

        $this->actingAs($penariOnly)->get('/bookings/' . $booking->id)
            ->assertOk()
            ->assertSee('Acara Untuk Dilihat Penari')
            ->assertDontSee('Verifikasi Booking &amp; Pembayaran');

        $this->actingAs($penariOnly)->put('/bookings/' . $booking->id, ['status' => 'diterima'])
            ->assertForbidden();
    }

    public function test_calendar_highlights_assignment_dates_with_different_colors_for_penari_and_konten(): void
    {
        $admin = $this->adminUser();
        $penariUser = User::create([
            'name' => 'Penari Kalender',
            'email' => 'penari.cal@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'is_active' => true,
        ]);
        $kontenUser = User::create([
            'name' => 'Konten Kalender',
            'email' => 'konten.cal@example.com',
            'password' => bcrypt('password'),
            'role' => 'konten',
            'roles' => ['konten'],
            'is_active' => true,
        ]);

        $datePenari = now()->startOfMonth()->addDays(2)->toDateString();
        $dateKonten = now()->startOfMonth()->addDays(5)->toDateString();
        $month = now()->format('Y-m');

        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Event Tugas Penari',
            'client_phone' => '081200001111',
            'event_date' => $datePenari,
            'event_time' => '09:00',
            'event_location' => 'Pendopo 1',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 500000]],
            'team' => [['user_id' => $penariUser->id, 'fee' => 250000]],
        ])->assertRedirect();

        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Event Tugas Konten',
            'client_phone' => '081200002222',
            'event_date' => $dateKonten,
            'event_time' => '13:00',
            'event_location' => 'Pendopo 2',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 500000]],
        ])->assertRedirect();

        $kontenInvoice = Invoice::where('client_name', 'Event Tugas Konten')->firstOrFail();
        $kontenTask = EditorTask::where('invoice_id', $kontenInvoice->id)->firstOrFail();
        $this->actingAs($kontenUser)->post('/editor/' . $kontenTask->id . '/claim')->assertRedirect();

        // Penari melihat highlight biru (bg-blue-50/90) untuk tanggal penugasannya, tidak highlight ungu konten
        $this->actingAs($penariUser)->get('/bookings?month=' . $month)
            ->assertOk()
            ->assertSee('Event Tugas Penari')
            ->assertSee('bg-blue-50/90')
            ->assertSee('Tanggal penugasan Penari Anda')
            ->assertDontSee('bg-purple-50/90')
            ->assertDontSee('Tanggal penugasan Konten Anda');

        // Konten melihat highlight ungu (bg-purple-50/90) untuk tanggal penugasannya, tidak highlight biru penari
        $this->actingAs($kontenUser)->get('/bookings?month=' . $month)
            ->assertOk()
            ->assertSee('Event Tugas Konten')
            ->assertSee('bg-purple-50/90')
            ->assertSee('Tanggal penugasan Konten Anda')
            ->assertDontSee('bg-blue-50/90')
            ->assertDontSee('Tanggal penugasan Penari Anda');
    }

    public function test_crew_can_update_own_profile_and_password_independently(): void
    {
        $penari = User::create([
            'name' => 'Penari Awal',
            'email' => 'kru.profil@example.com',
            'password' => bcrypt('rahasia123'),
            'role' => 'penari',
            'roles' => ['penari'],
            'phone' => '081200001111',
            'is_active' => true,
        ]);

        $this->actingAs($penari)->get('/profil')
            ->assertOk()
            ->assertSee('Penari Awal')
            ->assertSee('Ganti Password');

        $this->actingAs($penari)->put('/profil', [
            'name' => 'Penari Baru',
            'email' => 'kru.profil@example.com',
            'phone' => '081299998888',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $penari->id,
            'name' => 'Penari Baru',
            'phone' => '081299998888',
        ]);

        // Password lama salah ditolak
        $this->actingAs($penari)->put('/profil/password', [
            'current_password' => 'salah999',
            'password' => 'barusekali1',
            'password_confirmation' => 'barusekali1',
        ])->assertSessionHasErrors('current_password');

        // Password lama benar -> berhasil update & bisa login dengan password baru
        $this->actingAs($penari)->put('/profil/password', [
            'current_password' => 'rahasia123',
            'password' => 'barusekali1',
            'password_confirmation' => 'barusekali1',
        ])->assertRedirect();

        $this->actingAs($penari)->post('/logout')->assertRedirect();
        $this->post('/login', [
            'email' => 'kru.profil@example.com',
            'password' => 'barusekali1',
        ])->assertRedirect('/dashboard');
    }

    public function test_client_booking_status_settlement_upload_verification_and_testimonial_flow(): void
    {
        Storage::fake('public');
        $admin = $this->adminUser();

        $this->post('/booking', [
            'client_name' => 'Mempelai Nanda',
            'client_phone' => '081234567890',
            'event_date' => now()->addDays(12)->toDateString(),
            'event_time' => '10:00',
            'event_location' => 'Gedung Serbaguna Jombang',
            'package_price' => 1500000,
            'dp_amount' => 500000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        $booking = Booking::where('client_name', 'Mempelai Nanda')->firstOrFail();
        $this->actingAs($admin)->put('/bookings/' . $booking->id, ['status' => 'diterima'])->assertRedirect();

        // Nomor WA salah tidak menampilkan data
        $this->get('/cek-booking?code=' . $booking->code . '&phone=089999999999')
            ->assertOk()
            ->assertSee('Kode booking atau nomor WhatsApp tidak cocok')
            ->assertDontSee('Gedung Serbaguna Jombang');

        // Kode booking + WA cocok (format +62 atau 08) menampilkan status & sisa tagihan
        $this->get('/cek-booking?code=' . $booking->code . '&phone=6281234567890')
            ->assertOk()
            ->assertSee('Mempelai Nanda')
            ->assertSee('Gedung Serbaguna Jombang')
            ->assertSee('Lihat Invoice &amp; MoU', false)
            ->assertSee('Upload Pelunasan / Cicilan');

        // Client upload bukti pelunasan 1.000.000
        $this->post('/cek-booking/pelunasan', [
            'code' => $booking->code,
            'phone' => '081234567890',
            'amount' => 1000000,
            'paid_at' => today()->toDateString(),
            'proof' => UploadedFile::fake()->image('pelunasan.jpg'),
            'client_note' => 'Pelunasan a.n Nanda',
        ])->assertRedirect();

        $settlement = BookingSettlement::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $settlement->status);
        $this->assertSame(1000000, (int) $booking->invoice->fresh()->balance);

        // Admin memverifikasi pelunasan -> tercatat ke payments & invoice jadi lunas
        $this->actingAs($admin)->post('/bookings/' . $booking->id . '/settlements/' . $settlement->id . '/verify', [
            'action' => 'diterima',
            'admin_note' => 'Mutasi BCA sesuai',
        ])->assertRedirect();

        $this->assertSame('diterima', $settlement->fresh()->status);
        $this->assertSame(0, (int) $booking->invoice->fresh()->balance);

        // Client mengirim testimoni -> tampil di Company Profile
        $this->post('/cek-booking/testimoni', [
            'code' => $booking->code,
            'phone' => '081234567890',
            'rating' => 5,
            'message' => 'Penampilan sangat rapi, sakral, dan tepat waktu!',
        ])->assertRedirect();

        $this->assertDatabaseHas('testimonials', [
            'booking_id' => $booking->id,
            'rating' => 5,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Testimoni &amp; Ulasan', false)
            ->assertSee('Penampilan sangat rapi, sakral, dan tepat waktu!')
            ->assertSee('Mempelai Nanda');
    }

    public function test_editor_accepts_ig_upload_screenshots_for_both_foto_and_video(): void
    {
        Storage::fake('public');
        $admin = $this->adminUser();
        $creator = User::create([
            'name' => 'Rafi Konten',
            'email' => 'rafi.ss@example.com',
            'password' => bcrypt('password'),
            'role' => 'konten',
            'roles' => ['konten'],
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post('/invoices', [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Upload SS IG',
            'event_date' => now()->addDays(4)->toDateString(),
            'event_time' => '10:00',
            'event_location' => 'Pendopo',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 500000]],
        ])->assertRedirect();

        $invoice = Invoice::where('client_name', 'Acara Upload SS IG')->firstOrFail();
        $task = EditorTask::where('invoice_id', $invoice->id)->firstOrFail();
        $this->actingAs($creator)->post('/editor/' . $task->id . '/claim')->assertRedirect();

        $this->actingAs($creator)->get('/editor/' . $task->id . '/edit')
            ->assertOk()
            ->assertSee('Upload SS (Screenshot) Foto Sudah Up di IG')
            ->assertSee('Upload SS (Screenshot) Video Sudah Up di IG');

        // Upload file non-gambar ditolak
        $this->actingAs($creator)->put('/editor/' . $task->id, [
            'photo_status' => 'selesai',
            'video_status' => 'selesai',
            'video_file' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
        ])->assertSessionHasErrors('video_file');

        // Upload screenshot gambar (JPG/PNG) untuk foto & video IG diterima
        $this->actingAs($creator)->put('/editor/' . $task->id, [
            'photo_status' => 'selesai',
            'video_status' => 'selesai',
            'foto_file' => UploadedFile::fake()->image('ss-foto-ig.png'),
            'video_file' => UploadedFile::fake()->image('ss-video-ig.jpg'),
        ])->assertRedirect('/editor');

        $task->refresh();
        $this->assertNotNull($task->foto_file);
        $this->assertNotNull($task->video_file);
        Storage::disk('public')->assertExists($task->foto_file);
        Storage::disk('public')->assertExists($task->video_file);

        $this->actingAs($admin)->get('/invoices/' . $invoice->id)
            ->assertOk()
            ->assertSee('SS IG Foto')
            ->assertSee('SS IG Video');
    }

    public function test_pwa_manifest_service_worker_icons_and_meta_tags_are_available(): void
    {
        $admin = $this->adminUser();

        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json; charset=UTF-8')
            ->assertJsonPath('start_url', '/login')
            ->assertJsonPath('display', 'standalone');

        $this->get('/sw.js')
            ->assertOk()
            ->assertHeader('Service-Worker-Allowed', '/')
            ->assertSee('cucuk-lampah-pwa-v3', false)
            ->assertSee("addEventListener('push'", false);

        $pushSwResponse = $this->get('/push-sw.js')
            ->assertOk()
            ->assertHeader('Service-Worker-Allowed', '/')
            ->assertSee('cucuk-lampah-pwa-v3', false)
            ->assertSee("addEventListener('push'", false);
        $this->assertStringContainsString('no-store', (string) $pushSwResponse->headers->get('Cache-Control'));

        $this->get('/images/pwa/icon-192.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get('/login')
            ->assertOk()
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('apple-mobile-web-app-capable', false)
            ->assertSee('/push-sw.js', false)
            ->assertSee('pwaPullRefreshIndicator', false)
            ->assertSee('Tarik ke bawah untuk muat ulang', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('/push-sw.js', false)
            ->assertSee('pwaPullRefreshIndicator', false);

        // User yang sudah login diarahkan ke /dashboard saat membuka start_url /login
        $this->actingAs($admin)->get('/login')->assertRedirect('/dashboard');
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('pwaPullRefreshIndicator', false)
            ->assertSee('Lepaskan untuk muat ulang', false);
    }

    public function test_web_push_subscriptions_automatic_triggers_and_admin_announcements(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://push.example.test/*' => Http::response('', 201),
        ]);

        Account::create(['code' => '1101', 'name' => 'Kas', 'type' => 'asset', 'is_cash' => true]);
        Account::create(['code' => '1102', 'name' => 'Bank', 'type' => 'asset', 'is_cash' => true]);
        Account::create(['code' => '5101', 'name' => 'Honor Freelance', 'type' => 'expense', 'is_cash' => false]);

        $admin = $this->adminUser();
        $penari = User::create([
            'name' => 'Penari Push',
            'email' => 'penari.push@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'phone' => '081277770001',
            'is_active' => true,
        ]);
        $konten = User::create([
            'name' => 'Konten Push',
            'email' => 'konten.push@example.com',
            'password' => bcrypt('password'),
            'role' => 'konten',
            'roles' => ['konten'],
            'phone' => '081277770002',
            'is_active' => true,
        ]);

        $makeKeys = function (): array {
            $ec = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
            $details = openssl_pkey_get_details($ec);
            $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
            $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
            return [
                'p256dh' => WebPushService::base64UrlEncode("\x04" . $x . $y),
                'auth' => WebPushService::base64UrlEncode(random_bytes(16)),
            ];
        };

        $this->actingAs($admin)->get('/push/status')->assertOk()->assertJsonStructure(['public_key', 'subscribed', 'device_count']);
        $this->actingAs($admin)->postJson('/push/subscribe', [
            'endpoint' => 'https://push.example.test/admin-device',
            'keys' => $makeKeys(),
        ])->assertOk()->assertJsonPath('ok', true);

        $this->actingAs($penari)->postJson('/push/subscribe', [
            'endpoint' => 'https://push.example.test/penari-device',
            'keys' => $makeKeys(),
        ])->assertOk();

        $this->actingAs($konten)->postJson('/push/subscribe', [
            'endpoint' => 'https://push.example.test/konten-device',
            'keys' => $makeKeys(),
        ])->assertOk();

        // 1. Booking baru masuk -> notif ke Admin
        $this->post('/booking', [
            'client_name' => 'Acara Push Test',
            'client_phone' => '081288889999',
            'event_date' => now()->addDay()->toDateString(),
            'event_time' => '10:00',
            'event_location' => 'Gedung Push',
            'package_price' => 1000000,
            'dp_amount' => 400000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        Http::assertSent(fn ($req) => $req->url() === 'https://push.example.test/admin-device'
            && str_contains($req->header('Content-Encoding')[0] ?? '', 'aes128gcm')
            && str_contains($req->header('Authorization')[0] ?? '', 'vapid t='));

        // 2. Booking diverifikasi admin -> notif ke Penari + notif Job Konten tersedia ke Konten
        $booking = Booking::where('client_name', 'Acara Push Test')->firstOrFail();
        $this->actingAs($admin)->put('/bookings/' . $booking->id, ['status' => 'diterima'])->assertRedirect();

        Http::assertSent(fn ($req) => $req->url() === 'https://push.example.test/penari-device');
        Http::assertSent(fn ($req) => $req->url() === 'https://push.example.test/konten-device');

        // 3. Penari ditugaskan + jadwal diubah + honor dibayar -> notif ke Penari
        $invoice = $booking->invoice;
        $this->actingAs($admin)->put('/invoices/' . $invoice->id, [
            'invoice_date' => today()->toDateString(),
            'client_name' => 'Acara Push Test',
            'event_date' => now()->addDay()->toDateString(),
            'event_time' => '11:00',
            'event_location' => 'Gedung Push Baru',
            'items' => [['description' => '1 tokoh - Gatotkaca', 'qty' => 1, 'price' => 1000000]],
            'team' => [['user_id' => $penari->id, 'fee' => 300000]],
        ])->assertRedirect();

        $penariMember = InvoiceTeam::where('invoice_id', $invoice->id)->where('user_id', $penari->id)->firstOrFail();
        $this->actingAs($admin)->post("/invoices/{$invoice->id}/team/{$penariMember->id}/pay", ['method' => 'tunai'])->assertRedirect();

        // 4. Pengingat H-1 -> mengirim push reminder ke Penari
        app(WhatsAppService::class)->dispatchTomorrowReminders(now()->addDay()->toDateString());

        // 5. Client upload pelunasan -> notif ke Admin
        $this->post('/cek-booking/pelunasan', [
            'code' => $booking->code,
            'phone' => '081288889999',
            'amount' => 600000,
            'paid_at' => today()->toDateString(),
            'proof' => UploadedFile::fake()->create('lunas.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        // 6. Admin kirim pengumuman manual ke Penari -> tercatat di push_logs & tidak bisa diakses non-admin
        $this->actingAs($penari)->get('/notifikasi-tim')->assertForbidden();
        $this->actingAs($admin)->post('/notifikasi-tim', [
            'target_group' => 'penari',
            'title' => 'Briefing Besok Pagi',
            'body' => 'Mohon hadir 1 jam sebelum acara.',
            'url' => '/jadwal',
        ])->assertRedirect();

        $this->assertDatabaseHas('push_logs', [
            'title' => 'Briefing Besok Pagi',
            'target_group' => 'penari',
            'recipients_count' => 1,
            'delivered_count' => 1,
        ]);

        // 7. Unsubscribe perangkat
        $this->actingAs($penari)->deleteJson('/push/subscribe', [
            'endpoint' => 'https://push.example.test/penari-device',
        ])->assertOk();
        $this->assertSame(0, PushSubscription::where('user_id', $penari->id)->count());
    }

    public function test_web_push_test_self_reports_push_server_error_and_avoids_localhost_vapid_subject(): void
    {
        config(['app.url' => 'http://localhost']);

        Http::fake([
            'https://web.push.apple.com/*' => Http::response('BadJwtToken', 400),
        ]);

        $admin = $this->adminUser();
        $ec = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $details = openssl_pkey_get_details($ec);
        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        $this->actingAs($admin)->postJson('/push/subscribe', [
            'endpoint' => 'https://web.push.apple.com/Qtest-ios-endpoint',
            'keys' => [
                'p256dh' => WebPushService::base64UrlEncode("\x04" . $x . $y),
                'auth' => WebPushService::base64UrlEncode(random_bytes(16)),
            ],
        ])->assertOk();

        $this->actingAs($admin)->post('/push/test')
            ->assertRedirect()
            ->assertSessionHasErrors();

        Http::assertSent(function ($req) {
            $auth = $req->header('Authorization')[0] ?? '';
            if (!preg_match('/vapid t=([^,]+)/', $auth, $m)) {
                return false;
            }
            $parts = explode('.', $m[1]);
            if (count($parts) !== 3) {
                return false;
            }
            $claims = json_decode(WebPushService::base64UrlDecode($parts[1]), true);
            return is_array($claims)
                && ($claims['sub'] ?? '') === 'mailto:admin@cucuklampahijart.co-id.id'
                && ($claims['aud'] ?? '') === 'https://web.push.apple.com';
        });
    }

    public function test_notifikasi_tim_menu_and_routes_are_restricted_to_owner_only(): void
    {
        $owner = $this->adminUser();
        $adminRole = User::create([
            'name' => 'Admin Biasa',
            'email' => 'admin.biasa@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'roles' => ['admin'],
            'is_active' => true,
        ]);
        $penari = User::create([
            'name' => 'Penari Biasa',
            'email' => 'penari.biasa@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'is_active' => true,
        ]);

        // Owner melihat menu & dapat membuka/mengirim notifikasi tim
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('Notifikasi Tim');
        $this->actingAs($owner)->get('/notifikasi-tim')->assertOk();

        // Admin biasa tidak melihat menu Notifikasi Tim & ditolak 403 saat akses langsung
        $this->actingAs($adminRole)->get('/dashboard')->assertOk()->assertDontSee('Notifikasi Tim');
        $this->actingAs($adminRole)->get('/notifikasi-tim')->assertForbidden();
        $this->actingAs($adminRole)->post('/notifikasi-tim', [
            'target_group' => 'all',
            'title' => 'Tes Admin',
            'body' => 'Seharusnya ditolak',
        ])->assertForbidden();

        // Penari tidak melihat menu & ditolak 403
        $this->actingAs($penari)->get('/dashboard')->assertOk()->assertDontSee('Notifikasi Tim');
        $this->actingAs($penari)->get('/notifikasi-tim')->assertForbidden();
    }

    public function test_notifikasi_tim_history_is_paginated_into_numbered_pages(): void
    {
        $owner = $this->adminUser();

        for ($i = 1; $i <= 25; $i++) {
            PushLog::create([
                'sent_by' => $owner->id,
                'target_group' => 'all',
                'title' => sprintf('Pengumuman Ke-%02d', $i),
                'body' => 'Isi pengumuman ke-' . $i,
                'url' => '/dashboard',
                'recipients_count' => 3,
                'delivered_count' => 2,
                'failed_count' => 0,
            ]);
        }

        // Halaman 1 menampilkan 10 terbaru (25..16) & link halaman 2, 3
        $this->actingAs($owner)->get('/notifikasi-tim')
            ->assertOk()
            ->assertSee('Hal. 1 / 3 · 25 total')
            ->assertSee('Pengumuman Ke-25')
            ->assertSee('Pengumuman Ke-16')
            ->assertDontSee('Pengumuman Ke-15')
            ->assertSee('?page=2', false)
            ->assertSee('?page=3', false);

        // Halaman 2 menampilkan item 15..06
        $this->actingAs($owner)->get('/notifikasi-tim?page=2')
            ->assertOk()
            ->assertSee('Hal. 2 / 3 · 25 total')
            ->assertSee('Pengumuman Ke-15')
            ->assertSee('Pengumuman Ke-06')
            ->assertDontSee('Pengumuman Ke-16')
            ->assertDontSee('Pengumuman Ke-05');

        // Halaman 3 menampilkan item 05..01
        $this->actingAs($owner)->get('/notifikasi-tim?page=3')
            ->assertOk()
            ->assertSee('Hal. 3 / 3 · 25 total')
            ->assertSee('Pengumuman Ke-05')
            ->assertSee('Pengumuman Ke-01')
            ->assertDontSee('Pengumuman Ke-06');
    }

    public function test_team_member_multiple_bank_accounts_and_ewallets_can_be_saved_and_displayed(): void
    {
        $owner = $this->adminUser();

        // Form tambah anggota & profil menampilkan bagian rekening & e-wallet
        $this->actingAs($owner)->get('/freelance/create')
            ->assertOk()
            ->assertSee('Rekening Bank')
            ->assertSee('ShopeePay');

        // Simpan anggota tim baru dengan beberapa rekening bank & beberapa e-wallet
        $this->actingAs($owner)->post('/freelance', [
            'name' => 'Dewi Penari',
            'email' => 'dewi.penari@example.com',
            'phone' => '081234567890',
            'password' => 'secret123',
            'roles' => ['penari'],
            'is_active' => '1',
            'bank_accounts' => [
                ['bank' => 'BCA', 'number' => '1234567890', 'holder' => 'Dewi Lestari'],
                ['bank' => 'BRI', 'number' => '009988776655', 'holder' => 'Dewi Lestari'],
                ['bank' => '', 'number' => '', 'holder' => ''],
            ],
            'ewallets' => [
                ['provider' => 'OVO', 'number' => '081234567890', 'holder' => 'Dewi OVO'],
                ['provider' => 'GoPay', 'number' => '081234567891', 'holder' => 'Dewi GoPay'],
                ['provider' => 'ShopeePay', 'number' => '081234567892', 'holder' => 'Dewi Shopee'],
                ['provider' => 'DANA', 'number' => '081234567893', 'holder' => 'Dewi DANA'],
                ['provider' => 'Lainnya', 'custom_provider' => 'AstraPay', 'number' => '081234567894', 'holder' => 'Dewi Astra'],
            ],
        ])->assertRedirect('/freelance');

        $dewi = User::where('email', 'dewi.penari@example.com')->firstOrFail();
        $this->assertCount(2, $dewi->bank_accounts);
        $this->assertCount(5, $dewi->ewallets);
        $this->assertSame('BCA', $dewi->bank_accounts[0]['bank']);
        $this->assertSame('AstraPay', $dewi->ewallets[4]['provider']);

        // Tampil di daftar anggota tim & halaman honor anggota
        $this->actingAs($owner)->get('/freelance')
            ->assertOk()
            ->assertSee('1234567890')
            ->assertSee('ShopeePay')
            ->assertSee('081234567893');

        $this->actingAs($owner)->get('/freelance/' . $dewi->id)
            ->assertOk()
            ->assertSee('Info Rekening')
            ->assertSee('1234567890')
            ->assertSee('009988776655')
            ->assertSee('081234567890')
            ->assertSee('AstraPay');

        // Baris rekening tidak lengkap ditolak validasi
        $this->actingAs($owner)->put('/freelance/' . $dewi->id, [
            'name' => 'Dewi Penari',
            'email' => 'dewi.penari@example.com',
            'phone' => '081234567890',
            'roles' => ['penari'],
            'is_active' => '1',
            'bank_accounts' => [
                ['bank' => 'Mandiri', 'number' => '', 'holder' => 'Dewi'],
            ],
        ])->assertSessionHasErrors();

        // Anggota tim dapat memperbarui rekening & e-wallet sendiri lewat /profil
        $this->actingAs($dewi)->get('/profil')
            ->assertOk()
            ->assertSee('Rekening Bank')
            ->assertSee('AstraPay');

        $this->actingAs($dewi)->put('/profil', [
            'name' => 'Dewi Penari Update',
            'email' => 'dewi.penari@example.com',
            'phone' => '081234567890',
            'bank_accounts' => [
                ['bank' => 'Mandiri', 'number' => '144000999888', 'holder' => 'Dewi Update'],
            ],
            'ewallets' => [
                ['provider' => 'DANA', 'number' => '089911223344', 'holder' => 'Dewi DANA Baru'],
            ],
        ])->assertRedirect();

        $dewi->refresh();
        $this->assertCount(1, $dewi->bank_accounts);
        $this->assertSame('Mandiri', $dewi->bank_accounts[0]['bank']);
        $this->assertCount(1, $dewi->ewallets);
        $this->assertSame('DANA', $dewi->ewallets[0]['provider']);

        // Tampil juga di detail invoice pada kartu Tim Bertugas untuk Admin/Owner
        $invoice = Invoice::create([
            'number' => Invoice::nextNumber(),
            'invoice_date' => today(),
            'client_name' => 'Acara Cek Rekening',
            'client_phone' => '081200001234',
            'event_date' => now()->addDays(2)->toDateString(),
            'subtotal' => 500000,
            'total' => 500000,
        ]);
        InvoiceTeam::create([
            'invoice_id' => $invoice->id,
            'user_id' => $dewi->id,
            'role' => 'penari',
            'fee' => 300000,
        ]);

        $this->actingAs($owner)->get('/invoices/' . $invoice->id)
            ->assertOk()
            ->assertSee('144000999888')
            ->assertSee('089911223344');
    }

    public function test_rejected_booking_does_not_appear_on_calendar_or_schedule(): void
    {
        $owner = $this->adminUser();
        $eventDate = now()->addDays(5);

        $this->post('/booking', [
            'client_name' => 'Klien Ditolak Kalender',
            'client_phone' => '081299990001',
            'event_date' => $eventDate->toDateString(),
            'event_time' => '10:00',
            'event_location' => 'Pendopo Uji',
            'package_price' => 1000000,
            'dp_amount' => 400000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        $booking = Booking::where('client_name', 'Klien Ditolak Kalender')->firstOrFail();

        // Sebelum ditolak, event muncul di kalender (/bookings)
        $resBefore = $this->actingAs($owner)->get('/bookings?month=' . $eventDate->format('Y-m'));
        $resBefore->assertOk();
        $calendarBefore = $resBefore->viewData('calendarBookings');
        $this->assertTrue($calendarBefore->contains('client_name', 'Klien Ditolak Kalender'));

        // Admin menolak verifikasi booking
        $this->actingAs($owner)->put('/bookings/' . $booking->id, [
            'status' => 'ditolak',
            'admin_note' => 'Jadwal dibatalkan',
        ])->assertRedirect('/bookings');

        $this->assertSame('ditolak', $booking->fresh()->status);

        // Setelah ditolak, tidak masuk ke kalender (/bookings) maupun jadwal (/jadwal),
        // namun tetap tercatat di daftar booking masuk dengan status Ditolak
        $resAfter = $this->actingAs($owner)->get('/bookings?month=' . $eventDate->format('Y-m'));
        $resAfter->assertOk()
            ->assertSee('Klien Ditolak Kalender')
            ->assertSee('Ditolak');
        $calendarAfter = $resAfter->viewData('calendarBookings');
        $this->assertFalse($calendarAfter->contains('client_name', 'Klien Ditolak Kalender'));

        $this->actingAs($owner)->get('/jadwal')
            ->assertOk()
            ->assertDontSee('Klien Ditolak Kalender');
    }

    public function test_public_booking_page_renders_mobile_responsive_elements(): void
    {
        $this->get('/booking')
            ->assertOk()
            ->assertSee('overflow-x-hidden')
            ->assertSee('Cek Status')
            ->assertSee('Ringkasan Booking')
            ->assertSee('Simpan Booking');
    }

    public function test_jadwal_separates_completed_lunas_into_bottom_box_and_cards_link_to_detail(): void
    {
        $owner = $this->adminUser();
        $penari = User::create([
            'name' => 'Penari Jadwal',
            'email' => 'penari.jadwal@example.com',
            'password' => bcrypt('password'),
            'role' => 'penari',
            'roles' => ['penari'],
            'is_active' => true,
        ]);

        // 1. Jadwal aktif mendatang (belum lunas)
        $activeInvoice = Invoice::create([
            'number' => Invoice::nextNumber(),
            'invoice_date' => today(),
            'client_name' => 'Acara Aktif Atas',
            'client_phone' => '081211112222',
            'event_date' => now()->addDays(4)->toDateString(),
            'event_time' => '09:00',
            'event_location' => 'Pendopo Aktif',
            'gmaps_url' => 'https://maps.app.goo.gl/aktif123',
            'subtotal' => 1000000,
            'total' => 1000000,
        ]);
        EditorTask::create(['invoice_id' => $activeInvoice->id]);

        // 2. Jadwal sudah selesai acara & lunas (kemarin + lunas)
        $completedInvoice = Invoice::create([
            'number' => 'INV-202612-9991',
            'invoice_date' => now()->subDays(5)->toDateString(),
            'client_name' => 'Acara Selesai Lunas Bawah',
            'client_phone' => '081233334444',
            'event_date' => now()->subDays(2)->toDateString(),
            'event_time' => '08:00',
            'event_location' => 'Gedung Selesai',
            'subtotal' => 800000,
            'total' => 800000,
        ]);
        EditorTask::create(['invoice_id' => $completedInvoice->id]);
        $completedInvoice->payments()->create([
            'receipt_number' => 'KWT-TEST-001',
            'paid_at' => now()->subDays(3)->toDateString(),
            'amount' => 800000,
            'type' => 'pelunasan',
            'method' => 'transfer',
        ]);
        InvoiceTeam::create([
            'invoice_id' => $completedInvoice->id,
            'user_id' => $penari->id,
            'role' => 'penari',
            'fee' => 300000,
        ]);

        // Admin melihat jadwal aktif di atas & jadwal selesai+lunas di box bawah, card menuju /invoices/{id}
        $adminRes = $this->actingAs($owner)->get('/jadwal');
        $adminRes->assertOk()
            ->assertSee('Acara Aktif Atas')
            ->assertSee('Acara Selesai Lunas Bawah')
            ->assertSee('scheduleCompletedBox')
            ->assertSee(route('invoices.show', $activeInvoice), false)
            ->assertSee(route('invoices.show', $completedInvoice), false);

        $this->assertTrue($adminRes->viewData('items')->contains('id', $activeInvoice->id));
        $this->assertFalse($adminRes->viewData('items')->contains('id', $completedInvoice->id));
        $this->assertTrue($adminRes->viewData('completedItems')->contains('id', $completedInvoice->id));

        $html = $adminRes->getContent();
        $this->assertLessThan(strpos($html, 'id="scheduleCompletedBox"'), strpos($html, 'Acara Aktif Atas'));
        $this->assertGreaterThan(strpos($html, 'id="scheduleCompletedBox"'), strpos($html, 'Acara Selesai Lunas Bawah'));

        // Penari melihat card menuju detail jadwal /jadwal/{id} & bisa membukanya
        $this->actingAs($penari)->get('/jadwal')
            ->assertOk()
            ->assertSee(route('schedules.show', $activeInvoice), false)
            ->assertSee(route('schedules.show', $completedInvoice), false);

        $this->actingAs($penari)->get(route('schedules.show', $activeInvoice))
            ->assertOk()
            ->assertSee('Acara Aktif Atas')
            ->assertSee('https://maps.app.goo.gl/aktif123');

        $this->actingAs($penari)->get(route('schedules.show', $completedInvoice))
            ->assertOk()
            ->assertSee('Acara Selesai Lunas Bawah')
            ->assertSee('Selesai Acara &amp; Lunas', false);
    }
}
