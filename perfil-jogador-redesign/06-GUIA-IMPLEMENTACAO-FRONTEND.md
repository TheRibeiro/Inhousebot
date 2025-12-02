# 💻 Guia de Implementação Frontend

## 📋 Visão Geral

Guia completo para implementar a interface do perfil do jogador usando **HTML, CSS e JavaScript** (AJAX), integrado com o backend PHP existente.

---

## 🏗️ Estrutura de Arquivos

```
/public
├── /css
│   ├── design-system.css      # Variáveis CSS, cores, tipografia
│   ├── components.css          # Componentes reutilizáveis
│   └── profile.css             # Estilos específicos do perfil
├── /js
│   ├── api.js                  # Funções de chamada à API
│   ├── profile.js              # Lógica principal do perfil
│   ├── components/
│   │   ├── hero.js             # Componente Hero Section
│   │   ├── overview.js         # Componente Overview
│   │   ├── matches.js          # Componente Histórico
│   │   ├── stats.js            # Componente Estatísticas
│   │   ├── achievements.js     # Componente Conquistas
│   │   └── settings.js         # Componente Configurações
│   └── utils/
│       ├── formatters.js       # Formatadores de data, número, etc.
│       ├── charts.js           # Gráficos (Chart.js ou similar)
│       └── toast.js            # Sistema de notificações
└── /pages
    └── profile.php             # Página principal do perfil
```

---

## 🎨 1. Design System (CSS)

### design-system.css
```css
/* ============================================
   DESIGN SYSTEM - Variáveis CSS
   ============================================ */

:root {
  /* === CORES === */

  /* Backgrounds */
  --bg-primary: #0a0a0f;
  --bg-secondary: #1a0a1f;
  --bg-tertiary: rgba(139, 92, 246, 0.05);
  --bg-card: rgba(10, 10, 15, 0.8);
  --bg-hover: rgba(139, 92, 246, 0.1);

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

  /* Ligas */
  --bronze: #cd7f32;
  --silver: #c0c0c0;
  --gold: #ffd700;
  --platinum: #00ced1;
  --diamond: #b9f2ff;
  --elite: #8b5cf6;
  --master: #ff0080;
  --challenger: linear-gradient(90deg, #ffd700, #ff6ec7, #00bfff, #8b5cf6);

  /* === TIPOGRAFIA === */
  --font-primary: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  --font-mono: 'JetBrains Mono', 'Fira Code', monospace;

  --text-xs: 11px;
  --text-sm: 12px;
  --text-base: 14px;
  --text-lg: 16px;
  --text-xl: 20px;
  --text-2xl: 24px;
  --text-3xl: 32px;
  --text-4xl: 48px;
  --text-5xl: 64px;

  --weight-normal: 400;
  --weight-medium: 500;
  --weight-semibold: 600;
  --weight-bold: 700;
  --weight-extrabold: 800;

  /* === ESPAÇAMENTO === */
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

  /* === SOMBRAS === */
  --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
  --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.2);
  --shadow-lg: 0 8px 32px rgba(139, 92, 246, 0.15);
  --shadow-glow: 0 0 24px rgba(139, 92, 246, 0.4);

  /* === TRANSIÇÕES === */
  --transition-fast: 0.15s ease;
  --transition-base: 0.3s ease;
  --transition-slow: 0.6s ease;

  /* === BORDER RADIUS === */
  --radius-sm: 4px;
  --radius-md: 8px;
  --radius-lg: 12px;
  --radius-xl: 16px;
  --radius-full: 9999px;
}

/* === RESET E BASE === */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: var(--font-primary);
  background: var(--bg-primary);
  color: var(--text-primary);
  line-height: 1.6;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
}

/* === UTILITÁRIOS === */
.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 var(--space-6);
}

.flex {
  display: flex;
}

.flex-col {
  flex-direction: column;
}

.items-center {
  align-items: center;
}

.justify-between {
  justify-content: space-between;
}

.gap-2 { gap: var(--space-2); }
.gap-3 { gap: var(--space-3); }
.gap-4 { gap: var(--space-4); }
.gap-6 { gap: var(--space-6); }

.mt-4 { margin-top: var(--space-4); }
.mt-6 { margin-top: var(--space-6); }
.mb-4 { margin-bottom: var(--space-4); }
.mb-6 { margin-bottom: var(--space-6); }

.text-center {
  text-align: center;
}

.hidden {
  display: none !important;
}

/* === GRADIENTES === */
.gradient-bg {
  background: linear-gradient(135deg, var(--bg-primary) 0%, var(--bg-secondary) 100%);
}

.gradient-border {
  border-image: linear-gradient(135deg, var(--purple-neon), var(--purple-light)) 1;
}
```

