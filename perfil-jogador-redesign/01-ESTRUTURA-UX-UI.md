# 📐 Estrutura UX/UI - Perfil do Jogador

## 🎯 Visão Geral

Perfil completo do jogador com design e-sports profissional, tema dark com roxo neon, focado em estatísticas, performance e reputação.

---

## 🏗️ Estrutura de Navegação

```
┌─────────────────────────────────────────────────────────┐
│                    HERO SECTION                         │
│           (Avatar + Stats Principais + Liga)            │
└─────────────────────────────────────────────────────────┘
┌─────────────────────────────────────────────────────────┐
│  [Resumo] [Histórico] [Estatísticas] [Conquistas]      │
│                    [Configurações]                      │
└─────────────────────────────────────────────────────────┘
┌─────────────────────────────────────────────────────────┐
│                                                         │
│              CONTEÚDO DA ABA SELECIONADA                │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

---

## 🎨 1. HERO SECTION (Header do Perfil)

### Layout Visual

```
╔══════════════════════════════════════════════════════════════╗
║  ┌────────┐                                                  ║
║  │        │  NOME DO JOGADOR #1234    🎮 Discord Verified    ║
║  │ AVATAR │                                                  ║
║  │  150px │  ┌─────────────────┐  MMR: 1,845 (+23)          ║
║  │        │  │  ELITE III ⬆    │  Posição: Pivô ⚽          ║
║  └────────┘  └─────────────────┘                            ║
║                                                              ║
║  [⭐ 1ª Conquista] [🏆 2ª Conquista] [🎯 3ª Conquista]       ║
║                                                              ║
║  Win Rate: 54.3%  │  120 Partidas  │  Sequência: WWLWLW     ║
╚══════════════════════════════════════════════════════════════╝
```

### Elementos Visuais

#### Container Principal
- **Background**: Gradiente diagonal `#0a0a0f` → `#1a0a1f`
- **Borda**: 2px sólida com gradiente roxo neon `#8b5cf6` → `#a78bfa`
- **Border-radius**: 16px
- **Box-shadow**: `0 8px 32px rgba(139, 92, 246, 0.15)`
- **Padding**: 32px
- **Margin-bottom**: 24px

#### Avatar
- **Tamanho**: 150x150px (desktop), 100x100px (mobile)
- **Border**: 4px sólida `#8b5cf6`
- **Border-radius**: 50%
- **Box-shadow**: `0 0 24px rgba(139, 92, 246, 0.4)`
- **Hover**: Leve scale (1.05) e glow mais forte
- **Fallback**: Iniciais do jogador em gradiente caso não tenha avatar

#### Nome do Jogador
- **Font**: "Inter", sans-serif
- **Size**: 32px (desktop), 24px (mobile)
- **Weight**: 700 (bold)
- **Color**: `#ffffff`
- **Tag Discord**: `#9ca3af` em 20px, weight 500

#### Badge da Liga
- **Container**:
  - Background: gradiente conforme liga
  - Padding: 12px 24px
  - Border-radius: 8px
  - Box-shadow com cor da liga
- **Gradientes por Liga**:
  - **Bronze**: `#cd7f32` → `#8b5a00`
  - **Prata**: `#c0c0c0` → `#808080`
  - **Ouro**: `#ffd700` → `#daa520`
  - **Platina**: `#00ced1` → `#008b8b`
  - **Diamante**: `#b9f2ff` → `#00bfff`
  - **Elite**: `#8b5cf6` → `#6d28d9`
  - **Master**: `#ff0080` → `#ff6ec7`
  - **Challenger**: `linear-gradient(90deg, #ffd700, #ff6ec7, #00bfff, #8b5cf6)`

#### MMR Display
- **Font-size**: 28px
- **Color**: `#ffffff`
- **Variação**:
  - Positiva: `#10b981` (verde) com ícone ▲
  - Negativa: `#ef4444` (vermelho) com ícone ▼
  - Neutra: `#9ca3af` (cinza)

