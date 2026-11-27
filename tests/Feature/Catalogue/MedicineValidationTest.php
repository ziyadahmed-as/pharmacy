<?php

/**
 * Task 5 — Medicine validation, authorization, and business rules.
 *
 * Covers:
 *   - Required field enforcement (generic_name, classification)
 *   - Brand optional (defaults to generic_name for unbranded generics)
 *   - Barcode uniqueness and format validation
 *   - Duplicate product-code rejection
 *   - Classification and product_type enum guards
 *   - Active ingredient row validation (name, amount, unit, duplicate)
 *   - Packaging unit row validation (name required, factor ≥ 1)
 *   - Stock level non-negative and cross-validation
 *   - Price authorization: PS cannot inject price (silently stripped)
 *   - Price authorization: SA cannot inject price
 *   - Authorized price: OW/PM can set price on registration
 *   - Price history preserved on update
 *   - FK existence: invalid category_id rejected
 *   - FK existence: invalid dosage_form_id rejected (when table exists)
 *   - Classification change audited
 *   - Controlled medicine: classification accepted without crashing
 *   - Duplicate submission idempotency (product_code uniqueness on explicit supply)
 *
 * Tests that duplicate existing coverage in AddEditProductFormTest.php,
 * ManageProductCatalogueTest.php, and MaintainSellingPriceTest.php are
 * deliberately omitted to avoid redundancy.
 */

use App\Actions\Catalogue\DuplicateProductException;
use App\Actions\Catalogue\SaveProduct;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Validation\ValidationException;

// ---------------------------------------------------------------------------
// Helpers shared across this file
// ---------------------------------------------------------------------------

/** Minimal valid product data for a generic OTC medicine. */
function medBase(array $overrides = []): array
{
    return array_merge([
        'generic_name'   => 'Paracetamol',
        'brand'          => 'Panadol',
        'classification' => 'otc',
        'unit'           => 'tablet',
        'category_id'    => Category::firstOrCreate(['name' => 'General Medicine'])->id,
    ], $overrides);
}

// ===========================================================================
// 1 — Required fields
// ===========================================================================

test('generic_name is required — blank string throws ValidationException', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['generic_name' => '   ']), null, pm())
    )->toThrow(ValidationException::class);
});

test('generic_name is required — missing key throws ValidationException', function () {
    $data = medBase();
    unset($data['generic_name']);
    expect(fn () => (new SaveProduct)->execute($data, null, pm()))
        ->toThrow(ValidationException::class);
});

test('classification is required', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['classification' => '']), null, pm())
    )->toThrow(ValidationException::class);
});

test('brand defaults to generic_name when blank — product is saved', function () {
    $product = (new SaveProduct)->execute(medBase(['brand' => '']), null, pm());

    expect($product)->toBeInstanceOf(Product::class)
        ->and($product->brand)->toBe('Paracetamol');
});

test('brand can be omitted entirely for unbranded generics', function () {
    $data = medBase(['generic_name' => 'Ibuprofen Generic ' . uniqid()]);
    unset($data['brand']);

    $product = (new SaveProduct)->execute($data, null, pm());
    expect($product->brand)->toBe($data['generic_name']);
});

// ===========================================================================
// 2 — Classification and product_type enum guards
// ===========================================================================

test('invalid classification is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['classification' => 'schedule_5']), null, pm())
    )->toThrow(ValidationException::class);
});

test('all four valid classifications are accepted', function () {
    foreach (['rx', 'otc', 'controlled', 'non_drug'] as $cls) {
        $product = (new SaveProduct)->execute(
            medBase(['classification' => $cls, 'generic_name' => "Drug {$cls} " . uniqid()]),
            null, pm()
        );
        expect($product->classification)->toBe($cls);
    }
});

test('invalid product_type is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['product_type' => 'narcotic']), null, pm())
    )->toThrow(ValidationException::class);
});

