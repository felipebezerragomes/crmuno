# CRM Munó

CRM Munó em PHP 8.2, Apache e MySQL via Docker, sem Laravel, sem Node obrigatório e sem Composer obrigatório nesta etapa.

## Etapa 03

Esta etapa cria a base da carteira comercial:

- CRUD de usuários, vendedores e especificadores;
- CRUD de escritórios;
- CRUD de clientes;
- vínculo entre vendedor, escritório, especificador e cliente;
- escopo de acesso por vendedor;
- menus por permissão;
- dashboard com contadores simples por papel.

Ainda não foram implementados funil, negociações, atividades, orçamentos, eventos, Círculo Munó, importações ou integrações externas.

## Subir Localmente

```bash
docker compose up -d --build
```

Acesse:

- `http://localhost:8080`
- `http://localhost:8080/login`

Login inicial:

```txt
E-mail: admin@crmuno.local
Senha: password
```

Se o volume `db_data` já existir, o MySQL não executa automaticamente novas migrations de `docker-entrypoint-initdb.d`. Para desenvolvimento, aplique as migrations novas manualmente ou recrie o banco local:

```bash
docker compose down -v
docker compose up -d --build
```

## Banco

Configuração local:

```txt
Host: db
Banco: crmuno
Usuário: crmuno
Senha: crmuno
Root password: root
Charset: utf8mb4
```

Migrations atuais:

- `001_create_usuarios.sql`
- `002_create_vendedores.sql`
- `003_create_arquitetos.sql`
- `004_create_escritorios.sql`
- `005_create_clientes.sql`
- `006_update_arquitetos_add_escritorio_id.sql`

Tabelas principais:

- `usuarios`
- `vendedores`
- `arquitetos`
- `escritorios`
- `clientes`

## Rotas

Autenticação:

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

Escritórios:

- `GET /escritorios`
- `GET /escritorios/novo`
- `POST /escritorios`
- `GET /escritorios/{id}/editar`
- `POST /escritorios/{id}`
- `POST /escritorios/{id}/desativar`
- `POST /escritorios/{id}/ativar`

Especificadores:

- `GET /arquitetos`
- `GET /arquitetos/novo`
- `POST /arquitetos`
- `GET /arquitetos/{id}/editar`
- `POST /arquitetos/{id}`
- `POST /arquitetos/{id}/desativar`
- `POST /arquitetos/{id}/ativar`

Clientes:

- `GET /clientes`
- `GET /clientes/novo`
- `POST /clientes`
- `GET /clientes/{id}/editar`
- `POST /clientes/{id}`
- `POST /clientes/{id}/desativar`
- `POST /clientes/{id}/ativar`

## Permissões E Escopo

Admin:

- acessa usuários, vendedores, escritórios, especificadores e clientes;
- cria, edita, ativa e desativa todos os registros.

Vendedor:

- acessa somente escritórios, especificadores e clientes com `vendedor_id` igual ao seu vínculo;
- ao criar escritório ou cliente, o sistema força o `vendedor_id` do usuário logado;
- não acessa usuários nem vendedores.

Especificador:

- acessa apenas dashboard e perfil nesta etapa;
- não acessa `/escritorios` nem `/clientes`.

As permissões estão em `config/permissions.php`. O escopo por vendedor fica centralizado em `app/Core/Scope.php`.

## Checklist Manual

1. Subir Docker: `docker compose up -d --build`.
2. Login como admin: `admin@crmuno.local` / `password`.
3. Criar vendedor A.
4. Criar vendedor B.
5. Criar escritório para vendedor A.
6. Criar escritório para vendedor B.
7. Criar especificador para vendedor A e vincular ao escritório A.
8. Criar cliente para vendedor A e vincular ao especificador A.
9. Criar usuário vendedor vinculado ao vendedor A.
10. Criar usuário especificador vinculado ao especificador A.
11. Fazer logout.
12. Login como vendedor A.
13. Confirmar que vendedor A vê apenas escritório A.
14. Confirmar que vendedor A vê apenas cliente A.
15. Tentar acessar a edição do escritório B pela URL direta e confirmar acesso negado.
16. Tentar acessar a edição do cliente B pela URL direta e confirmar acesso negado.
17. Fazer logout.
18. Login como especificador.
19. Confirmar que especificador não acessa `/escritorios`.
20. Confirmar que especificador não acessa `/clientes`.
21. Confirmar que `/perfil` funciona para todos.

## Segurança

- Todas as ações `POST` usam CSRF.
- Senhas usam `password_hash` e `password_verify`.
- Queries usam PDO prepared statements.
- Vendedor não pode usar `vendedor_id` enviado no formulário para assumir carteira de outro vendedor.
- Especificador não recebe permissões para cadastros comerciais internos nesta etapa.
