<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_bill_store_creates_record(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $customer = Customer::create([
            'name' => 'Test Customer',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('bills.store'), [
            'customer_id' => $customer->id,
            'bill_no' => 'TEST-FEATURE-001',
            'bill_amount' => 300.00,
            'discount' => 0,
            'payment_type' => 'cash',
            'payment_amount' => 300.00,
            'report_date' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('bills.index'));
        $response->assertSessionHas('success');

        $bill = Bill::where('bill_no', 'TEST-FEATURE-001')->first();
        $this->assertNotNull($bill, 'Bill was NOT created in database');
        $this->assertSame($customer->id, $bill->customer_id);
    }
}