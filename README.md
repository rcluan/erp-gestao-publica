# Gestão Pública

Plataforma SaaS **white-label** e **multi-tenant** de gestão pública para prefeituras, secretarias, autarquias, câmaras e órgãos estaduais. Ela é **modular**: cada órgão usa só os módulos que contratou.

O manual de uso, com capturas de tela, está em [`docs/manual/`](docs/manual/README.md).

## Stack

| Camada | Tecnologia |
|---|---|
| Backend | Laravel 12 · PHP 8.4 (FrankenPHP) |
| Painéis/UI | Filament 4 (Livewire 3) |
| Multi-tenancy | stancl/tenancy 3, **um schema PostgreSQL por órgão** (`tenant_<id>`) |
| Banco | PostgreSQL 16 |
| Módulos | nwidart/laravel-modules (`Modules/<Pacote>`) |
| Permissões | spatie/laravel-permission (perfis por órgão) |
| Auditoria (LGPD) | owen-it/laravel-auditing |
| Infra local | Docker Compose: app, queue, pgsql, redis, minio (S3), meilisearch, mailpit |

## Subindo o ambiente

Pré-requisito: apenas Docker.

```bash
cp .env.example .env
docker compose build
bin/composer install
bin/artisan key:generate
docker compose up -d
bin/artisan filament:assets && bin/artisan storage:link
bin/artisan dev:fresh          # recria banco central + schemas dos órgãos com dados demo
```

| URL | O que é | Login (dev) |
|---|---|---|
| http://localhost:8000/admin | Painel da **plataforma**: órgãos, domínios, licenças | `admin@plataforma.local` / `password` |
| http://demo.localhost:8000/app | Painel do **órgão** demo (white-label) | `admin@demo.local` / `password` (admin) · `tecnica@demo.local` / `password` (técnica do CRAS) |
| http://localhost:8025 | Mailpit (e-mails) | |
| http://localhost:9001 | Console MinIO | `minio` / `minio-secret` |

> Subdomínios `*.localhost` resolvem para 127.0.0.1 nos navegadores modernos.

Usuários do demo para o módulo de Educação (senha `password`):

| Usuário | Perfil | O que vê |
|---|---|---|
| `educacao@demo.local` | Gestora da educação | Toda a rede: cadastros, matrículas, relatórios, indicadores |
| `secretaria@demo.local` | Secretaria escolar | Só a EMEF central: matrículas, turmas, diário, refeições e consumo |
| `professora@demo.local` | Professora | Diário (regente do 4º ano A, Matemática no 9º ano A) |
| `nutricionista@demo.local` | Nutricionista (RT do PNAE) | Cardápios, estoque, compras, agricultura familiar |
| `transporte@demo.local` | Gestor do transporte escolar | Veículos e condutores da frota, rotas escolares |
| `frota@demo.local` | Gestor da frota | Toda a frota: veículos, condutores, rotas de todas as secretarias e viagens |

Usuários do demo para a Assistência Social (senha `password`):

| Usuário | Perfil | O que vê |
|---|---|---|
| `tecnica@demo.local` | Técnica de referência, CRAS Centro | Prontuários, atendimentos, encaminhamentos e visitas do CRAS Centro (família Silva) |
| `creas@demo.local` | Técnica de referência, CREAS | Só o CREAS: não abre o prontuário do CRAS; o relato dela não aparece para o CRAS |
| `recepcao@demo.local` | Recepção / cadastro | Acolhida, agenda de visitas e cadastro, sem prontuários nem relatos |
| `social@demo.local` | Gestão da assistência social | Toda a rede: territórios e indicadores, sem ler relatos sigilosos |
| `orientador@demo.local` | Orientador social (SCFV) | Só os grupos do SCFV: registra encontros e chamada, sem prontuários nem situações prioritárias |

Documentos oficiais em PDF trazem um código conferível sem login em `http://demo.localhost:8000/verificar`.

### Wrappers

- `bin/artisan …` roda o artisan no container `app`.
- `bin/composer …` roda o Composer na imagem da aplicação. Ele usa `--network host` porque, nesta máquina, o DNS da rede bridge do Docker falha. Pelo mesmo motivo o build também usa `network: host`.

## Arquitetura

