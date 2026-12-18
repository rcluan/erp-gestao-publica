# 2. Painel da plataforma (contratada)

Usado pela equipe da empresa contratada para cadastrar os órgãos clientes e controlar o que cada contrato cobre. O endereço é o domínio principal, com `/admin`.

## 2.1 Órgãos

Em **Órgãos** ficam todos os clientes, com domínio, módulos licenciados e situação.

![Órgãos](img/plataforma-orgaos.png)

### Cadastrar um órgão

Clique em **Novo** e preencha:

1. **Identificação**:
   - nome oficial e tipo (prefeitura, câmara, secretaria estadual, autarquia...);
   - CNPJ, UF e código IBGE do município;
   - **Identificador**: nome curto, sem espaços. Define onde os dados do órgão ficam guardados e não pode ser alterado depois.
2. **Acesso**: o **domínio** do órgão, por exemplo `crato.seudominio.com.br`.
3. **Identidade visual**:
   - nome exibido no sistema;
   - cor principal;
   - **brasão**, que aparece nas telas e no cabeçalho de todos os documentos.
4. **Módulos licenciados**: marque os módulos do contrato. Para cada um, desmarque as **funcionalidades** que não foram contratadas. Exemplos: Educação sem transporte escolar; Frota só com veículos e condutores.
5. **Administrador do órgão**: nome, e-mail e senha inicial do primeiro usuário. Ele recebe o perfil "administrador" e cadastra os demais.

Ao salvar, o sistema cria o espaço de dados do órgão, os perfis de acesso padrão de cada módulo e o administrador.

![Editar órgão](img/plataforma-orgao.png)

### Alterar licenças

Na edição do órgão, marcar ou desmarcar módulos e funcionalidades vale imediatamente:

- O que foi desmarcado **some do menu** e fica bloqueado para todos os usuários, inclusive o administrador do órgão.
- **Os dados não são apagados**. Se a licença for religada, tudo volta como estava.
- **Órgão inativo** (chave "Ativo" desligada) não consegue acessar o sistema.

### Exportar os dados do órgão

O botão **Exportar dados** gera um pacote com todos os dados do órgão: banco de dados, planilhas CSV em formato aberto, dicionário de dados e arquivos anexados. Ele serve para a entrega ao fim do contrato (portabilidade, LGPD). A exportação roda em segundo plano. Quando termina, uma notificação traz o link para download, válido por 24 horas. Senhas e chaves de acesso nunca são exportadas.
