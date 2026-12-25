<?php

return [
    /*
     * The one account that can add and edit entries. Set both in the environment;
     * with either missing, nobody can sign in.
     */
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),
];
