<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/CAPTCHA.php';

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
    
    $username = sanitizeInput($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $captcha = sanitizeInput($input['captcha'] ?? '');
    $remember = $input['remember'] ?? false;
    
    // Validações
    if (empty($username) || empty($password) || empty($captcha)) {
        throw new Exception('Todos os campos são obrigatórios');
    }
    
    // Verificar CAPTCHA
    if (!CAPTCHA::verify($captcha)) {
        throw new Exception('Código de verificação inválido');
    }
    
    // Verificar rate limiting
    $ip = $_SERVER['REMOTE_ADDR'];
    $attempts_key = 'login_attempts_' . $ip;
    
    if (!isset($_SESSION[$attempts_key])) {
        $_SESSION[$attempts_key] = 0;
    }
    
    if ($_SESSION[$attempts_key] >= 5) {
        throw new Exception('Muitas tentativas de login. Tente novamente em alguns minutos.');
    }
    
    // Tentar fazer login
    $auth = new Auth();
    
    if ($auth->login($username, $password)) {
        // Reset tentativas de login
        unset($_SESSION[$attempts_key]);
        
        // Configurar cookie "lembrar-me" se solicitado
        if ($remember) {
            $remember_token = bin2hex(random_bytes(32));
            setcookie('remember_token', $remember_token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
            
            // Salvar token no banco (implementar se necessário)
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Login realizado com sucesso',
            'redirect' => 'dashboard.php'
        ]);
    } else {
        $_SESSION[$attempts_key]++;
        throw new Exception('Usuário ou senha incorretos');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
