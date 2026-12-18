# 4. Assistência Social (SUAS)

Módulo para CRAS, CREAS e Centro POP. Ele cobre:

- o Prontuário SUAS (modelo do MDS);
- atendimentos individuais e coletivos;
- encaminhamentos para a rede, com controle de retorno;
- visitas domiciliares;
- acompanhamento familiar PAIF e PAEFI;
- violações de direitos;
- medidas socioeducativas em meio aberto (LA e PSC);
- Serviço de Convivência e Fortalecimento de Vínculos (SCFV): grupos, inscrições, público prioritário e frequência;
- benefícios eventuais: tipos da lei municipal, solicitação, parecer técnico, concessão e entrega com recibo.

Todas as telas ficam no grupo **Assistência Social** do menu.

![Menu e prontuário](img/social-prontuario-abas.png)

## 4.1 Perfis e sigilo

| Perfil | Para quem | O que pode |
|---|---|---|
| Técnico(a) de referência (SUAS) | Assistentes sociais e psicólogos(as) do CRAS/CREAS | Abrir e atualizar prontuários, registrar atendimentos, encaminhamentos e visitas, acompanhar famílias e ler os relatos da própria unidade. Nos benefícios eventuais: solicita, dá o parecer técnico e registra a entrega |
| Recepção / cadastro (SUAS) | Recepcionistas, cadastradores(as) | Registrar acolhidas, agendar visitas e cadastrar pessoas e famílias. Nos benefícios eventuais: solicita e registra a entrega. **Não** abre prontuários, lê relatos nem dá parecer |
| Coordenação de unidade (SUAS) | Coordenação do CRAS/CREAS | O mesmo da equipe técnica, mais os indicadores da unidade e todas as etapas dos benefícios eventuais, inclusive deferir e indeferir |
| Gestão da assistência social | Secretaria, vigilância socioassistencial | Toda a rede, territórios, indicadores, grupos do SCFV e tipos de benefício eventual. Defere e indefere os benefícios. **Não** lê relatos sigilosos |
| Orientador(a) social (SCFV) | Orientadores(as) sociais, inclusive de OSC parceira | Só os grupos do SCFV que conduz e os da sua unidade: registra encontros e chamada. **Não** abre prontuários nem vê as situações prioritárias |

