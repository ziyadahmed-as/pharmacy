<?php

use App\Enums\Role as RoleEnum;
use App\Models\Batch;
use App\Models\BatchStock;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Prescriber;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\Shift;
use App\Models\Till;
use App\Services\SettingsRepository;
use Illuminate\Support\Str;

beforeEach(function () {
    seedRoles();
    $settings = app(SettingsRepository::class);
    $settings->put('profile.name', 'Selam Pharmacy');
    $settings->put('profile.address', 'Bole Road, Addis Ababa');
    $settings->put('profile.phone', '+251911001122');
    $settings->put('profile.licence_number', 'EFDA-LIC-9021');
    $settings->put('profile.receipt_footer', 'Get well soon!');
});

function createReceiptFixture(bool $withPrescription = true): Sale
{
    $staff = ps(['name' => 'Abebe Cashier']);
    $till = Till::create(['name' => 'Till 1 - Main', 'is_active' => true]);
    $shift = Shift::create([
        'till_id' => $till->id,
        'user_id' => $staff->id,
        'opened_at' => now()->subHour(),
        'opening_float' => 10000,
        'status' => 'open',
    ]);

    $customer = Customer::create([
        'name' => 'Kebede Patient',
        'phone' => '+251911223344',
    ]);

    $prescription = null;
    if ($withPrescription) {
        $prescriber = Prescriber::create([
            'name' => 'Dr. Selamawit Tesfaye',
            'licence_number' => 'MD-5544',
            'facility' => 'Black Lion Hospital',
        ]);
        $prescription = Prescription::create([
            'prescription_number' => 'RX-2026-00991',
            'customer_id' => $customer->id,
            'prescriber_id' => $prescriber->id,
            'prescriber_name' => 'Dr. Selamawit Tesfaye',
            'doctor_name' => 'Dr. Selamawit Tesfaye',
            'prescriber_registration_no' => 'MD-5544',
            'hospital_name' => 'Black Lion Hospital',
            'prescription_date' => now()->toDateString(),
            'status' => Prescription::STATUS_FULLY_DISPENSED,
            'created_by' => $staff->id,
        ]);
    }

    $p1 = Product::create([
        'brand' => 'Amoxicillin Clavulanate Extra Long Pediatric Suspension Brand Name 625mg/5ml',
        'generic_name' => 'Amoxicillin + Clavulanic Acid',
        'classification' => 'rx',
        'unit' => 'Bottle',
        'is_active' => true,
    ]);
    $u1 = ProductUnit::create([
        'product_id' => $p1->id,
        'name' => 'Bottle',
        'conversion_factor' => 1,
        'is_base_unit' => true,
    ]);
    $b1 = Batch::create([
        'product_id' => $p1->id,
        'batch_no' => 'BATCH-RX-01',
        'expiry_date' => now()->addMonths(8)->toDateString(),
        'unit_cost' => 12000,
    ]);
    BatchStock::create(['batch_id' => $b1->id, 'quantity' => 20, 'status' => 'sellable']);

    $p2 = Product::create([
        'brand' => 'Paracetamol 500mg',
        'generic_name' => 'Acetaminophen',
        'classification' => 'otc',
        'unit' => 'Strip',
        'is_active' => true,
    ]);
    $u2 = ProductUnit::create([
        'product_id' => $p2->id,
        'name' => 'Strip',
        'conversion_factor' => 1,
        'is_base_unit' => true,
    ]);
    $b2 = Batch::create([
        'product_id' => $p2->id,
        'batch_no' => 'BATCH-OTC-02',
        'expiry_date' => now()->addMonths(10)->toDateString(),
        'unit_cost' => 3000,
    ]);
    BatchStock::create(['batch_id' => $b2->id, 'quantity' => 40, 'status' => 'sellable']);

    $sale = Sale::create([
        'receipt_no' => 'REC-2026-00456',
        'shift_id' => $shift->id,
        'user_id' => $staff->id,
        'customer_id' => $customer->id,
        'prescription_id' => $prescription?->id,
        'status' => 'completed',
        'total' => 42000,
        'idempotency_key' => (string) Str::uuid(),
        'completed_at' => now(),
    ]);

    SaleLine::create([
        'sale_id' => $sale->id,
        'product_id' => $p1->id,
        'unit_id' => $u1->id,
        'batch_id' => $b1->id,
        'batch_no' => 'BATCH-RX-01',
        'batch_expiry_date' => $b1->expiry_date,
        'quantity' => 1,
        'unit_price' => 30000,
        'unit_cost' => 12000,
        'subtotal' => 30000,
        'is_fefo_override' => false,
    ]);

    SaleLine::create([
        'sale_id' => $sale->id,
        'product_id' => $p2->id,
        'unit_id' => $u2->id,
        'batch_id' => $b2->id,
        'batch_no' => 'BATCH-OTC-02',
        'batch_expiry_date' => $b2->expiry_date,
        'quantity' => 2,
        'unit_price' => 6000,
        'unit_cost' => 3000,
        'subtotal' => 12000,
        'is_fefo_override' => false,
    ]);

    Payment::create(['sale_id' => $sale->id, 'method' => 'cash', 'amount' => 25000]);
    Payment::create(['sale_id' => $sale->id, 'method' => 'telebirr', 'amount' => 17000, 'reference' => 'TB-889900']);

    actAs($staff);

    return $sale;
}

