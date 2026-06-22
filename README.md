# CRM Muno

CRM Muno em PHP 8.2, Apache e MySQL via Docker, sem Laravel, sem Node obrigatorio e sem Composer obrigatorio nesta etapa.

## Etapa 07

Esta etapa amplia a carteira comercial com o modulo interno de eventos, convites e custos:

- CRUD de usuarios, vendedores e especificadores;
- CRUD de escritorios;
- CRUD de clientes;
- vinculo entre vendedor, escritorio, especificador e cliente;
- funil comercial com etapas configuraveis por admin;
- CRUD de negociacoes;
- mudanca de etapa, ganhar, perder, reabrir, ativar e desativar negociacao;
- migration runner simples em `database/migrate.php`;
- atividades/tarefas comerciais;
- tentativas de reuniao;
- reunioes agendadas e realizadas;
- historico comercial append-only;
- integracao de atividades, tentativas, reunioes, orcamentos e historico no detalhe da negociacao;
- CRUD de produtos;
- CRUD de orcamentos;
- itens de orcamento com snapshot de produto, quantidade, m2, desconto e total;
- calculo backend de subtotal, desconto, frete e total;
- status de orcamento: rascunho, enviado, aprovado, recusado e cancelado;
- criacao de orcamento a partir de negociacao;
- envio, aprovacao, recusa, cancelamento e duplicacao de orcamento;
- historico automatico para criacao, edicao, itens e status de orcamento;
- CRUD de eventos com estados rascunho, agendado, realizado e cancelado;
- convites de especificadores, escritorios, clientes e contatos avulsos;
- confirmacao, recusa, presenca e ausencia dos convidados;
- planejamento e realizacao de custos por categoria;
- totais de custos materializados e recalculados no evento;
- historico automatico de eventos, convites, presencas e custos;
- escopo de acesso por vendedor;
- menus por permissao;
- dashboard com indicadores de negociacoes, atividades, reunioes, orcamentos e eventos.

Ainda nao foram implementados PDF, assinatura, envio real de e-mail/WhatsApp, Tiny, RD, GoAff, Circulo Muno, confirmacao publica, calendario, importacoes avancadas ou integracoes externas.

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

Se o volume `db_data` ja existir, o MySQL nao executa automaticamente novas migrations de `docker-entrypoint-initdb.d`. Para desenvolvimento, aplique as migrations novas manualmente:

```bash
docker compose exec app php database/migrate.php
```

O runner cria a tabela `migrations`, aplica apenas arquivos `.sql` ainda nao registrados em `database/migrations/` e mostra a saida no terminal.

## Banco

Configuracao local:

