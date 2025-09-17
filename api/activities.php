<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';
require_once '../classes/Auth.php';

$auth = new Auth();

// Verificar autenticação
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

$user = $auth->getCurrentUser();

try {
    if (isset($_GET['recent'])) {
        // Buscar atividades recentes
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT l.*, u.full_name as user_name,
                    DATE_FORMAT(l.created_at, '%d/%m/%Y %H:%i') as created_at_formatted,
                    TIMESTAMPDIFF(MINUTE, l.created_at, NOW()) as minutes_ago
                  FROM logs l
                  LEFT JOIN users u ON l.user_id = u.id
                  ORDER BY l.created_at DESC 
                  LIMIT 10";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $activities = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'data' => $activities]);
        
    } else {
        // Buscar todas as atividades com paginação
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $offset = ($page - 1) * $limit;
        
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT l.*, u.full_name as user_name,
                    DATE_FORMAT(l.created_at, '%d/%m/%Y %H:%i') as created_at_formatted
                  FROM logs l
                  LEFT JOIN users u ON l.user_id = u.id
                  ORDER BY l.created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $db->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $activities = $stmt->fetchAll();
        
        // Contar total
        $count_query = "SELECT COUNT(*) as total FROM logs";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->execute();
        $total = $count_stmt->fetch()['total'];
        
        echo json_encode([
            'success' => true, 
            'data' => [
                'activities' => $activities,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