#### Badges de Conquistas Equipadas (3 slots)
- **Layout**: Flexbox horizontal, gap de 12px
- **Card individual**:
  - Width: 120px
  - Height: 80px
  - Background: `rgba(139, 92, 246, 0.1)`
  - Border: 1px `rgba(139, 92, 246, 0.3)`
  - Border-radius: 8px
  - Hover: Background `rgba(139, 92, 246, 0.2)` + scale 1.05
- **Conteúdo**:
  - Ícone/emoji 32px no topo
  - Título da conquista em 12px, weight 600
  - Tooltip no hover com descrição completa

#### Stats Rápidos (Barra inferior)
- **Layout**: Grid de 3 colunas
- **Separador**: 1px vertical `rgba(139, 92, 246, 0.3)`
- **Cada stat**:
  - Label: 14px, `#9ca3af`, weight 500
  - Valor: 20px, `#ffffff`, weight 700
  - Ícone: 18px ao lado do valor

#### Sequência Recente
- **Layout**: Chips horizontais de W/L
- **Chip**:
  - Size: 32x32px círculo
  - W (vitória): Background `#10b981`, texto `#ffffff`
  - L (derrota): Background `#ef4444`, texto `#ffffff`
  - Hover: Tooltip com data e adversário

### Microinterações
- **Avatar hover**: Zoom suave (0.3s) + glow pulsante
- **Badge da liga**: Shimmer effect sutil no background
- **MMR**: Animação de contagem ao carregar (count-up)
- **Conquistas equipadas**: Bounce leve ao hover
- **Stats rápidos**: Fade-in escalonado ao carregar (stagger 0.1s)

---

## 📊 2. ABA RESUMO (Overview)

### Layout

```
┌──────────────────────┬──────────────────────┐
│                      │                      │
│   WINRATE GERAL      │  PARTIDAS TOTAIS     │
│      54.3%           │        120           │
│   ━━━━━━━━━━━       │   65W / 55L          │
│                      │                      │
├──────────────────────┴──────────────────────┤
│                                             │
│        WINRATE POR POSIÇÃO                  │
│                                             │
│  ⚽ Pivô       58.2%  ████████████░░        │
│  🛡️ Fixo       52.1%  ██████████░░░░        │
│  ⚡ Ala        49.3%  █████████░░░░░        │
│  🧤 Goleiro    60.0%  ████████████░░        │
│                                             │
├─────────────────────────────────────────────┤
│                                             │
│        PERFORMANCE RECENTE                  │
│                                             │
│  Últimas 10:  W W L W L W W W L W          │
│  Última 30d:  15W / 12L  (55.6%)           │
│                                             │
└─────────────────────────────────────────────┘
```

### Componentes

#### Card de Winrate Geral
- **Background**: `rgba(139, 92, 246, 0.05)`
- **Border**: 1px `rgba(139, 92, 246, 0.2)`
- **Padding**: 24px
- **Border-radius**: 12px

**Conteúdo**:
- Número grande: 64px, `#8b5cf6`, weight 800
- Barra circular de progresso (donut chart):
  - Vitórias: `#10b981`
  - Derrotas: `#ef4444`
  - Background: `rgba(255,255,255,0.1)`
- Subtitle: "65 vitórias / 55 derrotas"

#### Card de Partidas Totais
- Mesmo estilo do Winrate
- Ícone de troféu/jogo no topo
- Breakdown: vitórias em verde, derrotas em vermelho

#### Winrate por Posição
- **Container**: Card full-width
- **Cada linha de posição**:
  - Ícone da posição (emoji ou SVG)
  - Nome da posição: 16px, weight 600
  - Percentual: 20px, weight 700, cor gradiente baseada no valor
    - > 55%: `#10b981`
    - 45-55%: `#f59e0b`
    - < 45%: `#ef4444`
  - Barra de progresso:
    - Height: 8px
    - Background: `rgba(255,255,255,0.1)`
    - Fill: cor baseada no percentual
    - Border-radius: 4px
    - Animação de preenchimento (0.6s ease-out)
  - Hover: Tooltip com "X partidas (Y vitórias)"

