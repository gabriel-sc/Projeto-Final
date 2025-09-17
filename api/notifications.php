<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/Notification.php';

$auth = new Auth();

// Verificar autenticação
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

$user = $auth->getCurrentUser();
$notification = new Notification();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            // Listar notificações do usuário
            $notifications = $notification->getUserNotifications($user['id']);
            echo json_encode(['success' => true, 'data' => $notifications]);
            break;
            
        case 'POST':
            // Criar nova notificação
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                throw new Exception('Dados inválidos');
            }
            
            $title = sanitizeInput($input['title'] ?? '');
            $message = sanitizeInput($input['message'] ?? '');
            $type = sanitizeInput($input['type'] ?? 'info');
            
            if (empty($title) || empty($message)) {
                throw new Exception('Título e mensagem são obrigatórios');
            }
            
            $result = $notification->create($user['id'], $title, $message, $type);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Notificação criada com sucesso']);
            } else {
                throw new Exception('Erro ao criar notificação');
            }
            break;
            
        case 'PUT':
            // Atualizar notificação
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                throw new Exception('Dados inválidos');
            }
            
            if (isset($input['mark_all_read']) && $input['mark_all_read']) {
                // Marcar todas como lidas
                $result = $notification->markAllAsRead($user['id']);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Todas as notificações foram marcadas como lidas']);
                } else {
                    throw new Exception('Erro ao marcar notificações como lidas');
                }
            } elseif (isset($_GET['id'])) {
                // Marcar notificação específica como lida
                $id = $_GET['id'];
                $is_read = $input['is_read'] ?? true;
                
                $result = $notification->markAsRead($id, $user['id'], $is_read);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Notificação atualizada com sucesso']);
                } else {
                    throw new Exception('Erro ao atualizar notificação');
                }
            } else {
                throw new Exception('ID da notificação é obrigatório');
            }
            break;
            
        case 'DELETE':
            if (isset($_GET['id'])) {
                // Excluir notificação específica
                $id = $_GET['id'];
                $result = $notification->delete($id, $user['id']);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Notificação excluída com sucesso']);
                } else {
                    throw new Exception('Erro ao excluir notificação');
                }
            } else {
                // Limpar todas as notificações
                $result = $notification->clearAll($user['id']);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Todas as notificações foram removidas']);
                } else {
                    throw new Exception('Erro ao limpar notificações');
                }
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
