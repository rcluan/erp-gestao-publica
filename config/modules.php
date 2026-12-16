<?php

/*
| Sobrescreve apenas o necessário da config do nwidart/laravel-modules
| (mergeConfigFrom é raso: chaves de topo definidas aqui substituem as do pacote).
*/

$padrao = require base_path('vendor/nwidart/laravel-modules/config/config.php');

$padrao['auto-discover'] = array_merge($padrao['auto-discover'], [
    // As migrations dos módulos rodam nos schemas dos órgãos (config/tenancy.php),
    // nunca no schema central.
    'migrations' => false,
]);

return $padrao;
