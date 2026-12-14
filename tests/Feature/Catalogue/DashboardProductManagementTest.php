<?php

use App\Livewire\Catalogue\Index as CatalogueIndex;
use App\Livewire\Dashboard;
use App\Livewire\Owner\Dashboard as OwnerDashboard;
use App\Models\Product;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

function dpmProduct(array $overrides = []): Product
{
    return Product::create(array_merge([
        'brand' => 'Amoxacillin Plus',
        'generic_name' => 'Amoxicillin',
        'dosage_form' => 'capsule',
        'strength' => '500mg',
        'classification' => 'rx',
        'unit' => 'capsule',
        'is_active' => true,
        'prescription_required' => true,
    ], $overrides));
}

it('shows add product, edit product, and full management controls on Pharmacy Manager and Owner dashboards', function () {
    $product = dpmProduct();

    foreach ([pm(), owner()] as $managerOrOwner) {
        actAs($managerOrOwner);

        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertSee(route('catalogue.create'))
            ->assertSee(route('catalogue.edit', $product))
            ->assertSee($product->brand)
            ->call('deactivateProduct', $product->id)
            ->assertHasNoErrors();

        expect($product->fresh()->is_active)->toBeFalse();

        Livewire::test(Dashboard::class)
            ->call('reactivateProduct', $product->id)
            ->assertHasNoErrors();

        expect($product->fresh()->is_active)->toBeTrue();
    }
});

it('shows add product and edit product controls on Owner Command Centre dashboard', function () {
    $product = dpmProduct(['brand' => 'Cefixime 400mg']);
    actAs(owner());

    Livewire::test(OwnerDashboard::class)
        ->assertOk()
        ->assertSee(route('catalogue.create'))
        ->assertSee(route('catalogue.edit', $product))
        ->assertSee('Cefixime 400mg')
        ->set('productSearch', 'Cefixime')
        ->assertSee('Cefixime 400mg')
        ->call('deactivateProduct', $product->id)
        ->assertHasNoErrors();

    expect($product->fresh()->is_active)->toBeFalse();
});

it('shows add and edit product buttons in Catalogue Index and Show for Owner and PM, while hiding from Pharmacy Staff', function () {
    $product = dpmProduct(['brand' => 'Azithromycin 250mg']);

    foreach ([pm(), owner()] as $authorized) {
        actAs($authorized);

        $this->get(route('catalogue.index'))
            ->assertOk()
            ->assertSee(route('catalogue.create'))
            ->assertSee(route('catalogue.edit', $product));

        $this->get(route('catalogue.show', $product))
            ->assertOk()
            ->assertSee(route('catalogue.edit', $product));
    }

    // Pharmacy staff cannot see Add/Edit buttons or invoke dashboard product mutations
    actAs(ps());

    $this->get(route('catalogue.index'))
        ->assertOk()
        ->assertDontSee(route('catalogue.create'))
        ->assertDontSee(route('catalogue.edit', $product));

    $this->get(route('catalogue.show', $product))
        ->assertOk()
        ->assertDontSee(route('catalogue.edit', $product));

    Livewire::test(Dashboard::class)
        ->assertOk()
        ->assertDontSee(route('catalogue.create'))
        ->assertDontSee(route('catalogue.edit', $product))
        ->call('deactivateProduct', $product->id)
        ->assertForbidden();
});
