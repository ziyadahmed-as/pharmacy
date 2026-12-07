<?php

use App\Livewire\Staff\Index;
use App\Livewire\Staff\Show;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\RosterEntry;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\Till;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

it('shows each staff profit, working time, and selling products to the owner under staff', function () {
    $owner = owner();
    $cashierUser = ps(['username' => 'cashier_hana']);
    $staff = makeStaff(['user_id' => $cashierUser->id, 'name' => 'Hana Cashier', 'status' => Staff::ACTIVE]);

    $till = Till::create(['name' => 'Till Alpha', 'is_active' => true]);

    RosterEntry::create([
        'staff_id' => $staff->id,
        'date' => business_date(),
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'till_id' => $till->id,
        'created_by' => $owner->id,
    ]);

    $shift = Shift::create([
        'till_id' => $till->id,
        'user_id' => $cashierUser->id,
        'opened_at' => now()->subHours(3),
        'closed_at' => now(),
        'opening_float' => 10000,
        'status' => 'closed',
    ]);

    $cat = Category::create(['name' => 'Antibiotics', 'is_active' => true]);
    $product = Product::create([
        'category_id' => $cat->id,
        'brand' => 'Amoxil-Test',
        'generic_name' => 'Amoxicillin',
        'strength' => '500mg',
        'unit' => 'pack',
        'classification' => 'rx',
        'prescription_required' => true,
        'is_active' => true,
    ]);

    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'B-STAFF-1',
        'expiry_date' => now()->addYear()->toDateString(),
        'unit_cost' => 10000, // 100.00 ETB cost
        'status' => Batch::STATUS_SELLABLE,
    ]);

    $sale = Sale::create([
        'receipt_no' => 'REC-STAFF-001',
        'shift_id' => $shift->id,
        'user_id' => $cashierUser->id,
        'status' => 'completed',
        'total' => 30000, // 300.00 ETB
        'idempotency_key' => 'staff-report-sale-1',
        'completed_at' => now(),
    ]);

    SaleLine::create([
        'sale_id' => $sale->id,
        'product_id' => $product->id,
        'batch_id' => $batch->id,
        'quantity' => 2,
        'unit_price' => 15000,
        'unit_cost' => 10000,
        'subtotal' => 30000, // 300.00 ETB revenue, 200.00 ETB cost, 100.00 ETB profit
    ]);

    actAs($owner);

    // 1. Staff directory summary shows working time, top product, and profit to Owner
    Livewire::test(Index::class)
        ->assertSee('Hana Cashier')
        ->assertSee('3h 00m')
        ->assertSee('Amoxil-Test (2)')
        ->assertSee('100.00 ETB');

    // 2. Staff detail report shows working time, selling products, and owner profit/margin
    Livewire::test(Show::class, ['staff' => $staff])
        ->assertSee('Staff Profit, Working Time & Selling Products Report')
        ->assertSee('3h 00m')
        ->assertSee('8h 00m')
        ->assertSee('Amoxil-Test')
        ->assertSee('300.00')
        ->assertSee('200.00')
        ->assertSee('100.00')
        ->assertSee('33.3%')
        ->assertSee('Till Alpha');

    // 3. Pharmacy Manager and Pharmacy Staff do not see Owner profit/cost figures
    actAs(pm());
    Livewire::test(Show::class, ['staff' => $staff])
        ->assertSee('Amoxil-Test')
        ->assertDontSee('Gross Profit (Owner)');

    actAs($cashierUser);
    Livewire::test(Show::class, ['staff' => $staff])
        ->assertSee('Amoxil-Test')
        ->assertDontSee('Gross Profit (Owner)');
});
