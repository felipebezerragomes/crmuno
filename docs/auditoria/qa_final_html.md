# QA final de aderencia ao HTML original - Etapa 11D

Data da execucao: 24/06/2026.

## 1. Resumo da QA

A Etapa 11D validou o CRM apos as etapas 11A, 11B e 11C, comparando rotas, permissoes, regras do Circulo Muno, relatorios, telas principais, responsividade e copy visivel contra o HTML original.

Resultado: **aprovado com ressalvas**. O sistema atende aos criterios funcionais centrais e esta visualmente proximo do prototipo nas telas auditadas. As ressalvas restantes sao itens fora do escopo da 11D ou dependentes de dados reais/QA visual mais ampla.

## 2. Ambiente testado

- Docker Compose local com `app` e `db`.
- Aplicacao em `http://localhost:8080`.
- Banco `crmuno` com migrations ate `030_update_eventos_add_html_metadata.sql`.
- Navegacao HTTP com PowerShell `Invoke-WebRequest`.
- Screenshots com Google Chrome headless via DevTools Protocol e Node.js bundled do Codex.
- Massa temporaria de QA criada com prefixo `[QA11D]` para dois vendedores, dois escritorios, dois especificadores, dois clientes, negociacoes, importacao, orcamentos e eventos.
- Massa temporaria removida ao final; conferencia por SQL retornou zero registros `[QA11D]` remanescentes nas entidades principais.

## 3. Comandos executados

- `docker compose up -d --build` - OK.
- `docker compose exec -T app php database/migrate.php` - OK; migrations ja aplicadas.
- `docker compose exec -T app sh -lc "find /var/www/html -name '*.php' -print0 | xargs -0 -n1 php -l"` - OK; sem erros de sintaxe.
- `powershell.exe -ExecutionPolicy Bypass -File .\_codex_qa11d_http.ps1` - OK; 59 checagens HTTP passaram.
- `node .\_codex_qa11d_screenshots.js` - OK; 22 screenshots gerados.
- `git diff --check` - OK no fechamento da etapa.

## 4. Rotas testadas

Como admin, as rotas principais abaixo retornaram HTTP 200, sem fatal errors, sem stack traces e sem mojibake no HTML:

- `/login`
- `/dashboard`
- `/usuarios`
- `/vendedores`
- `/escritorios`
- `/arquitetos`
- `/clientes`
- `/funil`
- `/negociacoes`
- `/atividades`
- `/tentativas-reuniao`
- `/reunioes`
- `/historico-comercial`
- `/produtos`
- `/orcamentos`
- `/eventos`
- `/circulo`
- `/circulo/ranking`
- `/circulo/lancamentos`
- `/circulo/regras`
- `/circulo/categorias`
- `/importacoes`
- `/relatorios`

## 5. Testes por papel

Admin:

- Login com `admin@crmuno.local` / `password` funcionou.
- Rotas administrativas, comerciais, Circulo, importacoes e relatorios abriram.
- Relatorios exibem titulo e copy com acentuacao correta.

Vendedor:

- Login temporario `qa11d.vendedor.login@crmuno.local` funcionou.
- Dashboard, perfil, escritorios, especificadores, clientes, funil, negociacoes, atividades, tentativas, reunioes, historico, produtos ativos, orcamentos, eventos, Circulo, importacoes e relatorios abriram no escopo da propria carteira.
- Teste com `vendedor_id` forcado de outro vendedor em `/relatorios` nao expos marcadores da carteira B.
- `/usuarios`, `/vendedores`, `/circulo/regras` e `/circulo/categorias` redirecionaram para `/dashboard`.

Especificador:

- Login temporario `qa11d.especificador.login@crmuno.local` funcionou.
- `/dashboard` e `/perfil` abriram.
- `/relatorios`, `/circulo`, `/negociacoes`, `/eventos`, `/importacoes`, `/usuarios` e `/vendedores` redirecionaram para `/dashboard`.

## 6. Testes do Circulo

A bateria temporaria de QA do Circulo passou integralmente:

