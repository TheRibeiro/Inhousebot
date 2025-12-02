# 🌐 Endpoints de API - Sistema de Perfil

## 📋 Índice de Endpoints

```
/api/profile
├── GET    /api/profile/{playerId}                    # Perfil completo (hero + overview)
├── GET    /api/profile/{playerId}/matches            # Histórico de partidas
├── GET    /api/profile/{playerId}/stats              # Estatísticas avançadas
├── GET    /api/profile/{playerId}/achievements       # Conquistas
├── POST   /api/profile/{playerId}/achievements/equip # Equipar conquistas
├── GET    /api/profile/{playerId}/settings           # Configurações
├── PUT    /api/profile/{playerId}/settings           # Atualizar configurações
└── GET    /api/profile/{playerId}/reputation         # Reputação detalhada

/api/matches
├── GET    /api/matches/{matchId}                     # Detalhes da partida
├── POST   /api/matches/{matchId}/mvp-vote            # Votar em MVP
├── POST   /api/matches/{matchId}/feedback            # Dar feedback
└── GET    /api/matches/{matchId}/draft               # Ver draft

/api/achievements
└── GET    /api/achievements                          # Listar todas conquistas disponíveis
```

---

## 🎯 1. GET /api/profile/{playerId}

### Descrição
Retorna o perfil completo do jogador, incluindo hero section e overview básico.

### Parâmetros
- **Path**: `playerId` (int) - ID do jogador

### Headers
```
Authorization: Bearer {token}  # Opcional, mas necessário para ver perfis privados
```

### Response 200 OK
```json
{
  "success": true,
  "data": {
    "player": {
      "id": 1,
      "discord_id": "123456789012345678",
      "discord_username": "ProPlayer",
      "discord_discriminator": "1234",
      "discord_avatar": "https://cdn.discordapp.com/avatars/123456789012345678/abc123.png",
      "mmr": 1845,
      "mmr_variation": 23,
      "league": {
        "tier": "elite",
        "tier_display": "Elite",
        "division": 3,
        "full_name": "Elite III"
      },
      "main_position": "pivo",
      "profile_visibility": "public",
      "created_at": "2024-01-15T10:30:00Z",
      "last_match_at": "2025-01-28T20:15:00Z"
    },
    "overview": {
      "total_matches": 120,
      "total_wins": 65,
      "total_losses": 55,
      "winrate": 54.17,
      "mvp_count": 15,
      "mvp_rate": 12.5,
      "current_winstreak": 3,
      "best_winstreak": 8,
      "average_rating": 7.8,
      "recent_sequence": [
        {"result": "W", "match_id": 450, "date": "2025-01-28T20:15:00Z"},
        {"result": "W", "match_id": 449, "date": "2025-01-27T19:00:00Z"},
        {"result": "L", "match_id": 448, "date": "2025-01-26T18:30:00Z"},
        {"result": "W", "match_id": 447, "date": "2025-01-25T21:00:00Z"},
        {"result": "L", "match_id": 446, "date": "2025-01-24T19:45:00Z"},
        {"result": "W", "match_id": 445, "date": "2025-01-23T20:00:00Z"}
      ],
      "last_30_days": {
        "matches": 27,
        "wins": 15,
        "losses": 12,
        "winrate": 55.56,
        "trend": "up"
      }
    },
    "winrate_by_position": [
      {
        "position": "pivo",
        "position_display": "Pivô",
        "matches": 55,
        "wins": 32,
        "losses": 23,
        "winrate": 58.18
      },
      {
        "position": "ala",
        "position_display": "Ala",
        "matches": 35,
        "wins": 18,
        "losses": 17,
        "winrate": 51.43
      },
      {
        "position": "fixo",
        "position_display": "Fixo",
        "matches": 25,
        "wins": 13,
        "losses": 12,
        "winrate": 52.00
      },
      {
        "position": "gk",
        "position_display": "Goleiro",
        "matches": 5,
        "wins": 2,
        "losses": 3,
        "winrate": 40.00
      }
    ],
    "equipped_achievements": [
      {
        "slot": 1,
        "achievement": {
          "id": 15,
          "key": "mvp_10",
          "name": "MVP Frequente",
          "icon": "🌟",
          "rarity": "rare"
        }
      },
      {
        "slot": 2,
        "achievement": {
          "id": 8,
          "key": "matches_100",
          "name": "Centurião",
          "icon": "💯",
          "rarity": "rare"
        }
      },
      {
        "slot": 3,
        "achievement": {
          "id": 22,
          "key": "multi_position",
          "name": "Multi-Função",
          "icon": "🎯",
          "rarity": "epic"
        }
      }
    ],
    "reputation": {
      "score": 78,
      "feedback_good_communication": 20,
      "feedback_played_serious": 18,
      "feedback_team_player": 15,
      "feedback_positive_attitude": 12
    }
  }
}
```

