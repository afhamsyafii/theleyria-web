<?php

use App\Models\EmailTemplate;
use App\Services\Communications\TemplateManager;
use App\Services\Communications\WorkflowCommunications;
use Illuminate\Support\Facades\DB;

it('bounds template-history author queries independently of revision count', function () {
    $this->actingAs(businessStaff('super-admin'));
    $t = EmailTemplate::where('key', 'enquiry_ack')->sole();
    for ($i = 1; $i <= 12; $i++) {
        app(TemplateManager::class)->save($t->id, 'Synthetic '.$i, 'Synthetic body', $i);
    }DB::enableQueryLog();
    $this->get('/admin/communications/templates/'.$t->id)->assertOk();
    $q = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "users"'))->count();
    expect($q)->toBeLessThanOrEqual(1);
    DB::disableQueryLog();
});
it('batches notification destination existence checks for an entire page', function () {
    $this->actingAs(businessStaff());
    for ($i = 0; $i < 20; $i++) {
        app(WorkflowCommunications::class)->received(businessEnquiry());
    }DB::enableQueryLog();
    $this->get('/admin/communications/notifications')->assertOk();
    expect(collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "enquiries"'))->count())->toBeLessThanOrEqual(1);
    DB::disableQueryLog();
});