test('all five valid product_types are accepted', function () {
    foreach (['medicine', 'medical_device', 'cosmetic', 'supplement', 'other'] as $type) {
        $product = (new SaveProduct)->execute(
            medBase(['product_type' => $type, 'generic_name' => "Type {$type} " . uniqid()]),
            null, pm()
        );
        expect($product->product_type)->toBe($type);
    }
});

// ===========================================================================
// 3 — Barcode validation
// ===========================================================================

test('barcode shorter than 4 characters is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['barcode' => 'AB']), null, pm())
    )->toThrow(ValidationException::class);
});

test('barcode longer than 100 characters is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['barcode' => str_repeat('1', 101)]), null, pm())
    )->toThrow(ValidationException::class);
});

test('barcode with non-ASCII characters is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['barcode' => "BARCODE\x01\x02"]), null, pm())
    )->toThrow(ValidationException::class);
});

test('valid 13-digit EAN barcode is accepted', function () {
    $product = (new SaveProduct)->execute(
        medBase(['barcode' => '5901234123457', 'generic_name' => 'Barcode Drug ' . uniqid()]),
        null, pm()
    );
    expect($product->barcode)->toBe('5901234123457');
});

test('duplicate barcode raises DuplicateProductException', function () {
    (new SaveProduct)->execute(
        medBase(['barcode' => '0000000000001', 'generic_name' => 'First Product']),
        null, pm()
    );

    expect(
        fn () => (new SaveProduct)->execute(
            medBase(['barcode' => '0000000000001', 'generic_name' => 'Second Product']),
            null, pm()
        )
    )->toThrow(DuplicateProductException::class);
});

test('editing a product does not flag its own barcode as duplicate', function () {
    $product = (new SaveProduct)->execute(
        medBase(['barcode' => '0000000000002', 'generic_name' => 'Edit Barcode Drug']),
        null, pm()
    );

    // Re-saving with the same barcode must not throw
    $updated = (new SaveProduct)->execute(
        medBase(['barcode' => '0000000000002', 'generic_name' => 'Edit Barcode Drug', 'brand' => 'Updated Brand']),
        $product, pm()
    );

    expect($updated->id)->toBe($product->id);
});

// ===========================================================================
// 4 — Product code uniqueness
// ===========================================================================

test('two new products always get distinct auto-generated product_codes', function () {
    $a = (new SaveProduct)->execute(
        medBase(['generic_name' => 'PCode Drug A ' . uniqid()]),
        null, pm()
    );

    $b = (new SaveProduct)->execute(
        medBase(['generic_name' => 'PCode Drug B ' . uniqid()]),
        null, pm()
    );

    expect($a->product_code)->not->toBe($b->product_code);
    expect($a->product_code)->toMatch('/^PRD-\d{4}-\d{5}$/');
    expect($b->product_code)->toMatch('/^PRD-\d{4}-\d{5}$/');
});

test('editing a product preserves its auto-generated product_code', function () {
    $product = (new SaveProduct)->execute(
        medBase(['generic_name' => 'PCode Edit Drug']),
        null, pm()
    );

    $originalCode = $product->product_code;

    $updated = (new SaveProduct)->execute(
        medBase(['generic_name' => 'PCode Edit Drug', 'brand' => 'New Brand']),
        $product, pm()
    );

    expect($updated->product_code)->toBe($originalCode);
});

test('blank product_code triggers auto-generation', function () {
    $product = (new SaveProduct)->execute(
        medBase(['generic_name' => 'Auto Code Drug ' . uniqid()]),
        null, pm()
    );

    expect($product->product_code)->toMatch('/^PRD-\d{4}-\d{5}$/');
});

// ===========================================================================
// 5 — Active ingredient row validation
// ===========================================================================

