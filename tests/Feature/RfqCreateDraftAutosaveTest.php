<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RfqCreateDraftAutosaveTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::create([
            'name'     => 'Admin Purchase',
            'username' => 'admin_draft_test',
            'email'    => 'admin_draft@crm.com',
            'password' => Hash::make('password123'),
            'role'     => 'Admin Purchase',
            'status'   => 'Active',
            'phone'    => '081234567890',
        ]);

        $this->sales = User::create([
            'name'     => 'Sales Yudi',
            'username' => 'sales_draft_test',
            'email'    => 'yudi_draft@pedia-group.jp',
            'password' => Hash::make('password123'),
            'role'     => 'Sales',
            'status'   => 'Active',
            'phone'    => '081234567892',
        ]);

        Customer::create([
            'customer_type' => 'PT',
            'company_name'  => 'Thai Seng Indonesia',
            'company_code'  => 'PTI202611040000008',
            'status'        => Customer::STATUS_ACTIVE,
            'sales_id'      => $this->sales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'Bapak PIC',
            'ongkir_pedia'  => 50000,
        ]);
    }

    public function test_rfq_create_non_projek_renders_user_scoped_draft_autosave(): void
    {
        $response = $this->actingAs($this->sales)->get(route('rfq.create'));

        $response->assertStatus(200);
        $response->assertSee('const RFQ_DRAFT_USER_ID = ' . $this->sales->id . ';', false);
        $response->assertSee('const RFQ_DRAFT_MODE = "non_projek";', false);
        $response->assertSee('Draft terakhir dipulihkan otomatis', false);
        $response->assertSee('Hapus Draft &amp; Mulai Baru', false);
        $response->assertSee('clearRfqDraft();', false);
        $response->assertSee('saveRfqDraftNow()', false);
    }

    public function test_rfq_create_projek_renders_projek_draft_mode_and_isolates_users(): void
    {
        $salesResponse = $this->actingAs($this->sales)->get(route('rfq.create', ['type' => 'Projek']));
        $salesResponse->assertStatus(200);
        $salesResponse->assertSee('const RFQ_DRAFT_USER_ID = ' . $this->sales->id . ';', false);
        $salesResponse->assertSee('const RFQ_DRAFT_MODE = "projek";', false);

        $adminResponse = $this->actingAs($this->admin)->get(route('rfq.create', ['type' => 'Projek']));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('const RFQ_DRAFT_USER_ID = ' . $this->admin->id . ';', false);
        $adminResponse->assertDontSee('const RFQ_DRAFT_USER_ID = ' . $this->sales->id . ';', false);
    }
}