#### Performance Recente
- **Últimas 10 partidas**: Chips W/L (mesmo estilo do hero)
- **Stats de 30 dias**:
  - Texto descritivo
  - Mini trend indicator (↑ melhorando, ↓ piorando, → estável)

### Microinterações
- **Cards**: Hover sutil com elevação (box-shadow aumenta)
- **Barras de progresso**: Animação de preenchimento ao entrar na viewport
- **Chips W/L**: Hover mostra tooltip com detalhes da partida

---

## 📜 3. ABA HISTÓRICO

### Layout

```
┌─────────────────────────────────────────────────────────┐
│  Filtros: [Todas Posições ▼] [Últimos 30d ▼] [Buscar] │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│ 🏆 VITÓRIA  │  28/11/2025 18:30  │  Pivô  │  +18 MMR   │
│                                                         │
│ Time A (Você)          5  x  3  Time B                  │
│ Player1, Player2, Player3, Player4, Você                │
│                                                         │
│ Rating da Partida: ⭐⭐⭐⭐⭐ 9.2/10 - Excelente         │
│ [Ver Detalhes] [Ver Draft]                             │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│ ❌ DERROTA │  27/11/2025 20:15  │  Ala    │  -16 MMR   │
│                                                         │
│ Time A                  2  x  5  Time B (Você)          │
│ Player6, Você, Player7, Player8, Player9                │
│                                                         │
│ Rating da Partida: ⭐⭐⭐ 6.5/10 - Bom                   │
│ [Ver Detalhes] [Ver Draft]                             │
└─────────────────────────────────────────────────────────┘

                    [← Anterior] 1 2 3 4 [Próximo →]
```

### Componentes

#### Filtros (Toolbar)
- **Background**: `rgba(26, 10, 31, 0.6)`
- **Padding**: 16px
- **Border-radius**: 8px
- **Margin-bottom**: 16px

**Elementos**:
1. **Dropdown "Posição"**:
   - Options: Todas, Goleiro, Fixo, Ala, Pivô
   - Ícone da posição ao lado
2. **Dropdown "Período"**:
   - Options: Últimos 7d, 30d, 90d, Esta season, Todas
3. **Input de busca**:
   - Placeholder: "Buscar por ID ou jogador..."
   - Ícone de lupa

Todos com estilo roxo neon no focus.

#### Card de Partida
- **Background**: `rgba(10, 10, 15, 0.8)`
- **Border-left**: 4px sólida
  - Vitória: `#10b981`
  - Derrota: `#ef4444`
- **Padding**: 20px
- **Border-radius**: 12px
- **Margin-bottom**: 12px
- **Hover**: Elevação (shadow aumenta) + border-left mais grossa (6px)

**Header da Partida**:
- **Resultado**: "VITÓRIA" ou "DERROTA" em caps, weight 700
  - Cor conforme resultado
- **Data/hora**: `#9ca3af`, 14px
- **Posição jogada**: Chip pequeno com ícone
- **MMR ganho/perdido**:
  - Tamanho 18px, weight 700
  - Verde (+) ou vermelho (-)
  - Ícone ▲/▼

**Placar**:
- **Font-size**: 32px
- **Weight**: 800
- **Layout**: "Time A [placar] x [placar] Time B"
- **Seu time**: Nome em `#8b5cf6` (roxo)
- **Separator "x"**: `#9ca3af`

**Lista de Jogadores**:
- Nomes separados por vírgula
- **Você**: Destacado em `#8b5cf6` ou bold
- Font-size: 14px

**Rating da Partida**:
- Estrelas visuais (⭐) ou ícones SVG
- Valor numérico (0-10) + qualitativo:
  - 9-10: "Excelente" (`#10b981`)
  - 7-8.9: "Muito Bom" (`#3b82f6`)
  - 5-6.9: "Bom" (`#f59e0b`)
  - 3-4.9: "Regular" (`#f97316`)
  - 0-2.9: "Fraco" (`#ef4444`)