```
schema public (central)              schema tenant_<id> (um por órgão)
├── tenants        (órgãos)          ├── users, roles, permissions
├── domains                          ├── unidades (secretarias, CRAS, escolas…)
├── tenant_modulos (licenças)        ├── audits (trilha do órgão)
├── users          (admins plataf.)  └── tabelas dos módulos (Modules/*/database/migrations)
└── audits
```

- **Identificação do órgão:** pelo domínio (`InitializeTenancyByDomain`). O painel `/admin` só responde nos domínios centrais (`CENTRAL_DOMAIN`). O painel `/app` só responde nos domínios dos órgãos.
- **Provisionamento:** `App\Actions\CriarOrgao` cria o tenant e o schema, roda as migrations do tenant, sincroniza permissões e perfis padrão (`App\Support\Modulos\Acesso`), cadastra o domínio e as licenças e cria o administrador.
- **White-label:** nome de exibição, cor primária e brasão ficam na coluna `data` do tenant e são aplicados pelo `AppPanelProvider`.
- **Licença de módulo:** o catálogo comercial fica em `config/modulos.php`, e a licença de cada órgão em `tenant_modulos`. Os resources de módulo usam o trait `App\Filament\Concerns\PertenceAModulo`. Sem licença ativa e vigente, o item some do menu e todas as ações retornam 403.
- **Funcionalidades contratáveis:** cada módulo é dividido em `recursos` no catálogo (ex.: Educação = núcleo + diário + transporte + alimentação). O núcleo (`obrigatorio`) vem sempre. Os demais são marcados por órgão no painel da plataforma e ficam em `tenant_modulos.recursos` (`null` = todos). `Modulos::habilitado('educacao.transporte')` controla telas, widgets, relatórios e documentos. Além disso, um `Gate::before` nega qualquer permissão de funcionalidade não contratada, inclusive ao administrador. Ao desligar, os dados são preservados; ao religar, tudo volta.
- **Censo Escolar (Educacenso):** a tela *Educação → Censo Escolar* usa `Modules\Educacao\Educacenso`. A `Coleta` reúne, por escola, as matrículas ativas na data de referência (padrão: última quarta-feira de maio), turmas, pessoas físicas, gestores e docências. A `Critica` antecipa os erros que o INEP recusaria e aponta onde corrigir. O `Gerador` monta o arquivo pelo leiaute do ano em `Modules/Educacao/resources/educacenso/leiautes/<ano>.php` (formato no README da pasta). O sistema guarda valores semânticos (`Support\Censo`, `Pessoa::DEFICIENCIAS`...), e o leiaute traz os códigos do INEP. **Ainda não há leiaute oficial transcrito**: sem ele, a tela confere as pendências mas não gera o arquivo.
- **Profissionais escolares:** papel de uma pessoa do cadastro único, com login opcional. A atribuição na turma (`edu_professor_turma`) é do profissional, com função (docente, auxiliar, intérprete...) e vínculo. O diário vale para o docente cujo profissional está ligado ao login.
- **Municípios do IBGE:** tabela central `municipios`, carregada de `database/data/municipios_ibge.csv` (API de localidades do IBGE), usada na naturalidade das pessoas.
- **Frota compartilhada:** o módulo Frota (`Modules/Frota`) guarda veículos, condutores, rotas recorrentes (`frota_rotas`, com `finalidade`) e viagens pontuais (agenda com checagem de choque de veículo e condutor). Os módulos consumidores penduram os seus dados nisso. A rota escolar, por exemplo, é uma rota da frota com finalidade `escolar`, mais a extensão `edu_rotas` (ano letivo, zona, poder público), as escolas e os alunos. O módulo registra a finalidade em `Modules\Frota\Support\Finalidades`. A rota aparece na visão geral da frota, mas só é editada no módulo dono. A funcionalidade `educacao.transporte` *inclui* `frota.cadastros` (campo `inclui` do catálogo): quem contrata só a Educação ganha veículos e condutores sem precisar do módulo Frota. A Saúde (TFD) deve seguir o mesmo caminho.
- **Assistência Social (SUAS):** as unidades são as do núcleo (`unidades.tipo` = `cras`, `creas` ou `centro_pop`), com território de abrangência (`soc_territorios`) que sugere o CRAS de referência pelo bairro da família. O Prontuário SUAS (`soc_prontuarios`, modelo do MDS) é um por família, com composição familiar, condições habitacionais e vulnerabilidades. Atendimentos, encaminhamentos e visitas ficam ligados à *família*, por isso o histórico anterior à abertura do prontuário também aparece. Sigilo: os registros são restritos às unidades do usuário (`social.rede.todas` libera a rede toda). O relato do atendimento é cifrado no banco (cast `encrypted`, com a `APP_KEY`), fica fora da trilha de auditoria e só é lido pela equipe técnica da unidade de origem e pelo autor. Toda abertura ou impressão de prontuário é registrada em `soc_acessos_prontuario`. Visitas domiciliares podem pedir veículo à Frota (viagem com finalidade `social`, veículo e condutor "a definir"), se o órgão tiver `frota.rotas`. Ao realizar a visita, ela vira atendimento. Encaminhamentos têm prazo de retorno, contrarreferência e ofício em PDF verificável. Com Educação contratada, o prontuário mostra as matrículas dos membros.
- **Acompanhamento familiar (PAIF/PAEFI):** `soc_acompanhamentos` guarda o plano (objetivos, data de reavaliação) e `soc_plano_acoes` as ações pactuadas com a família, a equipe ou a rede. A evolução são os atendimentos do tipo "acompanhamento familiar" ligados automaticamente ao plano em andamento na unidade. Há um acompanhamento em andamento por família e serviço (índice parcial). O desligamento registra motivo e parecer. O CREAS que acompanha uma família (PAEFI) passa a ver o prontuário dela, mesmo que a referência seja um CRAS. Violações de direitos (`soc_violacoes`, com relato cifrado) e medidas socioeducativas LA/PSC (`soc_medidas_socioeducativas`, com prazo, PIA e encerramento) ficam ligadas à família e aparecem no prontuário.
- **Alerta Educação → CRAS:** com `educacao.diario` contratado, o painel do SUAS lista os alunos do Bolsa Família abaixo da frequência mínima (`AlertaFrequenciaEscolar`). Cada unidade vê as famílias que referencia ou as do seu território, com atalhos para abrir o prontuário ou agendar busca ativa.
- **SCFV:** com a funcionalidade `assistencia-social.scfv`, os grupos (`soc_scfv_grupos`) são referenciados a um CRAS, com faixa etária da Tipificação, capacidade e execução direta ou por OSC. A inscrição (`soc_scfv_inscricoes`) valida idade, vaga e uma participação ativa por pessoa, e guarda as situações prioritárias da Res. CNAS 1/2013 com o documento que as comprova. O sistema sugere situações a partir de MSE e violações registradas no CREAS e da falta de matrícula na rede (Educação). Encontros e chamada ficam em `soc_scfv_encontros`/`soc_scfv_presencas`. O(a) orientador(a) social vê os grupos que conduz (mesmo de OSC) e não vê as situações prioritárias.
- **Benefícios eventuais:** com a funcionalidade `assistencia-social.beneficios`, os tipos (`soc_beneficio_tipos`) trazem modalidade (LOAS art. 22), forma (bem, serviço ou pecuniário), valor máximo e limite por família no período, conforme a lei municipal. O pedido (`soc_beneficios`) segue solicitação → parecer técnico → deferimento/indeferimento → entrega, com uma permissão por etapa (`social.beneficios.*`) e as regras em `AndamentoBeneficio`: só defere com parecer favorável, confere teto e limite de novo na concessão e não altera nem cancela depois da entrega. Motivo e parecer ficam cifrados e fora da auditoria. O recibo em PDF é registrado para verificação pública. O estoque dos bens fica para o Almoxarifado.
- **Perfis de acesso:** são editáveis pelo administrador do órgão em *Administração → Perfis de acesso* (`App\Models\Perfil`, que estende o `Role` do spatie com rótulo, descrição e módulo de origem). As permissões aparecem agrupadas por módulo e funcionalidade, e só as contratadas aparecem. Os perfis padrão do catálogo são criados uma única vez e nunca sobrescritos. O perfil `administrador` é protegido e sempre recebe todas as permissões. Depois de cada deploy que mexa no catálogo, rode `bin/artisan orgaos:sincronizar-acesso` (ou `... <id>` para um órgão).
- **Cadastro único:** pessoas e famílias são do núcleo e são reutilizadas por todos os módulos. Há detecção de possível duplicidade (nome + nascimento + mãe), que exige confirmação no formulário. O CPF é sempre gravado no formato com máscara e o NIS e o CNS só com dígitos. A composição familiar e o responsável familiar seguem o padrão do CadÚnico.
- **Exportação por órgão (portabilidade):** `bin/artisan orgao:exportar <id>` ou o botão "Exportar dados" no painel da plataforma, que roda em fila e notifica com link assinado válido por 24h. O pacote traz `dump.sql`, `csv/` (formato aberto), `dicionario.json`, `orgao.json`, `arquivos/` e o `.sha256`. Hash de senha e tokens nunca saem. Ver `App\Actions\ExportarOrgao`.
- **Auditoria:** os models do núcleo implementam `Auditable`. Senhas e tokens nunca são gravados. Ações feitas pelo console também são auditadas.

