# AWEGEE

O site editorial é servido por Laravel. O CMS usa Inertia e React e partilha a tipografia Newsreader e Manrope com o site.

## Ambiente local

1. Instale as dependências com `composer install` e `npm ci`.
2. Crie `.env` a partir de `.env.example`, configure a base de dados e execute `php artisan key:generate`.
3. Execute `php artisan migrate --seed` para carregar a edição de demonstração na base local. O seeder preserva as revisões existentes.
4. Execute `npm run build` e `php artisan serve`. A homepage está em `/` e o CMS em `/cms`.

A cópia local de revisão contém as fotografias da referência em `public/awegee/media/edition`. Num checkout sem esse conjunto, o Laravel apresenta uma imagem de substituição. Os ficheiros desse directório ficam fora do Git até à confirmação da sua publicação.

Numa instalação nova, crie o primeiro administrador com `php artisan awegee:bootstrap-admin admin@example.test "Administrador"`. O comando pede a palavra-passe de forma interactiva. As contas seguintes são criadas em **Administração → Utilizadores** e ficam activas de imediato. Para alterar a função de uma conta existente na linha de comandos, use `php artisan awegee:grant editora@example.test publisher`.

| Função      | Rascunho e pré-visualização | Publicação | Contactos |
| ----------- | --------------------------- | ---------- | --------- |
| `editor`    | Sim                         |            |           |
| `publisher` | Sim                         | Sim        |           |
| `admin`     | Sim                         | Sim        | Sim       |

O comando `awegee:grant` aceita `none` para revogar acesso editorial.

## Edição

- Cada página ou artigo dispõe de uma versão pública e de um rascunho por idioma. A pré-visualização mostra o último rascunho guardado. Para criar uma tradução de um artigo ou uma edição nova, use o mesmo identificador de URL no outro idioma.
- Os blocos aceitam texto, ligações e imagens. A página preserva a última revisão publicada enquanto a equipa edita o rascunho. O histórico técnico regista o autor, a revisão e o conteúdo de cada gravação e publicação.
- Os artigos novos surgem no arquivo, na pesquisa e na categoria escolhida. As selecções da homepage são editadas nos blocos da própria página. As edições novas da Carta AWEGEE surgem na página da newsletter.
- O módulo de contactos regista o consentimento e permite cancelar uma subscrição. O lançamento publica as edições no site.

## Validação

`php artisan test` verifica as páginas importadas e os fluxos editoriais. Execute `npm run types:check` após `php artisan wayfinder:generate --with-form` ou após a compilação.

As operações de edição e publicação estão reunidas em `App\Editorial\Workflow` para serem reutilizadas pela futura API.