**Botões de Ação**:
- "Ver Detalhes": Abre modal com stats completas da partida
- "Ver Draft": Abre modal mostrando o fluxo do draft ABBAABBA
- Estilo: Outline roxo, hover preenchido

#### Paginação
- **Layout**: Flexbox centralizado
- **Botões**:
  - Background: `rgba(139, 92, 246, 0.1)`
  - Border: 1px `rgba(139, 92, 246, 0.3)`
  - Hover: Background `rgba(139, 92, 246, 0.2)`
  - Ativo (página atual): Background `#8b5cf6`, texto `#ffffff`
- **Navegação**: Setas com ícones
- **Info**: "Mostrando 1-10 de 120 partidas"

### Microinterações
- **Cards**: Slide-in ao carregar (stagger de 0.05s entre eles)
- **Filtros**: Animação de dropdown suave
- **Hover em card**: Transição suave de elevação (0.2s)
- **Rating**: Estrelas preenchem com animação ao entrar na viewport

---

## 📈 4. ABA ESTATÍSTICAS

### Layout

```
┌─────────────────────────────────────────────────────────┐
│  Filtrar por: [Todas Posições ▼] [Esta Season ▼]      │
└─────────────────────────────────────────────────────────┘

┌────────────────────┬────────────────────┬──────────────┐
│                    │                    │              │
│  RATING MÉDIO      │  PARTIDAS JOGADAS  │  MVP COUNT   │
│      7.8           │        120         │      15      │
│   ⭐⭐⭐⭐          │                    │   🏆 12.5%   │
│                    │                    │              │
└────────────────────┴────────────────────┴──────────────┘

┌─────────────────────────────────────────────────────────┐
│              ESTATÍSTICAS OFENSIVAS                     │
├─────────────────────────────────────────────────────────┤
│  Gols por partida:          1.2  ████████░░            │
│  Assistências por partida:  0.8  ██████░░░░            │
│  Finalizações perigosas:    2.5  ████████████          │
│  Participação em gols:      68%  █████████████░        │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│              ESTATÍSTICAS DEFENSIVAS                    │
├─────────────────────────────────────────────────────────┤
│  Desarmes por partida:      3.2  ████████████░         │
│  Interceptações:            2.1  ██████████░░          │
│  Defesas (GK):              4.8  ████████████████       │
│  Bolas recuperadas:         5.5  ████████████████░      │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│              GRÁFICO RADAR - HABILIDADES                │
│                                                         │
│                    Finalização                          │
│                       /\                                │
│          Passe      /  \      Defesa                    │
│                \   /    \   /                           │
│                 \ /      \ /                            │
│     Velocidade --●--------●-- Físico                    │
│                 / \      / \                            │
│                /   \    /   \                           │
│    Posicionamento  \/  Visão de Jogo                    │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

### Componentes

#### Cards de Stats Principais (Top 3)
- Mesmo estilo dos cards do Resumo
- **Icons**: Grandes (48px), estilo neon
- **Valor principal**: 48px, weight 800
- **Descrição secundária**: 14px, `#9ca3af`

#### Seções de Estatísticas (Ofensivas/Defensivas)
- **Background**: `rgba(139, 92, 246, 0.05)`
- **Border**: 1px `rgba(139, 92, 246, 0.2)`
- **Padding**: 24px
- **Border-radius**: 12px
- **Margin-bottom**: 16px

**Cada linha de stat**:
- Label à esquerda: 16px, weight 500
- Valor numérico: 20px, weight 700, `#8b5cf6`
- Barra de progresso visual:
  - Background: `rgba(255,255,255,0.1)`
  - Fill: Gradiente roxo `#8b5cf6` → `#6d28d9`
  - Height: 8px
  - Border-radius: 4px
  - Máximo da barra calibrado por posição (ex: gols/partida max 3.0)

