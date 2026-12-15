# Plataforma de Gestão Pública: SaaS white-label, multi-tenant e modular

## Contexto
O objetivo é construir uma plataforma SaaS white-label e multi-tenant para órgãos públicos (municípios, secretarias, autarquias, órgãos estaduais) e disputar licitações de **licenciamento de uso**. O núcleo (login, usuários, perfis, auditoria, protocolo, documentos) é compartilhado. Os módulos verticais (assistência social, educação, saúde, contabilidade...) são habilitados por tenant, conforme o contrato.
Restrições definidas: **dev solo + IA**, domina **TypeScript/NestJS e PHP/Laravel**, **construir do zero** (OSS só como referência de domínio), entrada pelo nicho **assistência social**, depois **educação/saúde**.
Diretório `/home/luan/gestao-publica` está vazio (greenfield).

## Achados da pesquisa (resumo)
**Mercado (fechado e fragmentado):** Betha (~800 municípios, 22 estados, R$300 mi em contratos), IPM (Atende.Net), Elotech, Fiorilli, Govbr, Thema, Tecnosweb (câmaras), Infisc (fiscal). Os editais pedem "solução integrada" com dezenas de módulos, **prova de conceito (PoC)** e **atestados de capacidade técnica**. Por isso a entrada direta no ERP completo é inviável no início.
**Open source relevante:**
- **e-Cidade** (DBSeller, Portal do Software Público): ~40 módulos, PHP legado, GPL. Em 2025 passou a ser distribuído via Git. Serve como **referência de domínio** (tabelas, fluxos), não como base.
- **i-Educar** (Portabilis, GPL, Laravel): gestão escolar com Educacenso. É concorrente gratuito e referência para o módulo Educação.
- **e-SUS APS** (Ministério da Saúde, gratuito): já cobre a atenção básica. O módulo de saúde deve **integrar/complementar** (regulação, farmácia, TFD, agendamento), não substituir.
- **Frappe/ERPNext, Odoo**: multi-site, porém a contabilidade é empresarial (não segue PCASP/MCASP nem empenho→liquidação→pagamento). Não compensa.
**Marcos regulatórios que o produto precisa atender:**
- SIAFIC (Dec. 10.540/2020, alterado pelo Dec. 11.644/2023), MSC/SICONFI e layouts dos TCEs (ex.: SIM do TCE-CE, AUDESP-SP, SIM-AM-PR). Valem na fase de contabilidade.
- Lei 14.133 + **PNCP via API REST** (municípios ≤20 mil hab. têm prazo até abr/2027), uma oportunidade para o módulo Compras.
- LGPD (trilha de auditoria, perfis), eMAG/acessibilidade (transparência), LAI, hospedagem em data center no Brasil, eSocial/EFD-Reinf (folha, fase futura).

## Abordagem recomendada

### Stack (otimizada para dev solo)
- **Laravel 12 + Filament 4** (painéis admin/CRUD gerados, multi-tenancy nativa no painel, tabelas, forms, relatórios). Para um dev solo, é a stack que produz a maior área de CRUD por hora. NestJS fica como opção para APIs/integrações isoladas no futuro.
- **PostgreSQL 16**, com isolamento **schema-per-tenant** via `stancl/tenancy` (exigência de "dados individualizados por secretaria/autarquia", facilita migração/exportação de um órgão). Um schema `central` guarda tenants, planos, módulos e domínios.
- **Modularização**: `nwidart/laravel-modules` (ou estrutura própria `modules/<Modulo>`). Cada módulo tem migrations, policies, recursos Filament e o seu manifesto (`module.json`: nome, dependências, permissões).
- **Habilitação por tenant**: tabela `tenant_modules`. Middleware/Filament `canAccess()` checa se o módulo está licenciado.
- **White-label**: por tenant, domínio/subdomínio, brasão, cores e nome do órgão (tema Filament dinâmico + cabeçalho de relatórios).
- Redis (filas/cache), Horizon, MinIO/S3 (documentos), Meilisearch (busca), Docker Compose → depois k8s/VPS em data center BR.
- Auth: login + 2FA, **gov.br (OIDC)** como opcional, RBAC com `spatie/laravel-permission` (escopo por tenant + unidade/secretaria), auditoria com `owen-it/laravel-auditing` (LGPD).
- Relatórios PDF (Browsershot/Snappy) e painéis/BI (Filament widgets e, mais tarde, Metabase embutido).
- Testes: Pest. CI: GitHub Actions.

### Arquitetura de módulos
```
core/            Tenancy, Usuários, Perfis/Permissões, Unidades Organizacionais, Auditoria,
                 Parâmetros, White-label, Notificações, Anexos/Documentos, Pessoas (cadastro único)
shared/          Protocolo/Processo Eletrônico, Assinatura (ICP-Brasil, fase 2), Portal Transparência
modules/
  AssistenciaSocial  (MVP)
  Educacao           (fase 2)
  Saude              (fase 3)
  Compras/Contratos/PCA + PNCP, Almoxarifado, Patrimônio, Frota (fase 4)
  Contabilidade SIAFIC, Folha/eSocial, Tributos (fase 5+)
```
O **cadastro único de Pessoas/Famílias** fica no core e é reutilizado por Social, Educação (aluno/responsável) e Saúde (paciente). Esse é o diferencial de "ambiente integrado" que os editais pedem.

