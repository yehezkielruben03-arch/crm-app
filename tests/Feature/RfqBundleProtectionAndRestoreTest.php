<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\RfqPriceHistory;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RfqBundleProtectionAndRestoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $sales;
    private Customer $customer;
    private CustomerContact $contact;
    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::create([
            'name'     => 'Admin Purchase',
            'username' => 'admin_bundle_guard',
            'email'    => 'admin_bundle@crm.com',
            'password' => Hash::make('password123'),
            'role'     => 'Admin Purchase',
            'status'   => 'Active',
            'phone'    => '081234567890',
        ]);

        $this->sales = User::create([
            'name'     => 'Sales Ade',
            'username' => 'sales_bundle_guard',
            'email'    => 'ade_bundle@pedia-group.jp',
            'password' => Hash::make('password123'),
            'role'     => 'Sales',
            'status'   => 'Active',
            'phone'    => '081234567892',
        ]);

        $this->customer = Customer::create([
            'customer_type' => 'PT',
            'company_name'  => 'Sankosha Indonesia',
            'company_code'  => 'PTI202611160000001',
            'status'        => Customer::STATUS_ACTIVE,
            'sales_id'      => $this->sales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'Bapak PIC',
            'ongkir_pedia'  => 50000,
        ]);

        $this->contact = CustomerContact::create([
            'customer_id' => $this->customer->id,
            'name'        => 'Bapak PIC',
            'position'    => 'IT Manager',
            'phone'       => '081299887766',
            'is_primary'  => true,
        ]);

        $this->vendor = Vendor::create([
            'nama_vendor' => 'Enterkomputer',
            'kategori'    => 'Hardware & Komponen PC',
            'status'      => Vendor::STATUS_ACTIVE,
        ]);
    }

    private function createBundleRfq(string $rfqNumber): array
    {
        $rfq = Rfq::create([
            'rfq_number'          => $rfqNumber,
            'customer_id'         => $this->customer->id,
            'customer_name'       => $this->customer->company_name,
            'customer_code'       => $this->customer->company_code,
            'customer_contact_id' => $this->contact->id,
            'type'                => 'Non Projek',
            'priority'            => 'Normal',
            'sales_id'            => $this->sales->id,
            'sales_name'          => $this->sales->name,
            'rfq_date'            => '2026-11-16',
            'status'              => Rfq::STATUS_QUOTATION_SENT,
        ]);

        $parent = RfqItem::create([
            'rfq_id'             => $rfq->id,
            'is_bundle'          => true,
            'product_name'       => 'PC RAKITAN I5-14400 | 16GB | 500GB SSD',
            'qty'                => 1,
            'unit'               => 'Unit',
            'description'        => '- Intel Core i5-14400<br>- Motherboard B760M<br>- RAM 16GB DDR4',
            'hpp'                => 8000000,
            'margin_type'        => 'percentage',
            'margin_value'       => 15,
            'margin'             => 15,
            'price_after_margin' => 9500000,
        ]);

        $c1 = RfqItem::create([
            'rfq_id'             => $rfq->id,
            'parent_id'          => $parent->id,
            'is_bundle'          => false,
            'show_in_quotation'  => true,
            'product_name'       => 'Intel Core i5-14400',
            'description'        => 'Processor',
            'qty'                => 1,
            'unit'               => 'Unit',
            'hpp'                => 3500000,
            'ongkir_pedia'       => 50000,
            'biaya_kirim'        => 107100,
            'margin_type'        => 'percentage',
            'margin_value'       => 15,
            'margin'             => 15,
            'custom_ceiling'     => 50000,
            'ceiling'            => 50000,
            'price_after_margin' => 4250000,
            'vendor_id'          => $this->vendor->id,
        ]);

        $c2 = RfqItem::create([
            'rfq_id'             => $rfq->id,
            'parent_id'          => $parent->id,
            'is_bundle'          => false,
            'show_in_quotation'  => true,
            'product_name'       => 'MAXSUN Challenger B760M-F',
            'description'        => 'Motherboard',
            'qty'                => 1,
            'unit'               => 'Unit',
            'hpp'                => 2500000,
            'margin_type'        => 'percentage',
            'margin_value'       => 13,
            'margin'             => 13,
            'custom_ceiling'     => 50000,
            'ceiling'            => 50000,
            'price_after_margin' => 2850000,
            'vendor_id'          => $this->vendor->id,
        ]);

        $c3 = RfqItem::create([
            'rfq_id'             => $rfq->id,
            'parent_id'          => $parent->id,
            'is_bundle'          => false,
            'show_in_quotation'  => false,
            'product_name'       => 'GEIL DDR4 16GB',
            'description'        => 'RAM',
            'qty'                => 1,
            'unit'               => 'Unit',
            'hpp'                => 2000000,
            'margin_type'        => 'percentage',
            'margin_value'       => 13,
            'margin'             => 13,
            'custom_ceiling'     => 50000,
            'ceiling'            => 50000,
            'price_after_margin' => 2400000,
            'vendor_id'          => $this->vendor->id,
        ]);

        return [$rfq, $parent, [$c1, $c2, $c3]];
    }

    public function test_editing_an_unrelated_rfq_does_not_delete_bundle_components_of_other_rfqs(): void
    {
        [$rfqA, $parentA] = $this->createBundleRfq('261116-0112');

        $rfqB = Rfq::create([
            'rfq_number'          => '261208-0244',
            'customer_id'         => $this->customer->id,
            'customer_name'       => $this->customer->company_name,
            'customer_code'       => $this->customer->company_code,
            'customer_contact_id' => $this->contact->id,
            'type'                => 'Non Projek',
            'priority'            => 'Normal',
            'sales_id'            => $this->sales->id,
            'sales_name'          => $this->sales->name,
            'rfq_date'            => '2026-12-08',
            'status'              => Rfq::STATUS_PENDING_ADMIN,
        ]);

        $itemB1 = RfqItem::create([
            'rfq_id'       => $rfqB->id,
            'product_name' => 'Mouse Logitech',
            'qty'          => 2,
            'unit'         => 'Unit',
            'hpp'          => 100000,
        ]);

        $itemB2 = RfqItem::create([
            'rfq_id'       => $rfqB->id,
            'product_name' => 'Keyboard Lama (Akan Dihapus)',
            'qty'          => 1,
            'unit'         => 'Unit',
            'hpp'          => 200000,
        ]);

        // Edit RFQ B (keep itemB1, remove itemB2)
        $response = $this->actingAs($this->admin)->putJson(route('rfq.update', $rfqB), [
            'customer_id'         => $this->customer->id,
            'customer_contact_id' => $this->contact->id,
            'type'                => 'Non Projek',
            'priority'            => 'Normal',
            'notes'               => 'Revisi item RFQ B',
            'items'               => [
                [
                    'id'           => $itemB1->id,
                    'product_name' => 'Mouse Logitech MX',
                    'qty'          => 3,
                    'unit'         => 'Unit',
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // RFQ B's deleted item must be removed, kept item updated
        $this->assertDatabaseMissing('rfq_items', ['id' => $itemB2->id]);
        $this->assertDatabaseHas('rfq_items', ['id' => $itemB1->id, 'product_name' => 'Mouse Logitech MX']);

        // CRITICAL: ALL 3 child components of unrelated RFQ A MUST remain completely intact!
        $this->assertSame(3, $parentA->components()->count());
        $this->assertDatabaseHas('rfq_items', [
            'rfq_id'       => $rfqA->id,
            'parent_id'    => $parentA->id,
            'product_name' => 'Intel Core i5-14400',
        ]);
        $this->assertDatabaseHas('rfq_items', [
            'rfq_id'       => $rfqA->id,
            'parent_id'    => $parentA->id,
            'product_name' => 'MAXSUN Challenger B760M-F',
        ]);
        $this->assertDatabaseHas('rfq_items', [
            'rfq_id'       => $rfqA->id,
            'parent_id'    => $parentA->id,
            'product_name' => 'GEIL DDR4 16GB',
        ]);
    }

    public function test_restore_bundle_components_command_recovers_from_latest_price_history_idempotently(): void
    {
        [$rfqA, $parentA, $comps] = $this->createBundleRfq('261116-0112');

        // Snapshot v1 (older HPP)
        $v1Snapshot = $rfqA->items()->get()->toArray();
        RfqPriceHistory::create([
            'rfq_id'       => $rfqA->id,
            'version'      => 1,
            'history_data' => $v1Snapshot,
            'created_by'   => $this->admin->id,
        ]);

        // Update component 1 price + simulate a deleted vendor on component 2 for v2 snapshot
        $comps[0]->update(['hpp' => 3750000, 'price_after_margin' => 4500000]);
        $v2Snapshot = $rfqA->items()->get()->toArray();
        foreach ($v2Snapshot as &$row) {
            if (($row['product_name'] ?? '') === 'MAXSUN Challenger B760M-F') {
                $row['vendor_id'] = 999999; // non-existent vendor
            }
        }
        unset($row);

        RfqPriceHistory::create([
            'rfq_id'       => $rfqA->id,
            'version'      => 2,
            'history_data' => $v2Snapshot,
            'created_by'   => $this->admin->id,
        ]);

        // Simulate the catastrophic wipe of all child components
        RfqItem::where('parent_id', $parentA->id)->delete();
        $this->assertSame(0, $parentA->components()->count());

        // 1. Dry-run must NOT write to DB
        $this->artisan('crm:restore-bundle-components', ['--dry-run' => true])
            ->assertExitCode(0);
        $this->assertSame(0, $parentA->components()->count());

        // 2. Live execution restores exact 3 components from v2
        $this->artisan('crm:restore-bundle-components')
            ->assertExitCode(0);
        $this->assertSame(3, $parentA->components()->count());

        $restoredC1 = $parentA->components()->where('product_name', 'Intel Core i5-14400')->first();
        $this->assertNotNull($restoredC1);
        $this->assertEquals(3750000.0, (float) $restoredC1->hpp);
        $this->assertEquals(4500000.0, (float) $restoredC1->price_after_margin);
        $this->assertSame($this->vendor->id, $restoredC1->vendor_id);
        $this->assertTrue((bool) $restoredC1->show_in_quotation);

        $restoredC2 = $parentA->components()->where('product_name', 'MAXSUN Challenger B760M-F')->first();
        $this->assertNotNull($restoredC2);
        $this->assertNull($restoredC2->vendor_id);

        $restoredC3 = $parentA->components()->where('product_name', 'GEIL DDR4 16GB')->first();
        $this->assertNotNull($restoredC3);
        $this->assertFalse((bool) $restoredC3->show_in_quotation);

        // 3. Running command a second time is strictly idempotent (no duplicate rows)
        $this->artisan('crm:restore-bundle-components')
            ->assertExitCode(0);
        $this->assertSame(3, $parentA->components()->count());

        // 4. Opening priceForm displays all restored components in revision UI
        $priceResponse = $this->actingAs($this->admin)->get(route('rfq.price_form', $rfqA));
        $priceResponse->assertStatus(200);
        $priceResponse->assertSee('Intel Core i5-14400');
        $priceResponse->assertSee('MAXSUN Challenger B760M-F');
        $priceResponse->assertSee('GEIL DDR4 16GB');
    }
}
