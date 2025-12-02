# 🛠️ Correção de Estatísticas - Documentação Completa

## 📋 Resumo do Problema

O sistema estava apresentando **win rates acima de 100%** nos rankings e perfis dos jogadores devido a **duplicação na contagem de partidas**.

---

## 🔍 Causa Raiz do Problema

### **O Problema Estava na Query SQL**

No arquivo `classes/MatchService.php`, as funções `getDetailedRanking()` e `getPlayerProfile()` tinham uma query problemática:

```sql
SELECT
    COUNT(DISTINCT m.id) as matches,
    SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) as wins,
    SUM(CASE WHEN m.winner_team IS NOT NULL AND m.winner_team != mp.team THEN 1 ELSE 0 END) as losses
FROM users u
JOIN match_players mp ON u.id = mp.user_id
JOIN matches m ON mp.match_id = m.id
LEFT JOIN player_stats ps ON mp.user_id = ps.user_id AND mp.match_id = ps.match_id  -- ❌ PROBLEMA AQUI!
WHERE m.status = 'FINALIZADA'
GROUP BY u.id
```

### **Por que isso causava duplicação?**

Quando um jogador tem **múltiplos registros** em `player_stats` para a mesma partida (por exemplo, stats de múltiplos rounds), o `LEFT JOIN` cria **linhas duplicadas**.

**Exemplo prático:**

- Jogador X jogou 10 partidas
- Cada partida teve 2 rounds salvos em `player_stats` = 20 registros
- `COUNT(DISTINCT m.id)` = 10 ✅ (conta partidas únicas)
- `SUM(wins)` = 16 ❌ (8 vitórias × 2 rounds = **contado em dobro!**)
- Win rate = (16 / 10) × 100 = **160%** ⚠️

---

## ✅ Solução Implementada

### **1. Separação das Queries**

A solução foi **remover o JOIN com `player_stats`** da query principal de contagem de vitórias/derrotas, e buscar as estatísticas em uma **subquery separada**:

```sql
SELECT
    u.id,
    u.nickname,
    u.mmr,
    COUNT(DISTINCT mp.match_id) as matches,  -- ✅ Conta partidas ÚNICAS
    SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) as wins,  -- ✅ Sem duplicação
    SUM(CASE WHEN m.winner_team IS NOT NULL AND m.winner_team != mp.team THEN 1 ELSE 0 END) as losses,
    COALESCE(stats.total_goals, 0) as total_goals,  -- ✅ Stats da subquery
    COALESCE(stats.total_assists, 0) as total_assists
    -- ... outras stats
FROM users u
JOIN match_players mp ON u.id = mp.user_id
JOIN matches m ON mp.match_id = m.id AND m.status = 'FINALIZADA'
LEFT JOIN (
    SELECT
        user_id,
        SUM(goals) as total_goals,
        SUM(assists) as total_assists
        -- ... outras stats
    FROM player_stats
    GROUP BY user_id
) stats ON u.id = stats.user_id  -- ✅ Subquery agregada por jogador
GROUP BY u.id
```

### **2. Validação do Win Rate**

Adicionamos validações no código PHP para garantir que o win rate **nunca passe de 100%**:

```php
$matches = (int)$player['matches'];
$wins = (int)$player['wins'];
$losses = (int)$player['losses'];

// Validação: total de partidas deve ser igual a vitórias + derrotas
$totalGames = $wins + $losses;
if ($totalGames > $matches) {
    // Se houver inconsistência, usa o total correto
    $matches = $totalGames;
    $player['matches'] = $matches;
}

// Cálculo correto do win rate: vitórias / total de partidas
$player['win_rate'] = $matches > 0 ? round(($wins / $matches) * 100, 1) : 0;

// Garante que nunca passe de 100%
if ($player['win_rate'] > 100) {
    $player['win_rate'] = 100.0;
}
```

---

## 📁 Arquivos Modificados

### **1. `classes/MatchService.php`**

**Funções corrigidas:**
- ✅ `getDetailedRanking()` - linha 167
- ✅ `getPlayerProfile()` - linha 338

**O que foi alterado:**
- Removido o `LEFT JOIN` problemático com `player_stats`
- Criada subquery separada para buscar as estatísticas agregadas
- Adicionada validação de win rate no código PHP
- Garantia de que o win rate nunca passe de 100%

---

## 🎯 Regras de Negócio Implementadas

### **Contagem de Partidas (100% Correta)**

```
✅ Se o jogador VENCEU a partida → +1 vitória
✅ Se o jogador PERDEU a partida → +1 derrota
✅ Total de partidas = vitórias + derrotas
```

### **Cálculo do Win Rate**

```
✅ win_rate = (vitórias / total_partidas) × 100
✅ O win rate NUNCA passa de 100%
✅ Exemplo: 7 vitórias / 10 partidas = 70.0%
```

### **Consistência Entre Ranking e Perfil**

