<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Database connection
    |--------------------------------------------------------------------------
    |
    | The connection the package tables live on. Leave null for the default.
    |
    */

    'connection' => env('ARCO_CONNECTION'),

    'tables' => [
        'requests' => 'arco_requests',
        'consents' => 'consent_records',
        'consent_sequence' => 'consent_record_sequence',
    ],

    /*
    |--------------------------------------------------------------------------
    | Response deadline
    |--------------------------------------------------------------------------
    |
    | LFPDPPP (art. 32) gives the controller 20 business days to communicate its
    | determination on an ARCO request. The due date is computed from the date
    | the request was received, skipping weekends and the holidays below.
    |
    */

    'response_business_days' => 20,

    /*
    |--------------------------------------------------------------------------
    | Holidays
    |--------------------------------------------------------------------------
    |
    | Non-working days excluded from the deadline calculation, as 'Y-m-d'
    | strings. Mexico's statutory rest days (LFT art. 74) shift year to year
    | (e.g. "first Monday of February"), so list the concrete dates you observe.
    |
    |   'holidays' => ['2026-01-01', '2026-02-02', '2026-03-16', '2026-05-01'],
    |
    */

    'holidays' => [],

    /*
    |--------------------------------------------------------------------------
    | Data subject model
    |--------------------------------------------------------------------------
    |
    | The model that represents a data subject (the person exercising rights).
    | Used by the HasDataRights trait. Defaults to your application's user model.
    |
    */

    'subject_model' => null,

];
