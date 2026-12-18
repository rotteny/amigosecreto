<?php

return [

    'ssr' => [
        'enabled' => false,
    ],

    'pages' => [
        'paths' => [resource_path('js/pages')],
        'extensions' => ['vue'],
    ],

    'testing' => [
        'ensure_pages_exist' => false,
    ],

    // O DevTools grava em disco as props de cada página: na revelação, gravaria o par em claro.
    'devtools' => [
        'enabled' => false,
    ],

];