### Response 404 Not Found
```json
{
  "success": false,
  "error": "Player not found"
}
```

### Response 403 Forbidden
```json
{
  "success": false,
  "error": "This profile is private"
}
```

---

## 📜 2. GET /api/profile/{playerId}/matches

### Descrição
Retorna o histórico paginado de partidas do jogador.

### Parâmetros
- **Path**: `playerId` (int)
- **Query**:
  - `page` (int, default: 1)
  - `limit` (int, default: 10, max: 50)
  - `position` (string, opcional): 'gk', 'fixo', 'ala', 'pivo'
  - `period` (string, opcional): '7d', '30d', '90d', 'season', 'all'
  - `search` (string, opcional): buscar por ID ou nome de jogador

### Exemplo de Request
```
GET /api/profile/1/matches?page=1&limit=10&position=pivo&period=30d
```

### Response 200 OK
```json
{
  "success": true,
  "data": {
    "matches": [
      {
        "match_id": 450,
        "date": "2025-01-28T20:15:00Z",
        "result": "win",
        "position_played": "pivo",
        "team": "team_a",
        "score": {
          "team_a": 5,
          "team_b": 3
        },
        "mmr_change": 18,
        "mmr_before": 1827,
        "mmr_after": 1845,
        "performance_rating": 9.2,
        "rating_label": "Excelente",
        "is_mvp": true,
        "mvp_votes": 4,
        "players": {
          "team_a": [
            {"id": 1, "username": "ProPlayer", "position": "pivo"},
            {"id": 5, "username": "Defender99", "position": "fixo"},
            {"id": 8, "username": "SpeedWing", "position": "ala"},
            {"id": 12, "username": "SafeHands", "position": "ala"},
            {"id": 20, "username": "WallGK", "position": "gk"}
          ],
          "team_b": [
            {"id": 3, "username": "Striker10", "position": "pivo"},
            {"id": 7, "username": "RockSolid", "position": "fixo"},
            {"id": 9, "username": "FastFeet", "position": "ala"},
            {"id": 14, "username": "WingMaster", "position": "ala"},
            {"id": 18, "username": "LastLine", "position": "gk"}
          ]
        }
      },
      {
        "match_id": 449,
        "date": "2025-01-27T19:00:00Z",
        "result": "win",
        "position_played": "pivo",
        "team": "team_b",
        "score": {
          "team_a": 2,
          "team_b": 4
        },
        "mmr_change": 16,
        "mmr_before": 1811,
        "mmr_after": 1827,
        "performance_rating": 8.5,
        "rating_label": "Muito Bom",
        "is_mvp": false,
        "mvp_votes": 2,
        "players": {
          "team_a": [...],
          "team_b": [...]
        }
      },
      {
        "match_id": 448,
        "date": "2025-01-26T18:30:00Z",
        "result": "loss",
        "position_played": "ala",
        "team": "team_a",
        "score": {
          "team_a": 1,
          "team_b": 5
        },
        "mmr_change": -16,
        "mmr_before": 1827,
        "mmr_after": 1811,
        "performance_rating": 5.2,
        "rating_label": "Regular",
        "is_mvp": false,
        "mvp_votes": 0,
        "players": {
          "team_a": [...],
          "team_b": [...]
        }
      }
    ],
    "pagination": {
      "current_page": 1,
      "total_pages": 12,
      "total_matches": 120,
      "per_page": 10,
      "has_next": true,
      "has_prev": false
    },
    "filters_applied": {
      "position": "pivo",
      "period": "30d"
    }
  }
}
```

