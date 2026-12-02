<?php

use App\Actions\Sales\CompleteSale;
use App\Actions\Shifts\OpenShift;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Till;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(fn () => seedRoles());

it('allocates FEFO first and breaks equal-expiry ties using FIFO (oldest batch id first) with partial split', function () {
    $cashier = ps();
    actAs($cashier);

    $till = Till::create(['name' => 'Till-FEFO', 'is_active' => true]);
    app(OpenShift::class)->execute($cashier, $till, 10000);

    $cat = Category::create(['name' => 'Analgesics']);
    $product = Product::create([
        'brand'          => 'Paracetamol 500mg',
        'generic_name'   => 'Paracetamol',
        'classification' => 'otc',
        'unit'           => 'strip',
        'category_id'    => $cat->id,
        'is_active'      => true,
    ]);

    ProductPrice::create([
        'product_id'     => $product->id,
        'price'          => 500,
        'effective_from' => now()->subDay(),
        'reason'         => 'Initial',
        'set_by'         => owner()->id,
    ]);

    $sameExpiry = now()->addDays(60)->toDateString();

    // Older batch (lower id) with same expiry -> must sell FIRST (FIFO tie-breaker)
    $b1 = Batch::create([
        'product_id'       => $product->id,
        'batch_no'         => 'FIFO-OLD',
        'expiry_date'      => $sameExpiry,
        'quantity_on_hand' => 4,
        'unit_cost'        => 200,
        'status'           => Batch::STATUS_SELLABLE,
    ]);

    // Newer batch (higher id) with same expiry -> sells SECOND
    $b2 = Batch::create([
        'product_id'       => $product->id,
        'batch_no'         => 'FIFO-NEW',
        'expiry_date'      => $sameExpiry,
        'quantity_on_hand' => 10,
        'unit_cost'        => 220,
        'status'           => Batch::STATUS_SELLABLE,
    ]);

    // Sell 6 units -> should take all 4 from FIFO-OLD and 2 from FIFO-NEW
    $sale = app(CompleteSale::class)->execute(
        user: $cashier,
        items: [['product_id' => $product->id, 'quantity' => 6]],
        payments: [['method' => 'cash', 'amount' => 3000]],
        idempotencyKey: (string) Str::uuid(),
    );

    expect($sale->lines)->toHaveCount(2);
    expect($b1->refresh()->quantity_on_hand)->toBe(0)
        ->and($b1->status)->toBe(Batch::STATUS_DEPLETED);
    expect($b2->refresh()->quantity_on_hand)->toBe(8)
        ->and($b2->status)->toBe(Batch::STATUS_SELLABLE);
});

it('confirms attendance, leave, and payroll tables and routes are completely removed', function () {
    foreach (['attendances', 'leave_types', 'leave_balances', 'leave_requests', 'salary_profiles', 'salary_advances', 'payroll_runs', 'payroll_lines'] as $table) {
        expect(Schema::hasTable($table))->toBeFalse("Table [{$table}] should be dropped");
    }

    actAs(owner());
    $this->get('/attendance')->assertNotFound();
    $this->get('/attendance/leave')->assertNotFound();
    $this->get('/finance/payroll')->assertNotFound();
});
