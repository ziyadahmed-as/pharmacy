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
