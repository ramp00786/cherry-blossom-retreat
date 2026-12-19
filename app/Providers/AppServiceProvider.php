<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Build every URL and redirect from APP_URL, never from the Host header.
        URL::forceRootUrl(config('app.url'));
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // @inline($text): escaped text with *italic* / **bold** markers.
        // @icon('name'): inline SVG from config/cms_icons.php
        Blade::directive('icon', fn ($expr) => "<?php echo \\App\\Cms\\Icons::ui($expr); ?>");

        Blade::directive('inline', fn ($expr) => "<?php echo \\App\\Cms\\Inline::render($expr); ?>");
    }
}
