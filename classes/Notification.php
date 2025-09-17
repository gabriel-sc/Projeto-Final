<?php
require_once 'config/database.php';
require_once 'config/config.php';

class Notification {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function create($user_id, $title, $message, $type = 'info') {
        $query = "INSERT INTO notifications (user_id, title, message, type) 
                  VALUES (:user_id, :title, :message, :type)";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':user_id' => $user_id,
            ':title' => $title,
            ':message' => $message,
            ':type' => $type
        ]);
    }
    
    public function getUserNotifications($user_id, $limit = 50) {
        $query = "SELECT *, 
                    DATE_FORMAT(created_at, '%d/%m/%Y %H:%i') as created_at_formatted,
                    TIMESTAMPDIFF(MINUTE, created_at, NOW()) as minutes_ago
                  FROM notifications 
                  WHERE user_id = :user_id 
                  ORDER BY created_at DESC 
                  LIMIT :limit";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public function markAsRead($id, $user_id, $is_read = true) {
        $query = "UPDATE notifications 
                  SET is_read = :is_read 
                  WHERE id = :id AND user_id = :user_id";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id,
            ':is_read' => $is_read ? 1 : 0
        ]);
    }
    
    public function markAllAsRead($user_id) {
        $query = "UPDATE notifications 
                  SET is_read = 1 
                  WHERE user_id = :user_id AND is_read = 0";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([':user_id' => $user_id]);
    }
    
    public function delete($id, $user_id) {
        $query = "DELETE FROM notifications 
                  WHERE id = :id AND user_id = :user_id";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id
        ]);
    }
    
    public function clearAll($user_id) {
        $query = "DELETE FROM notifications WHERE user_id = :user_id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([':user_id' => $user_id]);
    }
    
    public function getUnreadCount($user_id) {
        $query = "SELECT COUNT(*) as count 
                  FROM notifications 
                  WHERE user_id = :user_id AND is_read = 0";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
        
        $result = $stmt->fetch();
        return $result['count'];
    }
    
    // Criar notificações automáticas do sistema
    public function createSystemNotification($user_id, $type, $data) {
        $notifications = [
            'low_stock' => [
                'title' => 'Estoque Baixo',
                'message' => "O item '{$data['item_name']}' está com estoque baixo ({$data['quantity']} unidades)",
                'type' => 'warning'
            ],
            'new_user' => [
                'title' => 'Novo Usuário',
                'message' => "Usuário '{$data['username']}' foi cadastrado no sistema",
                'type' => 'info'
            ],
            'backup_completed' => [
                'title' => 'Backup Realizado',
                'message' => 'Backup automático do sistema foi realizado com sucesso',
                'type' => 'success'
            ],
            'login_failed' => [
                'title' => 'Tentativa de Login Suspeita',
                'message' => "Múltiplas tentativas de login falharam para o IP {$data['ip']}",
                'type' => 'error'
            ]
        ];
        
        if (isset($notifications[$type])) {
            $notification = $notifications[$type];
            return $this->create($user_id, $notification['title'], $notification['message'], $notification['type']);
        }
        
        return false;
    }
}
?>