## Criando um módulo

```bash
bin/artisan module:make NomeDoModulo
```

Depois:
1. Remova `routes/`, `app/Http`, `resources/assets`, `vite.config.js` e `package.json`. A UI do módulo é feita em Filament.
2. Faça o provider estender `App\Support\Modulos\ModuloServiceProvider`. Assim as migrations não rodam no schema central.
3. Registre o módulo em `config/modulos.php`, com `pacote` apontando para o nome do módulo.
4. Coloque os resources em `Modules/<Pacote>/app/Filament/Resources`. Eles são descobertos automaticamente no painel `app`. Use `PertenceAModulo` com `$modulo = '<slug>'`.
5. Declare em `config/modulos.php` os `recursos` (funcionalidades, com as permissões e seus rótulos) e os `perfis` padrão do módulo. O seeder do módulo fica só para dados de referência.
6. Funcionalidade opcional: use `$modulo = '<slug>.<recurso>'` no resource ou `Modulos::habilitado('<slug>.<recurso>')` na tela.

## Testes

```bash
bin/artisan test
```

Os testes usam o banco `gestao_testing`, que é recriado a cada teste junto com os schemas dos órgãos. O trait `Tests\Concerns\RecriaBanco` se recusa a rodar em qualquer banco cujo nome não termine em `_testing`. A CI (GitHub Actions) roda Pint e os testes com PostgreSQL.