---

## 📊 3. GET /api/profile/{playerId}/stats

### Descrição
Retorna estatísticas avançadas do jogador.

### Parâmetros
- **Path**: `playerId` (int)
- **Query**:
  - `position` (string, default: 'overall'): 'overall', 'gk', 'fixo', 'ala', 'pivo'
  - `period` (string, default: 'season'): 'season', 'all_time'

### Exemplo de Request
```
GET /api/profile/1/stats?position=overall&period=season
```

### Response 200 OK
```json
{
  "success": true,
  "data": {
    "general": {
      "position": "overall",
      "period": "season",
      "matches_played": 120,
      "matches_won": 65,
      "matches_lost": 55,
      "winrate": 54.17,
      "average_rating": 7.8,
      "mvp_count": 15,
      "mvp_rate": 12.5
    },
    "offensive": {
      "total_goals": 42,
      "total_assists": 28,
      "total_dangerous_shots": 156,
      "goals_per_match": 0.35,
      "assists_per_match": 0.23,
      "dangerous_shots_per_match": 1.3,
      "goal_participation_percent": 58.33
    },
    "defensive": {
      "total_tackles": 95,
      "total_interceptions": 72,
      "total_ball_recoveries": 134,
      "tackles_per_match": 0.79,
      "interceptions_per_match": 0.60,
      "ball_recoveries_per_match": 1.12
    },
    "goalkeeper": {
      "total_saves": 12,
      "total_goals_conceded": 8,
      "saves_per_match": 2.4,
      "clean_sheets": 2,
      "clean_sheet_rate": 40.0,
      "note": "Baseado em 5 partidas como goleiro"
    },
    "radar_attributes": {
      "finishing": 72,
      "passing": 68,
      "defense": 55,
      "physical": 70,
      "vision": 65,
      "positioning": 75,
      "speed": 78
    },
    "comparison": {
      "league_average": {
        "average_rating": 7.2,
        "goals_per_match": 0.28,
        "assists_per_match": 0.19
      },
      "percentile": {
        "rating": 78,
        "goals": 65,
        "assists": 72
      }
    }
  }
}
```

### Response para Posição Específica
```
GET /api/profile/1/stats?position=pivo&period=season
```

```json
{
  "success": true,
  "data": {
    "general": {
      "position": "pivo",
      "period": "season",
      "matches_played": 55,
      "matches_won": 32,
      "matches_lost": 23,
      "winrate": 58.18,
      "average_rating": 8.1,
      "mvp_count": 10,
      "mvp_rate": 18.18
    },
    "offensive": {
      "total_goals": 38,
      "total_assists": 22,
      "total_dangerous_shots": 124,
      "goals_per_match": 0.69,
      "assists_per_match": 0.40,
      "dangerous_shots_per_match": 2.25,
      "goal_participation_percent": 72.5
    },
    "defensive": {
      "total_tackles": 45,
      "total_interceptions": 32,
      "total_ball_recoveries": 58,
      "tackles_per_match": 0.82,
      "interceptions_per_match": 0.58,
      "ball_recoveries_per_match": 1.05
    },
    "radar_attributes": {
      "finishing": 85,
      "passing": 72,
      "defense": 58,
      "physical": 75,
      "vision": 70,
      "positioning": 82,
      "speed": 80
    }
  }
}
```

---

## 🏆 4. GET /api/profile/{playerId}/achievements

### Descrição
Retorna todas as conquistas (desbloqueadas e bloqueadas) do jogador.

### Parâmetros
- **Path**: `playerId` (int)
- **Query**:
  - `filter` (string, opcional): 'all', 'unlocked', 'locked'
  - `rarity` (string, opcional): 'common', 'rare', 'epic', 'legendary'

### Exemplo de Request
```
GET /api/profile/1/achievements?filter=all
```

