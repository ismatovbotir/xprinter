<?php

// Only the keys we change; Livewire merges the rest from its own config (top-level keys).
return [

    /*
     | Temporary uploads: never on the public disk (anything stored there is served from /storage),
     | only the file types the app accepts, and throttled. Each component still validates its own field.
     */
    'temporary_file_upload' => [
        'disk'          => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK', 'local'),
        'rules'         => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf', 'max:5120'],
        'directory'     => null,
        'middleware'    => 'throttle:20,1',
        'preview_mimes' => ['png', 'gif', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 5,
        'cleanup'       => true,
    ],

];
