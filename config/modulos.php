<?php

/*
|--------------------------------------------------------------------------
| Catálogo de módulos comercializáveis
|--------------------------------------------------------------------------
| slug => metadados. "pacote" aponta para o módulo nwidart em Modules/<pacote>
| (null = ainda não implementado). Módulos "core" estão sempre habilitados.
| A licença por órgão fica na tabela central tenant_modulos.
*/

return [
    'core' => [
        'nome' => 'Núcleo (usuários, perfis, unidades, auditoria, pessoas)',
        'area' => 'Administração',
        'pacote' => null,
        'core' => true,
    ],

    'assistencia-social' => [
        'nome' => 'Gestão Socioassistencial (SUAS)',
        'area' => 'Assistência Social',
        'pacote' => 'AssistenciaSocial',
    ],

    'educacao' => [
        'nome' => 'Gestão Escolar (matrículas, diário, transporte e alimentação)',
        'area' => 'Educação',
        'pacote' => 'Educacao',
    ],

    'saude' => [
        'nome' => 'Gestão da Saúde',
        'area' => 'Saúde',
        'pacote' => null,
    ],

    'protocolo' => [
        'nome' => 'Protocolo e Processo Eletrônico',
        'area' => 'Administração',
        'pacote' => null,
    ],

    'compras' => [
        'nome' => 'Compras, Licitações, Contratos e PCA (PNCP)',
        'area' => 'Administração',
        'pacote' => null,
    ],

    'transparencia' => [
        'nome' => 'Portal da Transparência',
        'area' => 'Transparência',
        'pacote' => null,
    ],
];
