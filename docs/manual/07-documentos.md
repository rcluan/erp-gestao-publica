# 7. Documentos e verificação de autenticidade

Todos os documentos do sistema saem em PDF, em folha A4, e abrem em nova aba do navegador. O cabeçalho traz o brasão e o nome do órgão, cadastrados no [painel da plataforma](02-plataforma.md). O rodapé informa quem emitiu, a data e a hora da emissão e o número da página ("Página X de Y").

## 7.1 Documentos oficiais e de consulta

Há dois tipos de documento:

- **Oficiais**: entregues ao cidadão ou a outro órgão. Cada emissão recebe um **código de verificação** único, impresso no rodapé junto com o endereço da página de verificação.
- **De consulta e controle interno**: relatórios, listas e mapas. Não têm código de verificação.

| Módulo | Documento | Tipo | Onde emitir |
|---|---|---|---|
| Educação | Declaração de matrícula | Oficial | Matrícula → **Documentos** |
| | Boletim escolar | Oficial | Matrícula → **Documentos** |
| | Ficha do aluno | Oficial | Matrícula → **Documentos** |
| | Histórico escolar | Oficial | Matrícula → **Documentos** |
| | Relação de alunos, mapa de frequência e demais relatórios | Consulta | Turma, **Relatórios** ([5.6](05-educacao.md#56-relatórios)) |
| | Lista da rota escolar, cardápio, posição de estoque | Consulta | Rotas escolares, Cardápios, Estoque |
| Assistência Social | Encaminhamento (ofício para a rede) | Oficial | Encaminhamentos → **Ofício** |
| | Recibo de benefício eventual | Oficial | Benefícios eventuais → **Recibo** |
| | Prontuário SUAS | Consulta (sigiloso) | Prontuário → **Imprimir** |
| | Frequência mensal e relação de participantes do SCFV | Consulta | Grupo do SCFV → **Imprimir** |

![Declaração de matrícula](img/pdf-edu-declaracao.png)

![Boletim escolar](img/pdf-edu-boletim.png)

![Ofício de encaminhamento](img/pdf-social-encaminhamento.png)

A impressão do Prontuário SUAS segue as mesmas regras de sigilo da tela. Ela fica registrada no **Registro de acessos** do prontuário ([4.3](04-assistencia-social.md#43-prontuário-suas)).

![Prontuário SUAS impresso](img/pdf-social-prontuario.png)

## 7.2 Verificar um documento

Qualquer pessoa (escola de destino, banco, outro órgão) pode conferir um documento oficial, sem login:

1. Acesse o endereço impresso no rodapé, por exemplo `https://<orgao>.seudominio.com.br/verificar`.
2. Digite o código de verificação no formato `XXXX-XXXX-XXXX`. Maiúsculas e minúsculas, espaços e hífens não importam.
3. Clique em **Verificar**.

O resultado pode ser:

- **Documento autêntico**: mostra o título, a data e a hora da emissão e um resumo mínimo. O nome da pessoa aparece abreviado (ex.: "Ana C. de S."), para não expor dados pessoais a quem só tem o código.
- **Documento cancelado**: o documento existiu, mas perdeu a validade na data indicada.
- **Código não encontrado**: o código não corresponde a nenhum documento emitido pelo órgão. Confira a digitação.

![Página pública de verificação](img/nucleo-verificar.png)

O código usa letras e números sem caracteres que se confundem (0/O, 1/I/L). Cada emissão gera um código novo, ou seja, reimprimir uma declaração gera outro código. O sistema guarda também uma impressão digital (hash SHA-256) do arquivo emitido. Para evitar tentativas em massa, a página limita o número de consultas por minuto.
