<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PruneStalePendingAdminRfqsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $sales;
    private Customer $customer;
    private CustomerContact $contact;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::create([
            'name'     => 'Admin Purchase',
            'username' => 'admin_prune_test',
            'email'    => 'admin_prune@crm.com',
            'password' => Hash::make('password123'),
            'role'     => 'Admin Purchase',
            'status'   => 'Active',
            'phone'    => '081234567890',
        ]);

        $this->sales = User::create([
            'name'     => 'Ade Zulvida',
            'username' => 'ade_prune_test',
            'email'    => 'ade_prune@pedia-group.jp',
            'password' => Hash::make('password123'),
            'role'     => 'Sales',
            'status'   => 'Active',
            'phone'    => '081234567892',
        ]);

        $this->customer = Customer::create([
            'customer_type' => 'PT',
            'company_name'  => 'Sakae Riken Indonesia',
            'company_code'  => 'PTI202611190000001',
            'status'        => Customer::STATUS_ACTIVE,
            'sales_id'      => $this->sales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'Pak Maulana',
            'ongkir_pedia'  => 50000,
        ]);

        $this->contact = CustomerContact::create([
            'customer_id' => $this->customer->id,
            'name'        => 'Pak Maulana',
            'position'    => 'IT',
            'phone'       => '081299887766',
            'is_primary'  => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeRfq(string $number, string $status, Carbon $createdAt, Carbon $updatedAt): Rfq
    {
        $rfq = Rfq::create([
            'rfq_number'          => $number,
            'customer_id'         => $this->customer->id,
            'customer_name'       => $this->customer->company_name,
            'customer_code'       => $this->customer->company_code,
            'customer_contact_id' => $this->contact->id,
            'type'                => 'Non Projek',
            'priority'            => 'Normal',
            'sales_id'            => $this->sales->id,
            'sales_name'          => $this->sales->name,
            'rfq_date'            => $createdAt->format('Y-m-d'),
            'status'              => $status,
        ]);

        DB::table('rfqs')->where('id', $rfq->id)->update([
            'created_at' => $createdAt->toDateTimeString(),
            'updated_at' => $updatedAt->toDateTimeString(),
        ]);

        return $rfq->fresh();
    }

    public function test_auto_prune_soft_deletes_only_stale_pending_admin_rfqs_and_notifies_sales_and_admin(): void
    {
        $now = Carbon::create(2026, 12, 9, 1, 30, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        // 1. Stuck 20 hari di Pending Admin -> HARUS di-soft-delete
        $stale = $this->makeRfq(
            '261119-0139',
            Rfq::STATUS_PENDING_ADMIN,
            $now->copy()->subDays(20),
            $now->copy()->subDays(20)
        );

        // 2. Pending Admin 13 hari (< 14 hari) -> HARUS AMAN
        $stillValid = $this->makeRfq(
            '261126-0140',
            Rfq::STATUS_PENDING_ADMIN,
            $now->copy()->subDays(13),
            $now->copy()->subDays(13)
        );

        // 3. Dibuat 30 hari lalu TAPI baru direvisi 2 hari lalu (updated_at = 2 hari lalu) -> HARUS AMAN
        $recentlyRevised = $this->makeRfq(
            '261109-0141',
            Rfq::STATUS_PENDING_ADMIN,
            $now->copy()->subDays(30),
            $now->copy()->subDays(2)
        );

        // 4. Status lain sudah 25 hari -> HARUS KEBAL / TIDAK PERNAH DIHAPUS
        $pendingLeader = $this->makeRfq('261114-0142', Rfq::STATUS_PENDING_LEADER, $now->copy()->subDays(25), $now->copy()->subDays(25));
        $quotationSent = $this->makeRfq('261114-0143', Rfq::STATUS_QUOTATION_SENT, $now->copy()->subDays(25), $now->copy()->subDays(25));
        $goalRfq       = $this->makeRfq('261114-0144', Rfq::STATUS_GOAL, $now->copy()->subDays(25), $now->copy()->subDays(25));

        // 5. Pending Admin 20 hari TAPI punya relasi PO -> HARUS KEBAL
        $withPo = $this->makeRfq('261119-0145', Rfq::STATUS_PENDING_ADMIN, $now->copy()->subDays(20), $now->copy()->subDays(20));
        PurchaseOrder::create([
            'po_number'     => 'PO-2026-9999',
            'customer_id'   => $this->customer->id,
            'sales_id'      => $this->sales->id,
            'rfq_id'        => $withPo->id,
            'rfq_reference' => $withPo->rfq_number,
            'po_date'       => $now->format('Y-m-d'),
            'subtotal'      => 1000000,
            'tax_amount'    => 110000,
            'grand_total'   => 1110000,
            'status'        => 'Pending',
        ]);

        // A. Dry-run tidak boleh menghapus apa pun maupun mengirim notifikasi
        $this->artisan('crm:prune-stale-rfqs', ['--days' => 14, '--dry-run' => true])
            ->assertExitCode(0);
        $this->assertNotSoftDeleted('rfqs', ['id' => $stale->id]);
        $this->assertSame(0, Notification::count());

        // B. Live execution
        $this->artisan('crm:prune-stale-rfqs', ['--days' => 14])
            ->assertExitCode(0);

        // Stale RFQ di-soft-delete & catatan audit terekam
        $this->assertSoftDeleted('rfqs', ['id' => $stale->id]);
        $trashedStale = Rfq::withTrashed()->find($stale->id);
        $this->assertStringContainsString('Dihapus otomatis oleh sistem', (string) $trashedStale->admin_note);

        // Semua RFQ lainnya 100% aman (tidak terhapus)
        $this->assertNotSoftDeleted('rfqs', ['id' => $stillValid->id]);
        $this->assertNotSoftDeleted('rfqs', ['id' => $recentlyRevised->id]);
        $this->assertNotSoftDeleted('rfqs', ['id' => $pendingLeader->id]);
        $this->assertNotSoftDeleted('rfqs', ['id' => $quotationSent->id]);
        $this->assertNotSoftDeleted('rfqs', ['id' => $goalRfq->id]);
        $this->assertNotSoftDeleted('rfqs', ['id' => $withPo->id]);

        // Notifikasi terkirim ke Sales pemilik RFQ dan ke Admin Purchase
        $salesNotif = Notification::where('user_id', $this->sales->id)->first();
        $this->assertNotNull($salesNotif);
        $this->assertSame('warning', $salesNotif->type);
        $this->assertStringContainsString('261119-0139', $salesNotif->message);

        $adminNotif = Notification::where('user_id', $this->admin->id)->first();
        $this->assertNotNull($adminNotif);
        $this->assertSame('info', $adminNotif->type);
        $this->assertStringContainsString('261119-0139', $adminNotif->message);

        // Nomor RFQ yang di-soft-delete tidak akan pernah bentrok / dipakai ulang
        $nextNumber = Rfq::generateRfqNumber();
        $this->assertSame('261209-0146', $nextNumber);
    }

    public function test_warning_badge_is_displayed_on_index_and_show_when_pending_admin_has_3_or_fewer_days_left(): void
    {
        $now = Carbon::create(2026, 12, 9, 15, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        // Umur 12 hari di Pending Admin -> sisa 2 hari (<= 3 hari) -> MUNCUL BADGE
        $nearExpiry = $this->makeRfq(
            '261127-0201',
            Rfq::STATUS_PENDING_ADMIN,
            $now->copy()->subDays(12),
            $now->copy()->subDays(12)
        );

        // Umur 3 hari di Pending Admin -> sisa 11 hari -> TIDAK MUNCUL BADGE
        $freshRfq = $this->makeRfq(
            '261206-0202',
            Rfq::STATUS_PENDING_ADMIN,
            $now->copy()->subDays(3),
            $now->copy()->subDays(3)
        );

        // Umur 20 hari di Quotation Sent -> bukan Pending Admin -> TIDAK MUNCUL BADGE
        $sentRfq = $this->makeRfq(
            '261119-0203',
            Rfq::STATUS_QUOTATION_SENT,
            $now->copy()->subDays(20),
            $now->copy()->subDays(20)
        );

        $this->assertTrue($nearExpiry->isNearPendingAdminExpiry());
        $this->assertSame(2, $nearExpiry->getPendingAdminRemainingDays());
        $this->assertFalse($freshRfq->isNearPendingAdminExpiry());
        $this->assertFalse($sentRfq->isNearPendingAdminExpiry());

        // Halaman Index RFQ menampilkan badge untuk RFQ sisa 2 hari
        $indexRes = $this->actingAs($this->admin)->get(route('rfq.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Hapus otomatis 2 hari lagi');

        // Halaman Detail RFQ untuk nearExpiry menampilkan kotak peringatan
        $showNearRes = $this->actingAs($this->admin)->get(route('rfq.show', $nearExpiry));
        $showNearRes->assertStatus(200);
        $showNearRes->assertSee('Akan terhapus otomatis dalam 2 hari');

        // Halaman Detail RFQ untuk freshRfq tidak menampilkan kotak peringatan
        $showFreshRes = $this->actingAs($this->admin)->get(route('rfq.show', $freshRfq));
        $showFreshRes->assertStatus(200);
        $showFreshRes->assertDontSee('Akan terhapus otomatis dalam');
    }
}