Para criar o banco de testes localmente (só uma vez):

```bash
docker compose exec pgsql psql -U gestao -d gestao -c "create database gestao_testing"
```

## Roadmap

O plano completo está em `docs/plano.md`. Resumo:

0. **Fundação** ✅: tenancy, painéis, núcleo (usuários, perfis, unidades, auditoria), cadastro único de pessoas e famílias, exportação de dados por órgão.
1. **Assistência Social (SUAS)**: incremento 1 ✅ com unidades e territórios, Prontuário SUAS, atendimentos individuais e coletivos, encaminhamentos com retorno, visitas domiciliares (com veículo da Frota), sigilo e registro de acesso. Incremento 2 ✅ com acompanhamento PAIF/PAEFI (plano, ações, evolução, desligamento), violações de direitos, medidas socioeducativas LA/PSC e o alerta de frequência escolar do Bolsa Família. Incremento 3 ✅ com o SCFV (grupos, inscrições, público prioritário, encontros e frequência). Incremento 4 ✅ com benefícios eventuais (tipos da lei municipal, limite por família, parecer técnico, concessão, entrega e recibo). Próximo: 5. RMA, indicadores e cofinanciamento. Depois: importação do CadÚnico, acolhimento institucional e Centro POP completo.
2. **Educação** ✅: escolas, anos letivos, turmas, alunos e matrículas (transferência, rematrícula, encerramento do ano); diário de classe (frequência, notas, pareceres, resultado final); documentos com verificação (declaração, boletim, ficha, histórico); relatórios e indicadores (inclui Bolsa Família); transporte escolar (sobre a Frota); alimentação escolar (PNAE); Censo Escolar 1ª etapa (pré-crítica e gerador por leiaute; profissionais e gestores). Falta: transcrever o leiaute oficial do INEP, a caracterização/infraestrutura da escola, a 2ª etapa (situação do aluno) e a importação do retorno com IDs INEP.
3. **Frota** (base) ✅: veículos, condutores, rotas por finalidade e viagens com agenda. Falta: abastecimento, manutenção, requisição de veículo pelas secretarias e custos.
4. Saúde (e-SUS/RNDS) · 5. Protocolo, Compras/PNCP, Almoxarifado, Patrimônio, Transparência · 6. Contabilidade SIAFIC, Folha/eSocial, Tributos.
