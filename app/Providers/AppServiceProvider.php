<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Log;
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
        // The confirmation email. The mail driver is "log" for the demo, so the
        // link is also written on its own line to find it easily in storage/logs/laravel.log.
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            Log::info("Verification link for {$notifiable->email}: {$url}");

            return (new MailMessage)
                ->subject('Confirm your ChefShop email')
                ->greeting("Hello {$notifiable->name}!")
                ->line('Thanks for joining ChefShop. Please confirm your email address.')
                ->action('Confirm email', $url)
                ->line('The link expires in 60 minutes. If you did not create an account, ignore this email.');
        });
    }
}