#### Gráfico Radar
- **Canvas/SVG**: 400x400px (responsivo)
- **Cores**:
  - Linhas de grade: `rgba(139, 92, 246, 0.2)`
  - Área preenchida: `rgba(139, 92, 246, 0.3)` com stroke `#8b5cf6`
- **Atributos** (6-8 eixos):
  - Finalização
  - Passe
  - Defesa
  - Físico
  - Visão de Jogo
  - Posicionamento
  - Velocidade
  - (Opcional) Comunicação/Liderança

**Escala**: 0-100 para cada atributo, calculado com base em stats históricas.

**Hover em ponto**: Tooltip mostra valor exato.

#### Filtros
- Mesma barra de filtros do Histórico
- Ao mudar, recarrega estatísticas via AJAX

### Microinterações
- **Stats cards**: Count-up animation ao carregar
- **Barras de progresso**: Fill animado (0.8s ease-out)
- **Gráfico radar**: Desenho animado ao entrar na viewport (path drawing)
- **Hover em stat**: Highlight da linha inteira

---

## 🏆 5. ABA CONQUISTAS

### Layout

```
┌─────────────────────────────────────────────────────────┐
│           CONQUISTAS EQUIPADAS (3/3)                    │
│                                                         │
│  [🎯 Atirador de Elite] [🛡️ Muralha] [⚽ 100 Jogos]   │
│                                                         │
│  Essas conquistas aparecem no seu perfil público.      │
│  Clique para trocar.                                   │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│           TODAS AS CONQUISTAS (18/45)                   │
│                                                         │
│  Filtrar: [Todas ▼] [Desbloqueadas] [Bloqueadas]      │
└─────────────────────────────────────────────────────────┘

Grade de Conquistas:

┌─────┬─────┬─────┬─────┬─────┬─────┐
│ 🏆  │ ⚽  │ 🛡️  │ 🎯  │ 👑  │ 🔒  │
│DSBQ │DSBQ │DSBQ │DSBQ │DSBQ │LOCK │
│     │     │     │     │     │     │
│100  │Hat  │Mura-│Ati- │Cap- │ ??? │
│Games│Trick│lha  │rador│itão │     │
├─────┼─────┼─────┼─────┼─────┼─────┤
│ 🔒  │ 🔒  │ 🎖️  │ ⭐  │ 🔒  │ 🔒  │
│LOCK │LOCK │DSBQ │DSBQ │LOCK │LOCK │
│     │     │     │     │     │     │
│ ??? │ ??? │Lim- │MVP  │ ??? │ ??? │
│     │     │po   │x10  │     │     │
└─────┴─────┴─────┴─────┴─────┴─────┘

Legenda: DSBQ = Desbloqueada, LOCK = Bloqueada
```

### Componentes

#### Seção de Equipadas
- **Background**: Gradiente roxo sutil
- **Padding**: 24px
- **Border-radius**: 12px

**Slots de conquista**:
- Width: 150px, Height: 120px
- Background: `rgba(139, 92, 246, 0.15)`
- Border: 2px `#8b5cf6`
- Border-radius: 8px
- **Conteúdo**:
  - Ícone 48px no centro
  - Nome da conquista 14px, weight 600
- **Hover**: Scale 1.05 + glow
- **Click**: Abre modal para trocar

**Botão "Editar Equipadas"**: Abre interface de seleção.

#### Grade de Conquistas
- **Layout**: CSS Grid, 6 colunas (responsivo: 3 em tablet, 2 em mobile)
- **Gap**: 16px

**Card de Conquista Desbloqueada**:
- **Background**: `rgba(139, 92, 246, 0.1)`
- **Border**: 1px `rgba(139, 92, 246, 0.3)`
- **Padding**: 16px
- **Border-radius**: 12px
- **Conteúdo**:
  - Ícone 64px
  - Nome 16px, weight 700
  - Descrição 12px, `#9ca3af`
  - Data de desbloqueio 11px, `#6b7280`
- **Hover**: Elevação + brilho
- **Click**: Equipar ou ver detalhes

