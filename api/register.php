<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';
require_once '../classes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dados inválidos');
    }
    
    $fullname = sanitizeInput($input['fullname'] ?? '');
    $username = sanitizeInput($input['username'] ?? '');
    $email = sanitizeInput($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $confirm_password = $input['confirm_password'] ?? '';
    
    // Validações
    if (empty($fullname) || empty($username) || empty($email) || empty($password)) {
        throw new Exception('Todos os campos são obrigatórios');
    }
    
    if (strlen($username) < 3) {
        throw new Exception('Nome de usuário deve ter pelo menos 3 caracteres');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email inválido');
    }
    
    if (strlen($password) < 6) {
        throw new Exception('Senha deve ter pelo menos 6 caracteres');
    }
    
    if ($password !== $confirm_password) {
        throw new Exception('Senhas não coincidem');
    }
    
    // Tentar registrar
    $auth = new Auth();
    
    if ($auth->register($username, $email, $password, $fullname)) {
        logActivity(null, 'user_registered', 'users', null, null, ['username' => $username, 'email' => $email]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Conta criada com sucesso'
        ]);
    } else {
        throw new Exception('Usuário ou email já existe');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