- Categorias ativas confirmadas: Traco, Materia, Forma e Icone.
- Faixas confirmadas: `0-49`, `50-149`, `150-299` e `300+`.
- Regra antiga `reuniao_realizada_arquiteto` permanece inativa e sem automatismo.
- Orcamento enviado de R$ 60 mil gerou `orcamento_emitido` (+3), `orcamento_acima_20k` (+5) e `orcamento_acima_50k` (+15).
- Orcamento aprovado gerou `venda_realizada` com teto de 100 pontos.
- Orcamento cancelado estornou automaticamente os creditos emitidos.
- Evento leve gerou +5 sem duplicidade em repeticao.
- Ausencia/cancelamento geraram estorno automatico append-only.
- Evento tecnico pontuou escritorio com +7.
- Evento premium para cliente pontuou o especificador vinculado com +10.
- Reuniao realizada nao gerou pontuacao automatica.
- Ranking e extratos refletiram pontos validos e categorias corretas.

Observacao: eventos futuros entram em `pontos_total`, mas so entram em `pontos_validos` quando `data_lancamento <= NOW()`. Esse comportamento esta coerente com o calculo atual de validade/ranking.

## 7. Testes visuais

Verificacoes realizadas por screenshot e HTML:

- Sidebar com marca Muno, icones, rotulos e estado ativo.
- Dashboard com cards, paineis e hierarquia proxima ao HTML.
- Funil responsivo sem overflow critico.
- Negociacoes, orcamentos, eventos, Circulo, relatorios e importacoes renderizam em desktop e mobile.
- Textos visiveis sem mojibake nas respostas HTTP.
- `CRM Munó`, `Círculo Munó`, `Relatórios`, `Negociações`, `Orçamentos`, `Importações` e demais titulos principais aparecem com acentuacao correta.
- Filtros mobile de relatorios, negociacoes, orcamentos e eventos ficaram compactos apos ajuste responsivo.

## 8. Screenshots gerados

Diretorio: `docs/auditoria/screenshots/11d/`.

Foram geradas capturas desktop e mobile para:

- `login`
- `dashboard`
- `sidebar-dashboard`
- `funil`
- `negociacoes`
- `orcamentos`
- `eventos`
- `circulo`
- `circulo-ranking`
- `relatorios`
- `importacoes`

Total: 22 arquivos PNG. Todos foram gerados com tamanho valido, sem captura vazia.

## 9. Bugs encontrados

- Recalculo consolidado de escritorio no Circulo falhava em PDO quando a query usava o mesmo placeholder nomeado `:entidade_id` em duas partes do `OR`.
- Em mobile, formularios `.search-form--wide` mantinham `flex-basis` de desktop e transformavam filtros em blocos altos demais.
- Labels/titulos de Relatorios estavam sem acento em pontos de navegacao (`Relatorios`).

## 10. Correcoes pequenas aplicadas

- `app/Models/CirculoLancamento.php`: separacao do placeholder de escritorio para `:arquiteto_escritorio_id`, corrigindo o recalculo consolidado.
- `public_html/assets/css/app.css`: ajuste responsivo para remover `flex-basis` de filtros largos no breakpoint mobile.
- `app/Controllers/RelatorioController.php`, `app/Views/layout/sidebar.php` e `app/Views/pages/dashboard.php`: copy visivel de `Relatórios` corrigida.

## 11. Riscos remanescentes

- Dados legados anteriores a 11A/11C podem exigir saneamento manual ou recalculo caso tenham categorias/regras antigas em uso real.
- Eventos antigos sem `camada` continuam dependendo do fallback por categoria, conforme planejado.
- Importacao CSV ainda merece hardening com arquivos reais grandes, dialetos de Excel e caracteres variados.
- Portal do especificador, premios/resgates, PDF/exportacao e integracoes externas continuam fora do escopo implementado.
- QA visual foi feita por screenshots e inspecao manual amostral; nao houve comparacao pixel-perfect automatizada contra o HTML.

## 12. Veredito final

**Aprovado com ressalvas.**

O CRM esta funcionalmente aderente aos fluxos centrais do HTML original apos 11A/11B/11C: rotas principais acessam, relatorios existem, Circulo segue categorias e pontuacoes finais, eventos/orcamentos estornam corretamente, vendedor fica escopado a propria carteira e especificador permanece bloqueado dos modulos internos. As ressalvas restantes nao impedem a conclusao da 11D.