---

## 🧩 2. Componentes Reutilizáveis (components.css)

```css
/* ============================================
   COMPONENTES REUTILIZÁVEIS
   ============================================ */

/* === CARDS === */
.card {
  background: var(--bg-card);
  border: 1px solid var(--border-primary);
  border-radius: var(--radius-lg);
  padding: var(--space-6);
  transition: all var(--transition-base);
}

.card:hover {
  box-shadow: var(--shadow-lg);
  border-color: var(--border-glow);
}

.card-hero {
  background: linear-gradient(135deg, rgba(10, 10, 15, 0.9), rgba(26, 10, 31, 0.9));
  border: 2px solid var(--purple-neon);
  border-radius: var(--radius-xl);
  padding: var(--space-8);
  box-shadow: var(--shadow-lg);
}

/* === BADGES === */
.badge {
  display: inline-flex;
  align-items: center;
  padding: var(--space-2) var(--space-4);
  border-radius: var(--radius-full);
  font-size: var(--text-sm);
  font-weight: var(--weight-semibold);
  white-space: nowrap;
}

.badge-primary {
  background: var(--purple-neon);
  color: var(--text-primary);
}

.badge-success {
  background: var(--success);
  color: var(--text-primary);
}

.badge-error {
  background: var(--error);
  color: var(--text-primary);
}

.badge-warning {
  background: var(--warning);
  color: var(--bg-primary);
}

/* === BOTÕES === */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: var(--space-2);
  padding: var(--space-3) var(--space-6);
  font-size: var(--text-base);
  font-weight: var(--weight-semibold);
  border: none;
  border-radius: var(--radius-md);
  cursor: pointer;
  transition: all var(--transition-fast);
  text-decoration: none;
}

.btn-primary {
  background: var(--purple-neon);
  color: var(--text-primary);
}

.btn-primary:hover {
  background: var(--purple-dark);
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.btn-outline {
  background: transparent;
  border: 1px solid var(--purple-neon);
  color: var(--purple-neon);
}

.btn-outline:hover {
  background: var(--purple-neon);
  color: var(--text-primary);
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* === ABAS (TABS) === */
.tabs {
  display: flex;
  gap: var(--space-4);
  border-bottom: 2px solid var(--border-secondary);
  margin-bottom: var(--space-6);
}

.tab {
  padding: var(--space-4) var(--space-6);
  font-size: var(--text-lg);
  font-weight: var(--weight-semibold);
  color: var(--text-tertiary);
  background: transparent;
  border: none;
  border-bottom: 3px solid transparent;
  cursor: pointer;
  transition: all var(--transition-fast);
}

.tab:hover {
  color: var(--text-secondary);
}

.tab.active {
  color: var(--purple-neon);
  border-bottom-color: var(--purple-neon);
}

/* === PROGRESS BAR === */
.progress-bar {
  height: 8px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: var(--radius-full);
  overflow: hidden;
}

.progress-fill {
  height: 100%;
  background: linear-gradient(90deg, var(--purple-neon), var(--purple-light));
  border-radius: var(--radius-full);
  transition: width var(--transition-slow);
}

/* === TOOLTIP === */
.tooltip {
  position: relative;
}

.tooltip::after {
  content: attr(data-tooltip);
  position: absolute;
  bottom: 100%;
  left: 50%;
  transform: translateX(-50%);
  padding: var(--space-2) var(--space-3);
  background: var(--bg-secondary);
  border: 1px solid var(--border-primary);
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  white-space: nowrap;
  opacity: 0;
  pointer-events: none;
  transition: opacity var(--transition-fast);
}

.tooltip:hover::after {
  opacity: 1;
}

/* === SKELETON LOADING === */
.skeleton {
  background: linear-gradient(
    90deg,
    rgba(255, 255, 255, 0.05) 25%,
    rgba(255, 255, 255, 0.1) 50%,
    rgba(255, 255, 255, 0.05) 75%
  );
  background-size: 200% 100%;
  animation: shimmer 1.5s infinite;
  border-radius: var(--radius-md);
}

@keyframes shimmer {
  0% {
    background-position: 200% 0;
  }
  100% {
    background-position: -200% 0;
  }
}

/* === TOAST NOTIFICATIONS === */
.toast-container {
  position: fixed;
  top: var(--space-6);
  right: var(--space-6);
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
}

.toast {
  min-width: 300px;
  padding: var(--space-4);
  background: var(--bg-secondary);
  border: 1px solid var(--border-primary);
  border-left: 4px solid var(--purple-neon);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-lg);
  animation: slideInRight 0.3s ease;
}

.toast.success {
  border-left-color: var(--success);
}

.toast.error {
  border-left-color: var(--error);
}

@keyframes slideInRight {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

/* === MODAL === */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.8);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9998;
  animation: fadeIn 0.2s ease;
}

.modal {
  background: var(--bg-secondary);
  border: 2px solid var(--border-primary);
  border-radius: var(--radius-xl);
  padding: var(--space-8);
  max-width: 600px;
  width: 90%;
  max-height: 90vh;
  overflow-y: auto;
  animation: scaleIn 0.3s ease;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes scaleIn {
  from {
    transform: scale(0.9);
    opacity: 0;
  }
  to {
    transform: scale(1);
    opacity: 1;
  }
}
```

