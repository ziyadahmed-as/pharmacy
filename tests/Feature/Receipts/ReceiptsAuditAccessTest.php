<?php

use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Inventory\ConfirmStockReceipt;
use App\Actions\Inventory\SubmitStockReceipt;
use App\Actions\Sales\CompleteSale;
use App\Actions\Shifts\OpenShift;
use App\Livewire\Inventory\ReceiptsIndex;
use App\Livewire\Inventory\ShowReceipt;
use App\Livewire\Sales\Index as SalesIndex;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockReceipt;
use App\Models\Till;
use App\Services\StockMovementService;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

it('stores POS sales receipts in the database and lets Owner and Pharmacy Manager open and check all of them', function () {
    $owner = owner(['name' => 'Owner User']);
    $manager = pm(['name' => 'Manager User']);
    $staff1 = ps(['name' => 'Staff One']);
    $staff2 = ps(['name' => 'Staff Two']);
    $admin = sa();

    $product = Product::create([
        'brand' => 'Amoxicillin 500mg',
        'generic_name' => 'Amoxicillin',
        'unit' => 'capsule',
        'classification' => 'otc',
        'is_active' => true,
    ]);
    app(SetSellingPrice::class)->execute($product, 1500, now()->subDay(), 'Initial', null, $manager);

    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'AMX-RCPT-1',
        'expiry_date' => now()->addYear()->format('Y-m-d'),
        'unit_cost' => 800,
        'supplier_name' => 'Supplier X',
    ]);
    StockMovementService::post($batch, 50, 'receipt', $product, $manager, 'sellable');

    $till1 = Till::create(['name' => 'Till A', 'is_active' => true]);
    $till2 = Till::create(['name' => 'Till B', 'is_active' => true]);
    app(OpenShift::class)->execute($staff1, $till1, 10000);
    app(OpenShift::class)->execute($staff2, $till2, 10000);

    $sale1 = app(CompleteSale::class)->execute(
        user: $staff1,
        items: [['product_id' => $product->id, 'quantity' => 2]],
        payments: [['method' => 'cash', 'amount' => 3000]],
        idempotencyKey: (string) Str::uuid(),
    );

    $sale2 = app(CompleteSale::class)->execute(
        user: $staff2,
        items: [['product_id' => $product->id, 'quantity' => 1]],
        payments: [['method' => 'cash', 'amount' => 1500]],
        idempotencyKey: (string) Str::uuid(),
    );

    expect(Sale::find($sale1->id))->not->toBeNull()
        ->and($sale1->lines()->count())->toBe(1)
        ->and($sale1->payments()->count())->toBe(1);

    // Owner sees and can open both receipts
    actAs($owner);
    Livewire::test(SalesIndex::class)
        ->assertOk()
        ->assertSee($sale1->receipt_no)
        ->assertSee($sale2->receipt_no);
    $this->get(route('sales.show', $sale1))->assertOk()->assertSee('Open Receipt');
    $this->get(route('sales.receipt', $sale1))->assertOk()->assertSee($sale1->receipt_no);

    // Pharmacy Manager sees and can open both receipts
    actAs($manager);
    Livewire::test(SalesIndex::class)
        ->assertOk()
        ->assertSee($sale1->receipt_no)
        ->assertSee($sale2->receipt_no);
    $this->get(route('sales.receipt', $sale2))->assertOk()->assertSee($sale2->receipt_no);

    // Staff 1 only sees their own sale on Sales Receipts index
    actAs($staff1);
    Livewire::test(SalesIndex::class)
        ->assertOk()
        ->assertSee($sale1->receipt_no)
        ->assertDontSee($sale2->receipt_no);

    // System Admin is denied
    actAs($admin);
    $this->get(route('sales.index'))->assertForbidden();
    $this->get(route('sales.receipt', $sale1))->assertForbidden();
});

it('stores stock receipts in the database and lets Owner and Pharmacy Manager browse, open, confirm, and inspect them', function () {
    $owner = owner(['name' => 'Owner User']);
    $manager = pm(['name' => 'Manager User']);
    $staff = ps(['name' => 'Counter Staff']);
    $admin = sa();

    $product = Product::create([
        'brand' => 'Paracetamol 500mg',
        'generic_name' => 'Paracetamol',
        'unit' => 'tablet',
        'classification' => 'otc',
        'is_active' => true,
        'max_level' => 500,
    ]);

    $receipt = app(SubmitStockReceipt::class)->execute([
        'supplier_name' => 'EPSS Central',
        'delivery_note_no' => 'DN-9988',
        'receipt_date' => now()->format('Y-m-d'),
        'idempotency_key' => (string) Str::uuid(),
        'notes' => 'Invoice: INV-441',
        'lines' => [
            [
                'product_id' => $product->id,
                'batch_no' => 'PCM-2027-01',
                'expiry_date' => now()->addMonths(18)->format('Y-m-d'),
                'quantity' => 40,
                'unit_cost' => 250,
                'flag' => 'ok',
            ],
        ],
    ], $manager);

    expect(StockReceipt::find($receipt->id))->not->toBeNull()
        ->and($receipt->lines()->count())->toBe(1);

    // Manager can browse & confirm the stock receipt
    actAs($manager);
    Livewire::test(ReceiptsIndex::class)
        ->assertOk()
        ->assertSee($receipt->reference)
        ->assertSee('EPSS Central');

    Livewire::test(ShowReceipt::class, ['receipt' => $receipt])
        ->assertOk()
        ->assertSee($receipt->reference)
        ->assertSee('DN-9988')
        ->assertSee('100.00 ETB')
        ->call('confirm');

    expect($receipt->fresh()->status)->toBe('posted');

    // Owner can still open and check the confirmed/posted stock receipt
    actAs($owner);
    Livewire::test(ReceiptsIndex::class)
        ->assertOk()
        ->assertSee($receipt->reference)
        ->assertSee('Posted');
    $this->get(route('inventory.receipts.show', $receipt))
        ->assertOk()
        ->assertSee($receipt->reference)
        ->assertSee('Manager User')
        ->assertSee('100.00 ETB');

    // Staff cannot see cost on stock receipts
    actAs($staff);
    Livewire::test(ReceiptsIndex::class)
        ->assertOk()
        ->assertSee($receipt->reference)
        ->assertDontSee('Total Cost')
        ->assertDontSee('100.00 ETB');

    // System Admin is denied
    actAs($admin);
    $this->get(route('inventory.receipts.index'))->assertForbidden();
    $this->get(route('inventory.receipts.show', $receipt))->assertForbidden();
});
