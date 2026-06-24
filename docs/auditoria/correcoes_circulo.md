# Correcoes do Circulo Muno - Etapa 11A

## Fonte de verdade

A implementacao foi alinhada ao bloco `CIRCULO_REGRAS_PONTOS`, `CIRCULO_FAIXAS`, `vence12m(data)`, `syncPontosCirculo()`, `destinoPontuacaoConvite()` e `regraEventoPontuacao()` de `docs/referencia/00__CRM_Muno_v9.html`.

## Decisoes aplicadas

- Categorias oficiais: `traco` (0-49), `materia` (50-149), `forma` (150-299) e `icone` (300+).
- Regras antigas `evento_presenca_arquiteto`, `reuniao_realizada_arquiteto` e `orcamento_aprovado_arquiteto` foram desativadas por migration, sem apagar historico.
- Reuniao realizada nao gera mais pontuacao automatica, pois nao aparece como regra final de pontos no HTML.
- Orcamento emitido gera +3 pontos. O HTML usa limites estritos `> 20000` e `> 50000`; quando o total passa de 50k, as faixas 20k e 50k sao cumulativas.
- Venda realizada usa `floor(total / 1000) * 2`, com teto de 100 pontos.
- Eventos usam `camada` quando informada (`leve`, `tecnico`, `premium`) e mantem fallback por categoria antiga: `cafe`, `visita` e `relacionamento` como leve; `treinamento`, `showroom` e `palestra` como tecnico; demais categorias como premium.
- Convite de especificador pontua especificador; convite de escritorio pontua escritorio; convite de cliente pontua o especificador vinculado ao cliente; convite avulso nao pontua.
- Extrato/resumo de escritorio consolida lancamentos diretos do escritorio e lancamentos dos especificadores vinculados, indicando pontos via especificador.
- Estorno automatico append-only foi ligado a reversao de presenca, desativacao de convite presente, cancelamento de evento e cancelamento de orcamento enviado.

## Comandos obrigatorios

- `docker compose up -d --build`: executado com sucesso.
- `docker compose exec -T app php database/migrate.php`: executado com sucesso; `029_align_circulo_with_html_rules.sql` aplicada.
- Lint PHP completo (`app`, `config`, `database` e `public_html`): executado com sucesso, sem erros de sintaxe.
- `git diff --check`: executado com sucesso, sem problemas de whitespace.

## Smoke test funcional

Executado via script temporario removido apos o teste:

- Orcamento de R$ 60.000 enviado/aprovado gerou `orcamento_emitido = 3`, `orcamento_acima_20k = 5`, `orcamento_acima_50k = 15` e `venda_realizada = 100`.
- Orcamento enviado de R$ 25.000 cancelado gerou estornos automaticos para base e 20k.
- Evento leve com convite de especificador gerou um unico credito de 5 pontos e nao duplicou ao repetir presenca.
- Reverter presenca para ausencia gerou estorno automatico.
- Evento tecnico com convite de escritorio gerou 7 pontos no escritorio.
- Evento premium com convite de cliente gerou 10 pontos no especificador vinculado ao cliente.
- Cancelar evento com presenca pontuada gerou estorno automatico.
- Reuniao realizada nao gerou credito no Circulo.
- Resumo de escritorio consolidou pontos diretos e pontos via especificador.
- Registros temporarios do smoke test foram removidos ao final pelo filtro exclusivo `smoke11a+%@crmuno.local`.

## Riscos remanescentes

- Lancamentos automaticos antigos ja gravados com regras desativadas nao sao apagados por migration. Em ambientes com dados anteriores, a decisao operacional deve ser estornar esses lancamentos pelo fluxo append-only ou executar uma rotina supervisionada de saneamento.
- A etapa 11C adicionou `categoria_html` e `camada` ao schema de eventos, mantendo o mapeamento antigo como fallback para dados anteriores.
