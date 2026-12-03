<?php

use App\Livewire\Catalogue\Form;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

it('registers multiple products at once with quantity, buying price, selling price, batch, and expiry', function () {
    $cat = Category::create(['name' => 'Antibiotics']);
    actAs(pm());

    Livewire::test(Form::class)
        ->set('registrationMode', 'multiple')
        ->set('multiRows', [
            [
                'brand'          => 'Amoxil 500mg',
                'generic_name'   => 'Amoxicillin',
                'classification' => 'rx',
                'category_id'    => $cat->id,
                'unit'           => 'capsule',
                'quantity'       => 50,
                'buying_price'   => '12.50',
                'selling_price'  => '18.00',
                'batch_no'       => 'AMX-001',
                'expiry_date'    => now()->addYear()->toDateString(),
            ],
            [
                'brand'          => 'Panadol Extra',
                'generic_name'   => 'Paracetamol',
                'classification' => 'otc',
                'category_id'    => $cat->id,
                'unit'           => 'strip',
                'quantity'       => 100,
                'buying_price'   => '5.00',
                'selling_price'  => '8.50',
                'batch_no'       => '',
                'expiry_date'    => now()->addMonths(8)->toDateString(),
            ],
        ])
        ->call('saveMultiple')
        ->assertHasNoErrors()
        ->assertRedirect(route('catalogue.index'));

    $p1 = Product::where('brand', 'Amoxil 500mg')->firstOrFail();
    $p2 = Product::where('brand', 'Panadol Extra')->firstOrFail();

    expect($p1->latestPrice->price)->toBe(1800)
        ->and($p2->latestPrice->price)->toBe(850);

    $b1 = Batch::where('product_id', $p1->id)->firstOrFail();
    $b2 = Batch::where('product_id', $p2->id)->firstOrFail();

    expect($b1->batch_no)->toBe('AMX-001')
        ->and($b1->quantity_on_hand)->toBe(50)
        ->and($b1->unit_cost)->toBe(1250);

    expect($b2->batch_no)->not->toBeEmpty()
        ->and($b2->quantity_on_hand)->toBe(100)
        ->and($b2->unit_cost)->toBe(500);
});

it('requires expiry date and buying price when quantity is entered in multi-product mode', function () {
    $cat = Category::create(['name' => 'General']);
    actAs(owner());

    Livewire::test(Form::class)
        ->set('registrationMode', 'multiple')
        ->set('multiRows', [
            [
                'brand'          => 'Test Med',
                'generic_name'   => 'Test Generic',
                'classification' => 'otc',
                'category_id'    => $cat->id,
                'unit'           => 'piece',
                'quantity'       => 10,
                'buying_price'   => '',
                'selling_price'  => '20.00',
                'batch_no'       => '',
                'expiry_date'    => '',
            ],
        ])
        ->call('saveMultiple')
        ->assertHasErrors(['multiRows.0.buying_price', 'multiRows.0.expiry_date']);

    expect(Product::where('brand', 'Test Med')->exists())->toBeFalse();
});

it('supports adding a new batch to an existing product alongside a new product and calculates summary totals', function () {
    $cat = Category::create(['name' => 'Painkillers']);
    $existing = Product::create([
        'category_id'    => $cat->id,
        'generic_name'   => 'Ibuprofen',
        'brand'          => 'Brufen',
        'strength'       => '400mg',
        'dosage_form'    => 'Tablet',
        'classification' => 'otc',
        'unit'           => 'strip',
        'product_code'   => 'IBU-400',
        'status'         => 'active',
    ]);
    actAs(pm());

    $component = Livewire::test(Form::class)
        ->set('multiRows', [
            [
                'existing_product_id' => $existing->id,
                'brand'               => 'Brufen',
                'product_code'        => 'IBU-400',
                'generic_name'        => 'Ibuprofen',
                'strength'            => '400mg',
                'dosage_form'         => 'Tablet',
                'classification'      => 'otc',
                'category_id'         => $cat->id,
                'unit'                => 'strip',
                'quantity'            => 20,
                'buying_price'        => '10.00',
                'selling_price'       => '15.00',
                'batch_no'            => 'BRU-NEW-1',
                'expiry_date'         => now()->addYear()->toDateString(),
            ],
            [
                'existing_product_id' => '',
                'brand'               => 'Ciproflox',
                'product_code'        => 'CIP-500',
                'generic_name'        => 'Ciprofloxacin',
                'strength'            => '500mg',
                'dosage_form'         => 'Tablet',
                'classification'      => 'rx',
                'category_id'         => $cat->id,
                'unit'                => 'strip',
                'quantity'            => 30,
                'buying_price'        => '20.00',
                'selling_price'       => '30.00',
                'batch_no'            => 'CIP-001',
                'expiry_date'         => now()->addMonths(10)->toDateString(),
            ],
        ]);

    $summary = $component->instance()->multiSummary;
    expect($summary['total_quantity'])->toBe(50)
        ->and($summary['total_purchase_cost'])->toBe(800.0)
        ->and($summary['total_sales_value'])->toBe(1200.0);

    $component->call('saveMultiple')
        ->assertHasNoErrors()
        ->assertRedirect(route('catalogue.index'));

    expect(Batch::where('product_id', $existing->id)->where('batch_no', 'BRU-NEW-1')->value('quantity_on_hand'))->toBe(20);
    expect(Product::where('product_code', 'CIP-500')->exists())->toBeTrue();
});

it('rejects zero or negative quantity and past expiry date in multi-product mode', function () {
    $cat = Category::create(['name' => 'General']);
    actAs(owner());

    Livewire::test(Form::class)
        ->set('multiRows', [
            [
                'existing_product_id' => '',
                'brand'               => 'Invalid Med',
                'product_code'        => '',
                'generic_name'        => 'Invalid Generic',
                'strength'            => '',
                'dosage_form'         => '',
                'classification'      => 'otc',
                'category_id'         => $cat->id,
                'unit'                => 'piece',
                'quantity'            => 0,
                'buying_price'        => '10.00',
                'selling_price'       => '15.00',
                'batch_no'            => '',
                'expiry_date'         => now()->subDay()->toDateString(),
            ],
        ])
        ->call('saveMultiple')
        ->assertHasErrors(['multiRows.0.quantity', 'multiRows.0.expiry_date']);
});

it('displays one product form by default and supports adding and removing rows dynamically', function () {
    actAs(pm());

    $component = Livewire::test(Form::class);

    expect($component->get('multiRows'))->toHaveCount(1)
        ->and($component->instance()->multiSummary['total_products'])->toBe(1);

    $component->call('addProductRow');
    expect($component->get('multiRows'))->toHaveCount(2)
        ->and($component->instance()->multiSummary['total_products'])->toBe(2);

    $component->call('removeProductRow', 1);
    expect($component->get('multiRows'))->toHaveCount(1)
        ->and($component->instance()->multiSummary['total_products'])->toBe(1);
});
