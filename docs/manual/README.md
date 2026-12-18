# Manual de uso

Manual dos usuários da plataforma de gestão pública. Cada capítulo cobre um painel ou módulo, com o passo a passo das telas e as regras que o sistema aplica.

| Capítulo | Para quem |
|---|---|
| [1. Acesso e navegação](01-acesso.md) | Todos os usuários |
| [2. Painel da plataforma (contratada)](02-plataforma.md) | Equipe da contratada: órgãos, domínios e licenças |
| [3. Administração do órgão](03-administracao.md) | Administrador do órgão: unidades, usuários, perfis, auditoria, Cadastro Único |
| [4. Assistência Social (SUAS)](04-assistencia-social.md) | CRAS, CREAS, Centro POP e gestão da assistência social |
| [5. Educação](05-educacao.md) | Secretaria de Educação, escolas, professores, nutrição e transporte escolar |
| [6. Frota](06-frota.md) | Garagem e secretarias que usam veículos |
| [7. Documentos e verificação](07-documentos.md) | Quem emite documentos e quem precisa conferir a autenticidade deles |

As telas mostradas são do órgão de demonstração ("Prefeitura Municipal de Demonstração"), com dados fictícios. O que cada usuário vê depende dos módulos contratados pelo órgão e dos perfis de acesso dele. Por isso, algumas telas ou botões descritos aqui podem não aparecer para todos.

## Manter o manual

- Os textos estão em Markdown, um arquivo por capítulo. As imagens ficam em `img/`, com prefixo por área: `nucleo-`, `plataforma-`, `social-`, `edu-`, `frota-` e `pdf-`.
- Ao mudar uma tela, atualize o capítulo e a captura correspondente, com o mesmo nome de arquivo.
- As capturas usam os dados do seed de demonstração (`bin/artisan dev:fresh`). Os usuários de teste estão no [README do projeto](../../README.md).
- Para refazer as capturas, com o ambiente no ar e o seed recém-aplicado (requer Node.js, Google Chrome e `pdftoppm` do poppler-utils):

  ```bash
  cd docs/manual/ferramentas
  npm install
  node capturar.js                 # só as que ainda não existem em ../img
  REFAZER=1 node capturar.js edu-  # refaz as que contêm "edu-" no nome
  ```

  As telas, os usuários e os campos preenchidos de cada captura estão na lista `grupos` do script.

## Exportar em PDF

Com o [pandoc](https://pandoc.org) e um motor LaTeX (ex.: pacote `texlive-xetex`), na raiz do repositório:

```bash
cd docs/manual
pandoc README.md 0*.md -o manual.pdf \
  --pdf-engine=xelatex --toc --toc-depth=2 \
  -V lang=pt-BR -V geometry:margin=2cm -V mainfont="DejaVu Sans" \
  --resource-path=.
```

Sem LaTeX, dá para gerar HTML e imprimir em PDF pelo navegador:

```bash
cd docs/manual
pandoc README.md 0*.md -s --toc -o manual.html --metadata title="Manual de uso" --resource-path=.
```

Outra opção é abrir os arquivos num editor com visualização de Markdown (VS Code, Typora, Obsidian) e exportar para PDF por ele.