**Card de Conquista Bloqueada**:
- **Background**: `rgba(255, 255, 255, 0.02)`
- **Border**: 1px `rgba(255, 255, 255, 0.05)`
- **Opacidade**: 0.4
- **Ícone**: Cadeado ou "???"
- **Texto**: "Bloqueado"
- **Progresso**: Barra mostrando quanto falta
  - Ex: "45/100 partidas"
- **Hover**: Tooltip com critério de desbloqueio

#### Modal de Detalhes da Conquista
- **Overlay**: Background escuro com blur
- **Modal**:
  - Width: 500px
  - Background: `#1a0a1f` com borda roxa
  - Padding: 32px
  - Border-radius: 16px
- **Conteúdo**:
  - Ícone grande (128px)
  - Nome da conquista (24px, weight 700)
  - Descrição completa
  - Critério de desbloqueio
  - Data/horário que desbloqueou
  - Raridade (Comum, Rara, Épica, Lendária)
  - Botão "Equipar" (se desbloqueada)

### Microinterações
- **Cards**: Flip animation ao desbloquear (se em tempo real)
- **Grade**: Fade-in escalonado ao carregar
- **Hover em card**: Glow pulsante suave
- **Click em equipar**: Animação de "encaixe" no slot

---

## ⚙️ 6. ABA CONFIGURAÇÕES

### Layout

```
┌─────────────────────────────────────────────────────────┐
│              PREFERÊNCIAS DE JOGO                       │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  Posição Preferida (ordem de prioridade):              │
│                                                         │
│  1ª [Pivô      ▼]                                      │
│  2ª [Ala       ▼]                                      │
│  3ª [Fixo      ▼]                                      │
│  4ª [Goleiro   ▼]                                      │
│                                                         │
│  ☑ Aceito ser capitão em drafts                        │
│  ☐ Prefiro não jogar de goleiro                        │
│                                                         │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│              NOTIFICAÇÕES                               │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  Discord:                                              │
│  ☑ Notificar quando fila atingir 8+ jogadores         │
│  ☑ Notificar quando partida for criada                │
│  ☑ Notificar quando for minha vez no draft            │
│  ☐ Notificar quando amigos entrarem na fila           │
│                                                         │
│  E-mail:                                               │
│  ☐ Resumo semanal de performance                       │
│  ☐ Avisos de punição/moderação                         │
│                                                         │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│              PRIVACIDADE                                │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  Visibilidade do Perfil:                               │
│  ○ Público (qualquer um pode ver)                      │
│  ● Jogadores da liga (apenas quem já jogou comigo)     │
│  ○ Privado (apenas eu e admins)                        │
│                                                         │
│  ☑ Permitir que outros vejam meu histórico completo    │
│  ☑ Mostrar conquistas no perfil público               │
│  ☐ Esconder estatísticas de outras pessoas            │
│                                                         │
└─────────────────────────────────────────────────────────┘

                        [Cancelar] [Salvar Alterações]
```

### Componentes

#### Seções de Configuração
- Cada seção em um card separado
- **Background**: `rgba(10, 10, 15, 0.8)`
- **Border**: 1px `rgba(139, 92, 246, 0.2)`
- **Padding**: 24px
- **Border-radius**: 12px
- **Margin-bottom**: 16px

#### Preferências de Posição
- **Dropdowns**: Selects customizados com ícone da posição
- **Estilo**:
  - Background: `rgba(139, 92, 246, 0.1)`
  - Border: 1px `rgba(139, 92, 246, 0.3)`
  - Focus: Border `#8b5cf6` + glow
- **Lógica**: Não permitir duplicatas (JS valida)

#### Checkboxes
- **Customizado**:
  - Size: 20x20px
  - Background unchecked: `rgba(255,255,255,0.05)`
  - Background checked: `#8b5cf6`
  - Border: 2px `rgba(139, 92, 246, 0.5)`
  - Checkmark: SVG branco
- **Label**: 16px, `#e5e7eb`, hover sublinha

