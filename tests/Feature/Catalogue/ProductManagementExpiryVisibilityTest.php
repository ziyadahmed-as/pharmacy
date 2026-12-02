<?php

use App\Livewire\Catalogue\Index;
use App\Livewire\Catalogue\Show;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

function makeCatalogueProductWithBatches(string $brand, array $batchesData): Product
{
    $cat = Category::firstOrCreate(['name' => 'General Medicines']);

    $product = Product::create([
        'brand'          => $brand,
        'generic_name'   => $brand.' Generic',
        'classification' => 'otc',
        'unit'           => 'box',
        'category_id'    => $cat->id,
        'reorder_level'  => 10,
        'is_active'      => true,
    ]);

    foreach ($batchesData as $b) {
        Batch::create([
            'product_id'       => $product->id,
            'batch_no'         => $b['batch_no'],
            'expiry_date'      => $b['expiry_date'],
            'quantity_on_hand' => $b['qty'],
            'quarantine_qty'   => $b['quarantine'] ?? 0,
            'unit_cost'        => $b['unit_cost'] ?? 500,
            'status'           => $b['status'] ?? Batch::STATUS_SELLABLE,
        ]);
    }

    return $product;
}

it('shows Manager and Owner left product quantity, FEFO expiry order, and stock value clearly', function () {
    $product = makeCatalogueProductWithBatches('Amoxil 500', [
        ['batch_no' => 'BAT-LATE', 'expiry_date' => now()->addDays(180)->toDateString(), 'qty' => 30, 'unit_cost' => 1000],
        ['batch_no' => 'BAT-SOON', 'expiry_date' => now()->addDays(20)->toDateString(), 'qty' => 15, 'unit_cost' => 1000],
    ]);

    foreach ([pm(), owner()] as $viewer) {
        actAs($viewer);

        Livewire::test(Index::class)
            ->assertOk()
            ->assertSee('Amoxil 500')
            ->assertSee('45') // 30 + 15 total left qty
            ->assertSee('BAT-SOON') // FEFO #1 next to sell
            ->assertSee('450.00') // total stock value (45 * 10.00 ETB)
            ->call('toggleBatches', $product->id)
            ->assertSee('BAT-LATE')
            ->assertSee('#1 '. __('catalogue.fefo_next_badge'));

        Livewire::test(Show::class, ['product' => $product])
            ->assertOk()
            ->assertSee(__('catalogue.fefo_queue_title'))
            ->assertSee('BAT-SOON')
            ->assertSee('BAT-LATE')
            ->assertSee('450.00');
    }
});

it('hides buying cost and stock value from Pharmacy Staff while keeping FEFO expiry visible', function () {
    $product = makeCatalogueProductWithBatches('Cetirizine 10mg', [
        ['batch_no' => 'CET-01', 'expiry_date' => now()->addDays(25)->toDateString(), 'qty' => 12, 'unit_cost' => 2500],
    ]);

    actAs(ps());

    Livewire::test(Index::class)
        ->assertOk()
        ->assertSee('Cetirizine 10mg')
        ->assertSee('CET-01')
        ->assertDontSee('300.00') // 12 * 25.00 ETB must stay hidden from PS
        ->assertDontSee(__('catalogue.at_risk_value_kpi'));

    Livewire::test(Show::class, ['product' => $product])
        ->assertOk()
        ->assertSee('CET-01')
        ->assertDontSee('300.00')
        ->assertDontSee(__('catalogue.unit_cost'));
});

it('filters products by expiry window and sorts by nearest expiry FEFO priority', function () {
    makeCatalogueProductWithBatches('Later Med', [
        ['batch_no' => 'LAT-1', 'expiry_date' => now()->addDays(150)->toDateString(), 'qty' => 20],
    ]);
    makeCatalogueProductWithBatches('Urgent Med', [
        ['batch_no' => 'URG-1', 'expiry_date' => now()->addDays(15)->toDateString(), 'qty' => 8],
    ]);

    actAs(owner());

    Livewire::test(Index::class)
        ->set('expiryFilter', 'expiring_30')
        ->assertSee('Urgent Med')
        ->assertDontSee('Later Med');

    Livewire::test(Index::class)
        ->set('sortBy', 'nearest_expiry')
        ->assertSeeInOrder(['Urgent Med', 'Later Med']);
});
