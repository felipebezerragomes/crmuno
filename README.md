# CRM Munó

CRM Munó em PHP 8.2, Apache e MySQL via Docker, sem Laravel, sem Node obrigatório e sem Composer obrigatório nesta etapa.

## Auditoria do protótipo

A auditoria técnica está em `docs/auditoria`. Ela compara o HTML original com o CRM atual e registra os ajustes recomendados para etapas futuras.

## Etapa 11D

A etapa 11D executa a QA final de aderência ao HTML original após 11A, 11B e 11C:

- valida Docker, migrations, lint PHP, rotas principais e `git diff --check`;
- testa fluxos de admin, vendedor com escopo de carteira e especificador bloqueado;
- confirma Relatórios, Círculo Munó, pontuação, estornos, eventos, orçamentos, importações, dashboard, funil e sidebar;
- gera screenshots desktop/mobile em `docs/auditoria/screenshots/11d/`;
- registra bugs pequenos encontrados e correções pontuais em `docs/auditoria/qa_final_html.md`.

Veredito da etapa: aprovado com ressalvas, mantendo como riscos remanescentes apenas itens fora do escopo ou dependentes de dados reais.

## Etapa 11C

A etapa 11C adiciona paridade funcional complementar com o HTML original:

- nova rota `GET /relatorios`, com escopo por papel e filtros por periodo, tipo e vendedor;
- relatorios de comercial, tentativas, reunioes, orcamentos, eventos e Circulo Muno;
- admin visualiza base geral ou vendedor filtrado; vendedor visualiza somente a propria carteira; especificador permanece bloqueado;
- eventos passam a ter categoria HTML e camada de pontuacao (`leve`, `tecnico`, `premium`);
- presenca em evento pontua pelo campo `camada` quando informado, preservando fallback por categoria antiga;
- custos de evento usam categorias finais do HTML e labels `cotado`/`fechado`;
- tentativas e orcamentos exibem nomenclatura comercial mais proxima do prototipo.

O relatorio da etapa fica em `docs/auditoria/correcoes_funcionais_html.md`.

## Etapa 11B

A etapa 11B aplica paridade visual com o HTML original sem alterar regras de negócio, banco, permissões ou integrações:

- sidebar de 216px com fundo ink, marca Munó, ícones lineares, estados ativos e rótulos acentuados;
- tokens visuais, raios, sombras, botões, badges, formulários, tabelas, cards e painéis aproximados do protótipo;
- dashboard e funil/kanban com hierarquia, espaçamento e microinterações mais próximas do HTML de referência;
- correções de encoding/copy em menus, títulos e rotas administrativas principais.

O relatório da etapa fica em `docs/auditoria/correcoes_visuais_html.md`.

## Etapa 08

Esta etapa amplia a carteira comercial com o modulo interno do Circulo Muno:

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
- categorias oficiais Traco, Materia, Forma e Icone;
- regras oficiais do HTML original para orcamento, venda, evento e conteudo;
- ledger append-only de creditos, debitos, ajustes, estornos e expiracoes;
- extratos e rankings de especificadores e escritorios;
- resumos materializados e totalmente recalculaveis;
- lancamentos manuais e estornos restritos ao admin;
- pontuacao automatica por orcamento emitido, venda realizada e presenca em evento;
- validade de 12 meses, equivalente a `vence12m(data)` do HTML original;
- estorno automatico para reversoes principais de orcamento e presenca em evento;
- historico automatico dos lancamentos do Circulo;
- escopo de acesso por vendedor;
- menus por permissao;
- dashboard com indicadores de negociacoes, atividades, reunioes, orcamentos e eventos.

Ainda nao foram implementados Portal do Especificador, resgate/catalogo de premios, campanhas avancadas, PDF, assinatura, envio real de e-mail/WhatsApp, Tiny, RD, GoAff, confirmacao publica, calendario, importacoes avancadas ou integracoes externas.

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
- `021_create_circulo_categorias.sql`
- `022_create_circulo_regras.sql`
- `023_create_circulo_lancamentos.sql`
- `024_create_circulo_resumos.sql`
- `025_update_historico_comercial_add_circulo_events.sql`
- `026_create_importacoes.sql`
- `027_create_importacao_linhas.sql`
- `028_update_historico_comercial_add_importacao_events.sql`
- `029_align_circulo_with_html_rules.sql`
- `030_update_eventos_add_html_metadata.sql`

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
- `circulo_categorias`
- `circulo_regras`
- `circulo_lancamentos`
- `circulo_resumos`
- `migrations`

