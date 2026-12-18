# 5. Educação (gestão escolar)

O módulo é para a Secretaria de Educação e as escolas da rede. Ele cobre:

- cadastros da rede (escolas, anos letivos, séries e componentes curriculares);
- turmas, alunos, profissionais e matrículas;
- diário de classe: frequência, notas e pareceres, rendimento e resultado final;
- documentos escolares (declaração, boletim, ficha do aluno, histórico) e relatórios;
- conferência e geração do Censo Escolar (Educacenso);
- transporte escolar, apoiado no módulo de [Frota](06-frota.md);
- alimentação escolar (PNAE): cardápios, estoque, refeições servidas e agricultura familiar.

As telas ficam nos grupos **Educação**, **Educação · Configuração**, **Educação · Transporte** e **Educação · Alimentação** do menu. O diário, o transporte e a alimentação são funcionalidades licenciadas à parte. Se o órgão não as contratou, as telas correspondentes não aparecem.

![Painel com os indicadores da Educação](img/edu-painel.png)

## 5.1 Perfis

| Perfil | Para quem | O que pode |
|---|---|---|
| Gestor(a) da educação | Secretaria de Educação | Toda a rede: cadastros, turmas, matrículas, diário, relatórios, Censo, transporte e alimentação |
| Secretaria escolar | Secretaria da escola | Matrículas, turmas, diário e refeições das escolas da sua unidade |
| Professor(a) | Docentes | Diário (frequência e notas) apenas das turmas e componentes atribuídos a ele(a) |
| Nutricionista (RT do PNAE) | Responsável técnico(a) da alimentação | Cardápios, estoque, fornecedores e refeições de toda a rede |
| Gestor(a) do transporte escolar | Setor de transporte | Veículos, condutores, rotas escolares e alunos transportados |

