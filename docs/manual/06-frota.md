# 6. Frota

O módulo de Frota é compartilhado por todas as secretarias do órgão. Ele reúne:

- veículos (próprios, locados, terceirizados ou cedidos);
- condutores e a validade dos documentos deles;
- rotas recorrentes, com a finalidade de cada uma;
- viagens: agenda, conclusão com hodômetro e cancelamento.

Outros módulos usam a frota sem duplicar cadastros. A Educação monta as rotas escolares com estes veículos e condutores ([5.8](05-educacao.md#58-transporte-escolar)). A Assistência Social pede veículo para visitas domiciliares ([4.6](04-assistencia-social.md#46-visitas-domiciliares)).

As telas ficam no grupo **Frota** do menu.

## 6.1 Perfil

| Perfil | Para quem | O que pode |
|---|---|---|
| Gestor(a) da frota | Setor de transportes / garagem | Veículos, condutores, rotas e viagens de todas as secretarias |

O perfil de transporte escolar da Educação também gerencia veículos e condutores. Quem tem só a permissão "Consultar a frota, rotas e viagens" vê as telas sem poder alterar.

## 6.2 Veículos

Em **Frota → Veículos**, cadastre:

- placa, Renavam, tipo (automóvel, van, micro-ônibus, ônibus, ambulância, caminhão, embarcação...), marca/modelo e ano de fabricação;
- número de lugares e se é acessível (PcD);
- propriedade: próprio, locado, serviço terceirizado (com condutor) ou cedido/convênio. Para locados e terceirizados, informe a empresa;
- lotação: a unidade responsável pelo veículo;
- **vistoria válida até**. A lista destaca em vermelho a vistoria vencida ou não informada.

A capacidade do veículo limita os passageiros das viagens e os alunos das rotas escolares.

![Veículos](img/frota-veiculos.png)

## 6.3 Condutores

Em **Frota → Condutores**, cadastre nome, CPF, telefone, vínculo (servidor ou terceirizado), número, categoria e validade da CNH e, para quem dirige no transporte escolar, a validade do curso específico.

A coluna **Situação** mostra *Regular* ou as pendências, como *CNH vencida ou não informada*. Nas rotas escolares, o sistema também confere a categoria D ou E e o curso de transporte escolar.

![Condutores](img/frota-condutores.png)

## 6.4 Rotas

Em **Frota → Rotas** ficam os trajetos recorrentes de todas as secretarias: código, nome, finalidade, secretaria/unidade responsável, veículo, condutor, turno, dias da semana e km por dia.

A **finalidade** diz para que serve a rota: administrativa, saúde, assistência social, serviços urbanos e obras, outra, ou **escolar**. As rotas escolares pertencem ao módulo de Educação. Elas aparecem nesta lista para a garagem ter a visão de toda a frota, mas são editadas em **Educação · Transporte → Rotas escolares**, onde estão as regras de alunos, escolas e lotação. Ao abrir uma delas pela Frota, o sistema leva para a tela da Educação (se o usuário tiver permissão).

![Rotas de todas as secretarias](img/frota-rotas.png)

![Cadastro de rota](img/frota-rota.png)

## 6.5 Viagens

Em **Frota → Viagens**, o botão **Agendar viagem** registra uma viagem eventual:

- finalidade, unidade solicitante e motivo;
- origem, destino, saída e retorno previsto;
- número de passageiros;
- veículo e condutor;
- hodômetro na saída e no retorno (pode ser preenchido depois).

![Agendar viagem](img/frota-viagem-nova.png)

Ao salvar, o sistema confere:

- o retorno precisa ser depois da saída;
- os passageiros não podem passar da capacidade do veículo;
- **choque de agenda**: o veículo ou o condutor não podem estar em outra viagem não cancelada no mesmo horário. A mensagem informa a viagem que conflita (destino e horário).

Na lista, cada viagem agendada tem os botões:

- **Concluir**: pede o hodômetro de saída e de retorno (o de retorno não pode ser menor). A viagem passa a *Realizada* e a coluna **Km** mostra a distância rodada.
- **Cancelar**: a viagem passa a *Cancelada* e libera o veículo e o condutor.

O filtro **Próximas** mostra as viagens agendadas que ainda não terminaram.

![Viagens](img/frota-viagens.png)

### Pedidos de outras secretarias

Quando a equipe do CRAS/CREAS pede veículo para uma visita domiciliar, a viagem chega à Frota com finalidade *Assistência social*, a unidade solicitante e o veículo e o condutor **A definir** (em destaque na lista). A garagem edita a viagem e escolhe o veículo e o condutor. As regras de choque de agenda valem normalmente. Se a visita for cancelada no módulo social, a viagem também é cancelada.