## Rotas

Autenticacao:

- `GET /login`
- `POST /login`
- `POST /logout`
- `GET /dashboard`
- `GET /relatorios`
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

Circulo Muno:

- `GET /circulo`
- `GET /circulo/ranking`
- `GET /circulo/ranking/arquitetos`
- `GET /circulo/ranking/escritorios`
- `GET /circulo/arquitetos/{id}`
- `GET /circulo/escritorios/{id}`
- `GET /circulo/lancamentos`
- `GET /circulo/lancamentos/novo`
- `POST /circulo/lancamentos`
- `POST /circulo/lancamentos/{id}/estornar`
- `GET /circulo/regras`
- `GET /circulo/regras/nova`
- `POST /circulo/regras`
- `GET /circulo/regras/{id}/editar`
- `POST /circulo/regras/{id}`
- `POST /circulo/regras/{id}/desativar`
- `POST /circulo/regras/{id}/ativar`
- `GET /circulo/categorias`
- `GET /circulo/categorias/nova`
- `POST /circulo/categorias`
- `GET /circulo/categorias/{id}/editar`
- `POST /circulo/categorias/{id}`
- `POST /circulo/categorias/{id}/desativar`
- `POST /circulo/categorias/{id}/ativar`
- `POST /circulo/recalcular`
- `POST /circulo/arquitetos/{id}/recalcular`
- `POST /circulo/escritorios/{id}/recalcular`

Importacoes:

- `GET /importacoes`
- `GET /importacoes/nova`
- `POST /importacoes/preview`
- `GET /importacoes/{id}`
- `POST /importacoes/{id}/confirmar`
- `POST /importacoes/{id}/cancelar`
- `GET /importacoes/templates/{tipo}`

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

- acessa usuarios, vendedores, escritorios, especificadores, clientes, funil, negociacoes, atividades, tentativas, reunioes, produtos, orcamentos, eventos, relatorios, Circulo Muno e historico;
- gerencia categorias e regras, cria lancamentos manuais, estorna e recalcula resumos;
- cria preview, confirma, cancela e visualiza todas as importacoes manuais;
- importa vendedores, escritorios, especificadores, clientes e produtos por CSV;
- gerencia etapas do funil;
- cria, edita, move etapa, ganha, perde, reabre, realiza, cancela, envia, aprova, recusa, duplica, ativa e desativa todos os registros permitidos.

Vendedor:

- acessa somente escritorios, especificadores e clientes com `vendedor_id` igual ao seu vinculo;
- acessa somente negociacoes com `vendedor_id` igual ao seu vinculo;
- acessa somente atividades, tentativas, reunioes e historico com `vendedor_id` igual ao seu vinculo;
- acessa somente orcamentos com `vendedor_id` igual ao seu vinculo;
- acessa somente eventos, convites e custos com `vendedor_id` igual ao seu vinculo;
- acessa relatorios somente da propria carteira;
- consulta dashboard, rankings, extratos e lancamentos do Circulo somente da propria carteira;
- cria preview, confirma, cancela e visualiza importacoes da propria carteira;
- importa apenas especificadores e clientes; o `vendedor_id` do CSV e ignorado e substituido pelo vendedor vinculado ao usuario;
- nao gerencia regras/categorias, nao cria lancamento manual e nao recalcula globalmente;
- visualiza somente produtos ativos;
- ao criar registros comerciais ou eventos, o sistema forca o `vendedor_id` do usuario logado;
- so pode convidar especificadores, escritorios e clientes da propria carteira; convite avulso fica restrito ao admin;
- nao acessa usuarios nem vendedores.

Especificador:

- acessa apenas dashboard e perfil nesta etapa;
- nao acessa `/escritorios`, `/clientes`, `/funil`, `/negociacoes`, `/atividades`, `/tentativas-reuniao`, `/reunioes`, `/produtos`, `/orcamentos`, `/eventos`, `/relatorios`, `/circulo`, `/importacoes` nem `/historico-comercial`.

## Etapa 09

A etapa 09 adiciona o modulo de Importacoes Manuais por CSV. O arquivo e salvo fora de `public_html`, em `storage/imports`, e a primeira leitura cria somente um preview: nenhuma entidade final e gravada antes da confirmacao.

Novas migrations:

- `database/migrations/026_create_importacoes.sql`
- `database/migrations/027_create_importacao_linhas.sql`
- `database/migrations/028_update_historico_comercial_add_importacao_events.sql`

Comando para aplicar:

```bash
docker compose exec app php database/migrate.php
```

Novas tabelas:

