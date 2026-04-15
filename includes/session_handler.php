<?php
/**
 * Custom session handler for secure session management
 * Class renamed to CustomSessionHandler to avoid conflict with PHP's built-in SessionHandler
 */

class CustomSessionHandler {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        // Set custom session handlers
        session_set_save_handler(
            [$this, 'open'],
            [$this, 'close'],
            [$this, 'read'],
            [$this, 'write'],
            [$this, 'destroy'],
            [$this, 'gc']
        );
        
        // Register shutdown function
        register_shutdown_function('session_write_close');
    }
    
    public function open($savePath, $sessionName) {
        return true;
    }
    
    public function close() {
        return true;
    }
    
    public function read($sessionId) {
        $sql = "SELECT payload FROM sessions WHERE id = ? AND last_activity > ?";
        $lastActivity = time() - 7200;
        $result = $this->db->fetchOne($sql, [$sessionId, $lastActivity], "si");
        
        return $result ? $result['payload'] : '';
    }
    
    public function write($sessionId, $data) {
        $userId = $_SESSION['user_id'] ?? 0;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $lastActivity = time();
        
        $sql = "REPLACE INTO sessions (id, user_id, ip_address, user_agent, payload, last_activity) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        return $this->db->insert($sql, [$sessionId, $userId, $ipAddress, $userAgent, $data, $lastActivity], "sisssi");
    }
    
    public function destroy($sessionId) {
        $sql = "DELETE FROM sessions WHERE id = ?";
        return $this->db->update($sql, [$sessionId], "s");
    }
    
    public function gc($maxlifetime) {
        $sql = "DELETE FROM sessions WHERE last_activity < ?";
        $expiry = time() - $maxlifetime;
        return $this->db->update($sql, [$expiry], "i");
    }
    
    public static function validateSession() {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
            session_destroy();
            return false;
        }
        
        return true;
    }
    
    public static function regenerateSession() {
        session_regenerate_id(true);
        $newSessionId = session_id();
        
        $db = Database::getInstance();
        $sql = "UPDATE sessions SET id = ? WHERE id = ?";
        $db->update($sql, [$newSessionId, session_id()], "ss");
        
        return $newSessionId;
    }
}

// Initialize session handler
if (session_status() === PHP_SESSION_NONE) {
    $sessionHandler = new CustomSessionHandler();
    session_start();
}
?>