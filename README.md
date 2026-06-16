# CRM Munó

CRM Munó em PHP 8.2, Apache e MySQL via Docker. A base usa `public_html/` como única pasta pública, front controller próprio, PDO, sessões PHP, CSRF e permissões por papel, sem Laravel, Node obrigatório ou Composer obrigatório nesta etapa.

## Stack Local

- PHP 8.2 com Apache
- MySQL 8.0
- PDO MySQL
- mbstring
- Sessões PHP
- Sem Laravel
- Sem Node obrigatório
- Sem Composer obrigatório

## Subir Localmente

```bash
docker compose up -d --build
```

Acesse:

- http://localhost:8080
- http://localhost:8080/login
- http://localhost:8080/dashboard

Para parar:

```bash
docker compose down
```

Para logs:

```bash
docker compose logs -f app
```

## Login Inicial

O banco é inicializado no primeiro `docker compose up` com:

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

## Banco Local

```txt
Host: db
Banco: crmuno
Usuário: crmuno
Senha: crmuno
Root password: root
Charset: utf8mb4
```

Migrations iniciais:

- `database/migrations/001_create_usuarios.sql`
- `database/migrations/002_create_vendedores.sql`
- `database/migrations/003_create_arquitetos.sql`

Seed inicial:

- `database/seeds/admin_user.sql`

## Segunda Etapa

Esta etapa adiciona a área administrativa mínima para o Admin gerenciar os cadastros-base:

- CRUD de usuários;
- CRUD de vendedores;
- CRUD de especificadores/arquitetos;
- vínculo entre usuário e vendedor;
- vínculo entre usuário e especificador;
- permissões no backend por papel;
- perfil básico para todos os usuários;
- sidebar conforme permissões.

Ainda não foram implementados funil, negociações, clientes, orçamentos, eventos, Círculo Munó, importações ou integrações externas.

## Rotas

Autenticação:

- `GET /`
- `GET /login`
- `POST /login`
- `POST /logout`
- `GET /dashboard`
- `GET /perfil`

Usuários:

- `GET /usuarios`
- `GET /usuarios/novo`
- `POST /usuarios`
- `GET /usuarios/{id}/editar`
- `POST /usuarios/{id}`
- `POST /usuarios/{id}/desativar`
- `POST /usuarios/{id}/ativar`
- `GET /usuarios/{id}/senha`
- `POST /usuarios/{id}/senha`

Vendedores:

- `GET /vendedores`
- `GET /vendedores/novo`
- `POST /vendedores`
- `GET /vendedores/{id}/editar`
- `POST /vendedores/{id}`
- `POST /vendedores/{id}/desativar`
- `POST /vendedores/{id}/ativar`

Especificadores:

- `GET /arquitetos`
- `GET /arquitetos/novo`
- `POST /arquitetos`
- `GET /arquitetos/{id}/editar`
- `POST /arquitetos/{id}`
- `POST /arquitetos/{id}/desativar`
- `POST /arquitetos/{id}/ativar`

## Papéis e Permissões

`admin`:

- gerencia usuários;
- gerencia vendedores;
- gerencia especificadores;
- altera senhas;
- acessa dashboard completa;
- acessa perfil.

`vendedor`:

- acessa dashboard própria;
- acessa perfil;
- não acessa `/usuarios`, `/vendedores` ou `/arquitetos`.

`especificador`:

- acessa dashboard limitada;
- acessa perfil;
- não acessa área administrativa.

As permissões ficam em `config/permissions.php` e são validadas por `app/Core/Permission.php`. Botões escondidos no frontend não substituem validação no backend.

## Como Criar os Cadastros

1. Entre como admin.
2. Acesse `Vendedores` e crie um vendedor.
3. Acesse `Especificadores` e crie um especificador vinculado ao vendedor.
4. Acesse `Usuários` e crie um usuário com papel `vendedor`, vinculando ao vendedor.
5. Acesse `Usuários` e crie um usuário com papel `especificador`, vinculando ao especificador.

Usuários `admin` não devem ter `vendedor_id` ou `arquiteto_id`. Usuários `vendedor` exigem `vendedor_id`. Usuários `especificador` exigem `arquiteto_id` e herdam o `vendedor_id` do especificador quando possível.

## Checklist Manual

1. Subir Docker:

```bash
docker compose up -d --build
```

2. Login como admin:

```txt
admin@crmuno.local
password
```

3. Criar vendedor.
4. Criar especificador vinculado ao vendedor.
5. Criar usuário com papel vendedor vinculado ao vendedor.
6. Criar usuário com papel especificador vinculado ao especificador.
7. Fazer logout.
8. Login como vendedor.
9. Confirmar que vendedor não acessa `/usuarios`, `/vendedores` e `/arquitetos`.
10. Fazer logout.
11. Login como especificador.
12. Confirmar que especificador não acessa `/usuarios`, `/vendedores` e `/arquitetos`.
13. Confirmar que `/perfil` funciona para todos.

## Segurança

- Todos os formulários POST usam CSRF.
- Senhas usam `password_hash` e login usa `password_verify`.
- Consultas usam PDO com prepared statements.
- O último admin ativo não pode ser desativado ou convertido em outro papel.
- `public_html/` é a única pasta pública.
