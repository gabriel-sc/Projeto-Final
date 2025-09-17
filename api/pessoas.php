<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/Pessoa.php';

$auth = new Auth();

// Verificar autenticação
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

$user = $auth->getCurrentUser();
$pessoa = new Pessoa();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Buscar pessoa específica
                $result = $pessoa->getById($_GET['id']);
                if ($result) {
                    echo json_encode(['success' => true, 'data' => $result]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Pessoa não encontrada']);
                }
            } elseif (isset($_GET['stats'])) {
                // Buscar estatísticas
                $stats = $pessoa->getStats();
                echo json_encode(['success' => true, 'data' => $stats]);
            } else {
                // Listar pessoas
                $page = $_GET['page'] ?? 1;
                $limit = $_GET['limit'] ?? 10;
                $search = $_GET['search'] ?? '';
                $filters = [];
                
                $result = $pessoa->getAll($page, $limit, $search, $filters);
                echo json_encode(['success' => true, 'data' => $result]);
            }
            break;
            
        case 'POST':
            // Criar nova pessoa
            $data = [];
            
            // Processar dados do formulário
            foreach (['nome', 'email', 'telefone', 'cpf', 'data_nascimento', 'endereco', 'observacoes'] as $field) {
                $data[$field] = sanitizeInput($_POST[$field] ?? '');
            }
            
            // Validações
            if (empty($data['nome'])) {
                throw new Exception('Nome é obrigatório');
            }
            
            if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Email inválido');
            }
            
            if (!empty($data['cpf']) && !validarCPF($data['cpf'])) {
                throw new Exception('CPF inválido');
            }
            
            // Upload de foto
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $foto_path = $pessoa->uploadFoto($_FILES['foto']);
                if ($foto_path) {
                    $data['foto'] = $foto_path;
                }
            }
            
            $result = $pessoa->create($data, $user['id']);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Pessoa criada com sucesso', 'id' => $result]);
            } else {
                throw new Exception('Erro ao criar pessoa');
            }
            break;
            
        case 'PUT':
            // Atualizar pessoa
            parse_str(file_get_contents('php://input'), $put_data);
            
            if (!isset($put_data['id'])) {
                throw new Exception('ID é obrigatório');
            }
            
            $data = [];
            foreach (['nome', 'email', 'telefone', 'cpf', 'data_nascimento', 'endereco', 'observacoes'] as $field) {
                $data[$field] = sanitizeInput($put_data[$field] ?? '');
            }
            
            // Validações
            if (empty($data['nome'])) {
                throw new Exception('Nome é obrigatório');
            }
            
            if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Email inválido');
            }
            
            if (!empty($data['cpf']) && !validarCPF($data['cpf'])) {
                throw new Exception('CPF inválido');
            }
            
            $result = $pessoa->update($put_data['id'], $data, $user['id']);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Pessoa atualizada com sucesso']);
            } else {
                throw new Exception('Erro ao atualizar pessoa');
            }
            break;
            
        case 'DELETE':
            if (!isset($_GET['id'])) {
                throw new Exception('ID é obrigatório');
            }
            
            $result = $pessoa->delete($_GET['id'], $user['id']);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Pessoa excluída com sucesso']);
            } else {
                throw new Exception('Erro ao excluir pessoa');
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

// Função para validar CPF
function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11 || preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    
    return true;
}
?>
