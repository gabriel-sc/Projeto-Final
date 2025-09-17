<?php
require_once 'config/database.php';
require_once 'config/config.php';

class Item {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function create($data, $created_by) {
        $query = "INSERT INTO itens (nome, descricao, categoria, preco, quantidade, imagem, status, created_by) 
                  VALUES (:nome, :descricao, :categoria, :preco, :quantidade, :imagem, :status, :created_by)";
        
        $stmt = $this->db->prepare($query);
        
        $result = $stmt->execute([
            ':nome' => $data['nome'],
            ':descricao' => $data['descricao'] ?: null,
            ':categoria' => $data['categoria'],
            ':preco' => $data['preco'] ?: null,
            ':quantidade' => $data['quantidade'] ?: 0,
            ':imagem' => $data['imagem'] ?: null,
            ':status' => $data['status'] ?: 'ativo',
            ':created_by' => $created_by
        ]);
        
        if ($result) {
            $item_id = $this->db->lastInsertId();
            logActivity($created_by, 'create', 'itens', $item_id, null, $data);
            return $item_id;
        }
        
        return false;
    }
    
    public function update($id, $data, $user_id) {
        // Buscar dados antigos para log
        $old_data = $this->getById($id);
        
        $query = "UPDATE itens SET 
                    nome = :nome, 
                    descricao = :descricao, 
                    categoria = :categoria, 
                    preco = :preco, 
                    quantidade = :quantidade, 
                    imagem = :imagem, 
                    status = :status,
                    updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        
        $result = $stmt->execute([
            ':id' => $id,
            ':nome' => $data['nome'],
            ':descricao' => $data['descricao'] ?: null,
            ':categoria' => $data['categoria'],
            ':preco' => $data['preco'] ?: null,
            ':quantidade' => $data['quantidade'] ?: 0,
            ':imagem' => $data['imagem'] ?: null,
            ':status' => $data['status'] ?: 'ativo'
        ]);
        
        if ($result) {
            logActivity($user_id, 'update', 'itens', $id, $old_data, $data);
        }
        
        return $result;
    }
    
    public function delete($id, $user_id) {
        // Buscar dados para log
        $old_data = $this->getById($id);
        
        $query = "DELETE FROM itens WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $result = $stmt->execute([':id' => $id]);
        
        if ($result) {
            // Remover imagem se existir
            if ($old_data && $old_data['imagem']) {
                $imagem_path = UPLOAD_PATH . $old_data['imagem'];
                if (file_exists($imagem_path)) {
                    unlink($imagem_path);
                }
            }
            
            logActivity($user_id, 'delete', 'itens', $id, $old_data, null);
        }
        
        return $result;
    }
    
    public function getById($id) {
        $query = "SELECT * FROM itens WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    public function getAll($page = 1, $limit = 12, $search = '', $filters = []) {
        $offset = ($page - 1) * $limit;
        
        $where_conditions = [];
        $params = [];
        
        // Busca por texto
        if (!empty($search)) {
            $where_conditions[] = "(nome LIKE :search OR descricao LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        // Filtros adicionais
        foreach ($filters as $field => $value) {
            if (!empty($value)) {
                $where_conditions[] = "$field = :$field";
                $params[":$field"] = $value;
            }
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        // Query principal
        $query = "SELECT *, 
                    DATE_FORMAT(created_at, '%d/%m/%Y %H:%i') as created_at_formatted,
                    CASE 
                        WHEN quantidade <= 5 THEN 'baixo'
                        WHEN quantidade <= 10 THEN 'medio'
                        ELSE 'alto'
                    END as nivel_estoque
                  FROM itens 
                  $where_clause 
                  ORDER BY nome ASC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($query);
        
        // Bind dos parâmetros
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        $itens = $stmt->fetchAll();
        
        // Query para contar total
        $count_query = "SELECT COUNT(*) as total FROM itens $where_clause";
        $count_stmt = $this->db->prepare($count_query);
        
        foreach ($params as $key => $value) {
            $count_stmt->bindValue($key, $value);
        }
        
        $count_stmt->execute();
        $total = $count_stmt->fetch()['total'];
        
        return [
            'data' => $itens,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
    }
    
    public function uploadImagem($file) {
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            return false;
        }
        
        // Verificar tipo de arquivo
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Tipo de arquivo não permitido');
        }
        
        // Verificar tamanho
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('Arquivo muito grande');
        }
        
        // Gerar nome único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'item_' . uniqid() . '.' . $extension;
        $upload_path = UPLOAD_PATH . 'itens/';
        
        // Criar diretório se não existir
        if (!is_dir($upload_path)) {
            mkdir($upload_path, 0755, true);
        }
        
        $full_path = $upload_path . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $full_path)) {
            return 'itens/' . $filename;
        }
        
        return false;
    }
    
    public function getStats() {
        $query = "SELECT 
                    COUNT(*) as total,
                    COUNT(CASE WHEN status = 'ativo' THEN 1 END) as ativos,
                    COUNT(CASE WHEN quantidade <= 5 THEN 1 END) as estoque_baixo,
                    COALESCE(SUM(CASE WHEN status = 'ativo' THEN preco * quantidade END), 0) as valor_total,
                    COUNT(CASE WHEN created_at >= CURDATE() THEN 1 END) as hoje,
                    COUNT(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as semana
                  FROM itens";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch();
    }
    
    public function getCategorias() {
        $query = "SELECT categoria, COUNT(*) as total FROM itens WHERE categoria IS NOT NULL GROUP BY categoria ORDER BY categoria";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function updateQuantidade($id, $nova_quantidade, $user_id) {
        $old_data = $this->getById($id);
        
        $query = "UPDATE itens SET quantidade = :quantidade, updated_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $result = $stmt->execute([':id' => $id, ':quantidade' => $nova_quantidade]);
        
        if ($result) {
            logActivity($user_id, 'update_quantity', 'itens', $id, 
                       ['quantidade' => $old_data['quantidade']], 
                       ['quantidade' => $nova_quantidade]);
        }
        
        return $result;
    }
}
?>
