<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Rfq;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityRbacAndIntegrityTighteningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_leader_and_admin_can_access_user_management_without_super_admin_escalation_and_sales_remains_forbidden(): void
    {
        $leader = User::factory()->create(['role' => 'Leader', 'status' => 'Active']);
        $admin = User::factory()->create(['role' => 'Admin', 'status' => 'Active']);
        $sales = User::factory()->create(['role' => 'Sales Marketing', 'status' => 'Active']);
        $superAdmin = User::factory()->create(['role' => 'Super Admin', 'status' => 'Active']);

        // Sales mencoba akses halaman users atau create user -> 403 Forbidden
        $this->actingAs($sales)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($sales)->post(route('users.store'), [
            'name'     => 'Unauthorized User',
            'email'    => 'unauth@example.com',
            'username' => 'unauth_user',
            'password' => 'secret12345',
            'role'     => 'Sales Marketing',
            'status'   => 'Active',
        ])->assertStatus(403);

        // Leader diizinkan mengakses halaman users -> 200 OK & melihat menu sidebar User Management
        $leaderIndex = $this->actingAs($leader)->get(route('users.index'));
        $leaderIndex->assertStatus(200);
        $leaderIndex->assertSee('User Management');

        // Leader TIDAK boleh membuat akun Super Admin
        $escalateRes = $this->actingAs($leader)->post(route('users.store'), [
            'name'     => 'Fake Super',
            'email'    => 'fakesuper@example.com',
            'username' => 'fakesuper',
            'password' => 'secret12345',
            'role'     => 'Super Admin',
            'status'   => 'Active',
        ]);
        $escalateRes->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'fakesuper@example.com']);

        // Leader TIDAK boleh menonaktifkan akun Super Admin
        $deleteSuperRes = $this->actingAs($leader)->delete(route('users.destroy', $superAdmin));
        $deleteSuperRes->assertSessionHas('error');
        $this->assertNotSoftDeleted('users', ['id' => $superAdmin->id]);

        // Admin diizinkan akses halaman users -> 200 OK
        $adminResponse = $this->actingAs($admin)->get(route('users.index'));
        $adminResponse->assertStatus(200);
    }

    public function test_sales_cannot_share_rfq_belonging_to_another_sales(): void
    {
        $salesA = User::factory()->create(['role' => 'Sales Marketing', 'name' => 'Sales A']);
        $salesB = User::factory()->create(['role' => 'Sales Marketing', 'name' => 'Sales B']);

        $customer = Customer::create([
            'company_name' => 'PT Test Customer',
            'customer_type' => 'End User',
            'status' => 'Active',
            'sales_id' => $salesB->id,
            'address' => 'Jl. Test No. 1',
            'city' => 'Jakarta',
        ]);
        $contact = CustomerContact::create([
            'customer_id' => $customer->id,
            'name' => 'PIC Test',
        ]);

        $rfqOfB = Rfq::create([
            'rfq_number' => 'RFQ-TEST-SHARE-001',
            'customer_id' => $customer->id,
            'customer_contact_id' => $contact->id,
            'customer_name' => $customer->company_name,
            'rfq_date' => now()->toDateString(),
            'type' => 'Non Projek',
            'sales_id' => $salesB->id,
            'sales_name' => $salesB->name,
            'status' => Rfq::STATUS_QUOTATION_SENT,
        ]);

        // Sales A mencoba share RFQ milik Sales B -> 403 Forbidden
        $shareAttempt = $this->actingAs($salesA)->post(route('chat.share_rfq', $rfqOfB), [
            'notes' => 'Mencoba intip data B',
        ]);
        $shareAttempt->assertStatus(403);

        // Sales B membagikan RFQ miliknya sendiri -> 302 Redirect sukses
        $validShare = $this->actingAs($salesB)->post(route('chat.share_rfq', $rfqOfB), [
            'notes' => 'Ini penawaran saya',
        ]);
        $validShare->assertStatus(302);
        $validShare->assertSessionHas('success');
    }

    public function test_cannot_create_rfq_with_contact_belonging_to_different_customer(): void
    {
        $sales = User::factory()->create(['role' => 'Sales Marketing']);

        $customerA = Customer::create([
            'company_name' => 'PT Pelanggan A',
            'customer_type' => 'End User',
            'status' => 'Active',
            'sales_id' => $sales->id,
            'address' => 'Jl. Pelanggan A',
            'city' => 'Surabaya',
        ]);
        $contactA = CustomerContact::create([
            'customer_id' => $customerA->id,
            'name' => 'PIC Pelanggan A',
        ]);

        $customerB = Customer::create([
            'company_name' => 'PT Pelanggan B',
            'customer_type' => 'End User',
            'status' => 'Active',
            'sales_id' => $sales->id,
            'address' => 'Jl. Pelanggan B',
            'city' => 'Bandung',
        ]);
        $contactB = CustomerContact::create([
            'customer_id' => $customerB->id,
            'name' => 'PIC Pelanggan B',
        ]);

        // Kirim customer_id = A tapi customer_contact_id = contactB milik customer B
        $invalidPayload = [
            'customer_id' => $customerA->id,
            'customer_contact_id' => $contactB->id, // Mismatch!
            'type' => 'Non Projek',
            'need_date' => now()->addDays(5)->toDateString(),
            'notes' => 'Catatan uji coba',
            'items' => [
                [
                    'product_name' => 'Barang Uji',
                    'qty' => 1,
                ]
            ],
        ];

        $response = $this->actingAs($sales)->post(route('rfq.store'), $invalidPayload);
        $response->assertSessionHasErrors(['customer_contact_id']);

        // Kirim dengan contactA yang valid milik customer A -> Berhasil
        $validPayload = [
            'customer_id' => $customerA->id,
            'customer_contact_id' => $contactA->id, // Valid!
            'type' => 'Non Projek',
            'need_date' => now()->addDays(5)->toDateString(),
            'notes' => 'Catatan uji coba',
            'items' => [
                [
                    'product_name' => 'Barang Uji',
                    'qty' => 1,
                ]
            ],
        ];

        $validResponse = $this->actingAs($sales)->post(route('rfq.store'), $validPayload);
        $validResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('rfqs', [
            'customer_id' => $customerA->id,
            'customer_contact_id' => $contactA->id,
        ]);
    }
}