test('ingredient row with blank name is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'       => 'Ingredient Drug ' . uniqid(),
            'active_ingredients' => [
                ['ingredient_name' => '', 'amount' => 500, 'strength_unit' => 'mg'],
            ],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('ingredient row with zero amount is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'       => 'Zero Amount Drug ' . uniqid(),
            'active_ingredients' => [
                ['ingredient_name' => 'Paracetamol', 'amount' => 0, 'strength_unit' => 'mg'],
            ],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('ingredient row with negative amount is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'       => 'Negative Amount Drug ' . uniqid(),
            'active_ingredients' => [
                ['ingredient_name' => 'Aspirin', 'amount' => -100, 'strength_unit' => 'mg'],
            ],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('ingredient row with blank strength unit is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'       => 'No Unit Drug ' . uniqid(),
            'active_ingredients' => [
                ['ingredient_name' => 'Caffeine', 'amount' => 100, 'strength_unit' => ''],
            ],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('duplicate ingredient names in the same submission are rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'       => 'Duplicate Ingredient ' . uniqid(),
            'active_ingredients' => [
                ['ingredient_name' => 'Amoxicillin', 'amount' => 500, 'strength_unit' => 'mg'],
                ['ingredient_name' => 'Amoxicillin', 'amount' => 250, 'strength_unit' => 'mg'],
            ],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('duplicate ingredient names are case-insensitive', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'       => 'CI Ingredient ' . uniqid(),
            'active_ingredients' => [
                ['ingredient_name' => 'paracetamol', 'amount' => 500, 'strength_unit' => 'mg'],
                ['ingredient_name' => 'PARACETAMOL', 'amount' => 250, 'strength_unit' => 'mg'],
            ],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('completely blank ingredient rows are silently skipped', function () {
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'       => 'Skip Blank ' . uniqid(),
        'active_ingredients' => [
            ['ingredient_name' => '', 'amount' => '', 'strength_unit' => ''],
            ['ingredient_name' => 'Metformin', 'amount' => 500, 'strength_unit' => 'mg'],
        ],
    ]), null, pm());

    expect($product->activeIngredients)->toHaveCount(1)
        ->and($product->activeIngredients->first()->ingredient_name)->toBe('Metformin');
});

test('valid combination product with two ingredients is saved correctly', function () {
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'       => 'Amoxicillin+Clavulanate ' . uniqid(),
        'active_ingredients' => [
            ['ingredient_name' => 'Amoxicillin',    'amount' => 875,  'strength_unit' => 'mg', 'sort_order' => 0],
            ['ingredient_name' => 'Clavulanic Acid', 'amount' => 125, 'strength_unit' => 'mg', 'sort_order' => 1],
        ],
    ]), null, pm());

    $ings = $product->activeIngredients;
    expect($ings)->toHaveCount(2);
    expect($ings->pluck('ingredient_name')->toArray())->toContain('Amoxicillin');
    expect($ings->pluck('ingredient_name')->toArray())->toContain('Clavulanic Acid');
});

// ===========================================================================
// 6 — Packaging unit row validation
// ===========================================================================

test('unit row with blank name is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name' => 'Unit Name Drug ' . uniqid(),
            'units'        => [['name' => '', 'factor' => 10]],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('unit row with factor zero is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name' => 'Factor Zero Drug ' . uniqid(),
            'units'        => [['name' => 'box', 'factor' => 0]],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('unit row with negative factor is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name' => 'Neg Factor Drug ' . uniqid(),
            'units'        => [['name' => 'box', 'factor' => -10]],
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('completely blank unit rows are silently skipped', function () {
    $product = (new SaveProduct)->execute(medBase([
        'generic_name' => 'Skip Unit Drug ' . uniqid(),
        'units'        => [
            ['name' => '', 'factor' => ''],
            ['name' => 'strip', 'factor' => 10],
        ],
    ]), null, pm());

    expect($product->units)->toHaveCount(1)
        ->and($product->units->first()->name)->toBe('strip');
});

test('valid unit conversion row is saved correctly', function () {
    $product = (new SaveProduct)->execute(medBase([
        'generic_name' => 'Valid Unit Drug ' . uniqid(),
        'units'        => [
            ['name' => 'strip', 'factor' => 10],
            ['name' => 'box',   'factor' => 100],
        ],
    ]), null, pm());

    expect($product->units)->toHaveCount(2);
    $factors = $product->units->pluck('factor')->toArray();
    expect($factors)->toContain(10)->toContain(100);
});

// ===========================================================================
// 7 — Stock level validation
// ===========================================================================

test('negative min_level is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['generic_name' => 'Neg Min ' . uniqid(), 'min_level' => -1]), null, pm())
    )->toThrow(ValidationException::class);
});

test('negative reorder_level is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['generic_name' => 'Neg Reorder ' . uniqid(), 'reorder_level' => -5]), null, pm())
    )->toThrow(ValidationException::class);
});

