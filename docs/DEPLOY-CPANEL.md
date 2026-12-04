# AWEGEE no cPanel

## 1. Preparar o alojamento

- Em **Advanced → Terminal**, confirme que a conta tem acesso à shell e a Git, PHP e Composer. Se o Terminal não aparecer, peça ao alojamento para activar o acesso. [Terminal no cPanel](https://docs.cpanel.net/cpanel/advanced/terminal-in-cpanel/)
- Em **MultiPHP Manager**, escolha PHP 8.3 ou superior para o domínio. O PHP do Terminal e o Composer também devem usar uma versão compatível. Confirme as extensões do Laravel e o controlador `pdo_mysql`. [MultiPHP Manager](https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/) · [Requisitos do Laravel](https://laravel.com/docs/13.x/deployment#server-requirements)
- Em **Database Wizard**, crie uma base MySQL ou MariaDB e um utilizador com permissões nessa base. Guarde os nomes completos apresentados no cPanel, incluindo o prefixo da conta quando aplicável. [Database Wizard](https://docs.cpanel.net/cpanel/databases/database-wizard/)
- Para compilar no servidor, use uma versão de Node compatível com o Vite Plus do projecto. Node 22.18 ou superior da série 22 e Node 24.11 ou superior da série 24 são opções compatíveis. Sem Node, compile localmente no mesmo commit, com as dependências PHP e JavaScript instaladas, e transfira a pasta `public/build` completa para a instalação no servidor.

## 2. Clonar e configurar

No Terminal, confirme as versões e clone a branch do CMS na pasta pessoal da conta.

```bash
git --version
php -v
composer --version
node -v
npm -v

cd "$HOME"
git clone --branch feat/awegee-cms-v8-navigation --single-branch https://github.com/joey-fortunato/awegee.git awegee
cd "$HOME/awegee"
chmod 700 storage bootstrap/cache
cp -n .env.example .env
chmod 600 .env
nano .env
```

Substitua o domínio e os valores da base de dados pelos dados do alojamento. Use aspas na palavra-passe caso tenha caracteres especiais. `EDITORIAL_INDEXABLE=false` mantém desactivada a indexação até autorizar o lançamento.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://revista.exemplo.com
EDITORIAL_INDEXABLE=false
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=conta_awegee
DB_USERNAME=conta_awegee
DB_PASSWORD="substituir-pela-palavra-passe"
```

Ajuste `DB_HOST` e a porta aos valores do fornecedor. Execute os comandos pela ordem indicada e pare se algum falhar.

```bash
composer install --no-dev --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
php artisan key:generate --force
npm ci --include=dev
npm run build
php artisan migrate --force
php artisan db:seed --class=EditorialDemoSeeder --force
php artisan awegee:bootstrap-admin admin@exemplo.com 'Administrador'
php artisan optimize
```

Gere a `APP_KEY` uma vez e preserve-a nas actualizações. O seeder carrega a estrutura editorial inicial e o conteúdo de demonstração, incluindo a homepage e a navegação. O comando do administrador pede a palavra-passe no Terminal. O processo PHP precisa de escrever em `storage` e `bootstrap/cache`. Os modos do exemplo pressupõem que ele corre com a conta do cPanel. Se usar outro utilizador, peça ao alojamento para configurar o grupo ou a ACL apropriados. [Instalação do Laravel](https://laravel.com/docs/13.x/deployment)

## 3. Apontar o domínio e validar

Em **Domains**, configure o domínio ou subdomínio para servir exclusivamente `$HOME/awegee/public`. O campo pode pedir um caminho relativo à pasta pessoal, como `awegee/public`. Se o domínio principal tiver a raiz fixa em `public_html`, use um subdomínio com raiz própria para a primeira instalação ou peça ao alojamento para configurar a raiz do domínio principal. Configure HTTPS e confirme se o certificado cobre o endereço. [Gestão da raiz do domínio no cPanel](https://docs.cpanel.net/cpanel/domains/domains/manage-the-domain/)

```bash
php artisan migrate:status
curl -I https://revista.exemplo.com/up
curl -I https://revista.exemplo.com/
curl -I https://revista.exemplo.com/login
curl -I https://revista.exemplo.com/cms
```

As três primeiras páginas devem responder com HTTP 200. O CMS deve redireccionar para o login quando a sessão estiver fechada. Entre pelo navegador, confirme que o painel tem os estilos carregados e teste a publicação de um rascunho. As imagens locais da edição não estão no Git. Coloque os ficheiros aprovados em `public/awegee/media/edition` para substituir as imagens de reserva.

## 4. Actualizar

Antes de actualizar, faça uma cópia de segurança da base de dados, do `.env` e dos carregamentos em `storage/app/private/editorial-media`. Se a aplicação já estiver em uso, faça a actualização numa janela de manutenção.

```bash
cd "$HOME/awegee"
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
npm ci --include=dev
npm run build
php artisan migrate --force
php artisan optimize
```

Confirme novamente `/up`, a homepage e o acesso ao CMS. Preserve a base de dados, a chave da aplicação e os ficheiros carregados.

## Retomar a instalação após o erro 1071

O erro «Specified key was too long» com o limite de 1000 bytes é compatível com MyISAM. A AWEGEE usa InnoDB para as tabelas novas. Se a primeira migração tiver deixado a tabela `users` criada, a versão corrigida converte a tabela quando necessário, preserva os registos e completa as tabelas em falta. [Limites de índices MySQL](https://dev.mysql.com/doc/refman/8.4/en/innodb-limits.html) · [Limite do MyISAM](https://dev.mysql.com/doc/refman/8.4/en/myisam-storage-engine.html)

Faça uma cópia da base de dados e execute estes comandos na pasta da aplicação, na branch do CMS.

```bash
git pull --ff-only
php artisan config:clear
php artisan migrate --force
php artisan migrate:status
php artisan optimize
```

Continue com o carregamento da estrutura editorial e a criação do administrador, se ainda estiverem pendentes. Preserve a `APP_KEY` existente. Se InnoDB estiver indisponível ou se o servidor voltar a recusar os índices, envie o novo erro ao alojamento e peça InnoDB com suporte a índices `utf8mb4` e formato de linha `DYNAMIC`.
