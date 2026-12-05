<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Rfq;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PDOException;
use Tests\TestCase;

class RfqNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;
    private User $admin;
    private Customer $customer;
    private CustomerContact $contact;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::create([
            'name'     => 'Admin Purchase',
            'username' => 'admin_rfq_seq',
            'email'    => 'admin_seq@crm.com',
            'password' => Hash::make('password123'),
            'role'     => 'Admin Purchase',
            'status'   => 'Active',
            'phone'    => '081234567890',
        ]);

        $this->sales = User::create([
            'name'     => 'Yudi Siswanto',
            'username' => 'sales_yudi_seq',
            'email'    => 'yudi_seq@pedia-group.jp',
            'password' => Hash::make('password123'),
            'role'     => 'Sales',
            'status'   => 'Active',
            'phone'    => '081234567892',
        ]);

        $this->customer = Customer::create([
            'customer_type' => 'PT',
            'company_name'  => 'Thai Seng Indonesia',
            'company_code'  => 'PTI202611040000008',
            'status'        => Customer::STATUS_ACTIVE,
            'sales_id'      => $this->sales->id,
            'created_by'    => $this->admin->id,
            'cp_name'       => 'Bapak PIC',
            'ongkir_pedia'  => 50000,
        ]);

        $this->contact = CustomerContact::create([
            'customer_id' => $this->customer->id,
            'name'        => 'Bapak PIC',
            'position'    => 'Purchasing',
            'phone'       => '081299887766',
            'is_primary'  => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createRfqRecord(string $rfqNumber, Carbon $timestamp): Rfq
    {
        Carbon::setTestNow($timestamp);

        return Rfq::create([
            'rfq_number'          => $rfqNumber,
            'customer_id'         => $this->customer->id,
            'customer_name'       => $this->customer->company_name,
            'customer_code'       => $this->customer->company_code,
            'customer_contact_id' => $this->contact->id,
            'type'                => 'Projek',
            'priority'            => 'Normal',
            'sales_id'            => $this->sales->id,
            'sales_name'          => $this->sales->name,
            'rfq_date'            => $timestamp->format('Y-m-d'),
            'status'              => Rfq::STATUS_PENDING_ADMIN,
        ]);
    }

    public function test_normal_sequential_generation_preserves_exact_audit_format(): void
    {
        $day = Carbon::create(2026, 12, 5, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($day);

        $first = Rfq::generateRfqNumber();
        $this->assertSame('261205-0001', $first);
        $this->createRfqRecord($first, $day);

        $second = Rfq::generateRfqNumber();
        $this->assertSame('261205-0002', $second);
        $this->createRfqRecord($second, $day);

        // Next day continues yearly sequence
        $nextDay = Carbon::create(2026, 12, 6, 9, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($nextDay);
        $third = Rfq::generateRfqNumber();
        $this->assertSame('261206-0003', $third);
    }

    public function test_soft_deleted_latest_rfq_does_not_cause_duplicate_entry_on_same_day(): void
    {
        $today = Carbon::create(2026, 12, 5, 10, 30, 0, 'Asia/Jakarta');
        $this->createRfqRecord('261205-0225', $today);
        $deletedRfq = $this->createRfqRecord('261205-0226', $today->copy()->addMinutes(2));
        $deletedRfq->delete();

        Carbon::setTestNow($today->copy()->addMinutes(7));

        // Direct generator must skip soft-deleted 261205-0226 and return 261205-0227
        $this->assertSame('261205-0227', Rfq::generateRfqNumber());

        // End-to-end HTTP store by Sales must succeed without 1062 Duplicate entry
        $response = $this->actingAs($this->sales)->postJson(route('rfq.store'), [
            'customer_id'         => $this->customer->id,
            'customer_contact_id' => $this->contact->id,
            'need_date'           => '2026-12-05',
            'type'                => 'Projek',
            'priority'            => 'Normal',
            'notes'               => 'Kebutuhan projek Thai Seng Indonesia',
            'items'               => [],
        ]);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        $created = Rfq::where('rfq_number', '261205-0227')->first();
        $this->assertNotNull($created);
        $this->assertSame('Q0227/PTI/XII/2026', $created->quotation_number);
    }

    public function test_soft_deleted_rfq_from_previous_day_keeps_yearly_audit_sequence_unique(): void
    {
        $yesterday = Carbon::create(2026, 12, 4, 16, 0, 0, 'Asia/Jakarta');
        $this->createRfqRecord('261204-0225', $yesterday);
        $deletedYesterday = $this->createRfqRecord('261204-0226', $yesterday->copy()->addMinutes(5));
        $deletedYesterday->delete();

        $today = Carbon::create(2026, 12, 5, 9, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($today);

        // Must continue to 0227 so quotation number Q0227/PTI/XII/2026 never duplicates Q0226/PTI/XII/2026
        $this->assertSame('261205-0227', Rfq::generateRfqNumber());
    }

    public function test_yearly_sequence_resets_to_0001_on_new_year(): void
    {
        $endOf2026 = Carbon::create(2026, 12, 31, 17, 0, 0, 'Asia/Jakarta');
        $this->createRfqRecord('261231-0450', $endOf2026);

        $startOf2027 = Carbon::create(2027, 1, 1, 8, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($startOf2027);

        $this->assertSame('270101-0001', Rfq::generateRfqNumber());
    }

    public function test_out_of_order_existing_number_and_five_digit_rollover_are_safe(): void
    {
        $today = Carbon::create(2026, 12, 5, 11, 0, 0, 'Asia/Jakarta');

        // Simulate out-of-order IDs where 0226 exists on an earlier ID than 0225
        $this->createRfqRecord('261205-0226', $today);
        $this->createRfqRecord('261205-0225', $today->copy()->addMinute());

        Carbon::setTestNow($today->copy()->addMinutes(2));
        $this->assertSame('261205-0227', Rfq::generateRfqNumber());

        // Sequence > 9999 must roll cleanly to 10000 and 10001 instead of wrapping to 0001
        $this->createRfqRecord('261205-9999', $today->copy()->addMinutes(3));
        $this->assertSame('261205-10000', Rfq::generateRfqNumber());
        $this->createRfqRecord('261205-10000', $today->copy()->addMinutes(4));
        $this->assertSame('261205-10001', Rfq::generateRfqNumber());
    }

    public function test_duplicate_rfq_number_exception_detection_and_retry_helper(): void
    {
        $mysqlDupPdo = new PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '261205-0226' for key 'rfqs.rfqs_rfq_number_unique'");
        $mysqlDupPdo->errorInfo = ['23000', 1062, "Duplicate entry '261205-0226' for key 'rfqs.rfqs_rfq_number_unique'"];
        $mysqlDup = new QueryException('mysql', 'insert into rfqs ...', [], $mysqlDupPdo);
        $this->assertTrue(Rfq::isDuplicateRfqNumberException($mysqlDup));

        $mysqlDeadlockPdo = new PDOException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found');
        $mysqlDeadlockPdo->errorInfo = ['40001', 1213, 'Deadlock found'];
        $mysqlDeadlock = new QueryException('mysql', 'insert into rfqs ...', [], $mysqlDeadlockPdo);
        $this->assertTrue(Rfq::isDuplicateRfqNumberException($mysqlDeadlock));

        $sqliteDupPdo = new PDOException('SQLSTATE[23000]: Integrity constraint violation: 19 UNIQUE constraint failed: rfqs.rfq_number');
        $sqliteDupPdo->errorInfo = ['23000', 19, 'UNIQUE constraint failed: rfqs.rfq_number'];
        $sqliteDup = new QueryException('sqlite', 'insert into rfqs ...', [], $sqliteDupPdo);
        $this->assertTrue(Rfq::isDuplicateRfqNumberException($sqliteDup));

        $otherSqlPdo = new PDOException('SQLSTATE[23000]: Integrity constraint violation: 1452 Cannot add or update a child row');
        $otherSqlPdo->errorInfo = ['23000', 1452, 'Cannot add or update a child row'];
        $otherSql = new QueryException('mysql', 'insert into rfqs ...', [], $otherSqlPdo);
        $this->assertFalse(Rfq::isDuplicateRfqNumberException($otherSql));

        // Verify runWithUniqueNumberRetry retries transient duplicate exception and succeeds
        $attempts = 0;
        $result = Rfq::runWithUniqueNumberRetry(function () use (&$attempts, $mysqlDup) {
            $attempts++;
            if ($attempts === 1) {
                throw $mysqlDup;
            }
            return 'recovered-on-attempt-' . $attempts;
        });

        $this->assertSame(2, $attempts);
        $this->assertSame('recovered-on-attempt-2', $result);
    }
}