---

## 🎯 3. Estilos do Perfil (profile.css)

```css
/* ============================================
   PERFIL DO JOGADOR
   ============================================ */

/* === HERO SECTION === */
.profile-hero {
  display: flex;
  align-items: center;
  gap: var(--space-8);
  margin-bottom: var(--space-6);
}

.profile-avatar {
  width: 150px;
  height: 150px;
  border: 4px solid var(--purple-neon);
  border-radius: 50%;
  box-shadow: var(--shadow-glow);
  transition: all var(--transition-base);
}

.profile-avatar:hover {
  transform: scale(1.05);
  box-shadow: 0 0 32px rgba(139, 92, 246, 0.6);
}

.profile-info h1 {
  font-size: var(--text-3xl);
  font-weight: var(--weight-bold);
  margin-bottom: var(--space-2);
}

.profile-discord-tag {
  font-size: var(--text-xl);
  color: var(--text-tertiary);
  font-weight: var(--weight-medium);
}

.profile-league-badge {
  display: inline-block;
  padding: var(--space-3) var(--space-6);
  border-radius: var(--radius-md);
  font-size: var(--text-lg);
  font-weight: var(--weight-bold);
  margin-top: var(--space-4);
}

.profile-mmr {
  font-size: var(--text-2xl);
  font-weight: var(--weight-bold);
  margin-top: var(--space-3);
}

.mmr-variation {
  font-size: var(--text-xl);
  font-weight: var(--weight-semibold);
  margin-left: var(--space-2);
}

.mmr-variation.positive {
  color: var(--success);
}

.mmr-variation.negative {
  color: var(--error);
}

.equipped-achievements {
  display: flex;
  gap: var(--space-3);
  margin-top: var(--space-4);
}

.achievement-slot {
  width: 120px;
  height: 80px;
  background: rgba(139, 92, 246, 0.1);
  border: 1px solid rgba(139, 92, 246, 0.3);
  border-radius: var(--radius-md);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  transition: all var(--transition-base);
  cursor: pointer;
}

.achievement-slot:hover {
  background: rgba(139, 92, 246, 0.2);
  transform: scale(1.05);
}

.achievement-icon {
  font-size: var(--text-3xl);
  margin-bottom: var(--space-1);
}

.achievement-name {
  font-size: var(--text-xs);
  font-weight: var(--weight-semibold);
  text-align: center;
}

/* === OVERVIEW === */
.overview-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: var(--space-4);
  margin-bottom: var(--space-6);
}

.stat-card {
  text-align: center;
}

.stat-value {
  font-size: var(--text-5xl);
  font-weight: var(--weight-extrabold);
  color: var(--purple-neon);
  display: block;
}

.stat-label {
  font-size: var(--text-base);
  color: var(--text-tertiary);
  margin-top: var(--space-2);
}

.winrate-by-position {
  margin-top: var(--space-6);
}

.position-row {
  display: flex;
  align-items: center;
  gap: var(--space-4);
  margin-bottom: var(--space-4);
}

.position-icon {
  font-size: var(--text-2xl);
  width: 40px;
  text-align: center;
}

.position-name {
  font-size: var(--text-lg);
  font-weight: var(--weight-semibold);
  width: 100px;
}

.position-winrate {
  font-size: var(--text-xl);
  font-weight: var(--weight-bold);
  width: 80px;
}

.position-progress {
  flex: 1;
}

/* === HISTÓRICO === */
.matches-filters {
  background: rgba(26, 10, 31, 0.6);
  padding: var(--space-4);
  border-radius: var(--radius-md);
  margin-bottom: var(--space-4);
  display: flex;
  gap: var(--space-4);
  flex-wrap: wrap;
}

.match-card {
  background: rgba(10, 10, 15, 0.8);
  border-left: 4px solid;
  padding: var(--space-5);
  border-radius: var(--radius-lg);
  margin-bottom: var(--space-3);
  transition: all var(--transition-base);
}

.match-card.win {
  border-left-color: var(--success);
}

.match-card.loss {
  border-left-color: var(--error);
}

.match-card:hover {
  box-shadow: var(--shadow-lg);
  border-left-width: 6px;
}

.match-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: var(--space-3);
}

.match-result {
  font-size: var(--text-lg);
  font-weight: var(--weight-bold);
  text-transform: uppercase;
}

.match-result.win {
  color: var(--success);
}

.match-result.loss {
  color: var(--error);
}

.match-score {
  font-size: var(--text-4xl);
  font-weight: var(--weight-extrabold);
  text-align: center;
  margin: var(--space-4) 0;
}

.match-rating {
  display: flex;
  align-items: center;
  gap: var(--space-2);
  margin-top: var(--space-3);
}

/* === CONQUISTAS === */
.achievements-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: var(--space-4);
}

.achievement-card {
  background: rgba(139, 92, 246, 0.1);
  border: 1px solid rgba(139, 92, 246, 0.3);
  border-radius: var(--radius-lg);
  padding: var(--space-4);
  text-align: center;
  transition: all var(--transition-base);
  cursor: pointer;
}

.achievement-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-md);
}

.achievement-card.locked {
  opacity: 0.4;
  background: rgba(255, 255, 255, 0.02);
  border-color: rgba(255, 255, 255, 0.05);
}

.achievement-card .icon {
  font-size: var(--text-5xl);
  margin-bottom: var(--space-2);
}

.achievement-title {
  font-size: var(--text-base);
  font-weight: var(--weight-bold);
  margin-bottom: var(--space-1);
}

.achievement-description {
  font-size: var(--text-sm);
  color: var(--text-tertiary);
}

/* Raridades */
.achievement-card.common {
  border-color: var(--success);
}

.achievement-card.rare {
  border-color: var(--info);
}

.achievement-card.epic {
  border-color: var(--purple-neon);
}

.achievement-card.legendary {
  border-color: var(--warning);
  box-shadow: 0 0 20px rgba(245, 158, 11, 0.3);
}

/* === RESPONSIVO === */
@media (max-width: 768px) {
  .profile-hero {
    flex-direction: column;
    text-align: center;
  }

  .profile-avatar {
    width: 100px;
    height: 100px;
  }

  .profile-info h1 {
    font-size: var(--text-2xl);
  }

  .equipped-achievements {
    grid-template-columns: repeat(2, 1fr);
  }

  .overview-grid {
    grid-template-columns: 1fr;
  }

  .tabs {
    overflow-x: auto;
    white-space: nowrap;
  }
}
```

