<?php
/**
 * Simplified Static IP Handler
 */

class StaticIPHandler {
    
    private $staticIp;
    
    public function __construct() {
        $this->staticIp = defined('OFFICE_STATIC_IP') ? OFFICE_STATIC_IP : null;
    }
    
    public function getStaticIp() {
        return $this->staticIp;
    }
    
    public function getCurrentServerIp() {
        $ch = curl_init('https://api.ipify.org');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $ip = curl_exec($ch);
        curl_close($ch);
        return $ip ?: 'Unknown';
    }
    
    public function validateIpConfiguration() {
        $currentIp = $this->getCurrentServerIp();
        return [
            'current_ip' => $currentIp,
            'configured_ip' => $this->staticIp,
            'matches' => ($currentIp === $this->staticIp),
            'message' => ($currentIp === $this->staticIp) 
                ? 'IP configuration is correct' 
                : 'Server IP does not match configured static IP'
        ];
    }
}
?>