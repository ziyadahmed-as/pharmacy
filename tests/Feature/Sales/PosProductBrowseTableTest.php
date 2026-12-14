<?php

use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Shifts\OpenShift;
use App\Livewire\Pos\Sale as PosSaleComponent;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Till;
use App\Services\StockMovementService;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

function makePosTableProduct(array $attrs = []): Product
{
    return Product::create(array_merge([
        'brand'                 => 'Browse Drug ' . uniqid(),
        'generic_name'          => 'Generic Substance',
        'strength'              => '500mg',
        'dosage_form'           => 'tablet',
        'unit'                  => 'tablet',
        'classification'        => 'otc',
        'is_active'             => true,
        'loose_allowed'         => true,
        'prescription_required' => false,
        'is_cold_chain'         => false,
    ], $attrs));
}

function stockPosTableProduct(Product $product, int $qty = 25, int $daysToExpiry = 180): Batch
{
    $batch = Batch::create([
        'product_id'  => $product->id,
        'batch_no'    => 'POS-B-' . uniqid(),
        'expiry_date' => now()->addDays($daysToExpiry)->toDateString(),
        'unit_cost'   => 950,
        'status'      => Batch::STATUS_SELLABLE,
    ]);

    StockMovementService::post(
        batch: $batch,
        signedQuantity: $qty,
        type: 'receipt',
        source: $product,
        user: pm(),
        status: 'sellable',
    );

    app(SetSellingPrice::class)->execute(
        product: $product,
        price: 1500,
        effectiveFrom: now()->subMinute(),
        reason: 'POS browse test price',
        user: pm()
    );

    return $batch;
}

it('renders POS product browse as a table without images and paginates 10 items per page', function () {
    $staff = ps();
    $till = Till::firstOrCreate(['name' => 'Till 1'], ['is_active' => true]);
    app(OpenShift::class)->execute($staff, $till, 10000);

    $cat = Category::create(['name' => 'Antibiotics', 'slug' => 'antibiotics']);

    for ($i = 1; $i <= 12; $i++) {
        $p = makePosTableProduct([
            'brand'       => sprintf('Paged Med %02d', $i),
            'category_id' => $cat->id,
        ]);
        stockPosTableProduct($p, 20, 60 + $i);
    }

    $component = Livewire::actingAs($staff)->test(PosSaleComponent::class);

    $browseProducts = $component->viewData('browseProducts');
    expect($browseProducts->perPage())->toBe(10)
        ->and($browseProducts->count())->toBe(10)
        ->and($browseProducts->total())->toBe(12);

    $html = $component->html();
    expect($html)
        ->toContain('<table')
        ->toContain('Paged Med 01')
        ->toContain('Antibiotics')
        ->not->toContain('<img ')
        ->not->toContain('9.50'); // unit_cost must never leak
});

it('filters POS product browse table by category, classification, and attribute', function () {
    $staff = ps();
    $till = Till::firstOrCreate(['name' => 'Till 1'], ['is_active' => true]);
    app(OpenShift::class)->execute($staff, $till, 10000);

    $catPain = Category::create(['name' => 'Pain Relief', 'slug' => 'pain-relief']);
    $catCold = Category::create(['name' => 'Cold & Vaccines', 'slug' => 'cold-vaccines']);

    $otcPain = makePosTableProduct([
        'brand'                 => 'Ibuprofen Pain',
        'category_id'           => $catPain->id,
        'classification'        => 'otc',
        'dosage_form'           => 'tablet',
        'loose_allowed'         => true,
        'prescription_required' => false,
        'is_cold_chain'         => false,
    ]);
    stockPosTableProduct($otcPain, 30, 90);

    $rxColdChain = makePosTableProduct([
        'brand'                 => 'Insulin ColdChain',
        'category_id'           => $catCold->id,
        'classification'        => 'rx',
        'dosage_form'           => 'injection',
        'loose_allowed'         => false,
        'prescription_required' => true,
        'is_cold_chain'         => true,
    ]);
    stockPosTableProduct($rxColdChain, 15, 120);

    $outOfStockCtrl = makePosTableProduct([
        'brand'          => 'ZeroStock Controlled',
        'category_id'    => $catPain->id,
        'classification' => 'controlled',
        'dosage_form'    => 'capsule',
        'loose_allowed'  => false,
    ]);

    $component = Livewire::actingAs($staff)->test(PosSaleComponent::class);

    // Filter by category
    $component->set('browseCategoryId', (string) $catCold->id);
    expect($component->viewData('browseProducts')->pluck('brand')->all())
        ->toBe(['Insulin ColdChain']);

    // Clear and filter by classification
    $component->call('resetBrowseFilters')
        ->set('browseClassification', 'controlled');
    expect($component->viewData('browseProducts')->pluck('brand')->all())
        ->toBe(['ZeroStock Controlled']);

    // Filter by attribute: in_stock excludes out-of-stock products
    $component->call('resetBrowseFilters')
        ->set('browseAttribute', 'in_stock');
    expect($component->viewData('browseProducts')->pluck('brand')->all())
        ->toEqualCanonicalizing(['Ibuprofen Pain', 'Insulin ColdChain']);

    // Filter by attribute: cold_chain
    $component->set('browseAttribute', 'cold_chain');
    expect($component->viewData('browseProducts')->pluck('brand')->all())
        ->toBe(['Insulin ColdChain']);

    // Filter by attribute: dosage form
    $component->set('browseAttribute', 'form:tablet');
    expect($component->viewData('browseProducts')->pluck('brand')->all())
        ->toBe(['Ibuprofen Pain']);

    // Filter by attribute: loose_allowed
    $component->set('browseAttribute', 'loose_allowed');
    expect($component->viewData('browseProducts')->pluck('brand')->all())
        ->toBe(['Ibuprofen Pain']);

    // Filter by attribute: rx_required
    $component->set('browseAttribute', 'rx_required');
    expect($component->viewData('browseProducts')->pluck('brand')->all())
        ->toBe(['Insulin ColdChain']);
});
