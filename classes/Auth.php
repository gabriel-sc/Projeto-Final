<?php
require_once 'config/database.php';
require_once 'config/config.php';

class Auth {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function login($username, $password) {
        $query = "SELECT id, username, email, password_hash, full_name, avatar, is_active 
                  FROM users WHERE (username = :username OR email = :username) AND is_active = 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([':username' => $username]);
        
        if ($user = $stmt->fetch()) {
            if (password_verify($password, $user['password_hash'])) {
                $this->createSession($user);
                $this->updateLastLogin($user['id']);
                logActivity($user['id'], 'login');
                return true;
            }
        }
        
        return false;
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'logout');
            $this->destroySession($_SESSION['session_id']);
        }
        
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_id'])) {
            return false;
        }
        
        // Verificar se a sessão ainda é válida
        $query = "SELECT id FROM sessions WHERE id = :session_id AND expires_at > NOW()";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':session_id' => $_SESSION['session_id']]);
        
        return $stmt->fetch() !== false;
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $query = "SELECT id, username, email, full_name, avatar FROM users WHERE id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        
        return $stmt->fetch();
    }
    
    private function createSession($user) {
        $session_id = bin2hex(random_bytes(64));
        $expires_at = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
        
        $query = "INSERT INTO sessions (id, user_id, ip_address, user_agent, expires_at) 
                  VALUES (:id, :user_id, :ip_address, :user_agent, :expires_at)";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':id' => $session_id,
            ':user_id' => $user['id'],
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ':expires_at' => $expires_at
        ]);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['session_id'] = $session_id;
    }
    
    private function destroySession($session_id) {
        $query = "DELETE FROM sessions WHERE id = :session_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':session_id' => $session_id]);
    }
    
    private function updateLastLogin($user_id) {
        $query = "UPDATE users SET last_login = NOW() WHERE id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
    }
    
    public function register($username, $email, $password, $full_name) {
        // Verificar se usuário já existe
        $query = "SELECT id FROM users WHERE username = :username OR email = :email";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':username' => $username, ':email' => $email]);
        
        if ($stmt->fetch()) {
            return false; // Usuário já existe
        }
        
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, email, password_hash, full_name) 
                  VALUES (:username, :email, :password_hash, :full_name)";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $password_hash,
            ':full_name' => $full_name
        ]);
    }
}
?>
