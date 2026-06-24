# 05 - Auditoria visual e de design

## Metodo

Comparacao feita por leitura do HTML/CSS original, do CSS/views atuais e dos registros da etapa 11B. Ainda nao ha screenshots comparativos versionados por browser desktop/mobile.

## Classificacao geral pos-11B

Identidade visual reaproximada. A etapa 11B corrigiu sidebar, icones, copy/encoding visivel, tokens globais, cards, tabelas, botoes, funil e superficies principais. O CRM continua sendo uma aplicacao multi-page PHP, portanto nao busca copia pixel-perfect do HTML single-page original.

## Divergencias por elemento

| Elemento | Como era no HTML | Como esta no CRM pos-11B | Classificacao | Impacto | Sugestao |
|---|---|---|---|---|---|
| Paleta principal | Creme, ink, mostarda, vinho, verde, petrol, coral e teal | Tokens globais reaproximados em `app.css` | alinhado | Mantem DNA visual | Manter |
| Background | Papel claro com superficies brancas | Similar | alinhado | Bom alinhamento | Manter |
| Sidebar | 216px, fundo ink, marca, icones e estado ativo | Reaproximada com marca, icones, largura e estados ativos | corrigido | Navegacao recupera personalidade | Validar por screenshot |
| Logo/identidade | Marca Muno e assinatura visual | Marca/copy corrigidos na superficie principal | corrigido | Melhora percepcao profissional | Manter revisao em novas telas |
| Fontes | Stack do prototipo | Stack declarada; depende de disponibilidade no navegador | parcial | Pode cair em fonte fallback | Definir entrega de fontes se necessario |
| Cards | Superficies arredondadas e sombras suaves | Cards/paineis refinados na 11B | equivalente | Boa leitura operacional | Ajustar apenas por achado visual |
| Botoes | Pills e acentos fortes | Botoes reaproximados, com estados e hierarquia | equivalente | Melhor affordance | Manter padrao |
| Tabelas | Compactas, refinadas, com badges | Tabelas funcionais com acabamento melhorado | equivalente | Boa legibilidade | Ajustes finos por QA |
| Formularios | Modais/grids responsivos | Formularios server-side com grids e estados | equivalente | Fluxo mais robusto | Manter |
| Modais | Overlay local | Nao sao padrao principal atual | parcial | Perde rapidez em acoes curtas | Avaliar apenas onde fizer sentido |
| Badges/status | Cores por status/categoria | Labels e badges normalizados em superficies principais | corrigido | Menos ambiguo | Manter revisao incremental |
| Funil/kanban | Colunas e cards com visual forte | Reaproximado na 11B | equivalente | Area-chave mais aderente | Validar responsividade |
| Dashboard cards | Metric cards ricos | Cards operacionais reaproximados | equivalente | Funcional e escaneavel | Ajustar por screenshot |
| Responsividade | Breakpoints detalhados | Grids/media queries implementados | parcial | Provavel bom comportamento basico | Testar mobile em browser real |
| Imagens | Logo/placeholders | `muno-mark.png` e marca no layout | equivalente | Identidade presente | Manter |
| Icones | SVG/line icons | Icones adicionados na sidebar | corrigido | Melhor navegacao | Expandir para acoes se necessario |
| Hover/focus | Estados em botoes, cards e links | Estados visuais refinados | equivalente | Acessibilidade basica melhorada | Revisar por QA |
| Mensagens | Toast/modal local | Flash messages server-side | equivalente | Melhor para backend | Polir se necessario |
| Textos | Portugues com acentos no prototipo | Copy visivel corrigida nas telas principais | corrigido | Reduz ruido profissional | Manter revisao em novas telas |

## Pendencias visuais reais

1. QA por screenshots reais desktop/mobile.
2. Confirmar ausencia de overflow em tabelas e formularios densos.
3. Validar fonte final no navegador alvo.
4. Decidir se modais do HTML devem voltar em acoes curtas especificas.
5. Ajustar microinteracoes apenas a partir de evidencias visuais.

## Evidencia

- `docs/auditoria/correcoes_visuais_html.md` registra as alteracoes e smoke HTTP da etapa 11B.
- `public_html/assets/css/app.css` contem tokens e componentes reaproximados.
- `app/Views/layout/sidebar.php` concentra a navegacao corrigida.

## Recomendacao

Nao reabrir uma etapa visual ampla sem screenshots. O proximo passo correto e QA visual objetivo, com capturas desktop/mobile e lista curta de ajustes finos.
