<?php

/** @deprecated This file is deprecated and will be removed in the next release! */

declare(strict_types=1);

// To change or overwrite settings, edit them in the UI (/admin/config) or create a config.php file!

$concatAuthorizeUrl = env('OAUTH_URL_AUTHORIZE');

return [
    'oauth' => is_string($concatAuthorizeUrl) && trim($concatAuthorizeUrl) !== '' ? [
        'concat' => [
            'name'          => 'ConCat',
            'client_id'     => env('OAUTH_CLIENT_ID', null),
            'client_secret' => env('OAUTH_CLIENT_SECRET', null),
            'allow_registration' => true,
            'url_auth'      => $concatAuthorizeUrl,
            'url_token'     => env('OAUTH_URL_ACCESS_TOKEN', null),
            'url_info'      => env('OAUTH_URL_RESOURCE', null),
            'scope'         => ['pii:basic', 'con:read'],
            'id'            => 'id',
            'username'      => 'username',
            'first_name'    => 'firstName',
            'last_name'     => 'lastName',
        ],
    ] : [],
];
