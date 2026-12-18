# 3. Administração do órgão

As telas do grupo **Administração** e do **Cadastro Único** são comuns a todos os módulos. A administração fica com o administrador do órgão ou com quem tiver as permissões correspondentes.

## 3.1 Unidades organizacionais

Secretarias, departamentos, CRAS, CREAS, Centro POP, escolas e unidades de saúde. Cada unidade tem nome, sigla, **tipo**, unidade superior, CNPJ e código externo (por exemplo, o código no CadSUAS ou no INEP).

O tipo define o uso da unidade nos módulos:

- `cras`, `creas` e `centro_pop` aparecem na Assistência Social;
- as escolas são ligadas às unidades na Educação;
- o setor de lotação dos veículos aparece na Frota.

![Unidades organizacionais](img/nucleo-unidades.png)

## 3.2 Usuários

Cada usuário tem:

- nome, CPF, e-mail e matrícula;
- **unidade de lotação** e **unidades em que atua**;
- **perfis de acesso**.

As unidades definem o que a pessoa enxerga nas telas que separam por unidade. Por exemplo, a secretaria escolar vê só a própria escola e a técnica do CRAS só o próprio CRAS. Usuário desativado não consegue entrar.

![Usuários](img/nucleo-usuarios.png)

![Editar usuário](img/nucleo-usuario.png)

## 3.3 Perfis de acesso

Um perfil é um conjunto de permissões. Cada módulo traz perfis padrão (ex.: *Técnico(a) de referência (SUAS)*, *Secretaria escolar*, *Professor(a)*, *Gestor(a) da frota*). O administrador pode **editá-los**, **duplicá-los** ou criar novos.

![Perfis de acesso](img/nucleo-perfis.png)

Na edição, as permissões aparecem agrupadas por módulo e funcionalidade. Só aparecem as dos módulos contratados. O perfil **administrador** é protegido e sempre tem todas as permissões contratadas.

![Editar perfil](img/nucleo-perfil.png)

> Um usuário pode ter mais de um perfil. As permissões se somam.

## 3.4 Auditoria

Toda inclusão, alteração e exclusão fica registrada com data e hora, usuário, IP, endereço da página e os valores **antes e depois**. É possível filtrar por evento, usuário e período. Senhas nunca são registradas. Os relatos sigilosos do SUAS também não, porque ficam cifrados e fora da trilha.

![Auditoria](img/nucleo-auditoria.png)

## 3.5 Pessoas e famílias

O **Cadastro Único** do órgão é compartilhado por todos os módulos: a mesma pessoa é aluno na Educação, membro de família no SUAS e, no futuro, paciente na Saúde. Isso evita cadastros duplicados e permite cruzar informações, como as matrículas da família no prontuário SUAS.

### Pessoas

O cadastro de pessoa tem:

- identificação: nome civil e social, CPF, NIS, CNS, RG, nascimento, sexo, cor/raça, nacionalidade, município de nascimento e filiação;
- contato;
- deficiências, TEA e altas habilidades;
- a família e a relação com o responsável familiar;
- o endereço.

Ao salvar, o sistema procura **possíveis duplicidades** (mesmo nome e nascimento, ou mesma mãe) e pede confirmação antes de criar outro registro.

![Pessoas](img/nucleo-pessoas.png)

![Cadastro de pessoa](img/nucleo-pessoa.png)

### Famílias

Uma família tem:

- código familiar do CadÚnico;
- data da última atualização no CadÚnico;
- renda familiar total;
- endereço do domicílio;
- **composição familiar**.

Na composição você pode:

- **Vincular pessoa** já cadastrada, informando a relação com o responsável;
- **Cadastrar nova pessoa** direto na família;
- **Tornar responsável** quem for o responsável familiar;
- **Desvincular** quem saiu da família.

![Famílias](img/nucleo-familias.png)

![Família e composição](img/nucleo-familia.png)