- `importacoes`: cabecalho do upload, usuario, vendedor, tipo, status, arquivo salvo, delimitador e totais.
- `importacao_linhas`: linha normalizada, status, acao prevista, erros, avisos e entidade criada/atualizada depois da confirmacao.

Formatos suportados:

- arquivo `.csv`;
- primeira linha como cabecalho;
- delimitador virgula ou ponto e virgula;
- UTF-8;
- limite configuravel por `IMPORT_CSV_MAX_BYTES`;
- Excel deve exportar/salvar como CSV UTF-8.

Tipos e cabecalhos:

```csv
nome,email,telefone,ativo
```

```csv
vendedor_email,vendedor_id,nome,telefone,email,instagram,site,cidade,uf,endereco,observacoes,ativo
```

```csv
vendedor_email,vendedor_id,escritorio_nome,escritorio_id,nome,email,telefone,cidade,uf,ativo
```

```csv
vendedor_email,vendedor_id,arquiteto_email,arquiteto_id,nome,documento,telefone,email,instagram,cidade,uf,endereco,origem,observacoes,ativo
```

```csv
sku,nome,descricao,categoria,unidade,preco_unitario,pecas_por_m2,ativo
```

Exemplo de produtos:

```csv
sku,nome,descricao,categoria,unidade,preco_unitario,pecas_por_m2,ativo
PISO-001,Piso Muno,Porcelanato acetinado,Revestimentos,m2,129.90,4,sim
,Produto sem preco,Deve falhar,Teste,un,,,
```

Exemplo de clientes:

```csv
vendedor_email,vendedor_id,arquiteto_email,arquiteto_id,nome,documento,telefone,email,instagram,cidade,uf,endereco,origem,observacoes,ativo
vendedor.a@exemplo.com,,arq.a@exemplo.com,,Cliente A,12345678900,11999999999,cliente.a@exemplo.com,@clientea,Sao Paulo,SP,Rua A,Indicacao,Cliente importado,sim
```

Exemplo de especificadores:

```csv
vendedor_email,vendedor_id,escritorio_nome,escritorio_id,nome,email,telefone,cidade,uf,ativo
vendedor.a@exemplo.com,,Studio A,,Arquiteta A,arq.a@exemplo.com,11988888888,Sao Paulo,SP,sim
```

Fluxo:

1. Acessar `/importacoes`.
2. Criar nova importacao em `/importacoes/nova`.
3. Enviar CSV.
4. Revisar preview com total, linhas validas, invalidas, ignoradas, acao prevista e erros por linha.
5. Confirmar para gravar apenas linhas validas ou cancelar enquanto o status ainda for `preview`.
6. Conferir o detalhe final com linhas importadas, atualizadas e erros de processamento.

Regras de escopo:

- Admin pode importar vendedores, escritorios, especificadores, clientes e produtos.
- Admin pode selecionar um vendedor padrao; se o CSV trouxer outro vendedor, a linha fica invalida.
- Admin pode deixar o vendedor padrao vazio e informar `vendedor_id` ou `vendedor_email` por linha nos tipos que exigem carteira.
- Vendedor importa apenas especificadores e clientes.
- Vendedor sempre usa o `vendedor_id` da sessao; qualquer `vendedor_id` ou `vendedor_email` do CSV e ignorado.
- Vendedor nao importa vendedores, escritorios nem produtos.
- Vendedor nao vincula cliente/especificador a escritorio ou especificador de outro vendedor.
- Especificador nao acessa importacoes.

Como testar:

- Produtos: baixar `/importacoes/templates/produtos`, criar um CSV com uma linha valida e uma invalida, enviar como admin, confirmar preview e verificar o produto criado/atualizado em `/produtos`.
- Clientes: baixar `/importacoes/templates/clientes`, usar `vendedor_email` ou `vendedor_id`, confirmar preview e verificar o cliente em `/clientes`.
- Especificadores: baixar `/importacoes/templates/arquitetos`, usar escritorio da mesma carteira, confirmar e verificar em `/arquitetos`.
- Bloqueio vendedor: login como vendedor, tentar abrir template/importacao de produtos e confirmar bloqueio; importar cliente com `vendedor_id` de outro vendedor e confirmar que o sistema usa a carteira do login.
- Bloqueio especificador: login como especificador e confirmar que `/importacoes` redireciona para o dashboard.

## Regras De Pontuacao