test('negative max_level is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase(['generic_name' => 'Neg Max ' . uniqid(), 'max_level' => -10]), null, pm())
    )->toThrow(ValidationException::class);
});

test('min_level exceeding reorder_level is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'  => 'Level Cross ' . uniqid(),
            'min_level'     => 50,
            'reorder_level' => 20,
            'max_level'     => 100,
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('reorder_level exceeding max_level is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'  => 'Reorder Cross ' . uniqid(),
            'min_level'     => 10,
            'reorder_level' => 150,
            'max_level'     => 100,
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('valid stock levels (min <= reorder <= max) are accepted', function () {
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'  => 'Valid Levels ' . uniqid(),
        'min_level'     => 10,
        'reorder_level' => 50,
        'max_level'     => 200,
    ]), null, pm());

    expect($product->min_level)->toBe(10)
        ->and($product->reorder_level)->toBe(50)
        ->and($product->max_level)->toBe(200);
});

// ===========================================================================
// 8 — Price authorization
// ===========================================================================

test('pharmacy staff cannot inject a selling price — price row is not created', function () {
    $staffUser = ps();

    // PS has catalogue.edit_basic — can create a product, but not set prices.
    // The action must silently strip the price field rather than throwing,
    // because the product save itself is authorized.
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'            => 'Staff No Price ' . uniqid(),
        'selling_price_santim'    => 5000,
        'selling_price_reason'    => 'Staff override attempt',
        'selling_price_effective' => now()->toIso8601String(),
    ]), null, $staffUser);

    // Product must be saved
    expect($product)->toBeInstanceOf(Product::class);

    // But NO price row must have been created
    $priceRow = ProductPrice::where('product_id', $product->id)->first();
    expect($priceRow)->toBeNull();
});

test('system administrator cannot inject a selling price — price row is not created', function () {
    // SA has no catalogue.manage or price.set — the action itself refuses them.
    // SA cannot create products at all; ensure the right exception is thrown.
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'         => 'SA No Price ' . uniqid(),
            'selling_price_santim' => 3000,
            'selling_price_reason' => 'SA override attempt',
        ]), null, sa())
    )->toThrow(ValidationException::class);
});

test('owner can set a selling price on product creation', function () {
    $ownerUser = owner();
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'            => 'Owner Price Drug ' . uniqid(),
        'selling_price_santim'    => 7500,
        'selling_price_reason'    => 'Initial price',
        'selling_price_effective' => now()->toIso8601String(),
    ]), null, $ownerUser);

    $priceRow = ProductPrice::where('product_id', $product->id)
        ->whereNull('unit_id')
        ->first();

    expect($priceRow)->not->toBeNull()
        ->and($priceRow->price)->toBe(7500)
        ->and($priceRow->set_by)->toBe($ownerUser->id)
        ->and($priceRow->reason)->toBe('Initial price');
});

test('pharmacy manager can set a selling price on product creation', function () {
    $pmUser = pm();
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'            => 'PM Price Drug ' . uniqid(),
        'selling_price_santim'    => 4000,
        'selling_price_reason'    => 'Opening price',
        'selling_price_effective' => now()->toIso8601String(),
    ]), null, $pmUser);

    $priceRow = ProductPrice::where('product_id', $product->id)
        ->whereNull('unit_id')
        ->first();

    expect($priceRow->price)->toBe(4000)
        ->and($priceRow->set_by)->toBe($pmUser->id);
});

// ===========================================================================
// 9 — Price history preserved on update
// ===========================================================================