---

## 🔌 4. API Client (api.js)

```javascript
// ============================================
// API CLIENT
// ============================================

const API_BASE = '/api';

class API {
  static async get(endpoint) {
    const response = await fetch(`${API_BASE}${endpoint}`, {
      headers: {
        'Authorization': `Bearer ${this.getToken()}`,
      }
    });

    if (!response.ok) {
      throw await this.handleError(response);
    }

    const data = await response.json();
    return data.data;
  }

  static async post(endpoint, body) {
    const response = await fetch(`${API_BASE}${endpoint}`, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${this.getToken()}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(body),
    });

    if (!response.ok) {
      throw await this.handleError(response);
    }

    return await response.json();
  }

  static async put(endpoint, body) {
    const response = await fetch(`${API_BASE}${endpoint}`, {
      method: 'PUT',
      headers: {
        'Authorization': `Bearer ${this.getToken()}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(body),
    });

    if (!response.ok) {
      throw await this.handleError(response);
    }

    return await response.json();
  }

  static getToken() {
    return localStorage.getItem('auth_token') || '';
  }

  static async handleError(response) {
    const error = await response.json();
    return new Error(error.error || 'Unknown error');
  }
}

// Profile endpoints
const ProfileAPI = {
  async getProfile(playerId) {
    return await API.get(`/profile/${playerId}`);
  },

  async getMatches(playerId, params = {}) {
    const query = new URLSearchParams(params).toString();
    return await API.get(`/profile/${playerId}/matches?${query}`);
  },

  async getStats(playerId, params = {}) {
    const query = new URLSearchParams(params).toString();
    return await API.get(`/profile/${playerId}/stats?${query}`);
  },

  async getAchievements(playerId, params = {}) {
    const query = new URLSearchParams(params).toString();
    return await API.get(`/profile/${playerId}/achievements?${query}`);
  },

  async equipAchievements(playerId, slots) {
    return await API.post(`/profile/${playerId}/achievements/equip`, slots);
  },

  async getSettings(playerId) {
    return await API.get(`/profile/${playerId}/settings`);
  },

  async updateSettings(playerId, settings) {
    return await API.put(`/profile/${playerId}/settings`, settings);
  },
};
```

---

## 🎬 5. Lógica Principal do Perfil (profile.js)

```javascript
// ============================================
// PERFIL DO JOGADOR - Lógica Principal
// ============================================

