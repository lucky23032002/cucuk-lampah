<?php

namespace Tests\Feature;

use App\Models\{Booking, Invoice, Payment, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardFinancialTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'roles' => ['admin'],
            'is_active' => true,
        ]);
    }

    public function test_booking_without_dp_is_excluded_from_dashboard_jadwal_invoice_pembayaran_and_kuitansi(): void
    {
        $user = $this->adminUser();

        $this->post('/booking', [
            'client_name' => 'Client Tanpa DP',
            'client_phone' => '081234567890',
            'event_date' => now()->addDays(10)->toDateString(),
            'event_location' => 'Pendopo Agung',
            'package_price' => 1500000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $this->actingAs($user);

        $dash = $this->get('/dashboard')->assertOk();
        $stats = $dash->viewData('stats');
        $this->assertSame(0, $stats['omsetMonth']);
        $this->assertSame(0, $stats['masukMonth']);
        $this->assertSame(0, $stats['countMonth']);
        $this->assertSame(0, $stats['omsetTotal']);
        $this->assertSame(0, $stats['labaBersih']);
        $this->assertSame(0, $stats['piutang']);
        $this->assertSame(0, $stats['totalJobs']);
        $this->assertCount(0, $dash->viewData('recent'));
        $this->assertCount(0, $dash->viewData('upcoming'));

        $this->get('/bookings')->assertOk()->assertSee('Client Tanpa DP');
        $this->get('/jadwal')->assertOk()->assertDontSee('Client Tanpa DP');
        $this->get('/invoices')->assertOk()->assertDontSee('Client Tanpa DP');
        $this->get('/payments')->assertOk()->assertDontSee('Client Tanpa DP');
        $this->get('/receipts')->assertOk()->assertDontSee('Client Tanpa DP');
    }

    public function test_public_dp_and_lunas_require_admin_verification_before_entering_cash_and_menus(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();

        // 1. Booking DP tanpa upload bukti transfer (opsional)
        $this->post('/booking', [
            'client_name' => 'Client DP',
            'client_phone' => '081234567891',
            'event_date' => now()->addDays(12)->toDateString(),
            'event_location' => 'Hotel Kraton',
            'package_price' => 1000000,
            'dp_amount' => 400000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        // 2. Booking Lunas dengan upload bukti transfer (opsional)
        $this->post('/booking', [
            'client_name' => 'Client Lunas',
            'client_phone' => '081234567892',
            'event_date' => now()->addDays(15)->toDateString(),
            'event_location' => 'Gedung Sasono',
            'package_price' => 1500000,
            'payment_choice' => 'lunas',
            'proof' => UploadedFile::fake()->image('bukti.png', 200, 200),
        ])->assertRedirect();

        $this->actingAs($user);

        // Sebelum diverifikasi admin: belum masuk ke Payment, Dashboard, Jadwal, Invoice, Pembayaran, Kuitansi
        $this->assertSame(0, Payment::count());
        $statsBefore = $this->get('/dashboard')->assertOk()->viewData('stats');
        $this->assertSame(0, $statsBefore['omsetMonth']);
        $this->assertSame(0, $statsBefore['masukMonth']);
        $this->get('/bookings')->assertOk()->assertSee('Client DP')->assertSee('Client Lunas');
        $this->get('/jadwal')->assertOk()->assertDontSee('Client DP')->assertDontSee('Client Lunas');
        $this->get('/invoices')->assertOk()->assertDontSee('Client DP')->assertDontSee('Client Lunas');
        $this->get('/payments')->assertOk()->assertDontSee('Client DP')->assertDontSee('Client Lunas');
        $this->get('/receipts')->assertOk()->assertDontSee('Client DP')->assertDontSee('Client Lunas');

        // Admin memverifikasi kedua booking
        $dpBooking = Booking::where('client_name', 'Client DP')->firstOrFail();
        $lunasBooking = Booking::where('client_name', 'Client Lunas')->firstOrFail();
        $this->assertNull($dpBooking->payment_proof);
        $this->assertNotNull($lunasBooking->payment_proof);

        $this->put('/bookings/' . $dpBooking->id, ['status' => 'diterima'])->assertRedirect();
        $this->put('/bookings/' . $lunasBooking->id, ['status' => 'diterima'])->assertRedirect();

        // Setelah diverifikasi admin: masuk ke Dashboard, Jadwal, Invoice, Pembayaran
        $dash = $this->get('/dashboard')->assertOk();
        $stats = $dash->viewData('stats');
        $this->assertSame(2500000, $stats['omsetMonth']);
        $this->assertSame(1900000, $stats['masukMonth']);
        $this->assertSame(2, $stats['countMonth']);
        $this->assertSame(2500000, $stats['omsetTotal']);
        $this->assertSame(2500000, $stats['labaBersih']);
        $this->assertSame(600000, $stats['piutang']);
        $this->assertCount(2, $dash->viewData('recent'));

        // Filter bulan lain menampilkan 0
        $otherMonth = now()->subMonth()->format('Y-m');
        $otherStats = $this->get('/dashboard?month=' . $otherMonth)->assertOk()->viewData('stats');
        $this->assertSame(0, $otherStats['omsetMonth']);
        $this->assertSame(0, $otherStats['masukMonth']);
        $this->assertSame(0, $otherStats['omsetTotal']);
        $this->assertSame(0, $otherStats['labaBersih']);
        $this->assertSame(0, $otherStats['piutang']);
        $this->assertSame(0, $otherStats['totalJobs']);

        $this->get('/jadwal')->assertOk()->assertSee('Client DP')->assertSee('Client Lunas');
        $this->get('/invoices')->assertOk()->assertSee('Client DP')->assertSee('Client Lunas');
        $this->get('/payments')->assertOk()->assertSee('Client DP')->assertSee('Client Lunas');
        $this->get('/payments?status=dp')->assertOk()->assertSee('Client DP')->assertDontSee('Client Lunas');
        $this->get('/payments?status=lunas')->assertOk()->assertSee('Client Lunas')->assertDontSee('Client DP');

        // Halaman kuitansi khusus honor tim/partner (tidak menampilkan kuitansi client); kuitansi client hanya via detail invoice saat Lunas
        $this->get('/receipts')->assertOk()->assertDontSee('Client Lunas')->assertDontSee('Client DP');

        $dpPayment = Payment::whereHas('invoice', fn ($q) => $q->where('client_name', 'Client DP'))->firstOrFail();
        $lunasPayment = Payment::whereHas('invoice', fn ($q) => $q->where('client_name', 'Client Lunas'))->firstOrFail();
        $this->get('/receipts/' . $dpPayment->id)->assertForbidden();
        $this->get('/receipts/' . $lunasPayment->id)->assertOk();

        // Pelunasan untuk Client DP -> status hijau di Booking Masuk / Kalender & kuitansi invoice tersedia
        $dpInvoice = Invoice::where('client_name', 'Client DP')->firstOrFail();
        $eventMonth = $dpInvoice->event_date->format('Y-m');
        $this->post('/invoices/' . $dpInvoice->id . '/payments', [
            'paid_at' => today()->toDateString(),
            'amount' => 600000,
            'type' => 'pelunasan',
            'method' => 'transfer',
        ])->assertRedirect();

        $dpBooking->refresh();
        $this->assertSame('lunas', $dpBooking->payment_choice);
        $this->assertSame('lunas', $dpBooking->payment_status);

        $bookingsPage = $this->get('/bookings?month=' . $eventMonth)->assertOk();
        $bookingsPage->assertSee('Client DP · Lunas');
        $bookingsPage->assertSee('bg-emerald-100 text-emerald-800 border-emerald-400', false);

        $this->get('/receipts')->assertOk()->assertDontSee('Client DP')->assertDontSee('Client Lunas');
        $this->get('/receipts/' . $dpPayment->id)->assertOk();
        $this->get('/payments?status=dp')->assertOk()->assertDontSee('Client DP');
        $this->get('/payments?status=lunas')->assertOk()->assertSee('Client DP')->assertSee('Client Lunas');
    }

    public function test_booking_without_dp_enters_menus_once_dp_payment_is_recorded(): void
    {
        $user = $this->adminUser();

        $this->post('/booking', [
            'client_name' => 'Client Bayar Belakangan',
            'client_phone' => '081234567893',
            'event_date' => now()->addDays(20)->toDateString(),
            'event_location' => 'Balai Kota',
            'package_price' => 1000000,
            'payment_choice' => 'booking',
        ])->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->actingAs($user)->post('/invoices/' . $invoice->id . '/payments', [
            'paid_at' => today()->toDateString(),
            'amount' => 300000,
            'type' => 'dp',
            'method' => 'transfer',
        ])->assertRedirect();

        $stats = $this->get('/dashboard')->assertOk()->viewData('stats');
        $this->assertSame(1000000, $stats['omsetMonth']);
        $this->assertSame(300000, $stats['masukMonth']);
        $this->assertSame(1, $stats['countMonth']);
        $this->assertSame(700000, $stats['piutang']);

        $this->get('/jadwal')->assertOk()->assertSee('Client Bayar Belakangan');
        $this->get('/invoices')->assertOk()->assertSee('Client Bayar Belakangan');
        $this->get('/payments')->assertOk()->assertSee('Client Bayar Belakangan');
        $this->get('/receipts')->assertOk()->assertDontSee('Client Bayar Belakangan');
    }

    public function test_rejected_booking_removes_payment_and_excludes_from_menus(): void
    {
        $user = $this->adminUser();

        $this->post('/booking', [
            'client_name' => 'Client Ditolak',
            'client_phone' => '081234567894',
            'event_date' => now()->addDays(25)->toDateString(),
            'event_location' => 'Aula',
            'package_price' => 1000000,
            'dp_amount' => 500000,
            'payment_choice' => 'dp',
        ])->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->actingAs($user)->put('/bookings/' . $booking->id, [
            'status' => 'ditolak',
            'admin_note' => 'Jadwal bentrok',
        ])->assertRedirect();

        $this->assertSame(0, Payment::count());
        $stats = $this->get('/dashboard')->assertOk()->viewData('stats');
        $this->assertSame(0, $stats['omsetMonth']);
        $this->assertSame(0, $stats['masukMonth']);
        $this->get('/jadwal')->assertOk()->assertDontSee('Client Ditolak');
        $this->get('/invoices')->assertOk()->assertDontSee('Client Ditolak');
        $this->get('/payments')->assertOk()->assertDontSee('Client Ditolak');
        $this->get('/receipts')->assertOk()->assertDontSee('Client Ditolak');
    }

    public function test_total_jobs_overall_counts_all_months_and_upcoming_finished(): void
    {
        $user = $this->adminUser();

        $pastInvoice = Invoice::create([
            'number' => 'INV-202611-0001',
            'invoice_date' => now()->subMonth()->startOfMonth(),
            'client_name' => 'Acara Bulan Lalu',
            'client_phone' => '081200000101',
            'event_type' => 'wedding',
            'event_date' => now()->subDays(5),
            'subtotal' => 1000000,
            'total' => 1000000,
        ]);
        $pastInvoice->payments()->create([
            'receipt_number' => 'KWT-202611-0001',
            'paid_at' => now()->subMonth()->startOfMonth(),
            'amount' => 1000000,
            'type' => 'pelunasan',
            'method' => 'transfer',
        ]);

        $nextMonthInvoice = Invoice::create([
            'number' => 'INV-202701-0001',
            'invoice_date' => now()->addMonth()->startOfMonth(),
            'client_name' => 'Acara Bulan Depan',
            'client_phone' => '081200000102',
            'event_type' => 'wedding',
            'event_date' => now()->addMonth()->startOfMonth()->addDays(3),
            'subtotal' => 1500000,
            'total' => 1500000,
        ]);
        $nextMonthInvoice->payments()->create([
            'receipt_number' => 'KWT-202701-0001',
            'paid_at' => now()->addMonth()->startOfMonth(),
            'amount' => 500000,
            'type' => 'dp',
            'method' => 'transfer',
        ]);

        $dash = $this->actingAs($user)->get('/dashboard')->assertOk();
        $stats = $dash->viewData('stats');

        $this->assertSame(2, $stats['totalJobsAll']);
        $this->assertSame(1, $stats['jobsUpcomingAll']);
        $this->assertSame(1, $stats['jobsFinishedAll']);

        $dash->assertSee('Total Job Keseluruhan')
            ->assertSee('Semua Bulan')
            ->assertSee('2 Job')
            ->assertSee('1 mendatang · 1 selesai acara');
    }
}