- `circulo_lancamentos` e a fonte da verdade; `circulo_resumos` e apenas uma projecao recalculavel.
- Creditos e ajustes positivos somam; debitos e ajustes negativos reduzem os pontos validos.
- Lancamentos vencidos deixam de compor os pontos validos e entram em pontos expirados.
- Lancamentos estornados deixam de compor o saldo e recebem um registro adicional do tipo `estorno`.
- A categoria e escolhida pela faixa ativa que contem os pontos validos: Traco (0-49), Materia (50-149), Forma (150-299) e Icone (300+).
- Todos os creditos oficiais vencem em 12 meses. No backend, regras com `validade_dias = 365` usam a mesma semantica de `vence12m(data)` do HTML: adicionar 1 ano calendario a data do lancamento.
- Orcamento enviado/emitido gera `orcamento_emitido` (+3). Acima de R$ 20.000 gera tambem `orcamento_acima_20k` (+5). Acima de R$ 50.000 gera tambem `orcamento_acima_50k` (+15). O HTML usa comparacao estrita `> 20000` e `> 50000`, e as faixas sao cumulativas.
- Orcamento aprovado e tratado como `venda_realizada`: `floor(total / 1000) * 2`, com teto de 100 pontos.
- Presenca em evento usa `camada` quando informada: `leve` pontua `evento_leve` (+5), `tecnico` pontua `evento_tecnico` (+7) e `premium` pontua `evento_premium` (+10). Eventos antigos sem camada continuam usando o fallback por categoria (`cafe`, `visita` e `relacionamento` como leve; `treinamento`, `showroom` e `palestra` como tecnico; demais como premium).
- O destino da pontuacao de convite segue o HTML: convite de especificador pontua o especificador; convite de escritorio pontua o escritorio; convite de cliente pontua o especificador vinculado ao cliente; convite avulso nao pontua.
- Escritorios aparecem como participantes do Circulo e o resumo/extrato de escritorio consolida lancamentos diretos do escritorio e lancamentos dos especificadores vinculados, indicando quando o ponto veio via especificador.
- Foto simples, foto profissional, post marcando, post colaborativo e video/case sao regras manuais nomeadas nesta etapa.
- Reuniao realizada nao pontua automaticamente, pois nao aparece como regra final de pontos no HTML original.
- A chave logica `regra + entidade + origem_tipo + origem_id` evita duplicidade automatica.
- Reversoes principais geram estorno automatico append-only por origem: ausencia apos presenca, convite desativado, evento cancelado e orcamento enviado cancelado. Estorno manual administrativo continua disponivel.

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
45. Login como admin e acessar `/circulo/categorias`; confirmar `traco`, `materia`, `forma` e `icone`.
46. Acessar `/circulo/regras`; confirmar `orcamento_emitido`, `orcamento_acima_20k`, `orcamento_acima_50k`, `venda_realizada`, `evento_leve`, `evento_tecnico`, `evento_premium`, `foto_simples`, `foto_profissional`, `post_marcando`, `post_colaborativo`, `video_case` e `ajuste_manual`.
47. Criar escritorio e especificador para os vendedores A e B.
48. Criar credito manual nomeado para o especificador A em `/circulo/lancamentos/novo`.
49. Conferir o credito no extrato e no ranking de especificadores.
50. Estornar o credito informando o motivo e confirmar a retirada do saldo valido.
51. Criar orcamento do especificador A, enviar e confirmar `orcamento_emitido` com 3 pontos.
52. Criar/enviar orcamento acima de R$ 20.000 e confirmar tambem `orcamento_acima_20k` com 5 pontos.
53. Criar/enviar orcamento acima de R$ 50.000 e confirmar tambem `orcamento_acima_50k` com 15 pontos.
54. Aprovar orcamento e confirmar `venda_realizada` com 2 pontos por R$ 1.000, usando `floor` e teto de 100.
55. Criar evento leve, convidar especificador, confirmar convite, marcar presente e confirmar 5 pontos.
56. Criar evento tecnico, convidar escritorio, confirmar convite, marcar presente e confirmar 7 pontos no escritorio.
57. Criar evento premium, convidar cliente vinculado a especificador, confirmar convite, marcar presente e confirmar 10 pontos no especificador do cliente.
58. Repetir a mesma acao automatica e confirmar que o credito nao foi duplicado.
59. Reverter presenca para ausencia e confirmar estorno automatico append-only.
60. Cancelar evento com presenca pontuada e confirmar estorno automatico, se aplicavel.
61. Criar reuniao do especificador A e marcar realizada; confirmar que reuniao nao pontua automaticamente.
62. Recalcular o resumo do especificador e confirmar as categorias Traco/Materia/Forma/Icone.
63. Criar credito manual para o escritorio A e conferir ranking/extrato de escritorios com lancamentos diretos e via especificadores.
64. Login como vendedor A e confirmar que o ranking mostra somente sua carteira.
65. Confirmar acesso ao extrato do especificador A.
66. Tentar abrir o extrato do especificador/escritorio B por URL direta e confirmar bloqueio.
67. Tentar acessar `/circulo/regras`, `/circulo/categorias` e `/circulo/lancamentos/novo` como vendedor e confirmar bloqueio.
68. Login como especificador e confirmar que `/circulo` redireciona para o dashboard.
69. Login como admin e acessar `/importacoes`.
70. Baixar o template de produtos.
71. Criar CSV de produtos com uma linha valida e uma invalida.
72. Enviar CSV e confirmar que o preview mostra uma linha valida e uma invalida.
73. Confirmar a importacao e verificar que apenas a linha valida foi gravada.
74. Baixar o template de clientes.
75. Criar CSV de clientes para vendedor A.
76. Confirmar preview e processar importacao.
77. Verificar cliente criado/atualizado em `/clientes`.
78. Criar CSV de especificadores com escritorio da carteira.
79. Confirmar importacao e vinculo com vendedor/escritorio.
80. Criar CSV de vendedores e importar como admin.
81. Criar CSV de escritorios e importar como admin.
82. Criar uma importacao em preview e cancelar antes de confirmar.
83. Confirmar que importacao cancelada nao grava entidades finais.
84. Criar usuario vendedor A.
85. Login como vendedor A e acessar `/importacoes`.
86. Tentar importar produtos como vendedor A e confirmar bloqueio.
87. Importar cliente com `vendedor_id` de vendedor B no CSV.
88. Confirmar que o cliente fica vinculado ao vendedor A.
85. Tentar importar especificador usando escritorio de vendedor B e confirmar linha invalida.
86. Confirmar que vendedor A ve somente importacoes da propria carteira.
87. Login como especificador.
88. Confirmar que `/importacoes` redireciona para o dashboard.
89. Conferir historico comercial de importacao quando houver `vendedor_id` associado.

