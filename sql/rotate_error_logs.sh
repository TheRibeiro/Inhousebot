#!/bin/bash
# Script para rotacionar logs de erro do PHP
# Evita que o arquivo de log fique muito grande e cause problemas de memória
#
# COMO USAR:
# 1. Tornar executável: chmod +x rotate_error_logs.sh
# 2. Adicionar ao crontab para executar diariamente:
#    crontab -e
#    0 2 * * * /home/blaiddsc/public_html/inhouse/sql/rotate_error_logs.sh

# Configurações
LOG_DIR="/var/log"
LOG_FILE="php_errors.log"
MAX_SIZE_MB=10
BACKUP_DIR="/home/blaiddsc/backups/logs"
KEEP_DAYS=7

# Criar diretório de backup se não existir
mkdir -p "$BACKUP_DIR"

# Verificar tamanho do arquivo
if [ -f "$LOG_DIR/$LOG_FILE" ]; then
    FILE_SIZE=$(du -m "$LOG_DIR/$LOG_FILE" | cut -f1)

    if [ $FILE_SIZE -gt $MAX_SIZE_MB ]; then
        echo "[$(date)] Log excede ${MAX_SIZE_MB}MB (${FILE_SIZE}MB). Rotacionando..."

        # Backup do log atual
        TIMESTAMP=$(date +%Y%m%d_%H%M%S)
        cp "$LOG_DIR/$LOG_FILE" "$BACKUP_DIR/${LOG_FILE}.${TIMESTAMP}"

        # Comprimir backup
        gzip "$BACKUP_DIR/${LOG_FILE}.${TIMESTAMP}"

        # Truncar arquivo original (manter últimas 1000 linhas)
        tail -n 1000 "$LOG_DIR/$LOG_FILE" > "$LOG_DIR/${LOG_FILE}.tmp"
        mv "$LOG_DIR/${LOG_FILE}.tmp" "$LOG_DIR/$LOG_FILE"

        echo "[$(date)] Log rotacionado. Backup salvo em: ${BACKUP_DIR}/${LOG_FILE}.${TIMESTAMP}.gz"
    else
        echo "[$(date)] Tamanho do log OK (${FILE_SIZE}MB)"
    fi
fi

# Remover backups antigos (mais de X dias)
find "$BACKUP_DIR" -name "${LOG_FILE}.*.gz" -mtime +$KEEP_DAYS -delete
echo "[$(date)] Backups antigos removidos (>${KEEP_DAYS} dias)"