### Response 200 OK
```json
{
  "success": true,
  "data": {
    "summary": {
      "total_achievements": 45,
      "unlocked": 18,
      "locked": 27,
      "completion_rate": 40.0
    },
    "equipped": [
      {
        "slot": 1,
        "achievement_id": 15,
        "key": "mvp_10",
        "name": "MVP Frequente",
        "description": "Foi MVP 10 vezes",
        "icon": "🌟",
        "rarity": "rare",
        "unlocked_at": "2025-01-15T14:30:00Z"
      },
      {
        "slot": 2,
        "achievement_id": 8,
        "key": "matches_100",
        "name": "Centurião",
        "description": "Jogou 100 partidas ranqueadas",
        "icon": "💯",
        "rarity": "rare",
        "unlocked_at": "2025-01-20T18:00:00Z"
      },
      {
        "slot": 3,
        "achievement_id": 22,
        "key": "multi_position",
        "name": "Multi-Função",
        "description": "Jogou pelo menos 10 partidas em cada posição",
        "icon": "🎯",
        "rarity": "epic",
        "unlocked_at": "2025-01-25T21:30:00Z"
      }
    ],
    "achievements": {
      "unlocked": [
        {
          "id": 1,
          "key": "matches_10",
          "name": "Iniciante",
          "description": "Jogou 10 partidas ranqueadas",
          "icon": "🎮",
          "rarity": "common",
          "unlocked_at": "2024-02-01T10:00:00Z",
          "is_equipped": false
        },
        {
          "id": 2,
          "key": "matches_50",
          "name": "Veterano",
          "description": "Jogou 50 partidas ranqueadas",
          "icon": "⚔️",
          "rarity": "common",
          "unlocked_at": "2024-08-15T16:20:00Z",
          "is_equipped": false
        },
        {
          "id": 8,
          "key": "matches_100",
          "name": "Centurião",
          "description": "Jogou 100 partidas ranqueadas",
          "icon": "💯",
          "rarity": "rare",
          "unlocked_at": "2025-01-20T18:00:00Z",
          "is_equipped": true
        },
        {
          "id": 15,
          "key": "mvp_10",
          "name": "MVP Frequente",
          "description": "Foi MVP 10 vezes",
          "icon": "🌟",
          "rarity": "rare",
          "unlocked_at": "2025-01-15T14:30:00Z",
          "is_equipped": true
        },
        {
          "id": 22,
          "key": "multi_position",
          "name": "Multi-Função",
          "description": "Jogou pelo menos 10 partidas em cada posição",
          "icon": "🎯",
          "rarity": "epic",
          "unlocked_at": "2025-01-25T21:30:00Z",
          "is_equipped": true
        }
      ],
      "locked": [
        {
          "id": 3,
          "key": "matches_500",
          "name": "Lenda Viva",
          "description": "Jogou 500 partidas ranqueadas",
          "icon": "👑",
          "rarity": "legendary",
          "unlock_type": "matches_played",
          "progress": {
            "current": 120,
            "required": 500,
            "percentage": 24.0
          }
        },
        {
          "id": 16,
          "key": "mvp_50",
          "name": "Superstar",
          "description": "Foi MVP 50 vezes",
          "icon": "✨",
          "rarity": "epic",
          "unlock_type": "mvp_count",
          "progress": {
            "current": 15,
            "required": 50,
            "percentage": 30.0
          }
        },
        {
          "id": 20,
          "key": "winstreak_10",
          "name": "Imparável",
          "description": "10 vitórias seguidas",
          "icon": "💥",
          "rarity": "epic",
          "unlock_type": "winstreak",
          "progress": {
            "current": 8,
            "required": 10,
            "percentage": 80.0
          }
        },
        {
          "id": 30,
          "key": "challenger_tier",
          "name": "Challenger",
          "description": "Alcançou a liga Challenger",
          "icon": "🌠",
          "rarity": "legendary",
          "unlock_type": "custom",
          "progress": null
        }
      ]
    }
  }
}
```

---

## 🎖️ 5. POST /api/profile/{playerId}/achievements/equip

### Descrição
Equipar ou atualizar conquistas nos 3 slots do perfil.

### Parâmetros
- **Path**: `playerId` (int)

