<?php

return [

    /*
    | Argon2id que protege a chave privada de cada participante. Os valores são
    | gravados junto do cofre: mudar aqui só afeta quem entrar depois.
    */
    'kdf' => [
        'opslimit' => (int) env('VAULT_KDF_OPSLIMIT', SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE),
        'memlimit' => (int) env('VAULT_KDF_MEMLIMIT', SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE),
    ],

    'purge_after_days' => 30,

];
