# 08 - Backlog de correcoes

## P0 - Critico

### Alinhar categorias do Circulo Muno ao HTML

**Descricao**
Substituir ou ajustar Bronze/Prata/Ouro/Diamante para Traco/Materia/Forma/Icone, com faixas 0-49, 50-149, 150-299 e 300+ ou registrar decisao formal de produto.

**Modulo**
Circulo Muno.

**Evidencia**
`database/migrations/021_create_circulo_categorias.sql` diverge de `CIRCULO_FAIXAS` do HTML.

**Impacto**
Categoria, ranking e comunicacao do programa incorretos.

**Sugestao de correcao**
Criar migration de ajuste de categorias e revisar views/badges.

**Arquivos provaveis**
`database/migrations`, `app/Services/CirculoResumoService.php`, views de Circulo.

**Estimativa**
Media.

### Alinhar regras de pontuacao automaticas

**Descricao**
Regras atuais 50 pontos por evento, 25 por reuniao e 1% por orcamento aprovado nao batem com HTML.

**Modulo**
Pontuacao do Circulo.

**Evidencia**
`database/migrations/022_create_circulo_regras.sql` vs regras HTML 3/5/15, 2 por R$1.000 com teto 100, eventos 5/7/10.

**Impacto**
Pontos inflados e ranking invalido frente ao prototipo.

**Sugestao de correcao**
Reespecificar regras com produto, migrar seeds e recalcular resumos.

**Arquivos provaveis**
`database/migrations`, `app/Services/CirculoLancamentoService.php`, services de eventos/orcamentos/reunioes.

**Estimativa**
Grande.

### Estornar pontos automaticos em cancelamentos/reversoes

**Descricao**
Pontuacoes automaticas nao demonstram reversao quando presenca vira ausencia, evento cancela ou reuniao realizada e cancelada depois.

**Modulo**
Circulo, eventos, reunioes, orcamentos.

**Evidencia**
`awardAutomatic` existe; cancelamentos observados nao chamam estorno automatico.

**Impacto**
Pontos validos podem ficar incorretos.

**Sugestao de correcao**
Criar mecanismo append-only de estorno automatico por origem e chamar nas transicoes reversoras.

**Arquivos provaveis**
`CirculoLancamentoService.php`, `EventoConviteService.php`, `EventoService.php`, `ReuniaoService.php`, `OrcamentoService.php`.

**Estimativa**
Grande.

## P1 - Alto

### Corrigir destino de pontuacao por convite de evento

**Descricao**
Reproduzir logica do HTML para arquiteto, escritorio e cliente->arquiteto.

**Modulo**
Convites de evento e Circulo.

**Evidencia**
CRM pontua apenas quando ha `arquiteto_id` e tambem escritorio do arquiteto; convite de cliente/escritorio nao cobre todas as regras HTML.

**Impacto**
Pontos em entidade errada ou ausente.

**Sugestao de correcao**
Centralizar funcao de destino de pontuacao e testar cada tipo de convidado.

**Arquivos provaveis**
`EventoConviteService.php`, `CirculoLancamentoService.php`.

**Estimativa**
Media.

### Corrigir encoding/copy da sidebar

**Descricao**
Sidebar mostra `CRM MunÃ³` e labels sem acentos.

**Modulo**
Sidebar/navegacao.

**Evidencia**
`app/Views/layout/sidebar.php`.

**Impacto**
Afeta identidade e percepcao profissional.

**Sugestao de correcao**
Salvar arquivo em UTF-8 consistente e corrigir textos.

**Arquivos provaveis**
`app/Views/layout/sidebar.php`.

**Estimativa**
Pequena.

### Decidir pontuacao por reuniao realizada

**Descricao**
CRM pontua reuniao realizada com 25 pontos, mas a regra final do HTML prioriza eventos, orcamentos, venda e conteudo.

**Modulo**
Reunioes/Circulo.

**Evidencia**
`ReuniaoService::complete` chama `awardAutomatic('reuniao_realizada')`.

**Impacto**
Ranking pode ser inflado por atividade que nao deveria pontuar.

**Sugestao de correcao**
Confirmar regra de negocio; manter, alterar pontos ou remover automatico.

**Arquivos provaveis**
`ReuniaoService.php`, migration de regras.

**Estimativa**
Media.

### Definir consolidacao de pontos de escritorio

