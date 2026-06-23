# 05 - Auditoria visual e de design

## Metodo

Comparacao feita por leitura do HTML/CSS original e do CSS/views atuais. Foi tentada captura por browser:

- `tool_search` nao expos ferramenta de controle de browser do app.
- Edge/Chrome locais foram encontrados, mas as chamadas headless nao geraram PNG nem DOM neste ambiente.
- Portanto, esta auditoria visual fica baseada em codigo CSS/HTML e nas respostas HTTP, sem screenshots comparativos versionados.

## Classificacao geral

Identidade preservada parcialmente. O CRM atual reutiliza varias cores, variaveis e fontes declaradas do HTML, mas a composicao ficou mais administrativa, com menos icones, menos polish tipografico, menos microinteracoes e alguns textos com problemas de acentuacao/encoding.

## Divergencias por elemento

| Elemento | Como era no HTML | Como esta no CRM | Classificacao | Impacto | Sugestao de ajuste |
|---|---|---|---|---|---|
| Paleta principal | Creme `#EBE6D9`, ink `#1C1B19`, mostarda, vinho, verde, petrol, coral e teal | Variaveis quase iguais em `app.css` | identidade preservada | Mantem DNA visual | Manter tokens |
| Background | `--bg #F4F1E9` com papel branco | Igual/similar | identidade preservada | Bom alinhamento | Manter |
| Sidebar | 216px, fundo ink, logo/brand, icones lineares e estado ativo refinado | 260px, fundo `#122b30`, sem icones, labels simples | precisa ajuste | Navegacao perde personalidade do prototipo | Reaproximar largura, incluir icones e corrigir labels |
| Logo/identidade | Marca Muno e assinatura visual | `muno-mark.png` no login; sidebar mostra texto `CRM MunÃ³` | divergencia grave | Encoding quebra marca no menu | Corrigir encoding/texto e usar logo/mark no layout interno |
| Fontes | `Neue Machina` display, `Stolzl` body, fallbacks | Variaveis mantidas, mas sem evidencia de assets/font-face completos no CRM | aceitavel/parcial | Pode cair em fontes comuns | Garantir fonte ou fallback aprovado |
| Cards | Radius 20/28, sombras suaves, cards expressivos | `panel` e `metric-card` com radius 8 | precisa ajuste | Aparencia mais generica/admin | Aumentar radius onde for superficie principal, mantendo tabelas densas |
| Botoes | Pill buttons, acentos fortes, icones | Botoes simples, poucos icones | precisa ajuste | Menos aderencia visual | Padronizar botoes primarios/secundarios com icones quando houver acao clara |
| Tabelas | Compactas, refinadas, com badges | Tabelas funcionais e simples | aceitavel | Boa legibilidade, menor identidade | Ajustar spacing/badges em etapa visual |
| Formularios | Modais e grids responsivos | Paginas/formularios server-side | aceitavel | Fluxo mais robusto, menos rapido | Manter server-side; melhorar densidade e feedback |
| Modais | Overlay `.fmodal`, formularios rapidos | Nao e padrao principal atual | divergente | Perde rapidez do prototipo | Avaliar modais apenas para acoes curtas |
| Badges/status | Cores consistentes por status e categoria | Badges existem, mas labels/acento variam | precisa ajuste | Pode confundir status | Normalizar labels, cores e estados |
| Funil/kanban | Colunas e cards com visual forte | Existe funil, mas mais simples | precisa ajuste | Area-chave perde aderencia | Reaproximar cards/colunas do prototipo |
| Dashboard cards | Metric cards ricos | Metric cards simples com muitos indicadores | aceitavel | Funcional, mas menos escaneavel | Agrupar por dominio e hierarquia visual |
| Responsividade | Breakpoints detalhados e ajustes por tipo de tela | CSS tem grids e media queries | aceitavel | Provavel bom comportamento basico | Testar mobile em browser real |
| Imagens | Logo/placeholders e possiveis assets internos | Apenas `muno-mark.png` encontrado | parcial | Pouca identidade visual | Usar logo/mark em layout interno |
| Icones | SVG/line icons e nav icon dictionary | Nao ha icones na sidebar/botoes principais | precisa ajuste | Interface perde affordance | Adicionar icones consistentes |
| Hover/focus | Estados em botoes, cards e links | Hover em sidebar e foco de inputs | aceitavel/parcial | Acessibilidade ok basica | Expandir foco visivel em todos controles |
| Mensagens | Toast/modal local | Flash messages server-side | equivalente | Melhor para backend | Manter; polir visual |
| Textos | Portugues com acentos no prototipo | Varios textos sem acento ou mojibake (`MunÃ³`, `Navegacao`) | divergencia grave | Afeta percepcao profissional | Corrigir encoding e copy |

## Divergencias visuais mais relevantes

1. Encoding/acentuacao no layout interno: `CRM MunÃ³` e labels sem acento.
2. Sidebar sem icones e com largura/cor diferentes do prototipo.
3. Cards e paineis com radius/espacamento mais administrativos.
4. Ausencia de modais e microinteracoes do HTML original.
5. Funil e dashboard menos refinados visualmente.

## Evidencia por codigo

- HTML original define os tokens visuais principais em `:root` e usa sidebar fixa, cards arredondados, shadows e botoes pill.
- CRM atual em `public_html/assets/css/app.css` preserva grande parte dos tokens de cor, mas simplifica componentes.
- `app/Views/layout/sidebar.php` contem labels sem acento e `CRM MunÃ³`, evidenciando problema de encoding/copy.

## Recomendacao

Prioridade P2/P3 visual, exceto encoding de marca/textos, que deveria entrar como P1 por impacto direto de identidade. Ajustar visual depois das divergencias funcionais do Circulo.
