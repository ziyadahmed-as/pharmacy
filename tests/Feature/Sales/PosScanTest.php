<?php

use App\Actions\Catalogue\SaveProduct;
use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Shifts\OpenShift;
use App\Livewire\Pos\Sale as PosSaleComponent;
use App\Models\Batch;
use App\Models\BatchStock;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Till;
use Carbon\Carbon;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

function createTestScanProduct(array $attrs = []): Product
{
    $product = Product::create(array_merge([
        'brand' => 'Paracetamol 500mg',
        'generic_name' => 'Paracetamol',
        'product_code' => 'PRD-2026-00999',
        'barcode' => '6001234567890',
        'country_of_origin' => 'Ethiopia',
        'dosage_form' => 'tablet',
        'strength' => '500mg',
        'classification' => 'otc',
        'unit' => 'tablet',
        'is_active' => true,
    ], $attrs));

    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'BATCH-SCAN-01',
        'expiry_date' => Carbon::now()->addMonths(12)->format('Y-m-d'),
        'unit_cost' => 500,
    ]);

    BatchStock::create([
        'batch_id' => $batch->id,
        'quantity' => 100,
        'status' => 'sellable',
    ]);

    (new SetSellingPrice)->execute($product, 1000, Carbon::now()->subMinute(), 'Initial price', null, pm());

    return $product;
}

test('pos can scan and add product by barcode', function () {
    $product = createTestScanProduct();
    $cashier = ps();

    $till = Till::create(['name' => 'Till 1', 'is_active' => true]);
    (new OpenShift)->execute($cashier, $till, 10000);

    Livewire::actingAs($cashier)
        ->test(PosSaleComponent::class)
        ->set('search', $product->barcode)
        ->call('submitScan')
        ->assertSet('cart.0.product_id', $product->id)
        ->assertSet('search', '');
});

test('pos can scan and add product by product_code (QR code from system)', function () {
    $product = createTestScanProduct();
    $cashier = ps();

    $till = Till::create(['name' => 'Till 2', 'is_active' => true]);
    (new OpenShift)->execute($cashier, $till, 10000);

    Livewire::actingAs($cashier)
        ->test(PosSaleComponent::class)
        ->set('search', $product->product_code)
        ->call('submitScan')
        ->assertSet('cart.0.product_id', $product->id)
        ->assertSet('search', '');
});

test('pos search finds product by product_code', function () {
    $product = createTestScanProduct();
    $cashier = ps();

    $till = Till::create(['name' => 'Till 3', 'is_active' => true]);
    (new OpenShift)->execute($cashier, $till, 10000);

    $component = Livewire::actingAs($cashier)
        ->test(PosSaleComponent::class)
        ->set('search', $product->product_code);

    $results = $component->get('searchResults');
    expect($results)->not->toBeEmpty();
    expect($results[0]['id'])->toBe($product->id);
});

test('catalogue save defaults country of origin to Ethiopia and auto-generates product code', function () {
    $action = app(SaveProduct::class);

    $product = $action->execute([
        'brand' => 'Amoxil Test',
        'generic_name' => 'Amoxicillin',
        'dosage_form' => 'capsule',
        'unit' => 'capsule',
        'classification' => 'otc',
        'category_id' => \App\Models\Category::create(['name' => 'Antibiotics', 'slug' => 'antibiotics'])->id,
    ], null, pm());

    expect($product->country_of_origin)->toBe('Ethiopia');
    expect($product->product_code)->toMatch('/^PRD-\d{4}-\d{5}$/');
});
