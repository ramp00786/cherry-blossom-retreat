<?php

return [
    // URL path of the admin panel (keep it hard to guess).
    'path' => trim(env('ADMIN_PATH', 'dx4ze9'), '/'),

    // Local testing only: CAPTCHA_TEST_BYPASS=true skips the CAPTCHA, but ONLY when
    // APP_ENV=local (see Captcha::check). It has no effect in production.
    'captcha_test_bypass' => (bool) env('CAPTCHA_TEST_BYPASS', false),

    'lockout' => [
        'attempts' => 5,     // wrong passwords in a row …
        'minutes'  => 15,    // … lock the account for this long
    ],
];