O usuário vê só as escolas das unidades em que está lotado. A permissão "Acessar todas as escolas da rede" amplia isso. Os perfis podem ser ajustados em [Perfis de acesso](03-administracao.md#33-perfis-de-acesso).

## 5.2 Configuração da rede

### Escolas

Em **Educação → Escolas**, ao salvar uma escola o sistema cria automaticamente a unidade organizacional correspondente, do tipo escola (ver [Unidades](03-administracao.md#31-unidades-organizacionais)). É nessa unidade que os servidores da escola são lotados. Além do nome, contato e diretor(a), o cadastro tem:

- a seção **Censo Escolar**: código INEP, dependência administrativa, localização, localização diferenciada e situação de funcionamento;
- a seção **Alimentação escolar (PNAE)**, usada nos relatórios de refeições e estoque.

![Lista de escolas](img/edu-escolas.png)

![Cadastro da escola](img/edu-escola.png)

### Anos letivos

Em **Educação · Configuração → Anos letivos**, defina para cada ano:

- início, fim e dias letivos;
- a divisão do ano (bimestral, trimestral ou semestral). Os períodos são criados automaticamente;
- a **média para aprovação** (padrão 6,0) e a **frequência mínima** (padrão 75%, LDB art. 24, VI);
- a **data de referência do Censo** (a última quarta-feira de maio);
- para o PNAE, o valor repassado pelo FNDE no exercício e o mínimo de compras da agricultura familiar (padrão 45%).

A situação do ano passa de *Em planejamento* para *Aberto* e, ao final, *Encerrado*. Com o ano encerrado, não é mais possível lançar frequência, notas ou matrículas nele. O botão **Encerrar ano letivo** só funciona quando nenhuma matrícula está *Cursando*, ou seja, depois de fechado o resultado final de todas as turmas (ver [5.5](#55-diário-de-classe)).

![Anos letivos](img/edu-anos-letivos.png)

![Ano letivo e períodos](img/edu-ano-letivo.png)

### Séries e componentes curriculares

Em **Séries**, cadastre as séries/etapas na ordem em que o aluno avança (a ordem é usada na rematrícula) e os componentes curriculares de cada uma. Séries com **avaliação conceitual** (ex.: educação infantil) usam pareceres descritivos no lugar de notas.

Em **Componentes curriculares**, cadastre as disciplinas e a área de conhecimento da BNCC.

![Séries](img/edu-series.png)

![Componentes curriculares](img/edu-componentes.png)

## 5.3 Turmas e profissionais

### Turmas

Em **Educação → Turmas**, informe:

- escola, ano letivo, série, turno e número de vagas;
- horário de início e de término e os dias de funcionamento;
- para o Censo: etapa, tipo de atendimento, mediação didático-pedagógica e o código INEP da turma (depois da primeira exportação).

A coluna **Ocupação** da lista mostra as vagas usadas. A turma não aceita matrículas além das vagas.

Na tela da turma:

- **Alunos da turma**: lista os enturmados. **Enturmar alunos** traz as matrículas da mesma escola, série e ano que ainda estão sem turma.
- **Profissionais da turma**: **Atribuir profissional** liga um(a) docente à turma e aos componentes que leciona. É essa atribuição que libera o diário para o(a) professor(a).
- **Fechar resultado final**: calcula a situação de cada aluno (ver [5.5](#55-diário-de-classe)).
- **Relação de alunos** e **Mapa de frequência**: documentos em PDF.

![Turmas](img/edu-turmas.png)

![Tela da turma](img/edu-turma.png)

### Profissionais escolares

Em **Profissionais escolares**, cadastre docentes e demais profissionais a partir do Cadastro Único de pessoas. O cadastro tem:

- escolaridade, cursos superiores e pós-graduação (instituição e curso com os códigos INEP) e formação continuada. Esses dados vão para o Censo;
- **Usuário do sistema (opcional)**: liga o profissional a um login, para ele(a) lançar o diário.

![Profissionais escolares](img/edu-profissionais.png)

## 5.4 Alunos e matrículas

### Alunos

O aluno é uma pessoa do [Cadastro Único](03-administracao.md#35-pessoas-e-famílias). Assim, os dados pessoais são os mesmos usados na Assistência Social e nos demais módulos. Em **Educação → Alunos** ficam as informações escolares:

- ID INEP do aluno;
- responsável legal e parentesco;
- deficiência, TEA e altas habilidades, e atendimento educacional especializado (AEE);
- beneficiário do Bolsa Família;
- restrições alimentares e alergias. Elas aparecem para a nutricionista no relatório de restrições alimentares.

![Alunos](img/edu-alunos.png)

![Cadastro do aluno](img/edu-aluno.png)

### Nova matrícula

Em **Matrículas → Nova matrícula**:

1. Busque a pessoa pelo nome, CPF ou NIS. Se ela ainda não existe, cadastre-a na seção **Pessoa (cadastro único)**. O sistema evita CPF duplicado.
2. Escolha ano letivo, escola e série. A turma é opcional: a matrícula pode ficar *aguardando turma* e ser enturmada depois.
3. Marque **Utiliza transporte escolar** quando for o caso. Ao incluir o aluno numa rota, a marcação é feita automaticamente.

O sistema gera o código da matrícula (ex.: `2026000001`). Ele não aceita duas matrículas ativas do mesmo aluno no mesmo ano.

![Lista de matrículas](img/edu-matriculas.png)

![Nova matrícula](img/edu-matricula-nova.png)

### Movimentações

Na tela da matrícula, os botões do topo fazem as movimentações:

| Botão | O que faz |
|---|---|
| **Enturmar** | Coloca ou troca o aluno de turma. Só aceita turma da mesma escola, ano e série, e com vaga |
| **Transferir na rede** | Encerra a matrícula como *Transferido* e abre uma nova matrícula na escola de destino, mantendo o histórico |
| **Registrar saída** | Encerra a matrícula: transferido para fora da rede, deixou de frequentar, remanejado, falecido ou cancelada, com data e motivo |
| **Documentos** | Declaração de matrícula, boletim escolar, ficha do aluno e histórico escolar (ver [Documentos](07-documentos.md)) |

A seção **Rendimento escolar** mostra a frequência geral e, por componente, as notas de cada período, a média, a frequência e a situação.

![Matrícula com rendimento escolar](img/edu-matricula.png)

### Rematrícula

O botão **Rematrícula**, na lista de matrículas, gera de uma vez as matrículas do ano seguinte, a partir do resultado final:

- aprovado → próxima série (pela ordem das séries);
- reprovado → mesma série;
- aprovado na última série → concluinte, sem nova matrícula.

Alunos que já têm matrícula no ano de destino são ignorados. As novas matrículas ficam sem turma, para enturmação posterior.

## 5.5 Diário de classe

### Frequência

Em **Diário de classe**:

1. Escolha a turma, o componente curricular e a data da aula.
2. Informe o número de aulas e o conteúdo (objetos de conhecimento).
3. Na **Chamada**, todos vêm marcados como presentes. Desmarque os ausentes. Para falta com atestado, marque **Falta justificada**: ela é abonada no cálculo da frequência.
4. Clique em **Salvar chamada**.

Para corrigir, escolha a mesma turma, componente e data: a chamada salva é carregada de novo. O sistema não aceita data futura, data fora do ano letivo ou ano encerrado. O(a) professor(a) só vê as turmas e componentes atribuídos a ele(a). Em séries de avaliação conceitual, a chamada é por dia, sem componente.

O botão **Mapa de frequência do mês** gera o mapa da turma em PDF.

![Diário de classe: chamada](img/edu-diario.png)

### Notas e pareceres

Em **Notas e pareceres**, escolha turma, componente e período e lance as notas (0 a 10, com uma casa decimal) e as observações. Clique em **Salvar lançamentos**. Em séries de avaliação conceitual, o campo é um parecer descritivo.

![Notas e pareceres](img/edu-notas.png)

### Resultado final

Ao fim do ano, na tela da turma, **Fechar resultado final** calcula a situação de cada aluno *Cursando*:

- **Aprovado**: média de cada componente igual ou maior que a média do ano letivo, e frequência igual ou maior que a mínima;
- **Reprovado**: algum desses critérios não foi atingido;
- **Pendente**: faltam notas. O aluno continua *Cursando* até o lançamento, e o botão pode ser usado de novo.

Nas séries de avaliação conceitual (educação infantil), não há retenção (LDB art. 31): o aluno é aprovado.

## 5.6 Relatórios

Em **Relatórios**, escolha o relatório, preencha os filtros que aparecem e clique em **Gerar PDF**. A lista mostra só os relatórios das funcionalidades contratadas e permitidos ao usuário.

| Grupo | Relatório | Filtros |
|---|---|---|
| Matrículas e frequência | Quantitativo de matrículas e vagas (por escola/turma) | Escola |
| | Relação de alunos da turma | Escola, turma |
| | Mapa de frequência mensal da turma | Turma, mês, componente |
| | Frequência dos beneficiários do Bolsa Família | Escola, mês |
| Transporte escolar | Rotas, ocupação e pendências | — |
| Alimentação escolar | Refeições servidas no mês | Escola, mês |
| | Posição de estoque de gêneros | Local |
| | Alunos com restrições alimentares | Escola |
| | PNAE: aquisições da agricultura familiar | Exercício |

O relatório do Bolsa Família compara a frequência de cada beneficiário com a condicionalidade da Lei 14.601/2023: 60% de 4 a 5 anos e 75% de 6 a 17 anos.

![Relatórios](img/edu-relatorios.png)

## 5.7 Censo Escolar (Educacenso)

A tela **Censo Escolar** prepara a 1ª etapa (matrícula inicial). Ela mostra:

- a data de referência do ano letivo e o total de matrículas ativas nessa data;
- se o leiaute do INEP está configurado;
- as **pendências**: dados obrigatórios faltando ou inconsistentes em escolas, turmas, alunos e profissionais, com o nível (erro ou alerta), onde corrigir e o item afetado.

Corrija as pendências nas telas indicadas e clique em **Gerar arquivo do Educacenso**. O botão só é liberado quando não há pendências de nível erro e o leiaute do ano está configurado. O arquivo sai no leiaute do ano, para importação no sistema do INEP.

> A conferência antecipa os erros mais comuns, mas não substitui a crítica do próprio Educacenso depois da importação. Os alertas não impedem a geração, mas convém revisá-los.

![Censo Escolar: conferência](img/edu-censo.png)

## 5.8 Transporte escolar

As rotas escolares usam os veículos e condutores do módulo de [Frota](06-frota.md). Em **Educação · Transporte → Rotas escolares**, cadastre:

- código, nome (ex.: "Sítio Boa Vista — Sede"), ano letivo, veículo, condutor, turno e km por dia;
- escolas atendidas, zona atendida (urbana ou rural) e o poder público responsável (municipal ou estadual).

Na tela da rota, **Incluir aluno** vincula matrículas ativas do mesmo ano, de escolas atendidas pela rota, com o ponto de embarque. O sistema impede que se passe da capacidade do veículo. **Embarque** altera o ponto de embarque e **Retirar** desfaz o vínculo. A coluna **Ocupação** mostra os lugares usados e a capacidade. O botão **Lista** imprime a relação de alunos da rota.

O botão **Relatório do transporte** lista as rotas com a ocupação e as **pendências** do ano:

- veículo com vistoria vencida ou não informada;
- condutor com CNH vencida, sem categoria D ou E, ou sem curso de transporte escolar válido (exigências do CTB, art. 138);
- rota sem veículo ou condutor, ou com mais alunos que lugares;
- alunos marcados como usuários de transporte que ainda não estão em nenhuma rota.

As pendências também aparecem no painel de controle.

![Rotas escolares](img/edu-rotas-escolares.png)

![Rota escolar e alunos transportados](img/edu-rota-escolar.png)

## 5.9 Alimentação escolar (PNAE)

### Cardápios

Em **Cardápios**, a nutricionista monta o cardápio com nome, vigência (início e fim), público (ex.: ensino fundamental, parcial) e o(a) nutricionista responsável técnico(a). Em **Preparações**, para cada dia da semana e refeição, ela informa a preparação. Há um campo de observações para substituições, restrições e alergênicos. O botão **PDF** imprime o cardápio.

![Cardápios](img/edu-cardapios.png)

![Cardápio semanal](img/edu-cardapio.png)

### Gêneros e fornecedores

- **Gêneros alimentícios**: nome, categoria e unidade (kg, litro, unidade, pacote, caixa, dúzia, lata).
- **Fornecedores**: marque **Agricultura familiar / empreendedor familiar rural** quando for o caso. As compras desses fornecedores alimentam o indicador do PNAE, comparado com o mínimo definido no ano letivo (padrão de 45% do repasse do FNDE, conforme a Lei 11.947/2009, art. 14, com a redação da Lei 15.226/2025).

![Gêneros alimentícios](img/edu-generos.png)

![Fornecedores](img/edu-fornecedores.png)

### Estoque

Em **Estoque**, cada movimento tem um local: o **almoxarifado central** ou uma escola. Os botões do topo são:

| Botão | Uso |
|---|---|
| **Entrada (compra / recebimento)** | Recebimento de gêneros, com fornecedor, quantidade, valor, validade do lote e fonte do recurso (PNAE, próprio, outra) |
| **Consumo / perda** | Baixa por consumo ou por perda/vencimento. Não deixa o saldo ficar negativo |
| **Transferência entre locais** | Do central para as escolas ou entre escolas |
| **Ajuste de inventário** | Informe a quantidade contada. O sistema lança a diferença |
| **Posição de estoque** | PDF com o saldo por gênero no local |

A escola vê e movimenta apenas o próprio estoque. A nutricionista vê toda a rede.

![Movimentos de estoque](img/edu-estoque.png)

### Refeições servidas

Em **Refeições servidas**, a escola registra por dia o número de refeições de cada tipo. O total mensal sai no relatório de refeições. O painel **Alimentação escolar** mostra também o percentual de compras da agricultura familiar no exercício e os lotes com validade nos próximos 15 dias.

![Refeições servidas](img/edu-refeicoes.png)

## 5.10 Painel e alunos infrequentes

O painel de controle mostra, para a educação:

- matrículas ativas, ocupação das turmas e matrículas aguardando turma;
- alunos abaixo da frequência mínima;
- estudantes beneficiários do Bolsa Família;
- alunos usando o transporte escolar e as pendências de rota;
- a lista **Alunos com frequência abaixo do mínimo**, para busca ativa pela escola.

Quando o município também usa a [Assistência Social](04-assistencia-social.md#410-painel-e-alerta-da-educação), os beneficiários do Bolsa Família com frequência abaixo da condicionalidade aparecem para o CRAS do território, que pode abrir o prontuário ou agendar uma visita de busca ativa.