class ProfilePage {
  constructor(playerId) {
    this.playerId = playerId;
    this.currentTab = 'overview';
    this.init();
  }

  async init() {
    try {
      await this.loadProfile();
      this.setupTabs();
      this.loadTab(this.currentTab);
    } catch (error) {
      Toast.error('Erro ao carregar perfil');
      console.error(error);
    }
  }

  async loadProfile() {
    showLoading();
    const data = await ProfileAPI.getProfile(this.playerId);
    this.renderHero(data);
    this.renderOverview(data);
    hideLoading();
  }

  renderHero(data) {
    const hero = document.getElementById('profile-hero');
    const { player, equipped_achievements, overview } = data;

    hero.innerHTML = `
      <div class="card card-hero">
        <div class="profile-hero">
          <img src="${player.discord_avatar}" alt="${player.discord_username}" class="profile-avatar">
          <div class="profile-info">
            <h1>${player.discord_username} <span class="profile-discord-tag">#${player.discord_discriminator}</span></h1>
            <div class="profile-league-badge league-${player.league.tier}">
              ${player.league.full_name}
            </div>
            <div class="profile-mmr">
              MMR: ${formatNumber(player.mmr)}
              <span class="mmr-variation ${player.mmr_variation >= 0 ? 'positive' : 'negative'}">
                ${player.mmr_variation >= 0 ? '+' : ''}${player.mmr_variation}
              </span>
            </div>
            <div class="equipped-achievements">
              ${equipped_achievements.map(ach => this.renderEquippedAchievement(ach)).join('')}
            </div>
            <div class="profile-stats-quick">
              <span>Win Rate: ${overview.winrate.toFixed(1)}%</span> |
              <span>${overview.total_matches} Partidas</span> |
              <span>Sequência: ${this.renderSequence(overview.recent_sequence)}</span>
            </div>
          </div>
        </div>
      </div>
    `;
  }

  renderEquippedAchievement(achievement) {
    if (!achievement.achievement) {
      return '<div class="achievement-slot empty">Vazio</div>';
    }

    const { achievement: ach } = achievement;
    return `
      <div class="achievement-slot ${ach.rarity}" data-tooltip="${ach.name}">
        <div class="achievement-icon">${ach.icon}</div>
        <div class="achievement-name">${ach.name}</div>
      </div>
    `;
  }

  renderSequence(sequence) {
    return sequence.slice(0, 6).map(match => {
      const className = match.result === 'W' ? 'success' : 'error';
      return `<span class="badge badge-${className}">${match.result}</span>`;
    }).join(' ');
  }

  renderOverview(data) {
    const overview = document.getElementById('tab-overview');
    const { winrate_by_position, overview: stats } = data;

    overview.innerHTML = `
      <div class="overview-grid">
        <div class="card stat-card">
          <span class="stat-value">${stats.winrate.toFixed(1)}%</span>
          <span class="stat-label">Win Rate</span>
          <p class="text-tertiary mt-4">${stats.total_wins}W / ${stats.total_losses}L</p>
        </div>
        <div class="card stat-card">
          <span class="stat-value">${stats.total_matches}</span>
          <span class="stat-label">Partidas</span>
        </div>
        <div class="card stat-card">
          <span class="stat-value">${stats.mvp_count}</span>
          <span class="stat-label">MVP</span>
          <p class="text-tertiary mt-4">${stats.mvp_rate.toFixed(1)}% das partidas</p>
        </div>
      </div>

      <div class="card winrate-by-position">
        <h3 class="mb-4">Winrate por Posição</h3>
        ${winrate_by_position.map(pos => this.renderPositionRow(pos)).join('')}
      </div>
    `;
  }

