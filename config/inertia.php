<?php

return [
    'ssr' => ['enabled' => (bool) env('INERTIA_SSR', true), 'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13714')],
    'testing' => ['ensure_pages_exist' => false, 'page_paths' => [resource_path('js/Pages')], 'page_extensions' => ['tsx']],
];
