# CRM Munó

Base inicial do CRM Munó em PHP 8.2, Apache e MySQL via Docker. Esta etapa cria a fundação do CRM real: estrutura pública segura, front controller, conexão PDO, login, sessão e permissões por papel.

## Stack local

- PHP 8.2 com Apache
- MySQL 8.0
- PDO MySQL
- mbstring
- Sessões PHP
- Sem Laravel
- Sem Node obrigatório
- Sem Composer obrigatório

## Estrutura pública

Somente `public_html/` é pública. As pastas `app/`, `config/`, `database/` e `storage/` ficam fora do DocumentRoot e não devem ser expostas pelo navegador.

O Apache local aponta para:

```txt
/var/www/html/public_html
```

## Subir localmente

Na raiz do projeto:

```bash
docker compose up -d --build
```

Acesse:

- http://localhost:8080
- http://localhost:8080/login
- http://localhost:8080/dashboard

## Login inicial

O banco é inicializado automaticamente no primeiro `docker compose up` com o usuário admin:

```txt
E-mail: admin@crmuno.local
Senha: password
```

Troque essa senha antes de qualquer uso fora do ambiente local.

Se o volume `db_data` já existir, os scripts em `database/migrations` e `database/seeds` não rodam novamente automaticamente. Para recriar o banco local do zero durante desenvolvimento:

```bash
docker compose down -v
docker compose up -d --build
```

## Parar ambiente

```bash
docker compose down
```

## Ver logs

```bash
docker compose logs -f app
```

## Banco local

Configuração padrão do Docker:

```txt
Host: db
Banco: crmuno
Usuário: crmuno
Senha: crmuno
Root password: root
Charset: utf8mb4
```

As migrations iniciais estão em `database/migrations/`:

- `001_create_usuarios.sql`
- `002_create_vendedores.sql`
- `003_create_arquitetos.sql`

O seed inicial está em `database/seeds/admin_user.sql`.

## Rotas iniciais

- `GET /`
- `GET /login`
- `POST /login`
- `POST /logout`
- `GET /dashboard`

`/` redireciona para `/dashboard` quando há sessão ativa e para `/login` quando não há usuário logado.

## Papéis e permissões

Papéis iniciais:

- `admin`
- `vendedor`
- `especificador`

As permissões ficam em `config/permissions.php` e são validadas por `app/Core/Permission.php`.

## Diagnóstico local

Após login, a dashboard mostra um diagnóstico simples:

- versão do PHP;
- extensão PDO MySQL;
- conexão com banco;
- sessão PHP.

Esse diagnóstico é apenas para a fase inicial e deve ser removido ou restringido antes da produção se expuser informação além do necessário.

## O que ainda não foi implementado

Ainda não há funil, orçamentos, eventos, Círculo Munó, importações ou integrações externas. Esses módulos entram depois da base de usuários, permissões e cadastros iniciais.