it('renders the redesigned receipt dashboard with action toolbar, prescription details, multi-medicines, and multi-payments across 80mm, 58mm, and A4 formats', function () {
    $sale = createReceiptFixture(withPrescription: true);

    // 80mm POS format (default)
    $this->get(route('sales.receipt', $sale))
        ->assertOk()
        ->assertSee('format-pos', false)
        ->assertSee('Selam Pharmacy')
        ->assertSee('Bole Road, Addis Ababa')
        ->assertSee('+251911001122')
        ->assertSee('EFDA-LIC-9021')
        ->assertSee('REC-2026-00456')
        ->assertSee('Abebe Cashier')
        ->assertSee('Till 1 - Main')
        ->assertSee('Kebede Patient')
        ->assertSee('RX-2026-00991')
        ->assertSee('Dr. Selamawit Tesfaye')
        ->assertSee('Black Lion Hospital')
        ->assertSee('Amoxicillin Clavulanate Extra Long Pediatric Suspension Brand Name 625mg/5ml')
        ->assertSee('Paracetamol 500mg')
        ->assertSee('Bottle')
        ->assertSee('Strip')
        ->assertSee('420.00')
        ->assertSee('TB-889900')
        ->assertSee('Get well soon!')
        ->assertSee(__('sales.format_80mm'))
        ->assertSee(__('sales.format_58mm'))
        ->assertSee(__('sales.format_a4'))
        ->assertSee(__('sales.print_receipt'))
        ->assertSee(__('sales.download_pdf'))
        ->assertSee(__('sales.return_to_pos'))
        ->assertSee(__('sales.new_sale'));

    // Switching to 58mm and A4 must not increment reprint_count
    $this->get(route('sales.receipt', ['sale' => $sale, 'format' => '58mm', 'noprint' => 1]))
        ->assertOk()
        ->assertSee('format-58mm', false)
        ->assertSee('REC-2026-00456');

    $this->get(route('sales.receipt', ['sale' => $sale, 'format' => 'a4', 'noprint' => 1]))
        ->assertOk()
        ->assertSee('format-a4', false)
        ->assertSee('RX-2026-00991');

    expect($sale->fresh()->reprint_count)->toBe(0);
});

it('hides prescription details when a sale is OTC and supports Amharic localization and formatted PDF downloads', function () {
    $sale = createReceiptFixture(withPrescription: false);
    $user = $sale->user;
    $user->update(['locale' => 'am']);
    actAs($user);

    $this->get(route('sales.receipt', $sale))
        ->assertOk()
        ->assertSee('OPERATIONAL RECEIPT')
        ->assertSee('የክወና ደረሰኝ')
        ->assertSee('መደበኛ ሽያጭ (OTC)')
        ->assertDontSee('Rx No.:')
        ->assertDontSee('የማዘዣ ቁጥር:');

    foreach (['a4', 'pos', '58mm'] as $fmt) {
        $pdfResp = $this->get(route('sales.receipt.pdf', ['sale' => $sale, 'format' => $fmt]));
        $pdfResp->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="receipt-REC-2026-00456-'.$fmt.'.pdf"');

        expect($pdfResp->getContent())
            ->toStartWith('%PDF-1.4')
            ->toContain('Selam Pharmacy')
            ->toContain('REC-2026-00456');
    }
});