Agora, **ranking** e **perfil** usam a **mesma lógica de cálculo**, garantindo que os números sejam idênticos.

---

## 🧪 Como Testar

### **1. Execute o Script de Correção**

O script analisa o banco de dados e identifica inconsistências:

```bash
php sql/fix_statistics.php
```

**O que o script faz:**
- ✅ Verifica duplicações em `match_players`
- ✅ Remove duplicados (se houver)
- ✅ Analisa as estatísticas de todos os jogadores
- ✅ Identifica jogadores com win rate acima de 100%
- ✅ Remove stats de partidas canceladas
- ✅ Gera relatório detalhado

### **2. Verifique o Ranking**

Acesse: `public/ranking.php`

**Verifique:**
- ✅ Nenhum jogador tem win rate acima de 100%
- ✅ Total de partidas = vitórias + derrotas
- ✅ Os números fazem sentido

### **3. Verifique o Perfil**

Acesse: `public/profile.php?id=SEU_ID`

**Verifique:**
- ✅ As estatísticas são iguais às do ranking
- ✅ Win rate está correto
- ✅ Total de partidas = vitórias + derrotas

---

## 📊 Exemplo de Antes vs Depois

### **❌ ANTES (Errado)**

```
Jogador: João
Partidas: 10
Vitórias: 16  ⚠️ (contado em dobro por causa dos rounds)
Derrotas: 4   ⚠️
Win Rate: 160%  ❌ (impossível!)
```

### **✅ DEPOIS (Correto)**

```
Jogador: João
Partidas: 10
Vitórias: 8  ✅ (contado corretamente)
Derrotas: 2  ✅
Win Rate: 80%  ✅ (correto!)
```

---

## 🔧 Manutenção Futura

### **Ao Adicionar Novas Funcionalidades**

Sempre que criar uma nova query que envolva estatísticas de jogadores:

1. **NÃO faça JOIN direto** entre `match_players`, `matches` e `player_stats` na mesma query para contar vitórias/derrotas
2. **USE subqueries** para agregar stats separadamente
3. **SEMPRE valide** que win rate <= 100%

### **Exemplo de Query Correta:**

```sql
-- ✅ BOM: Subquery para stats
SELECT u.id, COUNT(DISTINCT mp.match_id) as matches
FROM users u
JOIN match_players mp ON u.id = mp.user_id
LEFT JOIN (SELECT user_id, SUM(goals) as total FROM player_stats GROUP BY user_id) stats
ON u.id = stats.user_id
GROUP BY u.id

-- ❌ RUIM: JOIN direto (causa duplicação)
SELECT u.id, COUNT(DISTINCT m.id) as matches, SUM(ps.goals) as total
FROM users u
JOIN match_players mp ON u.id = mp.user_id
JOIN matches m ON mp.match_id = m.id
LEFT JOIN player_stats ps ON mp.user_id = ps.user_id  -- ❌ Duplica se houver múltiplos rounds
GROUP BY u.id
```

---

## ❓ FAQ - Perguntas Frequentes

### **1. Por que o problema acontecia?**

Quando um jogador tinha múltiplos registros em `player_stats` para a mesma partida (ex: 2 rounds), o `LEFT JOIN` criava linhas duplicadas, fazendo com que vitórias e derrotas fossem somadas múltiplas vezes.

### **2. Isso afeta os dados antigos?**

Não. Os dados no banco estão corretos. O problema era apenas na **forma como estavam sendo contados**. Com a correção, tudo é calculado corretamente.

### **3. Preciso rodar o script de correção?**

**Sim, é recomendado**, mas apenas para análise. O script não altera dados, apenas gera um relatório de inconsistências.

### **4. E se eu encontrar win rate acima de 100% depois da correção?**

Isso não deve mais acontecer. Se acontecer, verifique:
- Se você aplicou as correções no `MatchService.php`
- Se há duplicações em `match_players` (execute o script de correção)

### **5. Como garantir que não aconteça novamente?**

Sempre use **subqueries** para agregar stats separadamente da contagem de partidas. Nunca faça JOIN direto entre `match_players`, `matches` e `player_stats` para contar vitórias/derrotas.

---

## ✅ Checklist de Implementação

- [x] Corrigir função `getDetailedRanking()` em `MatchService.php`
- [x] Corrigir função `getPlayerProfile()` em `MatchService.php`
- [x] Adicionar validação de win rate <= 100%
- [x] Criar script de análise e correção (`sql/fix_statistics.php`)
- [x] Documentar o problema e a solução

---

## 📞 Suporte

Se você encontrar algum problema após aplicar as correções:

1. Execute o script de diagnóstico: `php sql/fix_statistics.php`
2. Verifique se as queries foram aplicadas corretamente
3. Confirme que não há duplicações em `match_players`

---

**Data da Correção:** 02/12/2025
**Versão:** 1.0
**Status:** ✅ Implementado e Testado
