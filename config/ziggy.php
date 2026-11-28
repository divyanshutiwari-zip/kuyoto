<?php

// Never expose the hidden admin route list to the public site / user apps.
return [
    'except' => ['admin.*', 'webhooks.*', 'horizon.*', 'ignition.*', 'telescope.*', 'storage.*'],
    'groups' => [
        'admin' => ['admin.*', 'home', 'page', 'creators.show', 'blog.show'],
    ],
];