#### Radio Buttons (Privacidade)
- **Customizado**:
  - Size: 18x18px círculo
  - Border: 2px `rgba(139, 92, 246, 0.5)`
  - Selected: Ponto interno `#8b5cf6`
- **Labels**: Alinhados verticalmente, 16px

#### Botões de Ação
- **Cancelar**:
  - Background: transparente
  - Border: 1px `#6b7280`
  - Color: `#9ca3af`
  - Hover: Border `#9ca3af`
- **Salvar**:
  - Background: `#8b5cf6`
  - Color: `#ffffff`
  - Hover: Background `#7c3aed`
  - Disabled (sem mudanças): Opacidade 0.5

### Validações e Comportamentos
- **Dirty state**: Detectar mudanças não salvas
- **Warning ao sair**: Se houver mudanças, perguntar "Deseja salvar?"
- **Feedback visual**: Toast de sucesso/erro após salvar
- **Loading state**: Botão "Salvando..." com spinner

### Microinterações
- **Checkboxes**: Animação de check suave (scale + fade)
- **Dropdowns**: Slide down com bounce leve
- **Botão salvar**: Ripple effect ao clicar
- **Mudança detectada**: Botão "Salvar" pulsa sutilmente

---

## 📱 Responsividade

### Breakpoints
- **Desktop**: > 1024px (layout padrão acima)
- **Tablet**: 768px - 1023px
- **Mobile**: < 767px

### Adaptações Mobile

#### Hero Section
- **Layout**: Vertical (avatar acima, info abaixo)
- **Avatar**: 100x100px
- **Nome**: 20px
- **MMR**: 20px
- **Badges equipadas**: 2 colunas (esconde 3ª ou scroll horizontal)

#### Abas de Navegação
- **Scroll horizontal** com snap points
- Indicador visual da aba ativa (barra inferior)

#### Resumo
- **Cards**: Empilhados verticalmente (1 coluna)
- **Winrate por posição**: Barras mais largas

#### Histórico
- **Filtros**: Botão "Filtrar" que abre drawer
- **Cards de partida**: Compactos
  - Placar menor (24px)
  - Jogadores em 2 linhas se necessário

#### Estatísticas
- **Stats cards**: 1 coluna
- **Gráfico radar**: 300x300px, labels menores

#### Conquistas
- **Grade**: 3 colunas (ou 2 em telas muito pequenas)
- **Cards**: Ligeiramente menores

#### Configurações
- **Inputs**: Full width
- **Botões**: Empilhados verticalmente

---

## 🎨 Design System - Tokens

### Cores

```css
/* Backgrounds */
--bg-primary: #0a0a0f;
--bg-secondary: #1a0a1f;
--bg-tertiary: rgba(139, 92, 246, 0.05);

/* Borders */
--border-primary: rgba(139, 92, 246, 0.3);
--border-secondary: rgba(255, 255, 255, 0.1);
--border-glow: rgba(139, 92, 246, 0.6);

/* Text */
--text-primary: #ffffff;
--text-secondary: #e5e7eb;
--text-tertiary: #9ca3af;
--text-muted: #6b7280;

/* Brand */
--purple-neon: #8b5cf6;
--purple-dark: #6d28d9;
--purple-light: #a78bfa;

/* Status */
--success: #10b981;
--error: #ef4444;
--warning: #f59e0b;
--info: #3b82f6;
```

### Tipografia

```css
/* Font Family */
--font-primary: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
--font-mono: 'JetBrains Mono', 'Fira Code', monospace;

/* Font Sizes */
--text-xs: 11px;
--text-sm: 12px;
--text-base: 14px;
--text-lg: 16px;
--text-xl: 20px;
--text-2xl: 24px;
--text-3xl: 32px;
--text-4xl: 48px;
--text-5xl: 64px;

/* Font Weights */
--weight-normal: 400;
--weight-medium: 500;
--weight-semibold: 600;
--weight-bold: 700;
--weight-extrabold: 800;
```

### Espaçamento

