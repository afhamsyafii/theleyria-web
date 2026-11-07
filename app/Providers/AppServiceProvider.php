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
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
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
        foreach ([Login::class => 'staff.login', Logout::class => 'staff.logout'] as $event => $action) {
            Event::listen($event, function ($event) use ($action) {
                if ($event->user?->isStaff()) {
                    AuditEvent::record($action, $event->user);
                }
            });
        }
        Gate::define('edit-media-metadata', fn (User $user, MediaAsset $media) => $user->isStaff() && ($user->managesBusiness() || (! app(SiteAssets::class)->publishedOwnerQuery($media->id)->exists() && ! PortfolioCollection::where('status', 'published')->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists() && ! WeddingStory::whereIn('status', ['published', 'scheduled'])->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists() && ! Offering::whereIn('status', ['published', 'scheduled'])->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists() && ! Testimonial::whereIn('status', ['published', 'scheduled'])->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists() && ! JournalArticle::whereIn('status', ['published', 'scheduled'])->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id))->exists())));
        Gate::define('manage-communications', fn (User $user) => $user->managesBusiness());
        Gate::define('configure-communications', fn (User $user) => $user->admin_role === 'super-admin');
        Gate::define('manage-email-templates', fn (User $user) => $user->isStaff());
        Gate::define('approve-email-templates', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-site-settings', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-integrations', fn (User $user) => $user->admin_role === 'super-admin');
        Gate::define('manage-site-content', fn (User $user) => $user->isStaff());
        Gate::define('publish-site-content', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-journal', fn (User $user) => $user->isStaff());
        Gate::define('publish-journal', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-community', fn (User $user) => $user->isStaff());
        Gate::define('publish-community', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-offerings', fn (User $user) => $user->isStaff());
        Gate::define('publish-offerings', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-stories', fn (User $user) => $user->isStaff());
        Gate::define('publish-stories', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-portfolio', fn (User $user) => $user->isStaff());
        Gate::define('publish-portfolio', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-media', fn (User $user) => $user->isStaff());
        Gate::define('delete-media', fn (User $user) => $user->managesBusiness());
        Gate::define('access-admin', fn (User $user) => $user->isStaff());
        Gate::define('manage-business', fn (User $user) => $user->managesBusiness());
        Gate::define('manage-capacity', fn (User $user) => $user->admin_role === 'super-admin');
    }
}
