<?php

return [
    'types' => [
        'general' => ['files-general', ''],
    ],

    'enable-strict-file-type-validation' => true,
    'allow-fileable-type-null' => true, // GENERAL ONES (uploaded from file manager)

    // The morphable file-column endpoints (preview-files, download-files, the column modal) read an
    // arbitrary column off an arbitrary morph model under `auth`. A host that does not use file
    // columns turns them off so the surface does not exist; they stay on for hosts that do.
    'enable-column-file-routes' => true,

    'image-compression' => [
        'target-max-kb' => env('IMAGE_COMPRESSION_TARGET_KB', 2048),
        'incoming-max-kb' => env('IMAGE_COMPRESSION_INCOMING_KB', 20480),
        'max-width' => 2000,
        'max-widths' => [
            'logo' => 200,
            'cover' => 1600,
        ],
        'max-megapixels' => 60,
        'quality-ladder' => [85, 75, 65, 55, 45],
    ],

    'file-model-namespace' =>  \Condoedge\Utils\Models\Files\File::class,
];