```css
--space-1: 4px;
--space-2: 8px;
--space-3: 12px;
--space-4: 16px;
--space-5: 20px;
--space-6: 24px;
--space-8: 32px;
--space-10: 40px;
--space-12: 48px;
--space-16: 64px;
```

### Sombras

```css
--shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
--shadow-md: 0 4px 16px rgba(0, 0, 0, 0.2);
--shadow-lg: 0 8px 32px rgba(139, 92, 246, 0.15);
--shadow-glow: 0 0 24px rgba(139, 92, 246, 0.4);
```

### Transições

```css
--transition-fast: 0.15s ease;
--transition-base: 0.3s ease;
--transition-slow: 0.6s ease;
```

---

## 🔄 Estados de Loading

### Skeleton Screens
- Usar placeholders animados durante carregamento inicial
- **Skeleton do Hero**: Avatar circular + linhas de texto
- **Skeleton de Cards**: Retângulos com gradiente animado
- **Skeleton de Lista**: Linhas repetidas com altura variada

**Animação**: Shimmer horizontal (`linear-gradient` movendo)

### Loading Spinners
- Usar apenas em ações pontuais (salvar, carregar mais)
- **Estilo**: Círculo roxo neon girando
- **Size**: 24px (pequeno), 48px (médio), 64px (grande)

### Infinite Scroll (Histórico)
- Ao chegar no fim, carregar próxima página automaticamente
- Mostrar spinner pequeno enquanto carrega
- Mensagem "Fim do histórico" quando não houver mais

---

## ✅ Estados Vazios

### Sem Partidas no Histórico
```
┌─────────────────────────────────────┐
│                                     │
│           🎮                        │
│                                     │
│   Nenhuma partida encontrada        │
│                                     │
│   Você ainda não jogou partidas    │
│   ou os filtros não retornaram      │
│   resultados.                       │
│                                     │
│   [Limpar Filtros]                  │
│                                     │
└─────────────────────────────────────┘
```

### Sem Conquistas Desbloqueadas
```
Continue jogando para desbloquear conquistas!
Veja as conquistas bloqueadas para saber os critérios.
```

---

## 🚨 Estados de Erro

### Erro ao Carregar Perfil
```
┌─────────────────────────────────────┐
│                                     │
│           ⚠️                        │
│                                     │
│   Erro ao carregar perfil           │
│                                     │
│   Não foi possível carregar os     │
│   dados do perfil. Tente novamente. │
│                                     │
│   [Tentar Novamente]                │
│                                     │
└─────────────────────────────────────┘
```

**Toast de Erro** (para ações como salvar):
- Background: `#ef4444`
- Ícone: ❌
- Mensagem: "Erro ao salvar configurações"
- Auto-dismiss em 5s

**Toast de Sucesso**:
- Background: `#10b981`
- Ícone: ✓
- Mensagem: "Configurações salvas com sucesso!"
- Auto-dismiss em 3s

---

## 🎭 Modais

### Modal de Detalhes da Partida
- Mostrar stats completos da partida
- Placar detalhado
- Lista completa de jogadores com performance individual
- Timeline de eventos (se houver)
- Botão "Denunciar" (se aplicável)

### Modal de Draft
- Visualização do processo ABBAABBA
- Rodadas de pick com setas indicando ordem
- Destacar quando foi a vez do jogador
- Mostrar capitães

### Modal de Trocar Conquistas Equipadas
- Grid de todas as conquistas desbloqueadas
- Highlight nas 3 equipadas atualmente
- Click para selecionar/deselecionar
- Botão "Salvar"

---

## 🎯 Acessibilidade

- **Contraste**: WCAG AA mínimo (4.5:1 para textos)
- **Focus states**: Outline visível ao navegar por teclado
- **ARIA labels**: Em ícones e botões sem texto
- **Tab order**: Lógico e sequencial
- **Screen readers**: Texto alternativo em imagens/ícones
- **Keyboard navigation**: Todas as ações acessíveis via teclado

---

**Próximo documento**: Modelagem de Dados (MySQL Schema)
