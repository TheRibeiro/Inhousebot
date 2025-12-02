-- Tabela de Logs do OCR
CREATE TABLE IF NOT EXISTS ocr_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partida_id INT NULL,
    numero_round INT NULL,
    caminho_imagem VARCHAR(255) NULL,
    raw_json_gemini TEXT NULL,
    status ENUM('pendente', 'processado', 'falha_ocr', 'falha_salvar') DEFAULT 'pendente',
    mensagem_erro TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Estatísticas dos Jogadores
CREATE TABLE IF NOT EXISTS player_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    user_id INT NOT NULL,
    round_number INT DEFAULT 1,
    goals INT DEFAULT 0,
    assists INT DEFAULT 0,
    passes INT DEFAULT 0,
    interceptions INT DEFAULT 0,
    saves INT DEFAULT 0,
    score INT DEFAULT 0,
    is_mvp BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
