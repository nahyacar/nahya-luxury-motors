<?php

namespace App\Providers;

use App\Models\Inquiry;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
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