  renderPositionRow(position) {
    const icon = this.getPositionIcon(position.position);
    const color = this.getWinrateColor(position.winrate);

    return `
      <div class="position-row">
        <div class="position-icon">${icon}</div>
        <div class="position-name">${position.position_display}</div>
        <div class="position-winrate" style="color: ${color}">${position.winrate.toFixed(1)}%</div>
        <div class="position-progress">
          <div class="progress-bar">
            <div class="progress-fill" style="width: ${position.winrate}%; background: ${color}"></div>
          </div>
        </div>
        <div class="text-tertiary text-sm">${position.matches} partidas</div>
      </div>
    `;
  }

  getPositionIcon(position) {
    const icons = {
      'pivo': '⚽',
      'ala': '⚡',
      'fixo': '🛡️',
      'gk': '🧤'
    };
    return icons[position] || '❓';
  }

  getWinrateColor(winrate) {
    if (winrate >= 55) return 'var(--success)';
    if (winrate >= 45) return 'var(--warning)';
    return 'var(--error)';
  }

  setupTabs() {
    const tabs = document.querySelectorAll('.tab');
    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        this.loadTab(tab.dataset.tab);
      });
    });
  }

  async loadTab(tabName) {
    this.currentTab = tabName;

    // Esconder todas as abas
    document.querySelectorAll('[id^="tab-"]').forEach(el => {
      el.classList.add('hidden');
    });

    // Mostrar aba selecionada
    const tabContent = document.getElementById(`tab-${tabName}`);
    tabContent.classList.remove('hidden');

    // Carregar conteúdo se necessário
    switch(tabName) {
      case 'matches':
        await this.loadMatches();
        break;
      case 'stats':
        await this.loadStats();
        break;
      case 'achievements':
        await this.loadAchievements();
        break;
      case 'settings':
        await this.loadSettings();
        break;
    }
  }

  async loadMatches(filters = {}) {
    const container = document.getElementById('matches-list');
    showLoading();

    try {
      const data = await ProfileAPI.getMatches(this.playerId, filters);
      container.innerHTML = data.matches.map(match => this.renderMatchCard(match)).join('');
      this.renderPagination(data.pagination);
    } catch (error) {
      Toast.error('Erro ao carregar histórico');
    } finally {
      hideLoading();
    }
  }

  renderMatchCard(match) {
    const resultClass = match.result === 'win' ? 'win' : 'loss';
    const resultText = match.result === 'win' ? 'VITÓRIA' : 'DERROTA';
    const mmrClass = match.mmr_change >= 0 ? 'positive' : 'negative';

    return `
      <div class="match-card ${resultClass}">
        <div class="match-header">
          <span class="match-result ${resultClass}">${resultText}</span>
          <span class="text-tertiary">${formatDate(match.date)}</span>
          <span class="badge badge-primary">${this.getPositionIcon(match.position_played)} ${match.position_played}</span>
          <span class="mmr-variation ${mmrClass}">${match.mmr_change >= 0 ? '+' : ''}${match.mmr_change} MMR</span>
        </div>
        <div class="match-score">
          ${match.score.team_a} <span class="text-tertiary">x</span> ${match.score.team_b}
        </div>
        <div class="match-rating">
          <span>Rating: ${match.performance_rating}/10</span>
          <span class="badge">${match.rating_label}</span>
          ${match.is_mvp ? '<span class="badge badge-warning">⭐ MVP</span>' : ''}
        </div>
        <div class="flex gap-2 mt-4">
          <button class="btn btn-outline btn-sm" onclick="viewMatchDetails(${match.match_id})">Ver Detalhes</button>
          <button class="btn btn-outline btn-sm" onclick="viewDraft(${match.match_id})">Ver Draft</button>
        </div>
      </div>
    `;
  }

  async loadStats() {
    // Implementar carregamento de estatísticas
    // Similar ao loadMatches
  }

  async loadAchievements() {
    // Implementar carregamento de conquistas
  }

  async loadSettings() {
    // Implementar carregamento de configurações
  }
}

