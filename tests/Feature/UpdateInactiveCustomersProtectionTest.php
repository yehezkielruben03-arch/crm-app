<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Rfq;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdateInactiveCustomersProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::create([
            'name'     => 'Admin CRM',
            'username' => 'admin_cust_prot',
            'email'    => 'admin_cust_prot@crm.com',
            'password' => Hash::make('password123'),
            'role'     => 'Admin Purchase',
            'status'   => 'Active',
            'phone'    => '081234567890',
        ]);

        $this->sales = User::create([
            'name'     => 'Sales Ade',
            'username' => 'sales_cust_prot',
            'email'    => 'sales_cust_prot@pedia-group.jp',
            'password' => Hash::make('password123'),
            'role'     => 'Sales',
            'status'   => 'Active',
            'phone'    => '081234567892',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createCustomer(string $name, string $code, string $status, Carbon $createdAt, Carbon $updatedAt): Customer
    {
        $customer = Customer::create([
            'customer_type' => 'PT',
            'company_name'  => $name,
            'company_code'  => $code,
            'status'        => $status,
            'sales_id'      => $this->sales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'PIC',
            'ongkir_pedia'  => 50000,
        ]);

        DB::table('customers')->where('id', $customer->id)->update([
            'created_at' => $createdAt->toDateTimeString(),
            'updated_at' => $updatedAt->toDateTimeString(),
        ]);

        return $customer->fresh();
    }

    public function test_update_inactive_command_never_deactivates_recent_or_active_rfq_customers(): void
    {
        $now = Carbon::create(2026, 12, 10, 1, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        // 1. Customer Active baru 2 bulan lalu (belum ada transaksi GOAL) -> HARUS TETAP ACTIVE
        $recentCustomer = $this->createCustomer(
            'PT Baru Oktober',
            'PTI202610120000001',
            Customer::STATUS_ACTIVE,
            $now->copy()->subMonths(2),
            $now->copy()->subMonths(2)
        );

        // 2. Customer Active > 14 bulan lalu, punya RFQ non-GOAL 3 bulan lalu -> HARUS TETAP ACTIVE
        $oldWithActiveRfq = $this->createCustomer(
            'PT Lama Aktif Penawaran',
            'PTI202510010000002',
            Customer::STATUS_ACTIVE,
            $now->copy()->subMonths(14),
            $now->copy()->subMonths(14)
        );
        $rfq = Rfq::create([
            'rfq_number'    => '260910-0001',
            'customer_id'   => $oldWithActiveRfq->id,
            'customer_name' => $oldWithActiveRfq->company_name,
            'customer_code' => $oldWithActiveRfq->company_code,
            'type'          => 'Non Projek',
            'priority'      => 'Normal',
            'sales_id'      => $this->sales->id,
            'sales_name'    => $this->sales->name,
            'rfq_date'      => $now->copy()->subMonths(3)->format('Y-m-d'),
            'status'        => Rfq::STATUS_QUOTATION_SENT,
        ]);
        DB::table('rfqs')->where('id', $rfq->id)->update([
            'created_at' => $now->copy()->subMonths(3)->toDateTimeString(),
            'updated_at' => $now->copy()->subMonths(3)->toDateTimeString(),
        ]);

        // 3. Customer Active > 14 bulan lalu dan BENAR-BENAR 0 RFQ & 0 PO -> baru boleh Inactive
        $trulyDormant = $this->createCustomer(
            'PT Lama Vakum Total',
            'PTI202509010000003',
            Customer::STATUS_ACTIVE,
            $now->copy()->subMonths(15),
            $now->copy()->subMonths(15)
        );

        // Dry-run tidak mengubah apa pun
        $this->artisan('customer:update-status', ['--dry-run' => true])->assertExitCode(0);
        $this->assertSame(Customer::STATUS_ACTIVE, $trulyDormant->fresh()->status);

        // Eksekusi live
        $this->artisan('customer:update-status')->assertExitCode(0);

        $this->assertSame(Customer::STATUS_ACTIVE, $recentCustomer->fresh()->status);
        $this->assertSame(Customer::STATUS_ACTIVE, $oldWithActiveRfq->fresh()->status);
        $this->assertSame(Customer::STATUS_INACTIVE, $trulyDormant->fresh()->status);
    }

    public function test_restore_inactive_customers_restores_only_cron_affected_rows_and_preserves_original_vakum(): void
    {
        // Customer yang terlanjur diubah oleh cron pukul 01:00:05 tanggal 10 Des 2026
        $accidentallyInactivated = $this->createCustomer(
            'PT Terdampak Cron',
            'PTI202610120000010',
            Customer::STATUS_INACTIVE,
            Carbon::create(2026, 10, 12, 10, 0, 0, 'Asia/Jakarta'),
            Carbon::create(2026, 12, 10, 1, 0, 5, 'Asia/Jakarta')
        );

        // Customer yang memang asli Vakum sejak import bulan Oktober
        $originalVakum = $this->createCustomer(
            'PT Memang Vakum Lama',
            'PTI202610120000011',
            Customer::STATUS_INACTIVE,
            Carbon::create(2026, 10, 12, 10, 0, 0, 'Asia/Jakarta'),
            Carbon::create(2026, 10, 12, 10, 0, 0, 'Asia/Jakarta')
        );

        // Dry-run tidak mengubah DB
        $this->artisan('crm:restore-inactive-customers', ['--dry-run' => true])->assertExitCode(0);
        $this->assertSame(Customer::STATUS_INACTIVE, $accidentallyInactivated->fresh()->status);

        // Eksekusi live
        $this->artisan('crm:restore-inactive-customers')->assertExitCode(0);

        $this->assertSame(Customer::STATUS_ACTIVE, $accidentallyInactivated->fresh()->status);
        $this->assertSame(Customer::STATUS_INACTIVE, $originalVakum->fresh()->status);
    }
}