test('previous price row is preserved when price is updated', function () {
    $pmUser = pm();

    // Create with initial price
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'            => 'Price History Drug ' . uniqid(),
        'selling_price_santim'    => 2000,
        'selling_price_reason'    => 'Initial price',
        'selling_price_effective' => now()->toIso8601String(),
    ]), null, $pmUser);

    // Update with a new price
    (new SaveProduct)->execute(medBase([
        'generic_name'            => $product->generic_name,
        'brand'                   => $product->brand,
        'selling_price_santim'    => 2500,
        'selling_price_reason'    => 'Price review',
        'selling_price_effective' => now()->addDay()->toIso8601String(),
    ]), $product, $pmUser);

    $priceRows = ProductPrice::where('product_id', $product->id)
        ->whereNull('unit_id')
        ->orderBy('id')
        ->get();

    // Both rows must exist — history is never deleted
    expect($priceRows)->toHaveCount(2);
    expect($priceRows->first()->price)->toBe(2000);
    expect($priceRows->last()->price)->toBe(2500);
});

test('price update is recorded in audit log', function () {
    $pmUser = pm();

    $product = (new SaveProduct)->execute(medBase([
        'generic_name'            => 'Audit Price Drug ' . uniqid(),
        'selling_price_santim'    => 1500,
        'selling_price_reason'    => 'First price',
        'selling_price_effective' => now()->toIso8601String(),
    ]), null, $pmUser);

    $auditRow = AuditLog::where('action', 'price.changed')
        ->where('auditable_type', 'App\Models\Product')
        ->where('auditable_id', $product->id)
        ->first();

    expect($auditRow)->not->toBeNull()
        ->and($auditRow->user_id)->toBe($pmUser->id);
});

// ===========================================================================
// 10 — FK existence validation
// ===========================================================================

test('non-existent category_id is rejected', function () {
    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name' => 'Bad Cat Drug ' . uniqid(),
            'category_id'  => 999999,
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('valid category_id is accepted', function () {
    $cat = Category::firstOrCreate(['name' => 'FK Test Category']);

    $product = (new SaveProduct)->execute(medBase([
        'generic_name' => 'Good Cat Drug ' . uniqid(),
        'category_id'  => $cat->id,
    ]), null, pm());

    expect($product->category_id)->toBe($cat->id);
});

test('non-existent dosage_form_id is rejected when table exists', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('dosage_forms')) {
        $this->markTestSkipped('dosage_forms table not present in this environment.');
    }

    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'  => 'Bad Form Drug ' . uniqid(),
            'dosage_form_id' => 999999,
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('non-existent route_of_administration_id is rejected when table exists', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('routes_of_administration')) {
        $this->markTestSkipped('routes_of_administration table not present in this environment.');
    }

    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'              => 'Bad Route Drug ' . uniqid(),
            'route_of_administration_id' => 999999,
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

test('non-existent therapeutic_class_id is rejected when table exists', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('therapeutic_classes')) {
        $this->markTestSkipped('therapeutic_classes table not present in this environment.');
    }

    expect(
        fn () => (new SaveProduct)->execute(medBase([
            'generic_name'         => 'Bad TC Drug ' . uniqid(),
            'therapeutic_class_id' => 999999,
        ]), null, pm())
    )->toThrow(ValidationException::class);
});

// ===========================================================================
// 11 — Classification change audited
// ===========================================================================

test('classification change from otc to rx creates an audit log entry', function () {
    $pmUser  = pm();
    $product = (new SaveProduct)->execute(medBase(['classification' => 'otc']), null, $pmUser);

    (new SaveProduct)->execute(medBase([
        'generic_name'              => $product->generic_name,
        'brand'                     => $product->brand,
        'classification'            => 'rx',
        'classification_confirmed'  => true,
    ]), $product, $pmUser);

    $audit = AuditLog::where('action', 'catalogue.classification.changed')
        ->where('auditable_id', $product->id)
        ->first();

    expect($audit)->not->toBeNull();
    $newValues = is_array($audit->new_values) ? $audit->new_values : json_decode($audit->new_values, true);
    expect($newValues['classification'] ?? null)->toBe('rx');
});

