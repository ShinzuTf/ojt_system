<?php

return [
    // Relative file paths from the project base that contain the authorized student list.
    // The first existing file will be used for registration validation.
    'paths' => [
        'validation/bist3.xlsx',
        'OJT FILE/OJT/Book1.xlsx',
    ],

    // Cache time in seconds for the loaded whitelist.
    'cache_ttl' => 3600,
];