### Headers
```
Authorization: Bearer {token}
Content-Type: application/json
```

### Request Body
```json
{
  "slot_1_id": 15,
  "slot_2_id": 8,
  "slot_3_id": 22
}
```

### Validações
- Apenas o próprio jogador pode equipar
- Apenas conquistas desbloqueadas podem ser equipadas
- IDs devem existir em `player_achievements` do jogador

### Response 200 OK
```json
{
  "success": true,
  "message": "Conquistas equipadas com sucesso",
  "data": {
    "equipped": [
      {
        "slot": 1,
        "achievement_id": 15,
        "name": "MVP Frequente",
        "icon": "🌟"
      },
      {
        "slot": 2,
        "achievement_id": 8,
        "name": "Centurião",
        "icon": "💯"
      },
      {
        "slot": 3,
        "achievement_id": 22,
        "name": "Multi-Função",
        "icon": "🎯"
      }
    ]
  }
}
```

### Response 400 Bad Request
```json
{
  "success": false,
  "error": "Achievement not unlocked",
  "details": "Achievement ID 30 is not unlocked for this player"
}
```

### Response 403 Forbidden
```json
{
  "success": false,
  "error": "Unauthorized",
  "details": "You can only equip achievements on your own profile"
}
```

---

## ⚙️ 6. GET /api/profile/{playerId}/settings

### Descrição
Retorna as configurações do jogador.

### Parâmetros
- **Path**: `playerId` (int)

### Headers
```
Authorization: Bearer {token}  # Apenas o próprio jogador ou admin
```

### Response 200 OK
```json
{
  "success": true,
  "data": {
    "preferences": {
      "position_priority": [
        {"position": "pivo", "priority": 1, "accept_captain": true},
        {"position": "ala", "priority": 2, "accept_captain": true},
        {"position": "fixo", "priority": 3, "accept_captain": false},
        {"position": "gk", "priority": 4, "accept_captain": false}
      ],
      "prefer_not_gk": false
    },
    "notifications": {
      "discord": {
        "queue_threshold": 8,
        "match_created": true,
        "draft_turn": true,
        "friends_in_queue": false
      },
      "email": {
        "weekly_summary": false,
        "moderation_alerts": true
      }
    },
    "privacy": {
      "profile_visibility": "public",
      "show_full_history": true,
      "show_achievements": true,
      "hide_stats_from_others": false
    }
  }
}
```

### Response 403 Forbidden
```json
{
  "success": false,
  "error": "You can only view your own settings"
}
```

---

## 🔧 7. PUT /api/profile/{playerId}/settings

### Descrição
Atualiza as configurações do jogador.

### Parâmetros
- **Path**: `playerId` (int)

### Headers
```
Authorization: Bearer {token}
Content-Type: application/json
```

### Request Body (parcial ou completo)
```json
{
  "preferences": {
    "position_priority": [
      {"position": "pivo", "priority": 1, "accept_captain": true},
      {"position": "ala", "priority": 2, "accept_captain": true},
      {"position": "fixo", "priority": 3, "accept_captain": false},
      {"position": "gk", "priority": 4, "accept_captain": false}
    ],
    "prefer_not_gk": true
  },
  "notifications": {
    "discord": {
      "queue_threshold": 9,
      "match_created": true,
      "draft_turn": true,
      "friends_in_queue": true
    }
  },
  "privacy": {
    "profile_visibility": "league_only"
  }
}
```

### Validações
- `position_priority`: Não pode ter duplicatas, deve ter as 4 posições
- `queue_threshold`: 0-10
- `profile_visibility`: 'public', 'league_only', 'private'

### Response 200 OK
```json
{
  "success": true,
  "message": "Configurações atualizadas com sucesso",
  "data": {
    "preferences": {...},
    "notifications": {...},
    "privacy": {...}
  }
}
```

### Response 400 Bad Request
```json
{
  "success": false,
  "error": "Invalid position priority",
  "details": "Position priority must contain all 4 positions without duplicates"
}
```

---

## 💬 8. GET /api/profile/{playerId}/reputation

### Descrição
Retorna detalhes completos da reputação do jogador.

