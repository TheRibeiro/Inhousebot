-- ============================================
-- Migration: Adicionar campo last_code_update
-- ============================================

-- Adicionar coluna last_code_update se não existir
ALTER TABLE matches
ADD COLUMN IF NOT EXISTS last_code_update TIMESTAMP NULL DEFAULT NULL;

-- Atualizar registros existentes para ter o timestamp inicial
UPDATE matches
SET last_code_update = created_at
WHERE last_code_update IS NULL AND created_at IS NOT NULL;

-- Verificação
SELECT 'Coluna last_code_update adicionada com sucesso!' as status;
