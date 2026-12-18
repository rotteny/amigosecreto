<?php

return [

    // Contato de privacidade mostrado em /privacidade. Obrigatório em produção (LGPD).
    'privacy_contact' => env('PRIVACY_CONTACT') ?: null,

    'retention' => [
        // Dias depois da troca.
        'delivery_data_days' => 10,
        'group_days' => 30,
        // Teto desde a criação, mesmo que a data da troca mude.
        'group_max_months' => 13,
    ],

];
