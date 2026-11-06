<?php

use App\Models\Enquiry;
use App\Services\OfferingManager;
use Illuminate\Support\Facades\Mail;

it('renders the public pages with distinct titles and connected navigation', function (string $page, string $title) {
    $this->get('/'.$page)->assertOk()->assertSee('<title>'.$title.' | TheLeyria</title>', false)
        ->assertSee('href="'.route('contact').'"', false);
})->with([
    ['about', 'About TheLeyria'], ['portfolio', 'Portfolio'], ['stories', 'Wedding Stories'],
    ['services', 'Services'], ['packages', 'Wedding Packages'], ['experience', 'The Experience'],
    ['faq', 'Frequently Asked Questions'], ['contact', 'Contact &amp; Wedding Enquiry'],
]);

it('renders confirmed services and returns 404 for unknown ones', function () {
    $this->get('/services/wedding-photography')->assertNotFound();
    $data = offeringFixture();
    foreach (['wedding-photography' => 'Wedding Photography', 'wedding-films' => 'Wedding Films'] as $slug => $name) {
        app(OfferingManager::class)->save('service', [...$data, 'slug' => $slug, 'name' => $name, 'status' => 'published', 'content_approved' => true]);
    }
    $this->get('/services/wedding-photography')->assertOk()->assertSee('Wedding Photography');
    $this->get('/services/wedding-films')->assertOk()->assertSee('Wedding Films');
    $this->get('/services/not-published')->assertNotFound();
});

function validEnquiry(): array
{
    return ['full_name' => 'Test Couple', 'email' => 'couple@example.test', 'phone' => '+60 12 345 6789',
        'event_date' => now()->addMonth()->format('Y-m-d'), 'event_type' => 'Wedding',
        'venue' => 'Kluang', 'service' => 'Wedding Photography', 'message' => 'We would like to discuss our wedding.',
        'privacy_consent' => '1'];
}

it('stores enquiries with consent, gives confirmation and sends no unconfigured external email', function () {
    Mail::fake();
    $this->post(route('contact.store'), validEnquiry())->assertRedirect(route('contact'))->assertSessionHas('enquiry_received');
    $enquiry = Enquiry::sole();
    expect($enquiry->email)->toBe('couple@example.test')->and($enquiry->status)->toBe('new')
        ->and($enquiry->consented_at)->not->toBeNull();
    Mail::assertNothingSent();
});

it('rejects invalid enquiries without creating records', function (array $invalid, string $field) {
    $this->post(route('contact.store'), [...validEnquiry(), ...$invalid])->assertSessionHasErrors($field);
    expect(Enquiry::count())->toBe(0);
})->with([
    [['email' => 'invalid'], 'email'], [['privacy_consent' => '0'], 'privacy_consent'],
    [['event_date' => '2020-01-01'], 'event_date'], [['service' => 'Unknown'], 'service'],
    [['website' => 'spam.test'], 'website'], [['message' => 'tiny'], 'message'],
]);

it('rate limits repeated submissions', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/contact', [])->assertSessionHasErrors();
    }
    $this->post('/contact', [])->assertStatus(429);
});

it('does not expose stored enquiries publicly', function () {
    $this->get('/enquiries')->assertNotFound();
});
