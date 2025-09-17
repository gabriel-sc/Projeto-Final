<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/Item.php';

$auth = new Auth();

// Verificar autenticação
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

$user = $auth->getCurrentUser();
$item = new Item();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Buscar item específico
                $result = $item->getById($_GET['id']);
                if ($result) {
                    echo json_encode(['success' => true, 'data' => $result]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Item não encontrado']);
                }
            } elseif (isset($_GET['stats'])) {
                // Buscar estatísticas
                $stats = $item->getStats();
                echo json_encode(['success' => true, 'data' => $stats]);
            } elseif (isset($_GET['categorias'])) {
                // Buscar categorias
                $categorias = $item->getCategorias();
                echo json_encode(['success' => true, 'data' => $categorias]);
            } else {
                // Listar itens
                $page = $_GET['page'] ?? 1;
                $limit = $_GET['limit'] ?? 12;
                $search = $_GET['search'] ?? '';
                $filters = [];
                
                if (!empty($_GET['categoria'])) {
                    $filters['categoria'] = $_GET['categoria'];
                }
                
                if (!empty($_GET['status'])) {
                    $filters['status'] = $_GET['status'];
                }
                
                $result = $item->getAll($page, $limit, $search, $filters);
                echo json_encode(['success' => true, 'data' => $result]);
            }
            break;
            
        case 'POST':
            // Criar novo item
            $data = [];
            
            // Processar dados do formulário
            foreach (['nome', 'descricao', 'categoria', 'preco', 'quantidade', 'status'] as $field) {
                $data[$field] = sanitizeInput($_POST[$field] ?? '');
            }
            
            // Validações
            if (empty($data['nome'])) {
                throw new Exception('Nome é obrigatório');
            }
            
            if (empty($data['categoria'])) {
                throw new Exception('Categoria é obrigatória');
            }
            
            if (!empty($data['preco']) && !is_numeric($data['preco'])) {
                throw new Exception('Preço deve ser um número válido');
            }
            
            if (!empty($data['quantidade']) && !is_numeric($data['quantidade'])) {
                throw new Exception('Quantidade deve ser um número válido');
            }
            
            // Upload de imagem
            if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
                $imagem_path = $item->uploadImagem($_FILES['imagem']);
                if ($imagem_path) {
                    $data['imagem'] = $imagem_path;
                }
            }
            
            $result = $item->create($data, $user['id']);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Item criado com sucesso', 'id' => $result]);
            } else {
                throw new Exception('Erro ao criar item');
            }
            break;
            
        case 'PUT':
            // Atualizar item
            parse_str(file_get_contents('php://input'), $put_data);
            
            if (!isset($put_data['id'])) {
                throw new Exception('ID é obrigatório');
            }
            
            $data = [];
            foreach (['nome', 'descricao', 'categoria', 'preco', 'quantidade', 'status'] as $field) {
                $data[$field] = sanitizeInput($put_data[$field] ?? '');
            }
            
            // Validações
            if (empty($data['nome'])) {
                throw new Exception('Nome é obrigatório');
            }
            
            if (empty($data['categoria'])) {
                throw new Exception('Categoria é obrigatória');
            }
            
            if (!empty($data['preco']) && !is_numeric($data['preco'])) {
                throw new Exception('Preço deve ser um número válido');
            }
            
            if (!empty($data['quantidade']) && !is_numeric($data['quantidade'])) {
                throw new Exception('Quantidade deve ser um número válido');
            }
            
            $result = $item->update($put_data['id'], $data, $user['id']);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Item atualizado com sucesso']);
            } else {
                throw new Exception('Erro ao atualizar item');
            }
            break;
            
        case 'DELETE':
            if (!isset($_GET['id'])) {
                throw new Exception('ID é obrigatório');
            }
            
            $result = $item->delete($_GET['id'], $user['id']);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Item excluído com sucesso']);
            } else {
                throw new Exception('Erro ao excluir item');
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
