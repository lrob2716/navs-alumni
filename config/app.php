<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | The school is in the Philippines, so dates and chat times follow
    | Philippine time unless APP_TIMEZONE says otherwise.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'Asia/Manila'),

    /*
    | Performance monitoring (see App\Http\Middleware\LogSlowRequests and
    | AppServiceProvider): requests and queries slower than these are written
    | to the daily log. 0 turns the check off.
    */
    'slow_request_ms' => (int) env('LOG_SLOW_REQUESTS_MS', 2000),
    'slow_query_ms'   => (int) env('LOG_SLOW_QUERIES_MS', 0),

    /*
    | Backups (php artisan backup:run / backup:verify) and data retention
    | (php artisan privacy:prune), both scheduled in routes/console.php.
    */
    'backup_keep_days'   => (int) env('BACKUP_KEEP_DAYS', 30),
    'backup_password'    => env('BACKUP_PASSWORD', ''),
    // Off-site copy: name of a disk in config/filesystems.php (e.g. "offsite"
    // for S3/Backblaze/Wasabi, or "sftp"). Empty = keep backups on this server only.
    'backup_offsite_disk' => env('BACKUP_OFFSITE_DISK', ''),
    'backup_offsite_keep_days' => (int) env('BACKUP_OFFSITE_KEEP_DAYS', 90),
    'retention_years'    => (int) env('DATA_RETENTION_YEARS', 5),

    // Production: send plain-HTTP requests to HTTPS (App\Http\Middleware\ForceHttps).
    'force_https' => (bool) env('FORCE_HTTPS', true),

    // Refuse passwords found in known data breaches (OWASP ASVS 2.1.7). Only the
    // first 5 characters of the password's SHA-1 hash are sent to the
    // Have I Been Pwned range API; if it can't be reached, the password is accepted.
    'check_breached_passwords' => (bool) env('CHECK_BREACHED_PASSWORDS', false),

    // data:mask refuses to run on these databases (comma-separated).
    'mask_protected_databases' => env('MASK_PROTECTED_DATABASES', 'navs_alumni'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
