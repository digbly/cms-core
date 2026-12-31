<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo admin
    |--------------------------------------------------------------------------
    |
    | Set `demo_email` to the administrator account that should run in read-only
    | demo mode. That account can view the admin panel, while its create, update,
    | delete and upload requests are refused. Other administrators keep their
    | normal access, and switching the admin language stays allowed.
    |
    */

    'demo_email' => env('ADMIN_DEMO_EMAIL'),

];