### Parâmetros
- **Path**: `playerId` (int)

### Headers
```
Authorization: Bearer {token}  # Opcional, mas feedbacks negativos só aparecem para o próprio ou admin
```

### Response 200 OK (público)
```json
{
  "success": true,
  "data": {
    "reputation_score": 78,
    "score_tier": "Boa Reputação",
    "positive_feedback": {
      "good_communication": 20,
      "played_serious": 18,
      "team_player": 15,
      "positive_attitude": 12
    },
    "total_positive": 65,
    "mvp_count": 15,
    "top_qualities": [
      {"type": "good_communication", "label": "Boa Comunicação", "count": 20},
      {"type": "played_serious", "label": "Jogou Sério", "count": 18},
      {"type": "team_player", "label": "Espírito de Equipe", "count": 15}
    ]
  }
}
```

### Response 200 OK (próprio jogador ou admin)
```json
{
  "success": true,
  "data": {
    "reputation_score": 78,
    "score_tier": "Boa Reputação",
    "positive_feedback": {
      "good_communication": 20,
      "played_serious": 18,
      "team_player": 15,
      "positive_attitude": 12
    },
    "negative_feedback": {
      "toxic": 2,
      "afk": 1,
      "troll": 1
    },
    "total_positive": 65,
    "total_negative": 4,
    "mvp_count": 15,
    "top_qualities": [
      {"type": "good_communication", "label": "Boa Comunicação", "count": 20},
      {"type": "played_serious", "label": "Jogou Sério", "count": 18},
      {"type": "team_player", "label": "Espírito de Equipe", "count": 15}
    ],
    "warnings": []
  }
}
```

### Score Tiers
- **90-100**: Excelente Reputação
- **70-89**: Boa Reputação
- **50-69**: Reputação Neutra
- **30-49**: Reputação Baixa
- **0-29**: Reputação Crítica

---

## 🏅 9. GET /api/matches/{matchId}

### Descrição
Retorna detalhes completos de uma partida específica.

### Parâmetros
- **Path**: `matchId` (int)

### Response 200 OK
```json
{
  "success": true,
  "data": {
    "match": {
      "id": 450,
      "status": "completed",
      "created_at": "2025-01-28T19:45:00Z",
      "started_at": "2025-01-28T20:00:00Z",
      "completed_at": "2025-01-28T20:15:00Z",
      "duration_minutes": 15,
      "score": {
        "team_a": 5,
        "team_b": 3
      },
      "winning_team": "team_a",
      "mvp": {
        "player_id": 1,
        "username": "ProPlayer",
        "votes": 4,
        "vote_percentage": 40.0
      }
    },
    "teams": {
      "team_a": [
        {
          "player_id": 1,
          "username": "ProPlayer",
          "position": "pivo",
          "rating": 9.2,
          "stats": {
            "goals": 2,
            "assists": 1,
            "dangerous_shots": 5,
            "tackles": 2,
            "interceptions": 1
          },
          "mmr_change": 18,
          "is_mvp": true
        },
        {
          "player_id": 5,
          "username": "Defender99",
          "position": "fixo",
          "rating": 8.1,
          "stats": {
            "goals": 0,
            "assists": 2,
            "dangerous_shots": 1,
            "tackles": 5,
            "interceptions": 4
          },
          "mmr_change": 16,
          "is_mvp": false
        }
      ],
      "team_b": [...]
    },
    "highlights": [
      "ProPlayer marcou 2 gols",
      "Defender99 fez 5 desarmes",
      "WallGK defendeu 80% das finalizações"
    ]
  }
}
```

---

## 🗳️ 10. POST /api/matches/{matchId}/mvp-vote

### Descrição
Votar no MVP da partida.

### Parâmetros
- **Path**: `matchId` (int)

### Headers
```
Authorization: Bearer {token}
Content-Type: application/json
```

### Request Body
```json
{
  "voted_player_id": 1
}
```

### Validações
- Apenas jogadores da partida podem votar
- 1 voto por jogador
- Não pode votar em si mesmo
- Partida deve estar completada
- Período de votação: até 5 minutos após conclusão