## Seguranca

- Todas as acoes `POST` usam CSRF.
- Senhas usam `password_hash` e `password_verify`.
- Queries usam PDO prepared statements.
- Vendedor nao pode usar `vendedor_id` enviado no formulario para assumir carteira de outro vendedor.
- Escopo de eventos, convites e custos e validado novamente no backend em todas as operacoes.
- Totais de custos sao calculados no backend; valores enviados pelo navegador nao sao aceitos como totais do evento.
- Lancamentos do Circulo derivam o `vendedor_id` do participante selecionado.
- Vendedor nao cria lancamentos manuais, nao estorna, nao gerencia regras/categorias e nao recalcula globalmente.
- Extratos e rankings do Circulo aplicam escopo novamente no backend.
- Lancamentos existentes nao sao editados; correcoes usam estorno ou novo ajuste.
- Vendedor nao pode criar, editar, mover ou encerrar negociacao fora da propria carteira.
- Vendedor nao pode criar, editar, realizar ou cancelar atividades/reunioes fora da propria carteira.
- Vendedor nao pode criar, editar, enviar, aprovar, recusar, cancelar ou duplicar orcamento fora da propria carteira.
- Vendedor nao pode registrar tentativa ou visualizar historico fora da propria carteira.
- Negociacoes sao encerradas por acoes dedicadas de ganhar/perder, sem confiar em `status` enviado pelo formulario.
- Orcamentos mudam de status somente por acoes dedicadas, sem confiar em `status` enviado pelo formulario.
- Totais de orcamento sao recalculados no backend a partir dos itens, desconto e frete.
- Historico comercial e append-only e registrado automaticamente nos principais eventos.
- Especificador nao recebe permissoes para cadastros comerciais internos nesta etapa.
- Upload de importacao aceita apenas `.csv`, salva com nome interno aleatorio e fica fora de `public_html`.
- Preview nao grava entidades finais; somente a confirmacao processa linhas validas.
- Linhas invalidas permanecem registradas com erros e nao sao importadas.
- Importacao nunca executa delete nem interpreta conteudo do CSV como codigo.
- Admin pode importar dados globais; vendedor importa apenas clientes e especificadores da propria carteira.
- Vendedor nao pode assumir carteira de outro vendedor por `vendedor_id` ou `vendedor_email` no CSV.
- Templates de importacao sao liberados apenas para tipos permitidos ao papel do usuario.
