# PRD técnico do CMS AWEGEE

## Produto

A equipa editorial gere páginas, artigos, categorias, componentes globais, imagens e a Carta AWEGEE. O site mantém as páginas e rotas existentes em português e inglês. Cada idioma tem um rascunho, histórico e publicação próprios.

| Área       | Operação editorial                                                                                                                                                                                                                                              |
| ---------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Conteúdos  | Pesquisar e filtrar por tipo e idioma. Criar artigos, edições e páginas em blocos. A edição do cabeçalho, menus, logo, ligações sociais e rodapé fica nos conteúdos globais de cada idioma.                                                                     |
| Imagens    | Carregar e reutilizar imagens, com nome, texto alternativo e crédito. Cada bloco pode adaptar o texto alternativo ao seu contexto. Os ficheiros conservam os endereços quando os metadados mudam.                                                               |
| Publicação | Guardar rascunho, abrir a pré-visualização, consultar o histórico, restaurar como rascunho e publicar directamente com permissão. A retirada de uma página do site conserva o rascunho e o histórico. A homepage e a estrutura global ficam sempre disponíveis. |
| Newsletter | Criar edições para publicação no site. Os administradores consultam subscritores e cancelam inscrições.                                                                                                                                                         |
| Conta      | Gerir perfil, segurança e aparência no mesmo painel.                                                                                                                                                                                                            |

## Design

A homepage e o artigo dos PDFs definem a linguagem visual. O ficheiro `public/awegee/styles.css` partilha as fontes Newsreader e Manrope, os neutros e as variáveis de espaçamento. O CMS usa fundos brancos, divisórias discretas, navegação activa a preto e fotografia para a cor. A hierarquia das acções distingue publicação, acções secundárias e ligações editoriais.

## Implementação

O Laravel conserva o modelo de conteúdo e revisão já instalado. O site renderiza a versão publicada com Blade. O CMS usa Inertia, React e os esquemas aprovados para cada tipo. As páginas novas seguem `/paginas/{slug}` e `/en/paginas/{slug}`. As páginas migradas conservam os seus endereços.

A AWEGEE conserva os perfis editor, publisher e admin e a publicação directa. Um editor pode guardar, restaurar e pré-visualizar. Publisher e admin também podem publicar ou retirar uma publicação. A gestão de subscritores pertence ao admin. A revisão enviada pelo editor é comparada no servidor para detectar alterações concorrentes.

O formulário público recolhe consentimento e evita inscrições duplicadas. O envio por email e a API versionada continuam nas fases previstas. Agendamento, fila obrigatória de revisão e perfis adicionais ficam fora desta adaptação ao fluxo de publicação directa.

Em demonstração, páginas e pré-visualizações ficam fora da indexação. A configuração `EDITORIAL_INDEXABLE` activa os endereços canónicos e o sitemap das versões publicadas quando a edição estiver pronta para indexação.

## Validação

- Um rascunho novo aparece na pré-visualização autorizada e só surge no endereço público após publicar.
- Restaurar a revisão anterior cria um rascunho novo e conserva a publicação em vigor.
- Retirar uma publicação torna a URL indisponível e permite republicar depois.
- A biblioteca permite carregar, pesquisar e reutilizar imagens sem alterar os URLs usados em páginas e revisões.
