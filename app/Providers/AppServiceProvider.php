<?php

namespace App\Providers;

use App\Models\AuditEvent;
use App\Models\JournalArticle;
use App\Models\MediaAsset;
use App\Models\Offering;
use App\Models\PortfolioCollection;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WeddingStory;
use App\Services\SiteAssets;
use App\Services\SiteContent;
use App\Support\StaffPermissions;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(SiteContent::class, fn () => new SiteContent);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event) {
            if (! $event->user->accountReady()) {
                return;
            }
            DB::table('users')->where('id', $event->user->id)->update(['last_login_at' => now()]);
            if (request()->hasSession()) {
                request()->session()->put('auth.security_version', (int) ($event->user->auth_version ?? 1));
                request()->session()->put('auth.security_user', $event->user->id);
            }
        });
        foreach ([Login::class => 'staff.login', Logout::class => 'staff.logout'] as $event => $action) {
            Event::listen($event, function ($event) use ($action) {
                if ($event->user?->isStaff()) {
                    AuditEvent::record($action, $event->user);
                }
            });
        }
        Gate::define('edit-media-metadata', fn (User $user, MediaAsset $media) => $user->isStaff() && ($user->managesBusiness() || (! app(SiteAssets::class)->publishedOwnerQuery($media->id)->exists() && ! PortfolioCollection::where('status', 'published')->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists() && ! WeddingStory::whereIn('status', ['published', 'scheduled'])->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists() && ! Offering::whereIn('status', ['published', 'scheduled'])->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists() && ! Testimonial::whereIn('status', ['published', 'scheduled'])->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists() && ! JournalArticle::whereIn('status', ['published', 'scheduled'])->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists())));
        foreach (StaffPermissions::ABILITIES as $ability => $roles) {
            Gate::define($ability, fn (User $user) => StaffPermissions::allows($user, $ability));
        }
    }
}
