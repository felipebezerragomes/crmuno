# CRM Munó

CRM Munó em PHP 8.2, Apache e MySQL via Docker, sem Laravel, sem Node obrigatório e sem Composer obrigatório nesta etapa.

## Etapa 05

Esta etapa cria a base da carteira comercial, funil/negociações e adiciona acompanhamento comercial:

- CRUD de usuários, vendedores e especificadores;
- CRUD de escritórios;
- CRUD de clientes;
- vínculo entre vendedor, escritório, especificador e cliente;
- funil comercial com etapas configuráveis por admin;
- CRUD de negociações;
- mudança de etapa, ganhar, perder, reabrir, ativar e desativar negociação;
- migration runner simples em `database/migrate.php`;
- atividades/tarefas comerciais;
- tentativas de reunião;
- reuniões agendadas e realizadas;
- histórico comercial append-only;
- integração de atividades, tentativas, reuniões e histórico no detalhe da negociação;
- escopo de acesso por vendedor;
- menus por permissão;
- dashboard com contadores simples por papel, indicadores de negociações, atividades e reuniões.

Ainda não foram implementados orçamentos, produtos, itens de orçamento, eventos, Círculo Munó, importações ou integrações externas.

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
docker compose exec app php database/migrate.php
```

O runner cria a tabela `migrations`, aplica apenas arquivos `.sql` ainda não registrados em `database/migrations/` e mostra a saída no terminal. Se uma base local já recebeu migrations manualmente antes da criação do runner, a primeira execução registra tudo depois de reexecutar os scripts idempotentes. Em desenvolvimento, também é possível recriar o banco com `docker compose down -v`, mas nunca apague dados automaticamente em produção.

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
- `007_create_funil_etapas.sql`
- `008_create_negociacoes.sql`
- `009_create_atividades.sql`
- `010_create_tentativas_reuniao.sql`
- `011_create_reunioes.sql`
- `012_create_historico_comercial.sql`

Tabelas principais:

- `usuarios`
- `vendedores`
- `arquitetos`
- `escritorios`
- `clientes`
- `funil_etapas`
- `negociacoes`
- `atividades`
- `tentativas_reuniao`
- `reunioes`
- `historico_comercial`
- `migrations`

## Rotas

Autenticação:

- `GET /login`
- `POST /login`
- `POST /logout`
- `GET /dashboard`
- `GET /perfil`

Funil:

- `GET /funil`
- `GET /funil/etapas`
- `GET /funil/etapas/nova`
- `POST /funil/etapas`
- `GET /funil/etapas/{id}/editar`
- `POST /funil/etapas/{id}`
- `POST /funil/etapas/{id}/desativar`
- `POST /funil/etapas/{id}/ativar`

Negociações:

- `GET /negociacoes`
- `GET /negociacoes/nova`
- `POST /negociacoes`
- `GET /negociacoes/{id}`
- `GET /negociacoes/{id}/editar`
- `POST /negociacoes/{id}`
- `POST /negociacoes/{id}/etapa`
- `POST /negociacoes/{id}/ganhar`
- `POST /negociacoes/{id}/perder`
- `POST /negociacoes/{id}/reabrir`
- `POST /negociacoes/{id}/desativar`
- `POST /negociacoes/{id}/ativar`
- `GET /negociacoes/{id}/atividades/nova`
- `POST /negociacoes/{id}/atividades`
- `GET /negociacoes/{id}/tentativas-reuniao/nova`
- `POST /negociacoes/{id}/tentativas-reuniao`
- `GET /negociacoes/{id}/reunioes/nova`
- `POST /negociacoes/{id}/reunioes`

Atividades:

- `GET /atividades`
- `GET /atividades/nova`
- `POST /atividades`
- `GET /atividades/{id}/editar`
- `POST /atividades/{id}`
- `POST /atividades/{id}/realizar`
- `POST /atividades/{id}/cancelar`
- `POST /atividades/{id}/desativar`
- `POST /atividades/{id}/ativar`

Tentativas de reunião:

- `GET /tentativas-reuniao`
- `GET /tentativas-reuniao/nova`
- `POST /tentativas-reuniao`
- `GET /tentativas-reuniao/{id}/editar`
- `POST /tentativas-reuniao/{id}`
- `POST /tentativas-reuniao/{id}/desativar`
- `POST /tentativas-reuniao/{id}/ativar`

Reuniões:

- `GET /reunioes`
- `GET /reunioes/nova`
- `POST /reunioes`
- `GET /reunioes/{id}`
- `GET /reunioes/{id}/editar`
- `POST /reunioes/{id}`
- `POST /reunioes/{id}/realizar`
- `POST /reunioes/{id}/cancelar`
- `POST /reunioes/{id}/desativar`
- `POST /reunioes/{id}/ativar`

Histórico:

- `GET /historico-comercial`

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

- acessa usuários, vendedores, escritórios, especificadores, clientes, funil, negociações, atividades, tentativas, reuniões e histórico;
- gerencia etapas do funil;
- cria, edita, move etapa, ganha, perde, reabre, realiza, cancela, ativa e desativa todos os registros permitidos.

Vendedor:

- acessa somente escritórios, especificadores e clientes com `vendedor_id` igual ao seu vínculo;
- acessa somente negociações com `vendedor_id` igual ao seu vínculo;
- acessa somente atividades, tentativas, reuniões e histórico com `vendedor_id` igual ao seu vínculo;
- ao criar escritório, cliente, negociação, atividade, tentativa ou reunião, o sistema força o `vendedor_id` do usuário logado;
- não acessa usuários nem vendedores.

Especificador:

- acessa apenas dashboard e perfil nesta etapa;
- não acessa `/escritorios`, `/clientes`, `/funil`, `/negociacoes`, `/atividades`, `/tentativas-reuniao`, `/reunioes` nem `/historico-comercial`.

As permissões estão em `config/permissions.php`. O escopo por vendedor fica centralizado em `app/Core/Scope.php`.

## Checklist Manual

1. Subir Docker: `docker compose up -d --build`.
2. Rodar migrations: `docker compose exec app php database/migrate.php`.
3. Login como admin: `admin@crmuno.local` / `password`.
4. Criar uma negociação, se ainda não existir.
5. Criar atividade vinculada à negociação.
6. Marcar atividade como realizada.
7. Confirmar registro no histórico da negociação.
8. Registrar tentativa de reunião vinculada à negociação.
9. Criar reunião vinculada à negociação.
10. Marcar reunião como realizada.
11. Confirmar histórico na tela de detalhe da negociação.
12. Criar vendedor A e vendedor B, se ainda não existirem.
13. Criar negociação A para vendedor A.
14. Criar negociação B para vendedor B.
15. Criar usuário vendedor vinculado ao vendedor A.
16. Fazer logout.
17. Login como vendedor A.
18. Confirmar que vendedor A vê apenas atividades, reuniões e histórico da própria carteira.
19. Tentar acessar atividade/reunião de vendedor B por URL direta e confirmar acesso negado.
20. Fazer logout.
21. Login como especificador.
22. Confirmar que especificador não acessa `/atividades`.
23. Confirmar que especificador não acessa `/tentativas-reuniao`.
24. Confirmar que especificador não acessa `/reunioes`.
25. Confirmar que especificador não acessa `/historico-comercial`.

## Segurança

- Todas as ações `POST` usam CSRF.
- Senhas usam `password_hash` e `password_verify`.
- Queries usam PDO prepared statements.
- Vendedor não pode usar `vendedor_id` enviado no formulário para assumir carteira de outro vendedor.
- Vendedor não pode criar, editar, mover ou encerrar negociação fora da própria carteira.
- Vendedor não pode criar, editar, realizar ou cancelar atividades/reuniões fora da própria carteira.
- Vendedor não pode registrar tentativa ou visualizar histórico fora da própria carteira.
- Negociações são encerradas por ações dedicadas de ganhar/perder, sem confiar em `status` enviado pelo formulário.
- Histórico comercial é append-only e registrado automaticamente nos principais eventos.
- Especificador não recebe permissões para cadastros comerciais internos nesta etapa.
