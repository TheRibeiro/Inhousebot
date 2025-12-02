<?php
/**
 * Script para rotacionar logs de erro do PHP
 * Evita que o arquivo de log fique muito grande e cause problemas de memória
 *
 * COMO USAR:
 * 1. Executar manualmente: php rotate_error_logs.php
 * 2. Adicionar ao crontab: 0 2 * * * php /caminho/para/rotate_error_logs.php
 * 3. Chamar via web: https://seusite.com/sql/rotate_error_logs.php (remover depois!)
 */

// Configurações
$logPath = ini_get('error_log') ?: '/var/log/php_errors.log';
$maxSizeMB = 10;
$keepLines = 1000; // Manter últimas N linhas após rotação
$backupDir = __DIR__ . '/../backups/logs';
$keepDays = 7;

// Função de log
function logMessage($message) {
    echo "[" . date('Y-m-d H:i:s') . "] $message\n";
}

// Criar diretório de backup se não existir
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
    logMessage("Diretório de backup criado: $backupDir");
}

// Verificar se o arquivo de log existe
if (!file_exists($logPath)) {
    logMessage("Arquivo de log não encontrado: $logPath");
    exit(0);
}

// Verificar tamanho do arquivo
$fileSizeMB = filesize($logPath) / (1024 * 1024);
logMessage("Tamanho atual do log: " . number_format($fileSizeMB, 2) . "MB");

if ($fileSizeMB > $maxSizeMB) {
    logMessage("Log excede {$maxSizeMB}MB. Iniciando rotação...");

    try {
        // Criar backup
        $timestamp = date('Ymd_His');
        $backupFile = "$backupDir/php_errors.log.$timestamp";

        if (copy($logPath, $backupFile)) {
            logMessage("Backup criado: $backupFile");

            // Comprimir backup (se gzip estiver disponível)
            if (function_exists('gzopen')) {
                $gzFile = "$backupFile.gz";
                $fp = fopen($backupFile, 'rb');
                $gz = gzopen($gzFile, 'wb9');

                if ($fp && $gz) {
                    while (!feof($fp)) {
                        gzwrite($gz, fread($fp, 1024 * 512)); // Ler 512KB por vez
                    }
                    fclose($fp);
                    gzclose($gz);

                    // Remover arquivo não comprimido
                    unlink($backupFile);
                    logMessage("Backup comprimido: $gzFile");
                } else {
                    logMessage("Aviso: Não foi possível comprimir. Backup salvo sem compressão.");
                }
            } else {
                logMessage("Aviso: gzip não disponível. Backup salvo sem compressão.");
            }

            // Truncar arquivo original mantendo últimas N linhas
            $tempFile = $logPath . '.tmp';

            // Método 1: Tentar usar tail (se disponível)
            if (function_exists('exec') && !in_array('exec', explode(',', ini_get('disable_functions')))) {
                exec("tail -n $keepLines " . escapeshellarg($logPath) . " > " . escapeshellarg($tempFile), $output, $returnVar);

                if ($returnVar === 0 && file_exists($tempFile)) {
                    rename($tempFile, $logPath);
                    logMessage("Log truncado usando tail (mantidas últimas $keepLines linhas)");
                } else {
                    // Método 2: Fallback PHP
                    truncateLogPHP($logPath, $tempFile, $keepLines);
                }
            } else {
                // Método 2: Truncar usando PHP puro
                truncateLogPHP($logPath, $tempFile, $keepLines);
            }

            logMessage("Rotação concluída com sucesso!");

        } else {
            logMessage("ERRO: Não foi possível criar backup do arquivo");
        }

    } catch (Exception $e) {
        logMessage("ERRO durante rotação: " . $e->getMessage());
    }

} else {
    logMessage("Tamanho do log OK. Rotação não necessária.");
}

// Limpar backups antigos
logMessage("Verificando backups antigos...");
$files = glob("$backupDir/php_errors.log.*");
$deletedCount = 0;

foreach ($files as $file) {
    if (is_file($file)) {
        $fileAge = time() - filemtime($file);
        $fileDays = $fileAge / (60 * 60 * 24);

        if ($fileDays > $keepDays) {
            unlink($file);
            $deletedCount++;
            logMessage("Backup antigo removido: " . basename($file) . " (" . number_format($fileDays, 1) . " dias)");
        }
    }
}

if ($deletedCount > 0) {
    logMessage("Total de backups antigos removidos: $deletedCount");
} else {
    logMessage("Nenhum backup antigo para remover.");
}

logMessage("Script finalizado.");

// ============================================================================
// FUNÇÕES AUXILIARES
// ============================================================================

/**
 * Trunca o log mantendo últimas N linhas usando PHP puro
 */
function truncateLogPHP($logPath, $tempFile, $keepLines) {
    logMessage("Truncando log usando PHP (mantendo últimas $keepLines linhas)...");

    $handle = fopen($logPath, 'r');
    if (!$handle) {
        logMessage("ERRO: Não foi possível abrir arquivo de log para leitura");
        return false;
    }

    // Ler arquivo em chunks para economizar memória
    $lines = [];
    $lineCount = 0;

    while (!feof($handle)) {
        $line = fgets($handle);
        if ($line !== false) {
            $lines[] = $line;
            $lineCount++;

            // Manter apenas as últimas N linhas em memória
            if (count($lines) > $keepLines) {
                array_shift($lines);
            }
        }
    }
    fclose($handle);

    // Escrever últimas N linhas no arquivo temporário
    if (file_put_contents($tempFile, implode('', $lines))) {
        rename($tempFile, $logPath);
        logMessage("Log truncado (de $lineCount para " . count($lines) . " linhas)");
        return true;
    } else {
        logMessage("ERRO: Não foi possível escrever arquivo temporário");
        return false;
    }
}
