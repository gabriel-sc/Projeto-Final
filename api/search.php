<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/Search.php';

$auth = new Auth();

// Verificar autenticação
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

$user = $auth->getCurrentUser();
$search = new Search();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['type'])) {
                $type = $_GET['type'];
                $page = $_GET['page'] ?? 1;
                $limit = $_GET['limit'] ?? 10;
                
                if ($type === 'pessoas') {
                    $filters = [
                        'nome' => $_GET['nome'] ?? '',
                        'email' => $_GET['email'] ?? '',
                        'cpf' => $_GET['cpf'] ?? '',
                        'telefone' => $_GET['telefone'] ?? '',
                        'idade_min' => $_GET['idade_min'] ?? '',
                        'idade_max' => $_GET['idade_max'] ?? '',
                        'data_cadastro_inicio' => $_GET['data_cadastro_inicio'] ?? '',
                        'data_cadastro_fim' => $_GET['data_cadastro_fim'] ?? ''
                    ];
                    
                    $result = $search->searchPessoas($filters, $page, $limit);
                    echo json_encode(['success' => true, 'data' => $result]);
                    
                } elseif ($type === 'itens') {
                    $filters = [
                        'nome' => $_GET['nome'] ?? '',
                        'categoria' => $_GET['categoria'] ?? '',
                        'status' => $_GET['status'] ?? '',
                        'preco_min' => $_GET['preco_min'] ?? '',
                        'preco_max' => $_GET['preco_max'] ?? '',
                        'quantidade_min' => $_GET['quantidade_min'] ?? '',
                        'quantidade_max' => $_GET['quantidade_max'] ?? '',
                        'estoque' => $_GET['estoque'] ?? ''
                    ];
                    
                    $result = $search->searchItens($filters, $page, $limit);
                    echo json_encode(['success' => true, 'data' => $result]);
                    
                } elseif ($type === 'global') {
                    $term = $_GET['term'] ?? '';
                    $options = [
                        'pessoas' => isset($_GET['pessoas']) ? $_GET['pessoas'] === 'true' : true,
                        'itens' => isset($_GET['itens']) ? $_GET['itens'] === 'true' : true
                    ];
                    
                    $result = $search->globalSearch($term, $options);
                    echo json_encode(['success' => true, 'data' => $result]);
                    
                } else {
                    throw new Exception('Tipo de busca inválido');
                }
                
            } elseif (isset($_GET['saved'])) {
                // Buscar buscas salvas
                $result = $search->getSavedSearches($user['id']);
                echo json_encode(['success' => true, 'data' => $result]);
                
            } else {
                throw new Exception('Parâmetros inválidos');
            }
            break;
            
        case 'POST':
            // Salvar busca
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                throw new Exception('Dados inválidos');
            }
            
            $name = sanitizeInput($input['name'] ?? '');
            $description = sanitizeInput($input['description'] ?? '');
            $search_type = sanitizeInput($input['type'] ?? '');
            $filters = $input['filters'] ?? [];
            
            if (empty($name) || empty($search_type)) {
                throw new Exception('Nome e tipo são obrigatórios');
            }
            
            $result = $search->saveSearch($user['id'], $name, $description, $search_type, $filters);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Busca salva com sucesso']);
            } else {
                throw new Exception('Erro ao salvar busca');
            }
            break;
            
        case 'DELETE':
            // Excluir busca salva
            if (!isset($_GET['id'])) {
                throw new Exception('ID é obrigatório');
            }
            
            $result = $search->deleteSavedSearch($_GET['id'], $user['id']);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Busca excluída com sucesso']);
            } else {
                throw new Exception('Erro ao excluir busca');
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
