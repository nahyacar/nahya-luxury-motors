<?php

namespace App\Providers;

use App\Models\Inquiry;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\NullSmsGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\TwilioSmsGateway;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsGateway::class, fn () => match (config('services.sms.driver', 'log')) {
            'twilio' => new TwilioSmsGateway,
            'none' => new NullSmsGateway,
            default => new LogSmsGateway,
        });
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.custom');
        Paginator::defaultSimpleView('pagination.custom');

        View::composer('layouts.admin', function ($view) {
            $view->with('unansweredInquiries', Inquiry::unanswered()->count());
        });
    }
}
