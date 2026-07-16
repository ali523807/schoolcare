<?php

return [
    'central_domains' => array_filter(array_map(
        'trim',
        explode(',', env('TENANCY_CENTRAL_DOMAINS', 'schoolcare.test,localhost')),
    )),
];