```txt
Host: db
Banco: crmuno
Usuario: crmuno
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
- `013_create_produtos.sql`
- `014_create_orcamentos.sql`
- `015_create_orcamento_itens.sql`
- `016_update_historico_comercial_add_orcamento_events.sql`
- `017_create_eventos.sql`
- `018_create_evento_convites.sql`
- `019_create_evento_orcamentos.sql`
- `020_update_historico_comercial_add_evento_events.sql`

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
- `produtos`
- `orcamentos`
- `orcamento_itens`
- `eventos`
- `evento_convites`
- `evento_orcamentos`
- `migrations`

## Rotas

Autenticacao:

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

Negociacoes:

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
- `GET /negociacoes/{id}/orcamentos/novo`
- `POST /negociacoes/{id}/orcamentos`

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

Tentativas de reuniao:

- `GET /tentativas-reuniao`
- `GET /tentativas-reuniao/nova`
- `POST /tentativas-reuniao`
- `GET /tentativas-reuniao/{id}/editar`
- `POST /tentativas-reuniao/{id}`
- `POST /tentativas-reuniao/{id}/desativar`
- `POST /tentativas-reuniao/{id}/ativar`

Reunioes:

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

Historico:

- `GET /historico-comercial`

Produtos:

- `GET /produtos`
- `GET /produtos/novo`
- `POST /produtos`
- `GET /produtos/{id}/editar`
- `POST /produtos/{id}`
- `POST /produtos/{id}/desativar`
- `POST /produtos/{id}/ativar`

Orcamentos:

- `GET /orcamentos`
- `GET /orcamentos/novo`
- `POST /orcamentos`
- `GET /orcamentos/{id}`
- `GET /orcamentos/{id}/editar`
- `POST /orcamentos/{id}`
- `POST /orcamentos/{id}/enviar`
- `POST /orcamentos/{id}/aprovar`
- `POST /orcamentos/{id}/recusar`
- `POST /orcamentos/{id}/cancelar`
- `POST /orcamentos/{id}/duplicar`
- `POST /orcamentos/{id}/itens`
- `GET /orcamentos/{id}/itens/{itemId}/editar`
- `POST /orcamentos/{id}/itens/{itemId}`
- `POST /orcamentos/{id}/itens/{itemId}/remover`

Eventos:

- `GET /eventos`
- `GET /eventos/novo`
- `POST /eventos`
- `GET /eventos/{id}`
- `GET /eventos/{id}/editar`
- `POST /eventos/{id}`
- `POST /eventos/{id}/cancelar`
- `POST /eventos/{id}/realizar`
- `POST /eventos/{id}/desativar`
- `POST /eventos/{id}/ativar`
- `GET /eventos/{id}/convites`
- `GET /eventos/{id}/convites/novo`
- `POST /eventos/{id}/convites`
- `GET /eventos/{id}/convites/{conviteId}/editar`
- `POST /eventos/{id}/convites/{conviteId}`
- `POST /eventos/{id}/convites/{conviteId}/confirmar`
- `POST /eventos/{id}/convites/{conviteId}/recusar`
- `POST /eventos/{id}/convites/{conviteId}/presente`
- `POST /eventos/{id}/convites/{conviteId}/ausente`
- `POST /eventos/{id}/convites/{conviteId}/desativar`
- `POST /eventos/{id}/convites/{conviteId}/ativar`
- `GET /eventos/{id}/orcamentos`
- `GET /eventos/{id}/orcamentos/novo`
- `POST /eventos/{id}/orcamentos`
- `GET /eventos/{id}/orcamentos/{custoId}/editar`
- `POST /eventos/{id}/orcamentos/{custoId}`
- `POST /eventos/{id}/orcamentos/{custoId}/cancelar`
- `POST /eventos/{id}/orcamentos/{custoId}/desativar`
- `POST /eventos/{id}/orcamentos/{custoId}/ativar`

Usuarios:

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

Escritorios:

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

## Permissoes E Escopo

Admin:

- acessa usuarios, vendedores, escritorios, especificadores, clientes, funil, negociacoes, atividades, tentativas, reunioes, produtos, orcamentos, eventos e historico;
- gerencia etapas do funil;
- cria, edita, move etapa, ganha, perde, reabre, realiza, cancela, envia, aprova, recusa, duplica, ativa e desativa todos os registros permitidos.

Vendedor:

- acessa somente escritorios, especificadores e clientes com `vendedor_id` igual ao seu vinculo;
- acessa somente negociacoes com `vendedor_id` igual ao seu vinculo;
- acessa somente atividades, tentativas, reunioes e historico com `vendedor_id` igual ao seu vinculo;
- acessa somente orcamentos com `vendedor_id` igual ao seu vinculo;
- acessa somente eventos, convites e custos com `vendedor_id` igual ao seu vinculo;
- visualiza somente produtos ativos;
- ao criar registros comerciais ou eventos, o sistema forca o `vendedor_id` do usuario logado;
- so pode convidar especificadores, escritorios e clientes da propria carteira; convite avulso fica restrito ao admin;
- nao acessa usuarios nem vendedores.

Especificador:

- acessa apenas dashboard e perfil nesta etapa;
- nao acessa `/escritorios`, `/clientes`, `/funil`, `/negociacoes`, `/atividades`, `/tentativas-reuniao`, `/reunioes`, `/produtos`, `/orcamentos`, `/eventos` nem `/historico-comercial`.

As permissoes estao em `config/permissions.php`. O escopo por vendedor fica centralizado em `app/Core/Scope.php`.

## Checklist Manual

1. Subir Docker: `docker compose up -d --build`.
2. Rodar migrations: `docker compose exec app php database/migrate.php`.
3. Login como admin: `admin@crmuno.local` / `password`.
4. Criar uma negociacao, se ainda nao existir.
5. Criar atividade vinculada a negociacao.
6. Marcar atividade como realizada.
7. Confirmar registro no historico da negociacao.
8. Registrar tentativa de reuniao vinculada a negociacao.
9. Criar reuniao vinculada a negociacao.
10. Marcar reuniao como realizada.
11. Confirmar historico na tela de detalhe da negociacao.
12. Criar produto ativo em `/produtos`.
13. Criar orcamento vinculado a cliente e negociacao.
14. Adicionar item ao orcamento e confirmar subtotal, desconto, frete e total.
15. Enviar orcamento.
16. Aprovar, recusar ou cancelar conforme o fluxo permitido.
17. Duplicar um orcamento e confirmar nova numeracao em rascunho.
18. Confirmar registro de orcamento no historico comercial e no detalhe da negociacao.
19. Criar vendedor A e vendedor B, se ainda nao existirem.
20. Criar negociacao/orcamento A para vendedor A.
21. Criar negociacao/orcamento B para vendedor B.
22. Criar usuario vendedor vinculado ao vendedor A.
23. Fazer logout.
24. Login como vendedor A.
25. Confirmar que vendedor A ve apenas atividades, reunioes, orcamentos e historico da propria carteira.
26. Tentar acessar atividade/reuniao/orcamento de vendedor B por URL direta e confirmar acesso negado.
27. Fazer logout.
28. Login como especificador.
29. Confirmar que especificador nao acessa `/atividades`.
30. Confirmar que especificador nao acessa `/tentativas-reuniao`.
31. Confirmar que especificador nao acessa `/reunioes`.
32. Confirmar que especificador nao acessa `/produtos`.
33. Confirmar que especificador nao acessa `/orcamentos`.
34. Confirmar que especificador nao acessa `/historico-comercial`.
35. Login como admin e criar um evento agendado em `/eventos`.
36. Adicionar convites de especificador, escritorio, cliente e contato avulso.
37. Confirmar um convite, recusar outro e registrar presenca/ausencia nos confirmados.
38. Criar custos previstos e realizados e conferir os totais no evento.
39. Cancelar um custo e confirmar que ele deixa de compor os totais.
40. Marcar o evento como realizado e conferir o historico automatico.
41. Criar eventos para vendedor A e vendedor B.
42. Login como vendedor A e confirmar que apenas eventos da propria carteira aparecem.
43. Tentar acessar evento, convite e custo de vendedor B por URL direta e confirmar acesso negado.
44. Login como especificador e confirmar que `/eventos` nao pode ser acessado.

## Seguranca

- Todas as acoes `POST` usam CSRF.
- Senhas usam `password_hash` e `password_verify`.
- Queries usam PDO prepared statements.
- Vendedor nao pode usar `vendedor_id` enviado no formulario para assumir carteira de outro vendedor.
- Escopo de eventos, convites e custos e validado novamente no backend em todas as operacoes.
- Totais de custos sao calculados no backend; valores enviados pelo navegador nao sao aceitos como totais do evento.
- Vendedor nao pode criar, editar, mover ou encerrar negociacao fora da propria carteira.
- Vendedor nao pode criar, editar, realizar ou cancelar atividades/reunioes fora da propria carteira.
- Vendedor nao pode criar, editar, enviar, aprovar, recusar, cancelar ou duplicar orcamento fora da propria carteira.
- Vendedor nao pode registrar tentativa ou visualizar historico fora da propria carteira.
- Negociacoes sao encerradas por acoes dedicadas de ganhar/perder, sem confiar em `status` enviado pelo formulario.
- Orcamentos mudam de status somente por acoes dedicadas, sem confiar em `status` enviado pelo formulario.
- Totais de orcamento sao recalculados no backend a partir dos itens, desconto e frete.
- Historico comercial e append-only e registrado automaticamente nos principais eventos.
- Especificador nao recebe permissoes para cadastros comerciais internos nesta etapa.
