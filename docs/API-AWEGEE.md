# API AWEGEE v1

O [contrato OpenAPI](openapi-awegee-v1.json) documenta consulta pública, subscrição e operações editoriais. O prefixo é `/api/v1` e os idiomas disponíveis são `pt` e `en`.

## Consultas e subscrição

- `GET /api/v1/pt/articles?category=cultura&q=arte&per_page=10` pesquisa artigos publicados.
- `GET /api/v1/en/pages/home` consulta a página inicial em inglês.
- `POST /api/v1/newsletter/subscriptions` recebe `{"email":"leitora@example.test","locale":"pt","consent":true}`. Uma inscrição repetida devolve a mesma confirmação.

## Integrações editoriais

Emita uma credencial com `php artisan awegee:api-token editora@example.test "Integração editorial"`. Acrescente `--publish` quando a integração e a conta precisarem de publicar. O segredo é mostrado uma vez, expira em 90 dias e é enviado em `Authorization: Bearer <token>`. Revogue pelo identificador com `php artisan awegee:api-revoke <id>`. As permissões actuais da conta associada também são verificadas.

1. Crie um rascunho com `POST /api/v1/editorial/articles` e `{"language":"pt","slug":"uma-noticia","title":"Uma notícia"}`. Use o mesmo identificador de URL para criar a edição no outro idioma.
2. Faça `PATCH /api/v1/editorial/articles/{entry}/translations/pt` com a revisão recebida e os campos alterados. Quando enviar `blocks`, envie a lista completa. O título apresentado no artigo pertence ao bloco de cabeçalho. O `GET` no mesmo endereço devolve o rascunho e os tipos de bloco aceites.
3. Publique com `POST /api/v1/editorial/articles/{entry}/translations/pt/publish` e `{"revision":"<uuid-da-revisão>"}`. Uma revisão substituída devolve 409. Repetir a publicação da revisão em vigor preserva a primeira publicação.

As integrações não têm acesso à lista de subscritores. O histórico editorial regista a conta e o identificador da integração. As edições da newsletter publicam no site.
