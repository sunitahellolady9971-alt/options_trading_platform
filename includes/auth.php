<?php
/**
 * Authentication class for user management
 * Handles user registration, login, session management
 */

require_once 'db.php';

class Auth {
    private $db;
    
    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Register new user
     * @param string $username - User's chosen username
     * @param string $email - User's email address
     * @param string $password - User's password (will be hashed)
     * @return array - Success status and message
     */
    public function register($username, $email, $password) {
        // Validate input
        if (empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        // Validate password length
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }
        
        // Check if username or email already exists
        $sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $existing = $this->db->fetchOne($sql, [$username, $email], "ss");
        
        if ($existing) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password for security
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        // Insert new user
        $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
        $userId = $this->db->insert($sql, [$username, $email, $hashedPassword], "sss");
        
        if ($userId) {
            return [
                'success' => true, 
                'message' => 'Registration successful', 
                'user_id' => $userId
            ];
        }
        
        return ['success' => false, 'message' => 'Registration failed'];
    }
    
    /**
     * Login user
     * @param string $username - Username or email
     * @param string $password - User's password
     * @return array - Success status and user data
     */
    public function login($username, $password) {
        // Validate input
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Username and password are required'];
        }
        
        // Get user by username or email
        $sql = "SELECT id, username, email, password FROM users WHERE username = ? OR email = ?";
        $user = $this->db->fetchOne($sql, [$username, $username], "ss");
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
        $_SESSION['login_time'] = time();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        
        // Regenerate session ID for security (prevent session fixation)
        if (class_exists('CustomSessionHandler')) {
            CustomSessionHandler::regenerateSession();
        } else {
            session_regenerate_id(true);
        }
        
        return [
            'success' => true, 
            'message' => 'Login successful', 
            'user' => $user
        ];
    }
    
    /**
     * Check if user is logged in
     * @return boolean - True if logged in, false otherwise
     */
    public function isLoggedIn() {
        // Check if session has user_id
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Validate session using custom handler if available
        if (class_exists('CustomSessionHandler')) {
            return CustomSessionHandler::validateSession();
        } else {
            // Simple validation - check IP address consistency
            if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
                session_destroy();
                return false;
            }
            
            // Check if session is too old (more than 24 hours)
            if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 86400) {
                session_destroy();
                return false;
            }
            
            return true;
        }
    }
    
    /**
     * Logout user - Destroy session
     * @return array - Success status
     */
    public function logout() {
        // Clear all session variables
        $_SESSION = array();
        
        // Delete session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        // Destroy session
        session_destroy();
        
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    /**
     * Get current logged in user details
     * @return array|null - User data or null if not logged in
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $sql = "SELECT id, username, email, dhan_client_id, dhan_access_token, created_at, updated_at 
                FROM users WHERE id = ?";
        $user = $this->db->fetchOne($sql, [$_SESSION['user_id']], "i");
        
        // Don't return sensitive data if not needed
        if ($user && isset($user['dhan_access_token'])) {
            // Mask access token for security
            $user['dhan_access_token_masked'] = substr($user['dhan_access_token'], 0, 10) . '...';
        }
        
        return $user;
    }
    
    /**
     * Update Dhan API credentials for user
     * @param int $userId - User ID
     * @param string $clientId - Dhan client ID
     * @param string $accessToken - Dhan access token
     * @return boolean - Success status
     */
    public function updateDhanCredentials($userId, $clientId, $accessToken) {
        $sql = "UPDATE users SET dhan_client_id = ?, dhan_access_token = ? WHERE id = ?";
        $result = $this->db->update($sql, [$clientId, $accessToken, $userId], "ssi");
        return $result > 0;
    }
    
    /**
     * Change user password
     * @param int $userId - User ID
     * @param string $oldPassword - Current password
     * @param string $newPassword - New password
     * @return array - Success status and message
     */
    public function changePassword($userId, $oldPassword, $newPassword) {
        // Validate new password
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'New password must be at least 6 characters'];
        }
        
        // Get current password hash
        $sql = "SELECT password FROM users WHERE id = ?";
        $user = $this->db->fetchOne($sql, [$userId], "i");
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Verify old password
        if (!password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        // Update password
        $sql = "UPDATE users SET password = ? WHERE id = ?";
        $result = $this->db->update($sql, [$hashedPassword, $userId], "si");
        
        if ($result > 0) {
            return ['success' => true, 'message' => 'Password changed successfully'];
        }
        
        return ['success' => false, 'message' => 'Failed to change password'];
    }
    
    /**
     * Get user by ID
     * @param int $userId - User ID
     * @return array|null - User data or null
     */
    public function getUserById($userId) {
        $sql = "SELECT id, username, email, created_at FROM users WHERE id = ?";
        return $this->db->fetchOne($sql, [$userId], "i");
    }
    
    /**
     * Check if username exists
     * @param string $username - Username to check
     * @return boolean - True if exists
     */
    public function usernameExists($username) {
        $sql = "SELECT id FROM users WHERE username = ?";
        $result = $this->db->fetchOne($sql, [$username], "s");
        return !empty($result);
    }
    
    /**
     * Check if email exists
     * @param string $email - Email to check
     * @return boolean - True if exists
     */
    public function emailExists($email) {
        $sql = "SELECT id FROM users WHERE email = ?";
        $result = $this->db->fetchOne($sql, [$email], "s");
        return !empty($result);
    }
}
?>