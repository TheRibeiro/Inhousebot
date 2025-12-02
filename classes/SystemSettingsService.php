<?php
/**
 * SystemSettingsService.php
 * Gerenciamento de configurações do sistema
 */

class SystemSettingsService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Busca uma configuração
     */
    public function get($key, $default = null) {
        $stmt = $this->pdo->prepare("SELECT setting_value, setting_type FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return $default;
        }

        // Converter para tipo correto
        switch ($result['setting_type']) {
            case 'INTEGER':
                return (int)$result['setting_value'];
            case 'BOOLEAN':
                return (bool)$result['setting_value'];
            case 'JSON':
                return json_decode($result['setting_value'], true);
            default:
                return $result['setting_value'];
        }
    }

    /**
     * Define uma configuração
     */
    public function set($key, $value, $adminId = null) {
        // Converter valor para string
        if (is_bool($value)) {
            $strValue = $value ? '1' : '0';
        } elseif (is_array($value)) {
            $strValue = json_encode($value);
        } else {
            $strValue = (string)$value;
        }

        $stmt = $this->pdo->prepare("
            UPDATE system_settings
            SET setting_value = ?,
                updated_by_admin_id = ?,
                updated_at = NOW()
            WHERE setting_key = ?
        ");

        return $stmt->execute([$strValue, $adminId, $key]);
    }

    /**
     * Busca todas as configurações
     */
    public function getAll() {
        $stmt = $this->pdo->query("SELECT * FROM system_settings ORDER BY setting_key");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verifica se fila está habilitada
     */
    public function isQueueEnabled($queueType) {
        $key = $queueType === 'RANQUEADA' ? 'queue_ranqueada_enabled' : 'queue_league_enabled';
        return $this->get($key, true);
    }

    /**
     * Habilita/desabilita fila
     */
    public function toggleQueue($queueType, $enabled, $adminId = null) {
        $key = $queueType === 'RANQUEADA' ? 'queue_ranqueada_enabled' : 'queue_league_enabled';
        return $this->set($key, $enabled, $adminId);
    }

    /**
     * Busca mensagem de banner
     */
    public function getBanner() {
        return [
            'active' => $this->get('banner_active', false),
            'message' => $this->get('banner_message', '')
        ];
    }

    /**
     * Define mensagem de banner
     */
    public function setBanner($message, $active, $adminId = null) {
        $this->set('banner_message', $message, $adminId);
        $this->set('banner_active', $active, $adminId);
    }

    /**
     * Verifica se está em modo de manutenção
     */
    public function isMaintenanceMode() {
        return $this->get('maintenance_mode', false);
    }

    /**
     * Define modo de manutenção
     */
    public function setMaintenanceMode($enabled, $adminId = null) {
        return $this->set('maintenance_mode', $enabled, $adminId);
    }

    /**
     * Busca timeout de draft
     */
    public function getDraftTimeout() {
        return $this->get('draft_timeout_seconds', 60);
    }

    /**
     * Define timeout de draft
     */
    public function setDraftTimeout($seconds, $adminId = null) {
        return $this->set('draft_timeout_seconds', $seconds, $adminId);
    }
}
