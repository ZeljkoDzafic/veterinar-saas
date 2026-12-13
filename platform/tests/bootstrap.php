<?php

/*
 * PHPUnit bootstrap. Besides loading the autoloader it pins the stateful drivers to
 * per-process ones.
 *
 * Why: phpunit.xml `<env>` values do not win over variables that already exist in the real
 * environment (docker compose, CI, a developer shell with CACHE_STORE=redis). Laravel reads
 * `$_SERVER` before `$_ENV`, so a leaked shared Redis cache silently carried rate-limiter and
 * OTP counters between tests and between runs (the intermittent "Sending is capped per phone and
 * per day" failure in tests/Feature/PortalWeb). Every test now gets private array stores.
 */

require __DIR__.'/../vendor/autoload.php';

foreach ([
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
    // Uniform 404/403 bodies are asserted; debug traces must never leak into them whatever .env says.
    'APP_DEBUG' => 'false',
] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}
