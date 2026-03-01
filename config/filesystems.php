<?php

$appEnv = (string) env('APP_ENV', 'production');
$mediaStrictDefault = $appEnv === 'production';
$azureMediaConfigured = trim((string) env('AZURE_STORAGE_CONNECTION_STRING', '')) !== ''
    && trim((string) env('AZURE_STORAGE_CONTAINER', '')) !== '';

// Forzar el uso de Azure si las credenciales existen, para evitar pŕdida local en el contenedor
$defaultMediaDisk = $azureMediaConfigured ? 'azure' : env('FILESYSTEM_DISK', 'public');

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),
    'media_disk' => env('MEDIA_DISK', $defaultMediaDisk),
    'media_prefix' => env('MEDIA_PREFIX', 'businesses'),
    'media_temporary_url_minutes' => env('MEDIA_TEMP_URL_MINUTES', 30),
    'media_fallback_to_public' => env('MEDIA_FALLBACK_TO_PUBLIC', null),
    'media_strict_mode' => env('MEDIA_STRICT_MODE', $mediaStrictDefault),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

        'azure' => [
            'driver' => 'azure-storage-blob',
            'connection_string' => env('AZURE_STORAGE_CONNECTION_STRING'),
            'container' => env('AZURE_STORAGE_CONTAINER'),
            'url' => env('AZURE_STORAGE_URL'),
            'use_temporary_urls' => env('AZURE_STORAGE_USE_TEMP_URLS', true),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