### Response 200 OK
```json
{
  "success": true,
  "message": "Voto registrado com sucesso",
  "data": {
    "voted_player": {
      "id": 1,
      "username": "ProPlayer"
    },
    "current_votes": 4
  }
}
```

### Response 400 Bad Request
```json
{
  "success": false,
  "error": "Voting period has ended"
}
```

### Response 409 Conflict
```json
{
  "success": false,
  "error": "You have already voted in this match"
}
```

---

## 💭 11. POST /api/matches/{matchId}/feedback

### Descrição
Dar feedback sobre jogadores da partida.

### Parâmetros
- **Path**: `matchId` (int)

### Headers
```
Authorization: Bearer {token}
Content-Type: application/json
```

### Request Body
```json
{
  "feedbacks": [
    {
      "player_id": 5,
      "types": ["good_communication", "team_player"]
    },
    {
      "player_id": 8,
      "types": ["played_serious"]
    },
    {
      "player_id": 3,
      "types": ["toxic"]
    }
  ]
}
```

### Validações
- Apenas jogadores da partida podem dar feedback
- Não pode dar feedback para si mesmo
- Tipos válidos: 'good_communication', 'played_serious', 'team_player', 'positive_attitude', 'toxic', 'afk', 'troll'
- Limite de feedbacks negativos requer confirmação (modal no frontend)

### Response 200 OK
```json
{
  "success": true,
  "message": "Feedbacks registrados com sucesso",
  "data": {
    "feedbacks_submitted": 5,
    "players_reviewed": 3
  }
}
```

### Response 400 Bad Request
```json
{
  "success": false,
  "error": "Invalid feedback type",
  "details": "Feedback type 'invalid_type' is not recognized"
}
```

---

## 📋 12. GET /api/matches/{matchId}/draft

### Descrição
Retorna detalhes do draft (ABBAABBA) da partida.

### Parâmetros
- **Path**: `matchId` (int)

### Response 200 OK
```json
{
  "success": true,
  "data": {
    "draft_id": 89,
    "captains": {
      "team_a": {
        "player_id": 1,
        "username": "ProPlayer"
      },
      "team_b": {
        "player_id": 3,
        "username": "Striker10"
      }
    },
    "picks": [
      {
        "round": 1,
        "pick_number": 1,
        "team": "team_a",
        "captain_id": 1,
        "picked_player": {
          "id": 5,
          "username": "Defender99",
          "position": "fixo"
        },
        "picked_at": "2025-01-28T19:46:15Z"
      },
      {
        "round": 1,
        "pick_number": 2,
        "team": "team_b",
        "captain_id": 3,
        "picked_player": {
          "id": 7,
          "username": "RockSolid",
          "position": "fixo"
        },
        "picked_at": "2025-01-28T19:46:42Z"
      },
      {
        "round": 1,
        "pick_number": 3,
        "team": "team_b",
        "captain_id": 3,
        "picked_player": {
          "id": 9,
          "username": "FastFeet",
          "position": "ala"
        },
        "picked_at": "2025-01-28T19:47:10Z"
      },
      {
        "round": 1,
        "pick_number": 4,
        "team": "team_a",
        "captain_id": 1,
        "picked_player": {
          "id": 8,
          "username": "SpeedWing",
          "position": "ala"
        },
        "picked_at": "2025-01-28T19:47:35Z"
      },
      {
        "round": 2,
        "pick_number": 5,
        "team": "team_a",
        "captain_id": 1,
        "picked_player": {
          "id": 12,
          "username": "SafeHands",
          "position": "ala"
        },
        "picked_at": "2025-01-28T19:48:05Z"
      },
      {
        "round": 2,
        "pick_number": 6,
        "team": "team_b",
        "captain_id": 3,
        "picked_player": {
          "id": 14,
          "username": "WingMaster",
          "position": "ala"
        },
        "picked_at": "2025-01-28T19:48:28Z"
      },
      {
        "round": 2,
        "pick_number": 7,
        "team": "team_b",
        "captain_id": 3,
        "picked_player": {
          "id": 18,
          "username": "LastLine",
          "position": "gk"
        },
        "picked_at": "2025-01-28T19:48:50Z"
      },
      {
        "round": 2,
        "pick_number": 8,
        "team": "team_a",
        "captain_id": 1,
        "picked_player": {
          "id": 20,
          "username": "WallGK",
          "position": "gk"
        },
        "picked_at": "2025-01-28T19:49:12Z"
      }
    ],
    "final_teams": {
      "team_a": [1, 5, 8, 12, 20],
      "team_b": [3, 7, 9, 14, 18]
    }
  }
}
```

