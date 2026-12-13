<?php

use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\Batch;
use App\Models\BatchStock;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Till;
use App\Models\User;
use App\Services\SettingsRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

function brandingTestSale(User $staff): Sale
{
    $product = Product::create([
        'brand' => 'Paracetamol 500mg',
        'generic_name' => 'Paracetamol',
        'dosage_form' => 'tablet',
        'strength' => '500mg',
        'classification' => 'otc',
        'unit' => 'tablet',
        'is_active' => true,
        'loose_allowed' => true,
    ]);

    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'BRD-'.Str::random(5),
        'expiry_date' => now()->addYear()->format('Y-m-d'),
        'unit_cost' => 100,
    ]);

    BatchStock::create([
        'batch_id' => $batch->id,
        'quantity' => 50,
        'status' => 'sellable',
    ]);

    $till = Till::create(['name' => 'Till-Brand-'.Str::random(4), 'is_active' => true]);
    $shift = Shift::create([
        'till_id' => $till->id,
        'user_id' => $staff->id,
        'opened_at' => now(),
        'opening_float' => 5000,
        'status' => 'open',
    ]);

    $sale = Sale::create([
        'receipt_no' => 'REC-BRAND-'.Str::random(6),
        'shift_id' => $shift->id,
        'user_id' => $staff->id,
        'status' => 'completed',
        'total' => 1500,
        'idempotency_key' => Str::uuid()->toString(),
        'completed_at' => now(),
    ]);

    $sale->lines()->create([
        'product_id' => $product->id,
        'batch_id' => $batch->id,
        'quantity' => 3,
        'unit_price' => 500,
        'unit_cost' => 100,
        'subtotal' => 1500,
    ]);

    Payment::create([
        'sale_id' => $sale->id,
        'method' => 'cash',
        'amount' => 1500,
    ]);

    return $sale;
}

it('lets the Owner upload, preview, replace, and remove the pharmacy logo while cleaning up old files', function () {
    Storage::fake('local');
    actAs(owner());

    $firstLogo = UploadedFile::fake()->image('logo-one.png', 120, 120);

    Livewire::test(SettingsIndex::class)
        ->call('edit', 'profile.logo')
        ->set('logo', $firstLogo)
        ->call('save')
        ->assertHasNoErrors();

    $firstPath = setting('profile.logo');
    expect($firstPath)->toBeString()->toStartWith('settings/');
    Storage::disk('local')->assertExists($firstPath);
    expect(pharmacy_logo_url())->not->toBeNull();
    expect(pharmacy_logo_data_uri())->toStartWith('data:image/');

    // Serve via dedicated branding route (unauthenticated access allowed for login screen branding)
    $this->get(route('branding.logo'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    // Replace with a second logo and verify old file is removed
    $secondLogo = UploadedFile::fake()->image('logo-two.jpg', 160, 80);

    Livewire::test(SettingsIndex::class)
        ->call('edit', 'profile.logo')
        ->set('logo', $secondLogo)
        ->call('save')
        ->assertHasNoErrors();

    $secondPath = setting('profile.logo');
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('local')->assertMissing($firstPath);
    Storage::disk('local')->assertExists($secondPath);

    // Remove logo clears setting and deletes file
    Livewire::test(SettingsIndex::class)
        ->call('removeLogo')
        ->assertHasNoErrors();

    expect(setting('profile.logo'))->toBeNull();
    Storage::disk('local')->assertMissing($secondPath);
    $this->get(route('branding.logo'))->assertNotFound();
});

it('rejects invalid logo file types and blocks unauthorized users from branding changes', function () {
    Storage::fake('local');
    actAs(owner());

    $badFile = UploadedFile::fake()->create('malicious.php', 10, 'application/x-httpd-php');

    Livewire::test(SettingsIndex::class)
        ->call('edit', 'profile.logo')
        ->set('logo', $badFile)
        ->call('save')
        ->assertHasErrors(['logo']);

    expect(setting('profile.logo'))->toBeNull();

    // Pharmacy staff cannot view or edit settings
    actAs(ps());
    $this->get('/settings')->assertForbidden();
    Livewire::test(SettingsIndex::class)->assertForbidden();
});

it('displays configured pharmacy name and logo across login, dashboard header, receipts, reprints, and PDFs', function () {
    Storage::fake('local');
    $owner = owner();
    actAs($owner);

    // Update pharmacy name & footer & logo via settings
    $logo = UploadedFile::fake()->image('selam-logo.png', 100, 100);

    Livewire::test(SettingsIndex::class)
        ->call('edit', 'profile.name')
        ->set('value', 'Selam Care Pharmacy')
        ->call('save')
        ->call('edit', 'profile.receipt_footer')
        ->set('value', 'Wishing you a speedy recovery!')
        ->call('save')
        ->call('edit', 'profile.logo')
        ->set('logo', $logo)
        ->call('save')
        ->assertHasNoErrors();

    // Dashboard & top header
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Selam Care Pharmacy')
        ->assertSee('/branding/logo');

    // Guest login screen
    auth()->logout();
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Selam Care Pharmacy')
        ->assertSee('/branding/logo');

    // Create a sale and check original receipt, reprint, and PDF export
    $staff = ps();
    actAs($staff);
    $sale = brandingTestSale($staff);

    // HTML thermal receipt
    $this->get(route('sales.receipt', $sale))
        ->assertOk()
        ->assertSee('Selam Care Pharmacy')
        ->assertSee('Wishing you a speedy recovery!')
        ->assertSee('data:image/');

    // Reprint receipt retains branding and marks COPY
    $this->get(route('sales.receipt', ['sale' => $sale->id, 'reprint' => 1, 'reason' => 'Lost original']))
        ->assertOk()
        ->assertSee('Selam Care Pharmacy')
        ->assertSee('data:image/')
        ->assertSee('COPY');

    // PDF receipt includes PDF header, embedded Image XObject for the logo, and pharmacy name
    $pdfResponse = $this->get(route('sales.receipt.pdf', $sale));
    $pdfResponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $pdfContent = $pdfResponse->getContent();
    expect($pdfContent)->toStartWith('%PDF-1.4')
        ->toContain('Selam Care Pharmacy')
        ->toContain('/Subtype /Image')
        ->toContain($sale->receipt_no);

    // System Admin is denied access to business sales PDF receipt
    actAs(sa());
    $this->get(route('sales.receipt.pdf', $sale))->assertForbidden();
});
