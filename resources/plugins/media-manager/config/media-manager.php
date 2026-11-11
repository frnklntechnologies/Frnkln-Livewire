<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Media Manager Configuration
    |--------------------------------------------------------------------------
    */

    'permissions' => require __DIR__.'/permissions.php',

    'disk' => env('MEDIA_DISK', 'public'),

    'max_upload_size' => env('MEDIA_MAX_UPLOAD_SIZE', 10240), // KB

    'allowed_extensions' => [
        'images' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'],
        'documents' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'],
        'videos' => ['mp4', 'mov', 'avi', 'wmv'],
        'audio' => ['mp3', 'wav', 'ogg'],
    ],
];
