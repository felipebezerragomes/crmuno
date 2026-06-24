# 08 - Backlog de correcoes

## Concluidos

### Etapa 11A - Alinhar categorias do Circulo Muno ao HTML

**Status**
Concluido.

**Descricao**
Categorias ativas alinhadas para `traco`, `materia`, `forma` e `icone`, com faixas 0-49, 50-149, 150-299 e 300+.

**Evidencia**
`database/migrations/029_align_circulo_with_html_rules.sql` e `docs/auditoria/correcoes_circulo.md`.

### Etapa 11A - Alinhar regras de pontuacao automaticas

**Status**
Concluido.

**Descricao**
Regras ativas alinhadas ao HTML: orcamento emitido, faixas 20k/50k, venda realizada com teto, eventos leve/tecnico/premium e regras manuais de conteudo. Reuniao realizada deixou de gerar credito automatico.

**Evidencia**
`database/migrations/029_align_circulo_with_html_rules.sql`, services do Circulo/orcamentos/eventos e smoke test documentado em `docs/auditoria/correcoes_circulo.md`.

### Etapa 11A - Estornos automaticos do Circulo

**Status**
Concluido.

**Descricao**
Estornos append-only foram ligados a reversao de presenca, desativacao de convite presente, cancelamento de evento e cancelamento de orcamento enviado.

**Evidencia**
`CirculoLancamentoService.php`, `EventoConviteService.php`, `EventoService.php`, `OrcamentoService.php` e `docs/auditoria/correcoes_circulo.md`.

### Etapa 11A - Destino de pontuacao por convite

**Status**
Concluido.

**Descricao**
Convite de especificador pontua especificador; convite de escritorio pontua escritorio; convite de cliente pontua o especificador vinculado; convite avulso nao pontua.

**Evidencia**
`EventoConviteService.php` e `docs/auditoria/correcoes_circulo.md`.

### Etapa 11B - Reaproximar sidebar/design/copy ao HTML

**Status**
Concluido funcionalmente, com QA visual por screenshots ainda pendente.

**Descricao**
Sidebar, icones, copy/encoding, tokens visuais, cards, tabelas, botoes, funil e superficies principais foram reaproximados.

**Evidencia**
`docs/auditoria/correcoes_visuais_html.md`.

### Etapa 11C - Criar tela dedicada de relatorios

**Status**
Concluido em tela.

**Descricao**
Rota `/relatorios` criada com filtros por periodo/tipo/vendedor, escopo admin/vendedor e bloqueio do especificador.

**Evidencia**
`RelatorioController`, `RelatorioService`, `pages/relatorios/index.php` e smoke test pos-11C.

### Etapa 11C - Normalizar eventos e custos

**Status**
Concluido.

**Descricao**
Eventos receberam `categoria_html` e `camada`; custos passaram a aceitar categorias finais e exibir vocabulario cotado/fechado, mantendo compatibilidade com valores internos legados.

**Evidencia**
`database/migrations/030_update_eventos_add_html_metadata.sql` e `docs/auditoria/correcoes_funcionais_html.md`.

### Etapa 11C - Normalizar labels comerciais

**Status**
Concluido.

**Descricao**
Tentativas, reunioes e orcamentos passaram a exibir labels comerciais mais aderentes ao HTML sem quebrar valores internos.

**Evidencia**
Views de tentativas, reunioes e orcamentos; `docs/auditoria/correcoes_funcionais_html.md`.

## Pendencias reais

### P1 - Saneamento de dados antigos do Circulo, se houver base real

**Descricao**
Lancamentos automaticos gravados antes da etapa 11A nao sao apagados por migration. Eventos antigos sem `camada` usam fallback por categoria legada.

**Impacto**
Rankings historicos podem misturar regras antigas e novas se a base real ja tinha dados.

**Sugestao**
Auditar lancamentos antigos, recalcular resumos e, se necessario, estornar via ledger append-only ou executar rotina supervisionada.

**Arquivos provaveis**
Scripts operacionais de saneamento, `CirculoLancamentoService.php`, `CirculoResumoService.php`.

### P1 - QA visual com screenshots reais

**Descricao**
A etapa 11B reaproximou visualmente o CRM, mas ainda falta evidencia por screenshots desktop/mobile.

**Impacto**
Pode haver diferencas de layout, overflow, responsividade ou hierarquia visual nao detectadas por leitura de codigo/HTTP.

**Sugestao**
Rodar browser/Playwright em desktop e mobile, capturar telas principais e registrar achados.

**Arquivos provaveis**
Nao aplicavel para o teste; ajustes podem cair em `public_html/assets/css/app.css` e views.

### P2 - Hardening de path em importacoes

**Descricao**
O upload salva CSV com nome interno seguro, mas a leitura ainda pode ser reforcada com `realpath` e verificacao de prefixo em `storage/imports`.

**Impacto**
Risco baixo no fluxo normal; medio se caminho persistido no banco for adulterado.

**Sugestao**
Resolver caminho real e rejeitar qualquer arquivo fora de `storage/imports`.

**Arquivos provaveis**
`app/Services/ImportacaoCsvService.php`.

### P2 - Portal do especificador

**Descricao**
O especificador permanece corretamente bloqueado nos modulos internos e limitado a dashboard/perfil.

**Impacto**
Ainda nao existe experiencia completa do especificador/cliente externo.

**Sugestao**
Especificar produto, permissoes, dados visiveis e rotas antes de implementar.

**Arquivos provaveis**
Novos controllers/services/views e `config/permissions.php`.

### P2 - Exportacao/impresso de relatorios e orcamentos

**Descricao**
Relatorios existem em tela; saidas em CSV/PDF/print ainda nao foram implementadas como feature final.

**Impacto**
Gestao pode precisar extrair ou compartilhar analises fora do CRM.

**Sugestao**
Definir formatos prioritarios e implementar exportacoes com escopo por papel.

**Arquivos provaveis**
`RelatorioController`, `RelatorioService`, views/exportadores.

### P3 - Testes automatizados de escopo por vendedor

**Descricao**
O escopo por vendedor foi validado por desenho e smoke tests, mas ainda e recomendavel automatizar tentativas de bypass.

**Impacto**
Reduz risco de regressao em futuras rotas.

**Sugestao**
Criar suite de testes cobrindo `vendedor_id` forcado, filtros own/all e bloqueio de especificador.

**Arquivos provaveis**
Infra de testes futura.

### P3 - Ajustes finos de UX

**Descricao**
Interface pos-11B esta reaproximada, mas pode receber refinamentos apos screenshots: microinteracoes, print/PDF, densidade de tabelas, empty states e pequenos textos residuais.

**Impacto**
Cosmetico/experiencia, sem bloqueio funcional.

**Sugestao**
Priorizar achados reais do QA visual em vez de reabrir refator visual ampla.

**Arquivos provaveis**
CSS global e views pontuais.
