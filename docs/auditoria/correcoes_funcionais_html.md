# Correcoes funcionais HTML - Etapas 11A, 11B e 11C

## Objetivo

Registrar o estado consolidado das correcoes de paridade com o HTML original, sem trocar arquitetura, sem remover CSRF/permissoes e sem enfraquecer o escopo por vendedor.

## Etapa 11A - Circulo Muno

### Entregue

- Categorias oficiais alinhadas ao HTML: `traco`, `materia`, `forma` e `icone`.
- Faixas oficiais alinhadas: 0-49, 50-149, 150-299 e 300+ pontos validos.
- Regras antigas automaticas foram desativadas sem apagar historico.
- Reuniao realizada deixou de gerar credito automatico no Circulo.
- Orcamento emitido gera +3 pontos.
- Orcamentos acima de R$ 20 mil e R$ 50 mil geram creditos cumulativos de +5 e +15 pontos.
- Venda realizada gera 2 pontos por R$ 1.000, com teto de 100 pontos.
- Eventos pontuam por camada: leve +5, tecnico +7 e premium +10.
- Destino de pontuacao por convite foi alinhado: especificador, escritorio e cliente vinculado.
- Convite avulso sem entidade elegivel nao pontua.
- Extrato/resumo de escritorio consolida lancamentos diretos e lancamentos via especificadores vinculados.
- Estornos automaticos append-only foram ligados a reversoes relevantes de convites, eventos e orcamentos.

### Evidencia

- `database/migrations/029_align_circulo_with_html_rules.sql`
- `docs/auditoria/correcoes_circulo.md`
- Services de Circulo, eventos e orcamentos.

## Etapa 11B - Visual, sidebar e copy

### Entregue

- Sidebar reaproximada do HTML com largura, fundo, marca, icones e estado ativo.
- Copy/encoding visivel corrigido nas superficies principais.
- Tokens globais de cor, raio, sombra, superficie, tipografia e espacamento refinados.
- Cards, paineis, metricas, badges, botoes, campos e tabelas receberam acabamento visual.
- Funil/kanban e dashboard foram reaproximados visualmente.
- Rotas principais responderam em smoke HTTP autenticado.

### Evidencia

- `docs/auditoria/correcoes_visuais_html.md`
- `public_html/assets/css/app.css`
- `app/Views/layout/sidebar.php`
- Views administrativas principais.

## Etapa 11C - Relatorios, eventos/custos e labels

### Entregue

- Criada rota `GET /relatorios`.
- Criadas permissoes `relatorios.view_all` para admin e `relatorios.view_own` para vendedor.
- Especificador permanece sem permissao de relatorios.
- Adicionado menu e atalho no dashboard para relatorios.
- Criado `RelatorioController`, `RelatorioService` e view dedicada.
- Relatorios cobrem comercial, tentativas, reunioes, orcamentos, eventos e Circulo Muno.
- Admin pode filtrar por vendedor; vendedor tem dados forcados para a propria carteira.
- Eventos agora guardam `categoria_html` e `camada`.
- Pontuacao de presenca em evento usa `camada` quando informada e fallback por categoria em registros antigos.
- Custos de evento aceitam categorias finais do HTML e exibem vocabulario `cotado`/`fechado`.
- Totais de evento separam valor cotado e valor fechado.
- Tentativas passam a exibir respostas como pendente, positiva e negativa.
- Orcamentos passam a exibir labels comerciais como emitido e venda/aprovado.

### Evidencia

- `public_html/index.php`
- `config/permissions.php`
- `app/Controllers/RelatorioController.php`
- `app/Services/RelatorioService.php`
- `app/Views/pages/relatorios/index.php`
- `database/migrations/030_update_eventos_add_html_metadata.sql`
- `app/Services/EventoService.php`
- `app/Services/EventoConviteService.php`
- `app/Models/Evento.php`
- `app/Models/EventoOrcamento.php`
- Views de eventos, custos de evento, tentativas, reunioes e orcamentos.

## Pontos preservados

- Historico comercial e ledger do Circulo continuam append-only.
- Permissoes e escopo permanecem implementados no backend, nao apenas escondidos na UI.
- Valores internos legados foram preservados onde necessario para compatibilidade.
- Registros antigos de eventos continuam operando por fallback quando `camada` ainda nao existe.

## Riscos residuais

- Bases com lancamentos automaticos antigos do Circulo podem exigir saneamento manual ou rotina supervisionada.
- Eventos antigos sem camada usam fallback por categoria, o que deve ser revisado em bases historicas relevantes.
- QA visual por screenshots desktop/mobile ainda esta pendente.
- Relatorios sao analiticos em tela; exportacao/impresso podem ser etapa futura.
- Portal do especificador, PDF comercial, integracoes externas e hardening adicional de importacao seguem fora do escopo destas etapas.

## Validacoes registradas

- `docker compose exec -T app php database/migrate.php`: executado com sucesso.
- Lint PHP completo: executado com sucesso.
- `git diff --check`: executado com sucesso.
- Smoke pos-11C: admin e vendedor acessam relatorios conforme escopo; especificador e redirecionado ao dashboard.