**Descricao**
HTML consolida pontos de arquitetos no escritorio em algumas visoes; CRM usa lancamentos/resumos por entidade.

**Modulo**
Extratos/ranking de escritorios.

**Evidencia**
`CirculoService::officeExtract` lista arquitetos, mas extrato/resumo usa lancamentos do escritorio.

**Impacto**
Ranking de escritorios pode nao representar a carteira do escritorio.

**Sugestao de correcao**
Decidir se escritorio soma arquitetos, pontos diretos ou ambos; ajustar resumo/ranking.

**Arquivos provaveis**
`CirculoResumoService.php`, `CirculoResumo.php`, views de ranking/extrato.

**Estimativa**
Grande.

## P2 - Medio

### Criar tela dedicada de relatorios

**Descricao**
HTML possui tela de relatorios com tentativas e performance por vendedor; CRM nao tem `/relatorios`.

**Modulo**
Relatorios.

**Evidencia**
Rotas atuais nao incluem `/relatorios`.

**Impacto**
Gestao perde visao analitica prevista.

**Sugestao de correcao**
Criar modulo de relatorios reaproveitando stats existentes.

**Arquivos provaveis**
`public_html/index.php`, novo controller/service/view.

**Estimativa**
Media.

### Reaproximar design da sidebar e dashboard

**Descricao**
Sidebar sem icones, cards simplificados e layout menos proximo do prototipo.

**Modulo**
Design visual.

**Evidencia**
`app.css`, `sidebar.php`, `dashboard.php`.

**Impacto**
Menor aderencia visual ao HTML.

**Sugestao de correcao**
Adicionar icones, ajustar largura, radius, spacing e hierarquia dos cards.

**Arquivos provaveis**
`public_html/assets/css/app.css`, layout/views.

**Estimativa**
Media.

### Normalizar status/categorias de eventos e custos

**Descricao**
HTML usa categorias/camadas e custos `cotado/fechado`; CRM usa outros vocabularios.

**Modulo**
Eventos e custos de evento.

**Evidencia**
`EventoService`, `EventoOrcamentoService`, migrations 017/019.

**Impacto**
Pode dificultar comparacao com prototipo e treinamento.

**Sugestao de correcao**
Mapear vocabulario final de produto e migrar labels se necessario.

**Arquivos provaveis**
Services, migrations, views de eventos.

**Estimativa**
Media.

### Reforcar path safety em importacoes

**Descricao**
Leitura do CSV usa caminho persistido relativo ao `BASE_PATH`.

**Modulo**
Importacoes.

**Evidencia**
`ImportacaoCsvService::read`.

**Impacto**
Risco condicionado a adulteracao de banco/caminho.

**Sugestao de correcao**
Usar `realpath` e garantir prefixo `storage/imports`.

**Arquivos provaveis**
`app/Services/ImportacaoCsvService.php`.

**Estimativa**
Pequena.

## P3 - Baixo/cosmetico

### Adicionar icones de navegacao e acoes

**Descricao**
Prototipo usa icones lineares; CRM atual tem navegacao textual.

**Modulo**
Sidebar, botoes e listas.

**Evidencia**
`sidebar.php` e CSS.

**Impacto**
Menor affordance visual.

**Sugestao de correcao**
Adicionar biblioteca ou SVGs consistentes.

**Arquivos provaveis**
Layout, CSS, assets.

**Estimativa**
Pequena.

### Ajustar labels sem acento em titulos

**Descricao**
Titulos como `Usuarios`, `Reunioes`, `Importacoes` aparecem sem acento.

**Modulo**
Copy/UI.

**Evidencia**
Views e rotas testadas.

**Impacto**
Cosmetico, exceto marca.

**Sugestao de correcao**
Revisar textos de UI.

**Arquivos provaveis**
Views e controllers.

**Estimativa**
Pequena.

### Validar responsividade por screenshots reais

**Descricao**
Auditoria atual nao conseguiu gerar screenshots comparativos.

**Modulo**
Responsividade/design.

**Evidencia**
Tentativa documentada em `06_auditoria_funcional_testes.md`.

**Impacto**
Risco visual residual.

**Sugestao de correcao**
Rodar Playwright/browser em ambiente com screenshot funcional.

**Arquivos provaveis**
Nao aplicavel.

**Estimativa**
Pequena.
