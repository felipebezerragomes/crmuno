# 04 - Auditoria de pontuacao do Circulo Muno

## Veredito pos-11A

O calculo ativo do Circulo Muno foi alinhado ao HTML original na etapa 11A. A infraestrutura do CRM continua superior ao prototipo por usar ledger, estornos append-only, vencimento, resumos materializados, permissoes e escopo por vendedor.

Conclusao especifica do Circulo: aprovado quanto as regras ativas pos-11A. A ressalva restante e operacional: bases com lancamentos antigos podem precisar saneamento supervisionado antes de usar rankings/extratos como fonte historica final.

## Categorias oficiais

| Categoria | Faixa ativa | Status | Observacao |
|---|---:|---|---|
| Traco | 0 a 49 pontos | alinhada | Categoria inicial do HTML |
| Materia | 50 a 149 pontos | alinhada | Segunda faixa do HTML |
| Forma | 150 a 299 pontos | alinhada | Terceira faixa do HTML |
| Icone | 300+ pontos | alinhada | Categoria topo do HTML |

Arquivo relacionado: `database/migrations/029_align_circulo_with_html_rules.sql`.

As categorias anteriores permanecem apenas como historico/inativas quando ja existiam no banco. Elas nao devem ser tratadas como regra ativa pos-11A.

## Regras de pontos ativas

| Origem/regra | Regra HTML | CRM pos-11A | Status | Observacao |
|---|---:|---:|---|---|
| Orcamento emitido | 3 pontos | 3 pontos | alinhada | Gerado ao enviar/emitir orcamento |
| Orcamento acima de R$ 20 mil | 5 pontos | 5 pontos | alinhada | Limite estrito acima de R$ 20.000 |
| Orcamento acima de R$ 50 mil | 15 pontos | 15 pontos | alinhada | Cumulativa com a faixa de 20k |
| Venda a cada R$ 1.000 | 2 pontos, teto 100 | 2 pontos por R$ 1.000, teto 100 | alinhada | Usa `floor(total / 1000) * 2` limitado a 100 |
| Presenca em evento leve | 5 pontos | 5 pontos | alinhada | Usa `camada = leve` quando disponivel |
| Presenca em evento tecnico | 7 pontos | 7 pontos | alinhada | Usa `camada = tecnico` quando disponivel |
| Presenca em evento premium | 10 pontos | 10 pontos | alinhada | Usa `camada = premium` quando disponivel |
| Reuniao realizada | Nao e regra final de pontos do HTML | Nao gera credito automatico | alinhada | Regra automatica antiga foi desativada |
| Conteudo/fotos/posts/cases | 5/10 pontos manuais | Regras manuais nomeadas | alinhada estruturalmente | Lancamento depende de admin |
| Ajuste manual | Lancamentos manuais | Regra `ajuste_manual` | equivalente | Infraestrutura existe |

Arquivo relacionado: `database/migrations/029_align_circulo_with_html_rules.sql`.

## Calculo atual no CRM

- Lancamentos automaticos sao criados por `CirculoLancamentoService::awardAutomatic`.
- A duplicidade automatica e bloqueada por combinacao de regra, entidade, origem e id de origem.
- Orcamento emitido gera creditos fixos base/faixas conforme total.
- Venda realizada aplica 2 pontos por R$ 1.000 com teto de 100 pontos.
- Eventos usam `camada` quando informada. Registros antigos sem camada usam fallback por categoria legada para preservar compatibilidade.
- Validade usa `validade_dias`; as regras automaticas seguem vencimento de 12 meses.
- Resumo vem de `CirculoResumoService::recalculate`.
- Pontos validos consideram lancamentos ativos, nao estornados, ja lancados e nao expirados.
- Estorno cria lancamento negativo append-only e preserva auditoria.

## Destino de pontuacao

| Convite/fonte | Destino pos-11A | Status |
|---|---|---|
| Especificador/arquiteto | Especificador convidado | alinhado |
| Escritorio | Escritorio convidado | alinhado |
| Cliente | Especificador vinculado ao cliente | alinhado |
| Avulso sem entidade elegivel | Nao pontua | alinhado |

Extrato/resumo de escritorio consolida lancamentos diretos do escritorio e lancamentos dos especificadores vinculados, sinalizando pontos via especificador quando aplicavel.

## Estornos automaticos

| Fonte | Gera pontos | Reversao pos-11A | Status |
|---|---|---|---|
| Orcamento emitido | Sim, ao enviar/emitir | Cancelamento de orcamento enviado gera estorno dos creditos de emissao/faixa | alinhado |
| Venda realizada | Sim, ao aprovar/vender | Estorno automatico ligado a reversao suportada pelo fluxo | alinhado conforme transicoes atuais |
| Reuniao realizada | Nao | Nao aplicavel | alinhado |
| Presenca em evento | Sim, ao marcar presente | Ausencia posterior, desativacao de convite presente e cancelamento de evento geram estorno | alinhado |
| Lancamento manual | Sim | Estorno manual admin append-only | equivalente |

## Respostas obrigatorias

**O calculo atual bate com o HTML?**
Sim para as regras ativas pos-11A.

**As categorias atuais batem com o HTML?**
Sim. As categorias ativas sao Traco, Materia, Forma e Icone.

**As regras atuais usam nomes e camadas corretas?**
Sim. Eventos usam camada leve, tecnico e premium quando informada; eventos antigos sem camada usam fallback por categoria.

**Existe risco de ponto duplicado?**
Baixo para automaticos, pois a duplicidade por origem e bloqueada. Risco residual existe para lancamentos manuais duplicados por operador.

**Existe risco de ponto nao estornado?**
Baixo nos fluxos automatizados corrigidos. Risco residual existe para lancamentos antigos pre-11A ou ajustes operacionais fora dos fluxos atuais.

**Existe risco de pontuacao em entidade errada?**
Baixo nas regras pos-11A. Convites de especificador, escritorio e cliente seguem destinos alinhados ao HTML.

**O vendedor ve apenas sua carteira?**
Sim, pelo desenho atual. Services e models aplicam `vendedor_id` quando o papel e vendedor.

**O admin consegue auditar o extrato?**
Sim. Admin tem permissoes de dashboard, ranking, lancamentos, extratos, regras, categorias, estorno e recalculo.

**O especificador esta corretamente bloqueado nesta fase?**
Sim. O especificador permanece limitado a dashboard/perfil ate o portal ser implementado.

## Riscos remanescentes

- Lancamentos automaticos antigos ja gravados antes da 11A nao sao apagados por migration. Em bases reais, a decisao operacional deve ser estornar pelo fluxo append-only ou executar saneamento supervisionado.
- Eventos antigos sem `camada` dependem de fallback por categoria legada. Isso evita quebra, mas pode exigir revisao se a base historica for relevante.
- Recalculo/saneamento deve ser planejado antes de homologar rankings historicos em ambiente com dados reais anteriores a 11A.
- Regras manuais de conteudo dependem de operador/admin e podem precisar checklist operacional.

## Recomendacao

Manter a regra pos-11A como fonte oficial. Antes de usar dados historicos em producao, auditar lancamentos antigos e eventos sem camada. Para novas bases ou bases saneadas, rankings, categorias e extratos podem ser considerados aderentes ao HTML.
