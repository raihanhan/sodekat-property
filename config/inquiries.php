<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Inquiries
    |--------------------------------------------------------------------------
    |
    | Inquiries hold personal data (name, phone, email, message). They are
    | deleted automatically by `model:prune` this many months after they were
    | closed, or after their last update if they were never closed.
    |
    */

    'retention_months' => 12,

    // Submissions per IP address within the window. The IP is only used as a
    // transient cache key for rate limiting and is never stored with the inquiry.
    'rate_limit' => [
        'max_attempts' => 5,
        'decay_minutes' => 10,
    ],

];