Os perfis podem ser ajustados pelo administrador do órgão (ver [Administração do órgão](03-administracao.md#33-perfis-de-acesso)).

Regras de sigilo, aplicadas pelo sistema (dado pessoal sensível, LGPD art. 11):

- Cada usuário vê apenas os registros das **unidades às quais está vinculado** (lotação e unidades adicionais no cadastro do usuário). Só a permissão "Acessar todas as unidades da rede" amplia isso.
- O **relato** dos atendimentos e das violações é gravado **cifrado** no banco de dados. Ele não aparece na trilha de auditoria. Só o lê quem o escreveu e a equipe técnica da unidade onde foi registrado. Para os demais, o atendimento aparece na lista, mas o relato fica oculto ("Relato restrito à equipe da unidade de origem").
- A **situação que motiva o pedido** de benefício eventual e o **parecer técnico** também são gravados cifrados e ficam fora da trilha de auditoria. Só leem quem participa de alguma etapa do fluxo, nas unidades que pode ver.
- Toda **abertura e impressão** de prontuário é registrada (quem, quando, de qual IP). O registro aparece na aba **Registro de acessos** do prontuário.
- Um CREAS que acompanha uma família no PAEFI passa a ver o prontuário dela, mesmo que a unidade de referência seja um CRAS.

## 4.2 Unidades e territórios

As unidades (CRAS, CREAS, Centro POP) são cadastradas em **Administração → Unidades organizacionais**, com o tipo correspondente. Os usuários são vinculados a elas no cadastro de usuários.

Em **Assistência Social → Territórios**, a gestão informa os bairros, sítios e distritos que cada unidade atende. Ao abrir um prontuário, o sistema compara o bairro do endereço da família com essa lista e **sugere a unidade de referência**. A comparação ignora acentos e maiúsculas.

![Territórios](img/social-territorios.png)

## 4.3 Prontuário SUAS

Há **um prontuário por família**, numerado por ano (ex.: `0001/2026`). A família e as pessoas vêm do **Cadastro Único** do órgão (ver [Pessoas e famílias](03-administracao.md#35-pessoas-e-famílias)). Cadastre a família antes de abrir o prontuário.

![Lista de prontuários](img/social-prontuarios.png)

A lista mostra o técnico de referência e a data do último atendimento. Há filtros por situação, unidade, "sou o técnico de referência" e "sem atendimento há mais de 90 dias".

### Abrir um prontuário

1. Clique em **Abrir prontuário**.
2. Busque a família pelo número, pelo código do CadÚnico ou pelo nome do responsável. Famílias que já têm prontuário não aparecem.
3. Confira a **unidade de referência**, sugerida pelo território, e o **técnico(a) de referência**.
4. Informe a **forma de acesso** (demanda espontânea, busca ativa, encaminhamento...).
5. Preencha as **condições habitacionais** e marque as **vulnerabilidades** identificadas.
6. Salve. A composição familiar é copiada do Cadastro Único automaticamente.

![Abrir prontuário](img/social-prontuario-novo.png)

### Consultar o prontuário

A tela do prontuário reúne:

- identificação;
- renda per capita;
- data da última atualização do CadÚnico (em vermelho se tiver mais de 2 anos);
- endereço, moradia e vulnerabilidades;
- com o módulo Educação contratado, as **matrículas dos membros** na rede municipal.

![Prontuário](img/social-prontuario.png)

Na parte de baixo ficam as abas:

- **Composição familiar**: a situação de cada membro (escolaridade, trabalho, renda, benefícios, gestante, cuidados de saúde). Clique em **Situação** para editar. O botão **Atualizar composição** inclui quem entrou na família no Cadastro Único e marca quem saiu.
- **Acompanhamento PAIF/PAEFI**: os planos de acompanhamento da família. O botão **Iniciar acompanhamento** abre um novo plano.
- **Atendimentos**, **Encaminhamentos** e **Visitas domiciliares**: o histórico da família, inclusive o anterior à abertura do prontuário.
- **Violações de direitos** e **Medidas socioeducativas**.
- **SCFV**: os membros da família nos grupos de convivência, com a frequência (ver [4.11](#411-serviço-de-convivência-scfv)).
- **Benefícios eventuais**: os pedidos de qualquer membro da família e a situação de cada um (ver [4.12](#412-benefícios-eventuais)). Só para quem participa do fluxo do benefício.
- **Registro de acessos**: quem leu ou imprimiu o prontuário. Visível para quem gerencia prontuários.

Botões do topo:

- **Novo atendimento**: já vem com o responsável familiar preenchido.
- **Imprimir**: gera o PDF sigiloso.
- **Arquivar**: pede o motivo (ex.: mudança de município). O prontuário pode ser **reativado** depois.

![Prontuário em PDF](img/pdf-social-prontuario.png)

## 4.4 Atendimentos

Em **Atendimentos → Registrar atendimento**:

1. Busque a **pessoa atendida** por nome, CPF ou NIS. Se ela não estiver no Cadastro Único, cadastre-a antes em **Pessoas**.
2. Informe a data e hora, a **unidade**, o **tipo** e a **forma**:
   - tipos: acolhida, particularizado, acompanhamento familiar ou orientação;
   - formas: presencial, visita domiciliar, busca ativa ou remoto.
3. Escolha o **serviço**. A lista depende do tipo de unidade: PAIF, SCFV e CadÚnico no CRAS; PAEFI, MSE e abordagem social no CREAS.
4. Marque as **demandas** apresentadas.
5. Escreva o **relato**, que é sigiloso. O campo só aparece para a equipe técnica.
6. Se for o caso, adicione **encaminhamentos** no próprio atendimento.

![Registrar atendimento](img/social-atendimento-novo.png)

O atendimento fica ligado à família e ao prontuário automaticamente. Atendimentos do tipo **acompanhamento familiar** entram na evolução do plano PAIF/PAEFI em andamento na unidade.

Para a **recepção**, o formulário é o mesmo, mas sem o campo de relato:

![Atendimento pela recepção](img/social-recepcao-atendimento.png)

Na lista, o botão **Relato** abre o texto em uma janela, para quem tem permissão de lê-lo. A leitura fica registrada no prontuário. Um atendimento só é editado por quem o registrou ou pela gestão. Atendimentos não são excluídos: corrija o registro.

![Atendimentos](img/social-atendimentos.png)

### Atividades coletivas

Grupos e oficinas com famílias, palestras e campanhas são registrados em **Atividades coletivas**. Informe a unidade, a data, o tipo, o serviço e o tema. Inclua os **participantes cadastrados** (busca no Cadastro Único) e o número de **participantes sem cadastro**.

![Atividades coletivas](img/social-atividades.png)

## 4.5 Encaminhamentos

Cada encaminhamento tem:

- área (saúde, educação, INSS/BPC, Conselho Tutelar...);
- destino: uma unidade do próprio órgão ou um serviço externo;
- motivo;
- **prazo para retorno**, que por padrão é de 30 dias.

O menu mostra quantos estão com o **prazo vencido**.

![Encaminhamentos](img/social-encaminhamentos.png)

- **Ofício**: gera o ofício de encaminhamento em PDF, com a parte destacável de contrarreferência e o código de verificação.
- **Registrar retorno**: informe se a pessoa foi atendida, a data e o retorno recebido.

![Registrar retorno](img/social-encaminhamento-retorno.png)

![Ofício de encaminhamento](img/pdf-social-encaminhamento.png)

## 4.6 Visitas domiciliares

Em **Visitas domiciliares → Agendar visita**:

1. Informe a família, a unidade, a data e hora, o objetivo e os técnicos(as).
2. Se o órgão usa a agenda de viagens da **Frota**, ligue **Solicitar veículo à Frota** e informe a duração prevista. O pedido entra na agenda da Frota com veículo e condutor "a definir". O setor de frota faz a escala.

![Agendar visita](img/social-visita-nova.png)

Na lista de visitas:

- **Registrar visita**: informe quando foi realizada, a pessoa de referência, o tipo, o serviço, as demandas e o relato. A visita vira um **atendimento** com forma "visita domiciliar".
- **Não realizada**: registre o motivo (ex.: família ausente).
- **Pedir veículo**: para visitas agendadas sem veículo.
- **Cancelar**: se havia viagem pedida à Frota e ainda agendada, ela também é cancelada.

![Visitas](img/social-visitas.png)

![Registrar visita](img/social-visita-registrar.png)

## 4.7 Acompanhamento familiar (PAIF/PAEFI)

O acompanhamento é o trabalho continuado com a família: **PAIF** no CRAS e **PAEFI** no CREAS. Ele parte de um **plano** pactuado com a família.

Para iniciar, use **Acompanhamentos familiares → Iniciar acompanhamento**, ou a aba do prontuário:

1. Escolha o prontuário. O CREAS pode iniciar o PAEFI de famílias referenciadas em um CRAS.
2. Informe a unidade. O serviço (PAIF ou PAEFI) é sugerido pelo tipo da unidade.
3. Informe o técnico(a) responsável, o início e a **data de reavaliação** do plano.
4. Escreva os **objetivos** do acompanhamento.
5. Liste as **ações pactuadas**, cada uma com responsável (família, equipe ou rede), prazo e situação.

Cada família tem **um acompanhamento em andamento por serviço**.

![Acompanhamentos](img/social-acompanhamentos.png)

Na tela do acompanhamento:

- Atualize a situação das ações conforme forem cumpridas.
- A aba **Evolução** lista os atendimentos do tipo "acompanhamento familiar" registrados para a família nessa unidade. Use **Registrar atendimento**, que já abre o formulário com esse tipo.
- **Desligar**: encerra o acompanhamento com data, motivo (superação, mudança, recusa...) e parecer técnico.

![Plano de acompanhamento](img/social-acompanhamento.png)

A lista destaca as reavaliações vencidas e mostra quantas ações estão pendentes.

## 4.8 Violações de direitos

Em **Violações de direitos → Registrar violação**, informe:

- a pessoa em situação de violação;
- a unidade;
- a data do conhecimento;
- a **origem** (Conselho Tutelar, Disque 100, Ministério Público...);
- o vínculo do(a) autor(a);
- os **tipos de violação** (pode marcar mais de um);
- o acompanhamento PAEFI vinculado, se houver;
- o relato sigiloso.

A lista mostra o **público prioritário** (criança/adolescente, pessoa idosa, mulher, pessoa com deficiência), calculado pela idade, sexo e deficiência da pessoa. **Encerrar** finaliza o caso.

![Violações de direitos](img/social-violacoes.png)

## 4.9 Medidas socioeducativas (LA/PSC)

Em **Medidas socioeducativas → Registrar medida**, informe:

- o adolescente;
- a medida (LA ou PSC);
- o prazo em meses: a LA tem no mínimo 6 e a PSC no máximo 6;
- o processo e o juízo;
- a data da determinação;
- o início do cumprimento;
- a data do **PIA**;
- na PSC, as horas semanais (até 8) e o local.

Ao informar o início, a medida passa para "em cumprimento". A lista destaca:

- o **término previsto**, em amarelo nos últimos 30 dias;
- o **PIA atrasado**: mais de 15 dias de cumprimento sem PIA (Lei 12.594/2012, art. 56).

**Encerrar** registra o resultado: cumprida, descumprida ou extinta/transferida.

![Medidas socioeducativas](img/social-medidas.png)

## 4.10 Painel e alerta da Educação

No **Painel de Controle**, a equipe vê os indicadores do mês:

- atendimentos, famílias e acolhidas;
- prontuários ativos e novos;
- famílias em acompanhamento (PAIF, PAEFI, MSE);
- encaminhamentos aguardando retorno;
- visitas dos próximos 7 dias;
- com o SCFV contratado, participantes e vagas dos grupos e o público prioritário em relação à meta de 50% da capacidade;
- com os benefícios eventuais contratados, os pedidos em andamento (em análise e a entregar) e o que foi concedido no mês.

Com o diário de classe da **Educação** contratado, o painel também lista os **alunos do Bolsa Família com frequência abaixo do mínimo**, que estão em risco de descumprir a condicionalidade. Cada unidade vê as famílias que referencia, ou as do seu território quando a família ainda não tem prontuário. Os atalhos são:

- **Prontuário**: abre o prontuário da família.
- **Abrir prontuário**: abre o formulário de prontuário com a família selecionada.
- **Busca ativa**: abre a agenda de visita com o objetivo preenchido.

![Painel da Assistência Social](img/social-painel.png)

A gestão da assistência social (perfil *Gestão da assistência social*) vê os mesmos indicadores somados para toda a rede.

![Painel da gestão da assistência social](img/social-gestao-painel.png)

## 4.11 Serviço de Convivência (SCFV)

O SCFV é uma funcionalidade licenciada à parte. As telas ficam em **Assistência Social → Grupos do SCFV**.

### Grupos

Em **Novo grupo**, informe:

- nome, CRAS de referência e **faixa etária** da Tipificação Nacional: até 6 anos, 6 a 15, 15 a 17, 18 a 29, 30 a 59, 60 anos ou mais, ou intergeracional (sem limite de idade);
- capacidade (número de vagas);
- execução: deixe **Executado por** vazio quando o próprio CRAS executa, ou informe a OSC parceira;
- local, dias e horário dos encontros;
- orientador(a) social e técnico(a) de referência do CRAS.

A lista mostra a ocupação (participantes/vagas) e o percentual de público prioritário de cada grupo.

![Grupos do SCFV](img/social-scfv-grupos.png)

Na tela do grupo ficam as abas **Participantes** e **Encontros e frequência**. O botão **Imprimir** gera a frequência do mês e a relação de participantes.

![Grupo do SCFV com os participantes](img/social-scfv-grupo.png)

### Inscrever participantes

Em **Participantes → Inscrever participante**, busque a pessoa no Cadastro Único e informe a data e a forma de acesso. O sistema confere:

- se a idade na data da inscrição cabe na faixa do grupo;
- se há vaga;
- se a pessoa já participa de outro grupo. Ela só pode estar em um grupo por vez, para não ser contada duas vezes. Para trocar de grupo, desligue-a do atual com o motivo *Transferência para outro grupo*.

Em **Situações prioritárias** marque as situações da Resolução CNAS nº 1/2013 que se aplicam, como trabalho infantil, vivência de violência, medida socioeducativa ou isolamento. Com alguma situação marcada, é obrigatório informar o **documento técnico que comprova** (ex.: relatório do CREAS, guia do Conselho Tutelar).

Ao escolher a pessoa, o sistema já marca as situações que encontra nos próprios registros e mostra a origem de cada uma:

- medida socioeducativa em cumprimento (ou já encerrada, como egresso) no CREAS;
- violação de direitos ativa (trabalho infantil, violência ou negligência, abuso ou exploração sexual, criança em situação de rua);
- criança ou adolescente de 6 a 17 anos sem matrícula ativa na rede municipal, com o módulo Educação contratado. Confirme se a pessoa não estuda na rede estadual ou privada.

As sugestões precisam ser confirmadas pela técnica antes de salvar.

![Inscrever participante](img/social-scfv-inscrever.png)

O botão **Desligar** encerra a participação com data e motivo: mudança de faixa etária, transferência, desistência, infrequência, mudança de endereço, óbito ou outro. O histórico continua no grupo (filtro *Situação*) e no prontuário da família.

### Encontros e frequência

Em **Encontros e frequência → Registrar encontro**, informe a data, o tema ou atividade e o registro do encontro. A chamada já vem com todos os inscritos na data marcados como presentes: desmarque os ausentes e clique em **Salvar chamada**. **Corrigir chamada** reabre um encontro já registrado. Não é possível registrar data futura nem dois encontros do grupo na mesma data.

![Registrar encontro](img/social-scfv-encontro.png)

Na aba **Participantes**, a coluna **Frequência** mostra o percentual de presença de cada um. Com 3 faltas seguidas aparece o aviso *contatar a família*, para a equipe fazer a busca ativa.

O(a) orientador(a) social registra os encontros dos grupos que conduz, mesmo que trabalhe numa OSC e não esteja lotado(a) no CRAS. Ele(a) vê apenas se o participante é ou não do público prioritário, sem as situações, que são dados sensíveis.

### Documentos

- **Frequência do mês**: participantes × encontros do mês (P, F), percentual de presença e os temas trabalhados. O público prioritário aparece marcado com asterisco.
- **Relação de participantes (SISC)**: nome, nascimento, NIS, CPF, data e forma de acesso, situações prioritárias e comprovação, para conferência e lançamento no SISC. Só para quem gerencia o SCFV.

![Frequência mensal do grupo](img/pdf-social-scfv-frequencia.png)

## 4.12 Benefícios eventuais

Os benefícios eventuais (LOAS, art. 22, e Decreto 6.307/2007) são prestações temporárias para famílias em vulnerabilidade. A lei prevê quatro modalidades: **natalidade**, **funeral**, **vulnerabilidade temporária** e **calamidade pública**. Cada município define em lei os seus tipos, valores e limites, por isso o sistema deixa isso em cadastro. É uma funcionalidade licenciada à parte.

O estoque de bens (cestas, enxovais) **não** é controlado aqui: o pedido registra o item concedido, e a baixa no estoque virá com o módulo Almoxarifado.

### Tipos de benefício

Em **Assistência Social → Tipos de benefício** (perfil de gestão), cadastre o que a lei municipal institui:

- nome, **modalidade** e **forma de concessão**: bem de consumo, serviço ou pecuniário (em dinheiro);
- base legal (lei ou decreto municipal) e documentos exigidos;
- **valor máximo**, se a lei fixa teto;
- **limite por família**: quantas concessões no período, em meses (ex.: 3 cestas básicas a cada 12 meses).

Em vez de excluir um tipo, desmarque **Em vigor**: o histórico das concessões é mantido e novos pedidos deixam de aceitá-lo.

![Tipos de benefício](img/social-beneficio-tipos.png)

### Fluxo

Cada pedido passa por etapas, e cada etapa exige uma permissão própria:

1. **Solicitação**: recepção, técnica ou coordenação.
2. **Parecer técnico**: favorável ou desfavorável, com fundamentação. Técnica ou coordenação. Enquanto não há decisão, o parecer pode ser refeito.
3. **Decisão**: **Deferir** ou **Indeferir**. Coordenação ou gestão. Só se defere com parecer **favorável**. Indeferir exige justificativa.
4. **Entrega**: registra a data e quem recebeu. Depois dela o sistema emite o **recibo** em PDF.

Um pedido pode ser **cancelado** (com justificativa) até a entrega. Depois de entregue, o registro não muda.

A lista mostra por padrão os pedidos **aguardando alguma etapa**, e o menu exibe a quantidade deles. Cada linha só oferece as ações que o seu perfil pode fazer naquele momento. O botão **Visualizar** mostra o pedido completo, com parecer, decisão e entrega.

![Lista de benefícios eventuais](img/social-beneficios.png)

### Registrar a solicitação

Em **Registrar solicitação**, busque o(a) requerente no Cadastro Único, escolha o benefício e descreva a situação que motiva o pedido. Conforme a forma do tipo, o sistema pede o **bem ou serviço** e a quantidade, ou o **valor** solicitado. Abaixo do campo *Benefício* aparecem as regras do tipo (valor máximo e limite por família).

![Registrar solicitação](img/social-beneficio-solicitar.png)

O sistema recusa o pedido, com a mensagem no próprio campo, quando:

- o tipo está fora de vigor;
- falta o item (bem ou serviço) ou o valor (pecuniário);
- o valor passa do máximo do tipo;
- a **família já atingiu o limite** do tipo no período. Contam as concessões (deferidas ou entregues), que somam entre todos os membros da família. Pedidos indeferidos ou cancelados não contam. Para quem não tem família no cadastro, o limite vale para a própria pessoa.

### Parecer técnico

**Parecer técnico** mostra a situação relatada. Escolha *Favorável* ou *Desfavorável* e fundamente a avaliação da vulnerabilidade e o enquadramento nos critérios.

![Parecer técnico](img/social-beneficio-parecer.png)

### Deferir, indeferir e entregar

**Deferir** pede o valor concedido (e, para bens e serviços, o item e a quantidade, que quem decide pode ajustar). O sistema confere de novo o valor máximo e o limite por família, porque outros pedidos podem ter sido concedidos desde a solicitação.

![Deferir](img/social-beneficio-deferir.png)

**Registrar entrega** pede a data (não pode ser futura nem anterior à concessão) e **quem recebeu**, com o documento. O nome e o CPF do requerente já vêm preenchidos, para o caso de ele(a) mesmo(a) receber.

![Registrar entrega](img/social-beneficio-entregar.png)

### Recibo

Depois da entrega aparece o botão **Recibo**. O PDF traz o benefício, o que foi concedido, as datas, a base legal e os campos de assinatura de quem recebeu e de quem entregou. É um documento oficial, com **código de verificação** (ver [Documentos](07-documentos.md)).

![Recibo de benefício eventual](img/pdf-social-beneficio-recibo.png)
