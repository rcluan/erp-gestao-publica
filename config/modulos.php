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
|   permissoes: nome => descrição (as permissões só valem com a funcionalidade licenciada),
|   inclui: funcionalidades de OUTROS módulos liberadas junto (ex.: o transporte escolar
|           inclui os cadastros da frota, sem exigir a licença do módulo Frota).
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
                'nome' => 'Atendimento socioassistencial: unidades e territórios, Prontuário SUAS, atendimentos, encaminhamentos e visitas',
                'obrigatorio' => true,
                'permissoes' => [
                    'social.cadastros.gerenciar' => 'Gerenciar territórios das unidades socioassistenciais',
                    'social.rede.todas' => 'Acessar todas as unidades da rede socioassistencial (sem isso, só as suas unidades)',
                    'social.atendimentos.registrar' => 'Registrar atendimentos, encaminhamentos, visitas e atividades coletivas',
                    'social.prontuario.visualizar' => 'Ler prontuários e relatos sigilosos (dado sensível)',
                    'social.prontuario.gerenciar' => 'Abrir, atualizar e arquivar prontuários SUAS',
                    'social.relatorios.visualizar' => 'Visualizar indicadores e relatórios da assistência social',
                ],
            ],
            'scfv' => [
                'nome' => 'Serviço de Convivência e Fortalecimento de Vínculos (SCFV): grupos, inscrições, público prioritário e frequência',
                'permissoes' => [
                    'social.scfv.gerenciar' => 'Gerenciar grupos do SCFV, inscrições e público prioritário',
                    'social.scfv.frequencia' => 'Registrar encontros e frequência dos grupos do SCFV',
                ],
            ],
            'beneficios' => [
                'nome' => 'Benefícios eventuais: tipos da lei municipal, solicitação, parecer técnico, concessão e entrega com recibo',
                'permissoes' => [
                    'social.beneficios.solicitar' => 'Registrar solicitações de benefícios eventuais e cancelar pedidos',
                    'social.beneficios.parecer' => 'Emitir o parecer técnico dos pedidos de benefício eventual',
                    'social.beneficios.conceder' => 'Deferir ou indeferir benefícios eventuais',
                    'social.beneficios.entregar' => 'Registrar a entrega do benefício e emitir o recibo',
                ],
            ],
        ],
        'perfis' => [
            'tecnico_suas' => ['rotulo' => 'Técnico(a) de referência (SUAS)', 'descricao' => 'Equipe técnica do CRAS/CREAS: prontuários, atendimentos e visitas da própria unidade.', 'permissoes' => [
                'social.atendimentos.registrar', 'social.prontuario.visualizar', 'social.prontuario.gerenciar', 'pessoas.visualizar', 'pessoas.gerenciar',
                'social.scfv.gerenciar', 'social.scfv.frequencia',
                'social.beneficios.solicitar', 'social.beneficios.parecer', 'social.beneficios.entregar',
            ]],
            'recepcao_suas' => ['rotulo' => 'Recepção / cadastro (SUAS)', 'descricao' => 'Acolhida, agenda de visitas e cadastro de famílias, sem acesso aos relatos sigilosos.', 'permissoes' => [
                'social.atendimentos.registrar', 'pessoas.visualizar', 'pessoas.gerenciar',
                'social.beneficios.solicitar', 'social.beneficios.entregar',
            ]],
            'coordenacao_suas' => ['rotulo' => 'Coordenação de unidade (SUAS)', 'descricao' => 'Coordenação do CRAS/CREAS: equipe técnica mais os indicadores da unidade.', 'permissoes' => [
                'social.atendimentos.registrar', 'social.prontuario.visualizar', 'social.prontuario.gerenciar', 'social.relatorios.visualizar',
                'pessoas.visualizar', 'pessoas.gerenciar', 'social.scfv.gerenciar', 'social.scfv.frequencia',
                'social.beneficios.solicitar', 'social.beneficios.parecer', 'social.beneficios.conceder', 'social.beneficios.entregar',
            ]],
            'gestor_suas' => ['rotulo' => 'Gestão da assistência social', 'descricao' => 'Secretaria e vigilância socioassistencial: toda a rede, territórios e indicadores (sem ler relatos sigilosos).', 'permissoes' => [
                'social.rede.todas', 'social.cadastros.gerenciar', 'social.relatorios.visualizar', 'pessoas.visualizar', 'auditoria.visualizar',
                'social.scfv.gerenciar', 'social.beneficios.conceder',
            ]],
            'orientador_social' => ['rotulo' => 'Orientador(a) social (SCFV)', 'descricao' => 'Encontros e frequência dos grupos do SCFV que conduz, sem acesso a prontuários.', 'permissoes' => [
                'social.scfv.frequencia',
            ]],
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
                    'edu.censo.exportar' => 'Conferir pendências e gerar o arquivo do Censo Escolar (Educacenso)',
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
                'inclui' => ['frota.cadastros'],
                'permissoes' => [
                    'edu.transporte.gerenciar' => 'Gerenciar rotas escolares e alunos transportados',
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
                'edu.relatorios.visualizar', 'edu.censo.exportar', 'edu.diario.todas', 'edu.transporte.gerenciar', 'edu.alimentacao.gerenciar', 'edu.alimentacao.registrar',
                'frota.cadastros.gerenciar', 'pessoas.visualizar', 'pessoas.gerenciar', 'auditoria.visualizar',
            ]],
            'secretaria_escolar' => ['rotulo' => 'Secretaria escolar', 'descricao' => 'Escolas da própria unidade: matrículas, turmas, diário e refeições.', 'permissoes' => [
                'edu.turmas.gerenciar', 'edu.matriculas.gerenciar', 'edu.alunos.visualizar', 'edu.diario.todas',
                'edu.relatorios.visualizar', 'edu.alimentacao.registrar', 'pessoas.visualizar', 'pessoas.gerenciar',
            ]],
            'professor' => ['rotulo' => 'Professor(a)', 'descricao' => 'Diário das turmas atribuídas.', 'permissoes' => ['edu.diario.lancar', 'edu.alunos.visualizar']],
            'nutricionista' => ['rotulo' => 'Nutricionista (RT do PNAE)', 'descricao' => 'Alimentação escolar em toda a rede.', 'permissoes' => [
                'edu.alimentacao.gerenciar', 'edu.alimentacao.registrar', 'edu.alunos.visualizar', 'edu.rede.todas',
            ]],
            'gestor_transporte' => ['rotulo' => 'Gestor(a) do transporte escolar', 'descricao' => 'Veículos, condutores e rotas escolares.', 'permissoes' => [
                'edu.transporte.gerenciar', 'frota.cadastros.gerenciar', 'edu.alunos.visualizar', 'edu.rede.todas',
            ]],
        ],
    ],

    'frota' => [
        'nome' => 'Gestão de Frota (veículos, condutores, rotas e viagens)',
        'area' => 'Administração',
        'pacote' => 'Frota',
        'recursos' => [
            'cadastros' => [
                'nome' => 'Veículos e condutores',
                'obrigatorio' => true,
                'permissoes' => [
                    'frota.cadastros.gerenciar' => 'Gerenciar veículos e condutores',
                ],
            ],
            'rotas' => [
                'nome' => 'Rotas e viagens de todas as secretarias',
                'obrigatorio' => true,
                'permissoes' => [
                    'frota.rotas.gerenciar' => 'Gerenciar rotas recorrentes (exceto as gerenciadas por outro módulo)',
                    'frota.viagens.gerenciar' => 'Agendar e concluir viagens',
                    'frota.visualizar' => 'Consultar a frota, rotas e viagens',
                ],
            ],
        ],
        'perfis' => [
            'gestor_frota' => ['rotulo' => 'Gestor(a) da frota', 'descricao' => 'Veículos, condutores, rotas e viagens de todas as secretarias.', 'permissoes' => [
                'frota.cadastros.gerenciar', 'frota.rotas.gerenciar', 'frota.viagens.gerenciar', 'frota.visualizar',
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
