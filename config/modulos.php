<?php

/*
|--------------------------------------------------------------------------
| Catálogo de módulos comercializáveis
|--------------------------------------------------------------------------
| slug => metadados. "pacote" aponta para o módulo nwidart em Modules/<pacote>
| (null = ainda não implementado). Módulos "core" estão sempre habilitados.
| A licença por órgão fica na tabela central tenant_modulos (módulo + funcionalidades).
|
| recursos (funcionalidades) => cada uma com:
|   nome, obrigatorio (sempre incluída quando o módulo é licenciado),
|   permissoes: nome => descrição (as permissões só valem com a funcionalidade licenciada).
|
| perfis => perfis padrão criados UMA vez em cada órgão; depois o órgão os edita livremente.
*/

return [
    'core' => [
        'nome' => 'Núcleo (usuários, perfis, unidades, auditoria, pessoas)',
        'area' => 'Administração',
        'pacote' => null,
        'core' => true,
        'recursos' => [
            'nucleo' => [
                'nome' => 'Administração do órgão e cadastro único',
                'obrigatorio' => true,
                'permissoes' => [
                    'usuarios.gerenciar' => 'Gerenciar usuários e perfis de acesso',
                    'unidades.gerenciar' => 'Gerenciar unidades organizacionais',
                    'auditoria.visualizar' => 'Visualizar trilha de auditoria',
                    'configuracoes.gerenciar' => 'Gerenciar configurações do órgão',
                    'pessoas.visualizar' => 'Consultar o cadastro único de pessoas e famílias',
                    'pessoas.gerenciar' => 'Cadastrar e editar pessoas e famílias',
                ],
            ],
        ],
        'perfis' => [
            'gestor' => ['rotulo' => 'Gestor(a)', 'descricao' => 'Consulta geral e auditoria.', 'permissoes' => ['auditoria.visualizar', 'pessoas.visualizar']],
            'tecnico' => ['rotulo' => 'Técnico(a)', 'descricao' => 'Atendimento e cadastro de pessoas.', 'permissoes' => ['pessoas.visualizar', 'pessoas.gerenciar']],
            'consulta' => ['rotulo' => 'Consulta', 'descricao' => 'Somente leitura do cadastro único.', 'permissoes' => ['pessoas.visualizar']],
        ],
    ],

    'assistencia-social' => [
        'nome' => 'Gestão Socioassistencial (SUAS)',
        'area' => 'Assistência Social',
        'pacote' => 'AssistenciaSocial',
        'recursos' => [
            'nucleo' => [
                'nome' => 'Atendimento socioassistencial',
                'obrigatorio' => true,
                'permissoes' => [
                    'social.atendimentos.registrar' => 'Registrar atendimentos e encaminhamentos',
                    'social.prontuario.visualizar' => 'Visualizar prontuário SUAS (dado sensível)',
                    'social.beneficios.conceder' => 'Conceder benefícios eventuais',
                    'social.relatorios.visualizar' => 'Visualizar relatórios e RMA',
                ],
            ],
        ],
        'perfis' => [
            'tecnico' => ['permissoes' => ['social.atendimentos.registrar', 'social.prontuario.visualizar']],
            'gestor' => ['permissoes' => ['social.relatorios.visualizar']],
        ],
    ],

    'educacao' => [
        'nome' => 'Gestão Escolar (matrículas, diário, transporte e alimentação)',
        'area' => 'Educação',
        'pacote' => 'Educacao',
        'recursos' => [
            'nucleo' => [
                'nome' => 'Núcleo escolar: escolas, turmas, alunos, matrículas, documentos e relatórios',
                'obrigatorio' => true,
                'permissoes' => [
                    'edu.cadastros.gerenciar' => 'Gerenciar escolas, anos letivos, séries e componentes',
                    'edu.rede.todas' => 'Acessar todas as escolas da rede (sem isso, só as escolas das suas unidades)',
                    'edu.turmas.gerenciar' => 'Gerenciar turmas',
                    'edu.matriculas.gerenciar' => 'Matricular, enturmar, transferir e rematricular',
                    'edu.alunos.visualizar' => 'Consultar alunos e matrículas',
                    'edu.relatorios.visualizar' => 'Emitir relatórios e ver indicadores',
                ],
            ],
            'diario' => [
                'nome' => 'Diário de classe: frequência, notas, rendimento e histórico',
                'permissoes' => [
                    'edu.diario.lancar' => 'Lançar frequência e notas nas turmas atribuídas',
                    'edu.diario.todas' => 'Lançar e consultar o diário de qualquer turma visível',
                ],
            ],
            'transporte' => [
                'nome' => 'Transporte escolar',
                'permissoes' => [
                    'edu.transporte.gerenciar' => 'Gerenciar veículos, condutores e rotas',
                ],
            ],
            'alimentacao' => [
                'nome' => 'Alimentação escolar (PNAE)',
                'permissoes' => [
                    'edu.alimentacao.gerenciar' => 'Gerenciar cardápios, compras, fornecedores e estoque da rede',
                    'edu.alimentacao.registrar' => 'Registrar refeições servidas e consumo na escola',
                ],
            ],
        ],
        'perfis' => [
            'gestor_educacao' => ['rotulo' => 'Gestor(a) da educação', 'descricao' => 'Secretaria de Educação: acesso a toda a rede.', 'permissoes' => [
                'edu.cadastros.gerenciar', 'edu.rede.todas', 'edu.turmas.gerenciar', 'edu.matriculas.gerenciar', 'edu.alunos.visualizar',
                'edu.relatorios.visualizar', 'edu.diario.todas', 'edu.transporte.gerenciar', 'edu.alimentacao.gerenciar', 'edu.alimentacao.registrar',
                'pessoas.visualizar', 'pessoas.gerenciar', 'auditoria.visualizar',
            ]],
            'secretaria_escolar' => ['rotulo' => 'Secretaria escolar', 'descricao' => 'Escolas da própria unidade: matrículas, turmas, diário e refeições.', 'permissoes' => [
                'edu.turmas.gerenciar', 'edu.matriculas.gerenciar', 'edu.alunos.visualizar', 'edu.diario.todas',
                'edu.relatorios.visualizar', 'edu.alimentacao.registrar', 'pessoas.visualizar', 'pessoas.gerenciar',
            ]],
            'professor' => ['rotulo' => 'Professor(a)', 'descricao' => 'Diário das turmas atribuídas.', 'permissoes' => ['edu.diario.lancar', 'edu.alunos.visualizar']],
            'nutricionista' => ['rotulo' => 'Nutricionista (RT do PNAE)', 'descricao' => 'Alimentação escolar em toda a rede.', 'permissoes' => [
                'edu.alimentacao.gerenciar', 'edu.alimentacao.registrar', 'edu.alunos.visualizar', 'edu.rede.todas',
            ]],
            'gestor_transporte' => ['rotulo' => 'Gestor(a) do transporte', 'descricao' => 'Frota, condutores e rotas.', 'permissoes' => [
                'edu.transporte.gerenciar', 'edu.alunos.visualizar', 'edu.rede.todas',
            ]],
        ],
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
