# 02 - Inventario do CRM atual

Fonte de verdade analisada: `public_html/index.php`, `app/Controllers`, `app/Services`, `app/Models`, `app/Views`, `config/permissions.php`, `app/Core/Scope.php`, `database/migrations`, `database/migrate.php`, `public_html/assets` e `README.md`.

## Visao tecnica

- Stack: PHP 8.2, Apache, MySQL, Docker Compose, sem Laravel, sem Composer obrigatorio.
- Roteamento: router proprio em `public_html/index.php`.
- Persistencia: PDO MySQL com migrations SQL sequenciais `001` a `030`.
- Autenticacao: `App\Core\Auth`, sessao PHP, login por email/senha e `password_verify`.
- Autorizacao: `App\Core\Permission` com mapa por papel em `config/permissions.php`.
- Escopo: `App\Core\Scope` aplica admin/vendedor/especificador e carteira por `vendedor_id`.
- CSRF: `App\Core\Csrf` e validacao em POSTs dos controllers.
- Views: PHP simples em `app/Views/pages` com layout `header/sidebar/footer`.
- Assets: `public_html/assets/css/app.css`, `login.css`, `public_html/assets/img/muno-mark.png`, JS minimo.

## Matriz de inventario atual

| Modulo | Rotas | Controllers | Services | Models | Tabelas | Views | Permissoes | Regras de escopo | Validacoes | Status da implementacao |
|---|---|---|---|---|---|---|---|---|---|---|
| Dashboard | `/`, `/dashboard` | `DashboardController` | uso direto de models | diversos | diversas | `pages/dashboard.php` | `dashboard.view_all`, `dashboard.view_own`, `dashboard.view_self` | vendedor ve carteira; especificador recebe painel limitado | login obrigatorio | Completo como dashboard operacional; parcial em relacao aos filtros/visual do HTML |
| Relatorios | `/relatorios` | `RelatorioController` | `RelatorioService` | uso direto de PDO | diversas | `pages/relatorios/index.php` | `relatorios.view_all`, `relatorios.view_own` | admin ve geral/filtra vendedor; vendedor ve propria carteira; especificador bloqueado | filtros de periodo/tipo/vendedor | Completo em tela; exportacao futura |
| Login/logout/perfil | `/login`, `/logout`, `/perfil` | `AuthController`, `PerfilController` | `AuthService` | `Usuario` | `usuarios` | `pages/login.php`, `pages/perfil.php` | perfil proprio e login publico | perfil do usuario logado | CSRF em login/logout; senha validada | Melhorado frente ao HTML, que nao tinha auth real |
| Usuarios e permissoes | `/usuarios`, `/usuarios/*`, senha | `UsuarioController` | `UsuarioService`, `PermissaoService` | `Usuario` | `usuarios` | `pages/usuarios/*` | admin apenas | sem escopo de vendedor para CRUD de usuarios | CSRF, email, papel, vinculos de vendedor/arquiteto | Completo no CRM, substitui lacuna do HTML |
| Vendedores | `/vendedores` e CRUD | `VendedorController` | `VendedorService` | `Vendedor` | `vendedores` | `pages/vendedores/*` | admin | admin gerencia; vendedor nao gerencia vendedores | CSRF, campos obrigatorios, ativar/desativar | Completo |
| Escritorios | `/escritorios` e CRUD | `EscritorioController` | `EscritorioService` | `Escritorio` | `escritorios` | `pages/escritorios/*` | admin all, vendedor own | vendedor forca `vendedor_id` proprio | CSRF, vendedor valido, email, campos | Completo com escopo |
| Especificadores/arquitetos | `/arquitetos` e CRUD | `ArquitetoController` | `ArquitetoService` | `Arquiteto` | `arquitetos` | `pages/arquitetos/*` | admin all, vendedor own | vendedor so carteira; escritorio precisa pertencer ao vendedor | CSRF, email, CAU/dados, vinculos | Completo com nome de tela "Especificadores" |
| Clientes | `/clientes` e CRUD | `ClienteController` | `ClienteService` | `Cliente` | `clientes` | `pages/clientes/*` | admin all, vendedor own | vendedor so carteira; arquiteto precisa estar na carteira | CSRF, email, origem, vinculos | Completo |
| Funil | `/funil`, `/funil/etapas` | `FunilController`, `FunilEtapaController` | `FunilService`, `FunilEtapaService` | `FunilEtapa`, `Negociacao` | `funil_etapas`, `negociacoes` | `pages/funil/*` | view all/own; manage admin | vendedor ve negociacoes da carteira | CSRF na gestao de etapas | Completo; inclui etapa `orcamento` alem do padrao do HTML |
| Negociacoes | `/negociacoes` e acoes | `NegociacaoController` | `NegociacaoService`, `ComercialContextService` | `Negociacao` | `negociacoes` | `pages/negociacoes/*` | all/own para view/create/update/status | vendedor forca carteira e valida cliente/arquiteto/escritorio | CSRF, etapa/status, vendedor, vinculos | Completo e mais persistente |
| Atividades/tarefas | `/atividades` e acoes | `AtividadeController` | `AtividadeService`, `ComercialContextService` | `Atividade` | `atividades` | `pages/atividades/*` | all/own view/create/update/complete/cancel | vendedor so carteira | CSRF, datas, status, tipo, entidade | Completo |
| Tentativas de reuniao | `/tentativas-reuniao` e CRUD | `TentativaReuniaoController` | `TentativaReuniaoService` | `TentativaReuniao` | `tentativas_reuniao` | `pages/tentativas_reuniao/*` | all/own | vendedor so carteira | CSRF, meio, resposta, data, vinculos | Completo; UI mapeia respostas para pendente/positiva/negativa |
| Reunioes | `/reunioes` e acoes | `ReuniaoController` | `ReuniaoService` | `Reuniao` | `reunioes` | `pages/reunioes/*` | all/own view/create/update/complete/cancel | vendedor so carteira | CSRF, formato, status, resultado, data | Completo; nao gera credito automatico no Circulo pos-11A |
| Historico comercial | `/historico-comercial` | `HistoricoComercialController` | `HistoricoComercialService` | `HistoricoComercial` | `historico_comercial` | `pages/historico_comercial/index.php` | all/own | vendedor ve eventos da carteira | filtros query | Melhorado por append-only server-side |
| Produtos | `/produtos` e CRUD | `ProdutoController` | `ProdutoService` | `Produto` | `produtos` | `pages/produtos/*` | admin CRUD; vendedor view active | vendedor so ativos | CSRF, SKU, preco, ativo | Melhorado frente a catalogo estatico do HTML |
| Orcamentos comerciais | `/orcamentos` e acoes | `OrcamentoController` | `OrcamentoService` | `Orcamento` | `orcamentos` | `pages/orcamentos/*` | all/own view/create/update/send/approve/refuse/cancel | vendedor so carteira | CSRF, status, datas, desconto/frete, cliente | Completo e mais robusto |
| Itens de orcamento | `/orcamentos/{id}/itens` | `OrcamentoItemController` | `OrcamentoItemService`, `OrcamentoService` | `OrcamentoItem`, `Produto` | `orcamento_itens` | `pages/orcamentos/item-form.php` | `orcamentos.items`/own | segue orcamento da carteira | CSRF, produto, quantidade, m2, desconto | Completo; total recalculado no backend |
| Eventos | `/eventos` e acoes | `EventoController` | `EventoService` | `Evento` | `eventos` | `pages/eventos/*` | all/own view/create/update/complete/cancel | vendedor so carteira | CSRF, status, data, vendedor, valores | Completo; inclui categoria HTML e camada com fallback legado |
| Convites de evento | `/eventos/{id}/convites` | `EventoConviteController` | `EventoConviteService` | `EventoConvite` | `evento_convites` | `pages/evento_convites/*` | all/own create/update/presence | convidado precisa estar na carteira do evento | CSRF, duplicidade, status, presenca | Completo; destino de pontuacao alinhado na 11A |
| Custos/orcamentos de evento | `/eventos/{id}/orcamento` | `EventoOrcamentoController` | `EventoOrcamentoService` | `EventoOrcamento`, `Evento` | `evento_orcamentos` | `pages/evento_orcamentos/*` | all/own view/create/update/cancel | segue evento da carteira | CSRF, categoria, status, valores | Completo; UI e totais usam cotado/fechado preservando status internos |
| Circulo Muno dashboard | `/circulo` | `CirculoController` | `CirculoService`, `CirculoResumoService` | `CirculoResumo`, `CirculoLancamento` | `circulo_resumos`, `circulo_lancamentos` | `pages/circulo/dashboard.php` | all/own | vendedor ve ranking/resumo da carteira | login/permissao | Completo; regras alinhadas ao HTML na 11A |
| Pontuacao do Circulo | automaticos e `/circulo/lancamentos` | `CirculoLancamentoController` | `CirculoLancamentoService` | `CirculoLancamento`, `CirculoRegra` | `circulo_lancamentos`, `circulo_regras` | `pages/circulo/lancamentos/*` | admin cria manual/estorna; vendedor ve own | vendedor_id gravado no lancamento | CSRF, tipo, pontos, vencimento, entidade | Completo; risco residual apenas em dados antigos pre-11A |
| Rankings | `/circulo/ranking*` | `CirculoController` | `CirculoService` | `CirculoResumo` | `circulo_resumos` | `pages/circulo/ranking*.php` | all/own | vendedor ve carteira | filtros por rota | Completo |
| Extratos | `/circulo/arquitetos/{id}`, `/circulo/escritorios/{id}`, `/circulo/lancamentos` | `CirculoController`, `CirculoLancamentoController` | `CirculoService`, `CirculoLancamentoService` | `CirculoLancamento`, `CirculoResumo` | circulo | `pages/circulo/extrato_*` | all/own; admin estorna | vendedor bloqueado fora da carteira | CSRF em estorno | Completo; escritorio consolida pontos diretos e via especificadores |
| Categorias e regras do Circulo | `/circulo/regras`, `/circulo/categorias` | `CirculoRegraController`, `CirculoCategoriaController` | services correspondentes | `CirculoRegra`, `CirculoCategoria` | `circulo_regras`, `circulo_categorias` | `pages/circulo/regras/*`, `categorias/*` | admin | admin | CSRF e validacoes de faixas/codigos | Completo; seeds alinhadas ao HTML na 11A |
| Importacoes | `/importacoes` e templates | `ImportacaoController` | `ImportacaoService`, `ImportacaoCsvService`, `ImportacaoValidadorService`, `ImportacaoProcessadorService`, `ImportacaoTemplateService` | `Importacao`, `ImportacaoLinha` | `importacoes`, `importacao_linhas` | `pages/importacoes/*` | admin all; vendedor own para arquitetos/clientes | vendedor forca vendedor proprio | CSRF, extensao CSV, tamanho, headers, preview | Melhorado frente ao HTML |
| Sidebar/navegacao | layout global | `Response` renderiza layout | n/a | n/a | n/a | `layout/sidebar.php` | menu por permissao | itens ocultos por papel | safe HTML | Reaproximada na 11B com icones, marca e copy corrigida |
| Design visual | assets CSS | n/a | n/a | n/a | n/a | layout + pages | n/a | n/a | n/a | Identidade reaproximada na 11B; falta QA por screenshots |
| Responsividade | CSS | n/a | n/a | n/a | n/a | CSS global | n/a | n/a | n/a | Parcialmente implementada via grids/media queries |
| Fluxo admin | todas rotas admin | todos | todos | todos | todas | todas | papel admin | sem restricao de carteira | CSRF e permissoes | Completo para operacao interna |
| Fluxo vendedor | rotas own | controllers de negocio | services com `Scope` | models `allWithScope` | tabelas com `vendedor_id` | views comuns | permissoes own | carteira por `vendedor_id` | valida vendedor_id forcado | Completo com bons controles |
| Fluxo especificador | `/dashboard`, `/perfil` | `DashboardController`, `PerfilController` | n/a | `Usuario/Arquiteto` | usuarios/arquitetos | dashboard/perfil | `dashboard.view_self`, `perfil.view_own` | bloqueio dos demais modulos | login | Intencionalmente limitado nesta fase |

## Observacoes de implementacao

- `public_html/index.php` registra as rotas principais pedidas, incluindo `/relatorios`.
- `config/permissions.php` separa admin, vendedor e especificador com granularidade ampla.
- `Scope::currentVendedorIdOrFail()` e `Scope::canAccessVendedorResource()` aparecem nos services criticos.
- `ComercialContextService` centraliza validacao de vendedor/cliente/arquiteto/escritorio em atividades, reunioes, negociacoes e orcamentos.
- `OrcamentoService` recalcula subtotal, desconto, frete e total no backend.
- `EventoOrcamentoService` recalcula custos previstos/realizados no backend.
- `ImportacaoCsvService` salva CSV em `storage/imports` com nome interno aleatorio.
- A UI atual usa CSS proprio com variaveis visuais reaproximadas do prototipo na 11B; microinteracoes e validacao por screenshots ainda podem evoluir.