---

## 🎯 13. GET /api/achievements

### Descrição
Lista todas as conquistas disponíveis na plataforma (catálogo público).

### Parâmetros Query
- `rarity` (string, opcional): 'common', 'rare', 'epic', 'legendary'
- `category` (string, opcional): 'matches', 'mvp', 'winstreak', 'multi', 'behavior', 'tier'

### Response 200 OK
```json
{
  "success": true,
  "data": {
    "total": 45,
    "achievements": [
      {
        "id": 1,
        "key": "matches_10",
        "name": "Iniciante",
        "description": "Jogou 10 partidas ranqueadas",
        "icon": "🎮",
        "rarity": "common",
        "unlock_type": "matches_played",
        "unlock_threshold": 10
      },
      {
        "id": 2,
        "key": "matches_50",
        "name": "Veterano",
        "description": "Jogou 50 partidas ranqueadas",
        "icon": "⚔️",
        "rarity": "common",
        "unlock_type": "matches_played",
        "unlock_threshold": 50
      }
    ]
  }
}
```

---

## 🔐 Autenticação e Autorização

### Headers Padrão
```
Authorization: Bearer {jwt_token}
Content-Type: application/json
```

### JWT Token Payload
```json
{
  "player_id": 1,
  "discord_id": "123456789012345678",
  "is_admin": false,
  "can_league_queue": true,
  "iat": 1706472000,
  "exp": 1706558400
}
```

### Níveis de Permissão
1. **Público**: Qualquer um pode acessar (perfis públicos, catálogo de conquistas)
2. **Autenticado**: Qualquer jogador logado (ver perfis league_only se já jogou junto)
3. **Próprio**: Apenas o próprio jogador (configurações, equipar conquistas)
4. **Admin**: Administradores (ver feedbacks negativos, moderar)

---

## ⚠️ Error Handling Padrão

### 400 Bad Request
```json
{
  "success": false,
  "error": "Validation error",
  "details": {
    "field": "position",
    "message": "Invalid position value"
  }
}
```

### 401 Unauthorized
```json
{
  "success": false,
  "error": "Authentication required",
  "message": "You must be logged in to access this resource"
}
```

### 403 Forbidden
```json
{
  "success": false,
  "error": "Insufficient permissions",
  "message": "You don't have permission to perform this action"
}
```

### 404 Not Found
```json
{
  "success": false,
  "error": "Resource not found",
  "message": "Player with ID 999 does not exist"
}
```

### 429 Too Many Requests
```json
{
  "success": false,
  "error": "Rate limit exceeded",
  "message": "Too many requests. Please try again in 60 seconds",
  "retry_after": 60
}
```

### 500 Internal Server Error
```json
{
  "success": false,
  "error": "Internal server error",
  "message": "An unexpected error occurred. Please try again later",
  "error_id": "ERR_20250128_1530_XYZ"
}
```

---

## 🚀 Rate Limiting

### Limites por Endpoint
- **GET requests**: 100 req/min por IP
- **POST/PUT requests**: 30 req/min por usuário
- **Votos/Feedbacks**: 10 req/min por usuário

### Headers de Rate Limit
```
X-RateLimit-Limit: 100
X-RateLimit-Remaining: 95
X-RateLimit-Reset: 1706472660
```

---

## 📊 Versionamento da API

### URL Pattern
```
/api/v1/profile/{playerId}
/api/v2/profile/{playerId}  # futuro
```

Por enquanto, versão 1 é padrão e `/api/` redireciona para `/api/v1/`.

---

**Próximo documento**: Sistema de Conquistas e Regras de Negócio