// Inicializar quando a página carregar
document.addEventListener('DOMContentLoaded', () => {
  const playerId = document.getElementById('profile-container').dataset.playerId;
  new ProfilePage(playerId);
});
```

---

## 🛠️ 6. Utilitários (utils/)

### formatters.js
```javascript
function formatNumber(num) {
  return num.toLocaleString('pt-BR');
}

function formatDate(dateString) {
  const date = new Date(dateString);
  return date.toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
}

function formatPercentage(value, decimals = 1) {
  return value.toFixed(decimals) + '%';
}
```

### toast.js
```javascript
class Toast {
  static container = null;

  static init() {
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.className = 'toast-container';
      document.body.appendChild(this.container);
    }
  }

  static show(message, type = 'info') {
    this.init();

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;

    this.container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 300);
    }, 5000);
  }

  static success(message) {
    this.show(message, 'success');
  }

  static error(message) {
    this.show(message, 'error');
  }

  static warning(message) {
    this.show(message, 'warning');
  }
}
```

---

## 📄 7. HTML Principal (profile.php)

```html
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Perfil do Jogador</title>

  <!-- CSS -->
  <link rel="stylesheet" href="/css/design-system.css">
  <link rel="stylesheet" href="/css/components.css">
  <link rel="stylesheet" href="/css/profile.css">

  <!-- Chart.js para gráficos -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
  <div class="container">
    <div id="profile-container" data-player-id="<?= $playerId ?>">
      <!-- Hero Section -->
      <div id="profile-hero"></div>

      <!-- Tabs -->
      <div class="tabs">
        <button class="tab active" data-tab="overview">Resumo</button>
        <button class="tab" data-tab="matches">Histórico</button>
        <button class="tab" data-tab="stats">Estatísticas</button>
        <button class="tab" data-tab="achievements">Conquistas</button>
        <button class="tab" data-tab="settings">Configurações</button>
      </div>

      <!-- Tab Contents -->
      <div id="tab-overview"></div>

      <div id="tab-matches" class="hidden">
        <div class="matches-filters">
          <select id="filter-position">
            <option value="">Todas Posições</option>
            <option value="gk">Goleiro</option>
            <option value="fixo">Fixo</option>
            <option value="ala">Ala</option>
            <option value="pivo">Pivô</option>
          </select>
          <select id="filter-period">
            <option value="30d">Últimos 30 dias</option>
            <option value="7d">Últimos 7 dias</option>
            <option value="90d">Últimos 90 dias</option>
            <option value="season">Esta Season</option>
            <option value="all">Todas</option>
          </select>
        </div>
        <div id="matches-list"></div>
        <div id="pagination"></div>
      </div>

      <div id="tab-stats" class="hidden">
        <!-- Estatísticas serão carregadas aqui -->
      </div>

      <div id="tab-achievements" class="hidden">
        <!-- Conquistas serão carregadas aqui -->
      </div>

      <div id="tab-settings" class="hidden">
        <!-- Configurações serão carregadas aqui -->
      </div>
    </div>
  </div>

  <!-- Loading Overlay -->
  <div id="loading-overlay" class="hidden">
    <div class="spinner"></div>
  </div>

  <!-- Scripts -->
  <script src="/js/utils/formatters.js"></script>
  <script src="/js/utils/toast.js"></script>
  <script src="/js/api.js"></script>
  <script src="/js/profile.js"></script>
</body>
</html>
```

---

## ✅ Checklist de Implementação Frontend

- [ ] Criar estrutura de arquivos CSS/JS
- [ ] Implementar design system (variáveis CSS)
- [ ] Implementar componentes reutilizáveis
- [ ] Implementar Hero Section
- [ ] Implementar aba Resumo
- [ ] Implementar aba Histórico com filtros e paginação
- [ ] Implementar aba Estatísticas com gráficos
- [ ] Implementar aba Conquistas com grid
- [ ] Implementar aba Configurações com formulários
- [ ] Implementar sistema de Toast
- [ ] Implementar Modais
- [ ] Implementar skeleton loading
- [ ] Testar responsividade (mobile/tablet/desktop)
- [ ] Otimizar performance (lazy loading de imagens)
- [ ] Adicionar animações e microinterações
- [ ] Testar acessibilidade (keyboard navigation)

---

**Fim da especificação completa!**