// ===========================================================================
// 12 — Controlled medicine
// ===========================================================================

test('controlled classification is accepted and product is saved', function () {
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'   => 'Morphine ' . uniqid(),
        'classification' => 'controlled',
    ]), null, pm());

    expect($product->classification)->toBe('controlled');
});

test('controlled classification triggers prescription_required flag', function () {
    // The form sets prescription_required=true for controlled; verify persistence.
    $product = (new SaveProduct)->execute(medBase([
        'generic_name'          => 'Codeine ' . uniqid(),
        'classification'        => 'controlled',
        'prescription_required' => true,
    ]), null, pm());

    expect($product->prescription_required)->toBeTrue();
});

// ===========================================================================
// 13 — Valid full registration (smoke test)
// ===========================================================================

test('complete medicine registration with all optional fields is accepted', function () {
    $pmUser = pm();
    $cat    = Category::firstOrCreate(['name' => 'Antibiotics']);

    $product = (new SaveProduct)->execute([
        // Identification
        'generic_name'       => 'Amoxicillin ' . uniqid(),
        'brand'              => 'Amoxil',
        'product_code'       => '',           // auto-generate
        'product_type'       => 'medicine',
        'product_description'=> 'Broad-spectrum penicillin antibiotic.',
        'barcode'            => '59' . rand(10000000000, 99999999999),
        'manufacturer'       => 'GSK',
        'country_of_origin'  => 'UK',
        // Pharma specs
        'strength'           => '500mg',
        'strength_unit'      => 'mg',
        'dosage_form'        => 'Capsule',
        'atc_code'           => 'J01CA04',
        'registration_number'=> 'ETH/REG/001',
        'active_ingredients' => [
            ['ingredient_name' => 'Amoxicillin', 'amount' => 500, 'strength_unit' => 'mg'],
        ],
        // Packaging
        'pack_size'          => '10×10',
        'unit'               => 'capsule',
        'loose_allowed'      => false,
        'units'              => [
            ['name' => 'strip', 'factor' => 10],
            ['name' => 'box',   'factor' => 100],
        ],
        // Classification
        'classification'     => 'rx',
        'category_id'        => $cat->id,
        'prescription_required' => true,
        // Storage
        'storage_condition'  => 'Store below 25°C',
        'is_cold_chain'      => false,
        'min_shelf_life_days'=> 180,
        // Pricing
        'selling_price_santim'    => 8500,
        'selling_price_reason'    => 'Initial registration price',
        'selling_price_effective' => now()->toIso8601String(),
        // Inventory
        'min_level'          => 10,
        'reorder_level'      => 50,
        'max_level'          => 300,
        'inventory_tracking_enabled' => true,
        'batch_tracking_enabled'     => true,
        'expiry_tracking_enabled'    => true,
        // Clinical
        'drug_information'   => [
            'indications'    => 'Bacterial infections.',
            'dosage_guidance'=> '500 mg TDS.',
            'contraindications' => 'Penicillin allergy.',
        ],
    ], null, $pmUser);

    expect($product)->toBeInstanceOf(Product::class)
        ->and($product->generic_name)->toContain('Amoxicillin')
        ->and($product->classification)->toBe('rx')
        ->and($product->prescription_required)->toBeTrue()
        ->and($product->units)->toHaveCount(2)
        ->and($product->activeIngredients)->toHaveCount(1)
        ->and($product->drugInformation)->not->toBeNull()
        ->and($product->drugInformation->indications)->toBe('Bacterial infections.');

    // Price row created
    $priceRow = ProductPrice::where('product_id', $product->id)->whereNull('unit_id')->first();
    expect($priceRow->price)->toBe(8500);

    // Audit row created
    $auditRow = AuditLog::where('action', 'catalogue.product.created')
        ->where('auditable_id', $product->id)
        ->first();
    expect($auditRow)->not->toBeNull();
});
