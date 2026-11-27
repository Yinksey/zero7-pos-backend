<?php

return [
    'public_key' => file_get_contents(env('JWT_PUBLIC_KEY_PATH')),
    'algo' => env('JWT_ALGO')
];