<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\User;
use App\Services\MonthlyPoReportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserCustomerMigrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $oldSales;
    private User $newSales;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::create([
            'name'     => 'Admin CRM',
            'username' => 'admin_mig_test',
            'email'    => 'admin_mig@crm.com',
            'password' => Hash::make('password123'),
            'role'     => 'Admin',
            'status'   => 'Active',
            'phone'    => '081234567890',
        ]);

        $this->oldSales = User::create([
            'name'     => 'Sales Lama',
            'username' => 'sales_lama_mig',
            'email'    => 'sales_lama@pedia-group.jp',
            'password' => Hash::make('password123'),
            'role'     => 'Sales',
            'status'   => 'Active',
            'phone'    => '081234567891',
        ]);

        $this->newSales = User::create([
            'name'     => 'Sales Pengganti',
            'username' => 'sales_baru_mig',
            'email'    => 'sales_baru@pedia-group.jp',
            'password' => Hash::make('password123'),
            'role'     => 'Sales',
            'status'   => 'Active',
            'phone'    => '081234567892',
        ]);
    }

    public function test_migrate_customers_moves_customers_and_ongoing_deals_while_locking_historical_goal_records_and_clearing_cache(): void
    {
        $cust1 = Customer::create([
            'customer_type' => 'PT',
            'company_name'  => 'PT Alpha Indonesia',
            'company_code'  => 'PTI202612120000001',
            'status'        => Customer::STATUS_ACTIVE,
            'sales_id'      => $this->oldSales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'Pak Andi',
            'ongkir_pedia'  => 50000,
        ]);

        $cust2 = Customer::create([
            'customer_type' => 'PT',
            'company_name'  => 'PT Beta Manufacturing',
            'company_code'  => 'PTI202612120000002',
            'status'        => Customer::STATUS_PROSPECT,
            'sales_id'      => $this->oldSales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'Bu Sari',
            'ongkir_pedia'  => 50000,
        ]);

        // 1. Ongoing RFQs (Pending Admin & Quotation Sent) -> MUST move
        $ongoingRfq = Rfq::create([
            'rfq_number'    => '261212-0001',
            'customer_id'   => $cust1->id,
            'customer_name' => $cust1->company_name,
            'customer_code' => $cust1->company_code,
            'type'          => 'Non Projek',
            'priority'      => 'Normal',
            'sales_id'      => $this->oldSales->id,
            'sales_name'    => $this->oldSales->name,
            'rfq_date'      => now()->format('Y-m-d'),
            'status'        => Rfq::STATUS_QUOTATION_SENT,
        ]);

        $ongoingQuo = Quotation::create([
            'rfq_id'      => $ongoingRfq->id,
            'quo_number'  => 'Q0001/PTI/XII/2026',
            'customer_id' => $cust1->id,
            'sales_id'    => $this->oldSales->id,
            'created_by'  => $this->admin->id,
            'status'      => Quotation::STATUS_SENT,
            'valid_until' => now()->addDays(7)->format('Y-m-d'),
        ]);

        // Ongoing PO (Pending) -> MUST move
        $ongoingPoRfq = Rfq::create([
            'rfq_number'    => '261212-0002',
            'customer_id'   => $cust2->id,
            'customer_name' => $cust2->company_name,
            'customer_code' => $cust2->company_code,
            'type'          => 'Non Projek',
            'priority'      => 'Normal',
            'sales_id'      => $this->oldSales->id,
            'sales_name'    => $this->oldSales->name,
            'rfq_date'      => now()->format('Y-m-d'),
            'status'        => Rfq::STATUS_PO_PENDING_LEADER,
        ]);

        $ongoingPo = PurchaseOrder::create([
            'po_number'     => 'PO-2026-0901',
            'customer_id'   => $cust2->id,
            'sales_id'      => $this->oldSales->id,
            'rfq_id'        => $ongoingPoRfq->id,
            'rfq_reference' => $ongoingPoRfq->rfq_number,
            'po_date'       => now()->format('Y-m-d'),
            'subtotal'      => 2000000,
            'tax_amount'    => 220000,
            'grand_total'   => 2220000,
            'status'        => PurchaseOrder::STATUS_PENDING,
        ]);

        // 2. Historical GOAL RFQ, Quotation, and GOAL PO -> MUST STAY WITH OLD SALES
        $goalRfq = Rfq::create([
            'rfq_number'    => '261110-0050',
            'customer_id'   => $cust1->id,
            'customer_name' => $cust1->company_name,
            'customer_code' => $cust1->company_code,
            'type'          => 'Non Projek',
            'priority'      => 'Normal',
            'sales_id'      => $this->oldSales->id,
            'sales_name'    => $this->oldSales->name,
            'rfq_date'      => '2026-11-10',
            'status'        => Rfq::STATUS_GOAL,
        ]);

        $goalQuo = Quotation::create([
            'rfq_id'      => $goalRfq->id,
            'quo_number'  => 'Q0050/PTI/XI/2026',
            'customer_id' => $cust1->id,
            'sales_id'    => $this->oldSales->id,
            'created_by'  => $this->admin->id,
            'status'      => Quotation::STATUS_SENT,
            'valid_until' => '2026-11-17',
        ]);

        $goalPo = PurchaseOrder::create([
            'po_number'     => 'PO-2026-0050',
            'customer_id'   => $cust1->id,
            'sales_id'      => $this->oldSales->id,
            'rfq_id'        => $goalRfq->id,
            'rfq_reference' => $goalRfq->rfq_number,
            'po_date'       => now()->format('Y-m-d'),
            'approved_at'   => now(),
            'subtotal'      => 15000000,
            'tax_amount'    => 1650000,
            'grand_total'   => 16650000,
            'status'        => PurchaseOrder::STATUS_GOAL,
        ]);

        // 3. Cancelled RFQ & Tidak Goal PO -> MUST STAY WITH OLD SALES
        $cancelledRfq = Rfq::create([
            'rfq_number'    => '261111-0051',
            'customer_id'   => $cust1->id,
            'customer_name' => $cust1->company_name,
            'customer_code' => $cust1->company_code,
            'type'          => 'Non Projek',
            'priority'      => 'Normal',
            'sales_id'      => $this->oldSales->id,
            'sales_name'    => $this->oldSales->name,
            'rfq_date'      => '2026-11-11',
            'status'        => Rfq::STATUS_CANCELLED,
        ]);

        $lostPo = PurchaseOrder::create([
            'po_number'     => 'PO-2026-0051',
            'customer_id'   => $cust1->id,
            'sales_id'      => $this->oldSales->id,
            'rfq_id'        => $cancelledRfq->id,
            'rfq_reference' => $cancelledRfq->rfq_number,
            'po_date'       => '2026-11-11',
            'subtotal'      => 1000000,
            'tax_amount'    => 110000,
            'grand_total'   => 1110000,
            'status'        => PurchaseOrder::STATUS_TIDAK_GOAL,
        ]);

        // Prime Dashboard Cache keys for old sales, new sales, and admin
        $ym = now()->format('Y-m');
        $currFilterKey = now()->startOfMonth()->format('Ymd') . '_' . now()->endOfMonth()->format('Ymd');
        Cache::put('dash:cust_stats:' . $this->oldSales->id, ['stale' => true], 60);
        Cache::put('dash:cust_stats:' . $this->newSales->id, ['stale' => true], 60);
        Cache::put("dash:pipeline:{$this->newSales->id}:{$currFilterKey}", ['stale' => true], 60);
        Cache::put('dash:admin:global', ['stale' => true], 60);
        Cache::put('dash:admin:perf:' . $ym, ['stale' => true], 60);
        Cache::put('analytics:customer_stats', ['stale' => true], 60);

        $response = $this->actingAs($this->admin)->post(route('users.migrate-customers', $this->oldSales), [
            'new_sales_id' => $this->newSales->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Customers migrated
        $this->assertSame($this->newSales->id, $cust1->fresh()->sales_id);
        $this->assertSame($this->newSales->id, $cust2->fresh()->sales_id);

        // Ongoing RFQs, Quotations, and Pending POs migrated
        $this->assertSame($this->newSales->id, $ongoingRfq->fresh()->sales_id);
        $this->assertSame($this->newSales->name, $ongoingRfq->fresh()->sales_name);
        $this->assertSame($this->newSales->id, $ongoingQuo->fresh()->sales_id);
        $this->assertSame($this->newSales->id, $ongoingPoRfq->fresh()->sales_id);
        $this->assertSame($this->newSales->id, $ongoingPo->fresh()->sales_id);

        // Historical GOAL & Cancelled/Lost records MUST stay on oldSales
        $this->assertSame($this->oldSales->id, $goalRfq->fresh()->sales_id);
        $this->assertSame($this->oldSales->name, $goalRfq->fresh()->sales_name);
        $this->assertSame($this->oldSales->id, $goalQuo->fresh()->sales_id);
        $this->assertSame($this->oldSales->id, $goalPo->fresh()->sales_id);
        $this->assertSame($this->oldSales->id, $cancelledRfq->fresh()->sales_id);
        $this->assertSame($this->oldSales->id, $lostPo->fresh()->sales_id);

        // Monthly PO Report for oldSales still retains the GOAL PO, and newSales does NOT steal it
        $reportService = new MonthlyPoReportService();
        $oldSalesRows = $reportService->getMonthlyRows((int) now()->month, (int) now()->year, $this->oldSales->id);
        $newSalesRows = $reportService->getMonthlyRows((int) now()->month, (int) now()->year, $this->newSales->id);
        $this->assertCount(1, $oldSalesRows);
        $this->assertEquals(15000000.0, (float) $oldSalesRows->first()['exclude_price']);
        $this->assertCount(0, $newSalesRows);

        // Dashboard caches cleared
        $this->assertFalse(Cache::has('dash:cust_stats:' . $this->oldSales->id));
        $this->assertFalse(Cache::has('dash:cust_stats:' . $this->newSales->id));
        $this->assertFalse(Cache::has("dash:pipeline:{$this->newSales->id}:{$currFilterKey}"));
        $this->assertFalse(Cache::has('dash:admin:global'));
        $this->assertFalse(Cache::has('dash:admin:perf:' . $ym));
        $this->assertFalse(Cache::has('analytics:customer_stats'));
    }

    public function test_migrate_customers_rejects_self_target_and_non_sales_target(): void
    {
        $cust = Customer::create([
            'customer_type' => 'PT',
            'company_name'  => 'PT Guard Check',
            'company_code'  => 'PTI202612120000009',
            'status'        => Customer::STATUS_ACTIVE,
            'sales_id'      => $this->oldSales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'PIC',
            'ongkir_pedia'  => 50000,
        ]);

        // Reject migrating to self
        $selfRes = $this->actingAs($this->admin)->post(route('users.migrate-customers', $this->oldSales), [
            'new_sales_id' => $this->oldSales->id,
        ]);
        $selfRes->assertSessionHasErrors('new_sales_id');
        $this->assertSame($this->oldSales->id, $cust->fresh()->sales_id);

        // Reject migrating to Admin (non-Sales user)
        $adminRes = $this->actingAs($this->admin)->post(route('users.migrate-customers', $this->oldSales), [
            'new_sales_id' => $this->admin->id,
        ]);
        $adminRes->assertSessionHasErrors('new_sales_id');
        $this->assertSame($this->oldSales->id, $cust->fresh()->sales_id);
    }

    public function test_leader_can_view_and_execute_customer_migration_while_sales_is_forbidden(): void
    {
        $leader = User::create([
            'name'     => 'Laras Leader',
            'username' => 'laras_mig_test',
            'email'    => 'laras_mig@pedia-group.jp',
            'password' => Hash::make('password123'),
            'role'     => 'Leader',
            'status'   => 'Active',
            'phone'    => '081234567893',
        ]);

        $cust = Customer::create([
            'customer_type' => 'PT',
            'company_name'  => 'PT Leader Migrasi',
            'company_code'  => 'PTI202612120000010',
            'status'        => Customer::STATUS_ACTIVE,
            'sales_id'      => $this->oldSales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'PIC',
            'ongkir_pedia'  => 50000,
        ]);

        // Sales dilarang mengakses edit user / migrasi
        $this->actingAs($this->newSales)->get(route('users.edit', $this->oldSales))->assertStatus(403);
        $this->actingAs($this->newSales)->post(route('users.migrate-customers', $this->oldSales), [
            'new_sales_id' => $this->newSales->id,
        ])->assertStatus(403);

        // Leader bisa membuka edit sales & melihat panel Migrasi Database Klien serta melakukan migrasi
        $editRes = $this->actingAs($leader)->get(route('users.edit', $this->oldSales));
        $editRes->assertStatus(200);
        $editRes->assertSee('Migrasi Database Klien');

        $migrateRes = $this->actingAs($leader)->post(route('users.migrate-customers', $this->oldSales), [
            'new_sales_id' => $this->newSales->id,
        ]);
        $migrateRes->assertRedirect();
        $migrateRes->assertSessionHas('success');
        $this->assertSame($this->newSales->id, $cust->fresh()->sales_id);
    }
}
