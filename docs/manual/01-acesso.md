# 1. Acesso e navegação

## 1.1 Endereços

O sistema tem dois painéis:

| Painel | Endereço (exemplo) | Quem usa |
|---|---|---|
| **Painel do órgão** | `https://<orgao>.seudominio.com.br/app` | Servidores do órgão (prefeitura, secretaria, autarquia) |
| **Painel da plataforma** | `https://seudominio.com.br/admin` | Equipe da contratada: cadastra órgãos, domínios e licenças |

Cada órgão tem o próprio endereço e os próprios dados, separados dos dados dos outros órgãos. O nome, a cor e o brasão que aparecem nas telas e nos documentos são os do órgão.

> No ambiente de demonstração local o órgão de exemplo fica em `http://demo.localhost:8000/app`. Os usuários de teste estão no [README do projeto](../../README.md).

## 1.2 Entrar no sistema

Informe o e-mail e a senha cadastrados pelo administrador do órgão. Após várias tentativas erradas, o acesso é bloqueado por alguns minutos. Para trocar a senha ou o nome, clique nas iniciais no canto superior direito e escolha **Perfil**.

![Tela de entrada](img/nucleo-login.png)

## 1.3 Painel de controle e menu

Depois de entrar, abre o **Painel de Controle** com os indicadores dos módulos a que o usuário tem acesso. O menu lateral é agrupado por área, como Cadastro Único, Assistência Social, Educação, Frota e Administração.

Cada usuário só vê:

- os **módulos e funcionalidades contratados** pelo órgão;
- as telas permitidas pelos seus **perfis de acesso**;
- os registros das **unidades** em que atua, nas telas que separam por unidade (escolas, CRAS, CREAS...).

Uma tela que não aparece no menu não está liberada para o usuário. Fale com o administrador do órgão.

![Painel de controle](img/nucleo-painel.png)

## 1.4 Convenções das telas

- **Listas**: têm busca (lupa), filtros (funil), ordenação clicando no título da coluna e paginação. Os filtros escolhidos ficam guardados enquanto você navega.
- **Botões de linha**: ficam à direita de cada registro (ex.: *Editar*, *Registrar retorno*, *Ofício*).
- **Botões da página**: ficam no topo, ao lado do título (ex.: *Novo*, *Imprimir*).
- **Campos obrigatórios** têm asterisco. Erros aparecem em vermelho abaixo do campo.
- **Busca em campos de seleção**: digite parte do nome, CPF, NIS ou código para listar as opções.
- **Documentos em PDF**: abrem em nova aba. Os documentos oficiais trazem um **código de verificação** (ver [Documentos e verificação](07-documentos.md)).
- **Exclusões**: registros com efeito histórico (matrículas, atendimentos, prontuários) não são excluídos, e sim encerrados, arquivados ou corrigidos.