### Fases
**Fase 0 – Fundação (≈4-6 semanas)**
Repositório e Docker, tenancy schema-per-tenant, painel central (cadastro de órgão, módulos licenciados, domínio, tema), core (usuários, RBAC, unidades, auditoria, pessoas/endereços com CEP/IBGE), seeders de demo, CI.

**Fase 1 – Assistência Social / SUAS (MVP, ≈8-10 semanas)**. Cobre o edital 4:
- Cadastro de pessoas/famílias (composição familiar, NIS/CadÚnico, importação do CadÚnico via arquivo).
- Unidades CRAS/CREAS/Centro POP. Atendimentos, encaminhamentos, visitas, **Prontuário SUAS**, PAIF/PAEFI, SCFV.
- Benefícios eventuais (concessão e entrega), violações de direitos (notificação/acompanhamento).
- **RMA** (Registro Mensal de Atendimentos, padrão MDS) gerado automaticamente.
- Gestão financeira dos programas (fontes municipal/estadual/federal, entradas e saídas).
- Painéis e indicadores, trilha de auditoria, perfis diferenciados, relatórios.
- Gestão contratual: registro de ocorrências/chamados (exigido no edital).
→ Usar um **município piloto** (mesmo gratuito ou por dispensa de valor baixo) para obter o **primeiro atestado de capacidade técnica**.

**Fase 2 – Educação (≈10-12 semanas)**: escolas, matrícula/rematrícula, turmas, diário de classe web, frequência, notas/boletim, histórico, **exportação Educacenso (INEP)**, transporte escolar, merenda/PNAE, app/portal do responsável. Diferencial frente ao i-Educar: integração com Social (Bolsa Família/condicionalidade de frequência) e o SaaS gerenciado.

**Fase 3 – Saúde (≈12+ semanas)**: agendamento/regulação, TFD, farmácia (BNAFAR/Hórus), vigilância. Integração com **e-SUS APS/RNDS** e exportação BPA/SIA. Dados sensíveis: reforçar LGPD (criptografia de campos, logs de acesso a prontuário).

**Fase 4+**: Protocolo/Processo eletrônico completo, Compras/Contratos/PCA + PNCP, Almoxarifado, Patrimônio, Frota, Transparência (LAI/eMAG). Por último Contabilidade SIAFIC, Folha/eSocial e Tributos (exigem especialista contábil e layouts por TCE).

### Preparação para licitação (paralelo ao dev)
- Montar uma **matriz de requisitos**: coletar 20-30 TRs reais (PNCP/portais municipais) por módulo, transformar em checklist e usar como backlog. O objetivo é passar na PoC (normalmente ≥90-95% dos requisitos).
- Ambiente de demonstração permanente com dados fictícios.
- Empresa com CNAE de licenciamento de software e enquadramento ME/EPP (benefícios da LC 123 em licitações). Cadastro no SICAF/portais.
- Documentar SLA, plano de implantação, migração e treinamento, porque os editais cobram esses serviços.

## Infraestrutura e hospedagem
- **Padrão: SaaS em infraestrutura própria (sua)**. É o modelo mais comum hoje em municípios pequenos e médios. Os editais já falam em "web/SaaS" e em "hospedagem e armazenamento em data center" como serviço da contratada.
- Exigências típicas dos TRs: data center no Brasil (às vezes Tier III ou certificado), SLA de disponibilidade (≈99%), backup diário com retenção e teste de restauração, HTTPS, logs de acesso, e **entrega da base de dados em formato aberto ao fim do contrato** (portabilidade/LGPD).
- Exceções: capitais, estados e órgãos com empresa de TI própria (Procempa, Prodam, Celepar etc.) às vezes exigem instalação no ambiente deles.
- **Decisão de projeto:** a infraestrutura principal é única e multi-tenant. O mesmo código também precisa subir em **modo single-tenant/on-premise** via Docker Compose ou Helm, com configuração por variáveis de ambiente e sem dependência obrigatória de serviço gerenciado de nuvem (S3 compatível via MinIO). Assim nenhum edital fica de fora.
- Fase 0 inclui: provedor com região BR (ex.: AWS sa-east-1, Magalu Cloud, Locaweb, OCI São Paulo), backups automatizados com teste de restore, monitoramento (Uptime/Grafana) e rotina de **exportação completa por tenant** (dump do schema + anexos).

## Primeiros arquivos/estrutura a criar (fase 0)
- `docker-compose.yml` (app, pgsql, redis, minio, meilisearch, mailpit)
- `config/tenancy.php`, `app/Models/Tenant.php`, `database/migrations/central/*`, `database/migrations/tenant/*`
- `app/Providers/Filament/CentralPanelProvider.php` (gestão de órgãos) e `TenantPanelProvider.php` (painel do órgão)
- `modules/Core/...`, `modules/AssistenciaSocial/...` com `module.json`
- `docs/requisitos/` (matriz de requisitos extraída dos editais)

## Verificação
- `docker compose up` → criar 2 tenants pelo painel central com módulos diferentes. Confirmar isolamento: usuário do tenant A não vê dados do B, e módulo não licenciado fica inacessível (testes Pest de feature).
- Testes de tenancy (schemas criados/migrados), RBAC e auditoria (toda alteração gera log).
- MVP Social: fluxo completo família → atendimento → encaminhamento → benefício → RMA mensal batendo com os lançamentos.
- Rodar a matriz de requisitos como checklist de PoC antes de cada licitação.

## Pós-aprovação
- Salvar em memória do projeto: perfil (dev solo, TS/Laravel), decisão "construir do zero", ordem de módulos (Social → Educação → Saúde).
