<?php

namespace App\Providers;

use App\Services\ActivityAudit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $request = request();

        $realIp = $request->header('CF-Connecting-IP') 
            ?? $request->header('X-Real-IP');

        if ($realIp && filter_var($realIp, FILTER_VALIDATE_IP)) {
            $request->server->set('REMOTE_ADDR', $realIp);
        }

        Event::listen(Login::class, [ActivityAudit::class, 'login']);
        Event::listen(Failed::class, [ActivityAudit::class, 'failed']);
        Event::listen(Logout::class, [ActivityAudit::class, 'logout']);
        Event::listen(RequestHandled::class, [ActivityAudit::class, 'requestHandled']);
        Event::listen(CommandStarting::class, [ActivityAudit::class, 'commandStarting']);
        Event::listen(CommandFinished::class, [ActivityAudit::class, 'commandFinished']);
    }
}
