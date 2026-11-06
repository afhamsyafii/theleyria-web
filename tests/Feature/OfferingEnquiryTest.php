<?php

use App\Models\CalendarEntry;
use App\Models\Enquiry;
use App\Models\MediaAsset;
use App\Services\OfferingManager;
use Illuminate\Support\Facades\Mail;

it('preselects visible service and package CTAs and stores trusted historical snapshots', function () {
    Mail::fake();
    [$service,$package,$data,$packageData] = publishedOfferings();
    $this->get('/contact?service_id='.$service->id)->assertOk()->assertSee('value="'.$service->id.'" selected', false);
    $this->get('/contact?package_id='.$package->id)->assertOk()->assertSee('value="'.$package->id.'" selected', false);
    $this->post('/contact', [...validEnquiry(), 'service_id' => $service->id, 'package_id' => $package->id, 'offering_snapshot' => ['package' => ['name' => 'Forged', 'amount' => '0.01']]])->assertRedirect('/contact')->assertSessionHasNoErrors();
    $enquiry = Enquiry::sole();
    expect($enquiry->service_id)->toBe($service->id)->and($enquiry->package_id)->toBe($package->id)->and($enquiry->offering_snapshot['package']['name'])->toBe($package->name)->and($enquiry->offering_snapshot['package']['amount'])->toBe('4567.89')->and($enquiry->offering_snapshot['package']['displayed_price'])->toBe('MYR 4,567.89');
    $snapshot = $enquiry->offering_snapshot;
    $package = app(OfferingManager::class)->save('package', [...$packageData, 'name' => 'Changed name', 'base_price' => '999.99', 'version' => 1], $package->id);
    expect($enquiry->fresh()->offering_snapshot)->toBe($snapshot);
    $this->get('/admin/enquiries/'.$enquiry->id)->assertOk()->assertSee('Synthetic Collection')->assertSee('MYR 4,567.89');
    app(OfferingManager::class)->delete('package', $package->id, 2);
    expect($enquiry->fresh()->package_id)->toBeNull()->and($enquiry->fresh()->offering_snapshot)->toBe($snapshot)->and($enquiry->fresh()->status)->toBe('new')->and(CalendarEntry::count())->toBe(0);
    Mail::assertNothingSent();
});

it('rejects unavailable invalid or mismatched offering selections at display and submission time', function () {
    [$service,$package] = publishedOfferings();
    $this->get('/contact?package_id='.$service->id)->assertNotFound();
    $this->get('/contact?service_id[]=1')->assertNotFound();
    $package->services()->detach();
    $this->get('/contact?service_id='.$service->id.'&package_id='.$package->id)->assertNotFound();
    $this->post('/contact', [...validEnquiry(), 'service_id' => $service->id, 'package_id' => $package->id])->assertSessionHasErrors('service_id');
    $package->update(['status' => 'draft']);
    $this->withSession(['_old_input' => []])->get('/contact?package_id='.$package->id)->assertNotFound();
    $this->post('/contact', [...validEnquiry(), 'package_id' => $package->id])->assertSessionHasErrors('package_id');
    $this->post('/contact', [...validEnquiry(), 'service_id' => $package->id])->assertSessionHasErrors('service_id');
    $this->from('/contact')->post('/contact', [...validEnquiry(), 'package_id' => ['bad']])->assertSessionHasErrors('package_id');
    $this->get('/contact')->assertOk()->assertSee('href="#package_id"', false);
    $service->update(['published_at' => now()->addDay()]);
    $this->withSession(['_old_input' => []])->get('/contact?service_id='.$service->id)->assertNotFound();
    expect(Enquiry::count())->toBe(0);
});

it('never snapshots hidden or quotation-only configured prices and keeps legacy enquiries compatible', function (string $mode) {
    [$service,$package] = publishedOfferings();
    $package->update(['price_mode' => $mode, 'base_price' => '98765.43']);
    $this->post('/contact', [...validEnquiry(), 'package_id' => $package->id])->assertRedirect('/contact')->assertSessionHasNoErrors();
    $snapshot = Enquiry::sole()->offering_snapshot;
    expect($snapshot['package']['amount'])->toBeNull()->and($snapshot['package']['currency'])->toBeNull()->and(json_encode($snapshot))->not->toContain('98765.43');
    $this->post('/contact', validEnquiry())->assertRedirect('/contact')->assertSessionHasNoErrors();
    expect(Enquiry::latest('id')->first()->offering_snapshot)->toBeNull()->and(Enquiry::latest('id')->first()->service)->toBe('Wedding Photography');
})->with(['hidden', 'quotation']);

it('rechecks image approval when accepting an enquiry selection', function () {
    [$service,$package] = publishedOfferings();
    MediaAsset::first()->update(['client_approved' => false]);
    $this->post('/contact', [...validEnquiry(), 'package_id' => $package->id])->assertSessionHasErrors('package_id');
    expect(Enquiry::count())->toBe(0);
});

it('keeps validation and customer input visible when a preselected offering is withdrawn before submission', function () {
    [$service,$package] = publishedOfferings();
    $url = '/contact?package_id='.$package->id;
    $this->get($url)->assertOk();
    $package->update(['status' => 'draft']);
    $this->from($url)->followingRedirects()->post('/contact', [...validEnquiry(), 'package_id' => $package->id])->assertOk()->assertSee('This selection is no longer available.')->assertSee('Test Couple');
    expect(Enquiry::count())->toBe(0);
});
