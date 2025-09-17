<?php
require_once 'config/database.php';
require_once 'config/config.php';

class Pessoa {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function create($data, $created_by) {
        $query = "INSERT INTO pessoas (nome, email, telefone, cpf, data_nascimento, endereco, foto, observacoes, created_by) 
                  VALUES (:nome, :email, :telefone, :cpf, :data_nascimento, :endereco, :foto, :observacoes, :created_by)";
        
        $stmt = $this->db->prepare($query);
        
        $result = $stmt->execute([
            ':nome' => $data['nome'],
            ':email' => $data['email'] ?: null,
            ':telefone' => $data['telefone'] ?: null,
            ':cpf' => $data['cpf'] ?: null,
            ':data_nascimento' => $data['data_nascimento'] ?: null,
            ':endereco' => $data['endereco'] ?: null,
            ':foto' => $data['foto'] ?: null,
            ':observacoes' => $data['observacoes'] ?: null,
            ':created_by' => $created_by
        ]);
        
        if ($result) {
            $person_id = $this->db->lastInsertId();
            logActivity($created_by, 'create', 'pessoas', $person_id, null, $data);
            return $person_id;
        }
        
        return false;
    }
    
    public function update($id, $data, $user_id) {
        // Buscar dados antigos para log
        $old_data = $this->getById($id);
        
        $query = "UPDATE pessoas SET 
                    nome = :nome, 
                    email = :email, 
                    telefone = :telefone, 
                    cpf = :cpf, 
                    data_nascimento = :data_nascimento, 
                    endereco = :endereco, 
                    foto = :foto, 
                    observacoes = :observacoes,
                    updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        
        $result = $stmt->execute([
            ':id' => $id,
            ':nome' => $data['nome'],
            ':email' => $data['email'] ?: null,
            ':telefone' => $data['telefone'] ?: null,
            ':cpf' => $data['cpf'] ?: null,
            ':data_nascimento' => $data['data_nascimento'] ?: null,
            ':endereco' => $data['endereco'] ?: null,
            ':foto' => $data['foto'] ?: null,
            ':observacoes' => $data['observacoes'] ?: null
        ]);
        
        if ($result) {
            logActivity($user_id, 'update', 'pessoas', $id, $old_data, $data);
        }
        
        return $result;
    }
    
    public function delete($id, $user_id) {
        // Buscar dados para log
        $old_data = $this->getById($id);
        
        $query = "DELETE FROM pessoas WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $result = $stmt->execute([':id' => $id]);
        
        if ($result) {
            // Remover foto se existir
            if ($old_data && $old_data['foto']) {
                $foto_path = UPLOAD_PATH . $old_data['foto'];
                if (file_exists($foto_path)) {
                    unlink($foto_path);
                }
            }
            
            logActivity($user_id, 'delete', 'pessoas', $id, $old_data, null);
        }
        
        return $result;
    }
    
    public function getById($id) {
        $query = "SELECT * FROM pessoas WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    public function getAll($page = 1, $limit = 10, $search = '', $filters = []) {
        $offset = ($page - 1) * $limit;
        
        $where_conditions = [];
        $params = [];
        
        // Busca por texto
        if (!empty($search)) {
            $where_conditions[] = "(nome LIKE :search OR email LIKE :search OR cpf LIKE :search)";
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
                    DATE_FORMAT(data_nascimento, '%d/%m/%Y') as data_nascimento_formatted,
                    DATE_FORMAT(created_at, '%d/%m/%Y %H:%i') as created_at_formatted
                  FROM pessoas 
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
        $pessoas = $stmt->fetchAll();
        
        // Query para contar total
        $count_query = "SELECT COUNT(*) as total FROM pessoas $where_clause";
        $count_stmt = $this->db->prepare($count_query);
        
        foreach ($params as $key => $value) {
            $count_stmt->bindValue($key, $value);
        }
        
        $count_stmt->execute();
        $total = $count_stmt->fetch()['total'];
        
        return [
            'data' => $pessoas,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
    }
    
    public function uploadFoto($file) {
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
        $filename = 'pessoa_' . uniqid() . '.' . $extension;
        $upload_path = UPLOAD_PATH . 'pessoas/';
        
        // Criar diretório se não existir
        if (!is_dir($upload_path)) {
            mkdir($upload_path, 0755, true);
        }
        
        $full_path = $upload_path . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $full_path)) {
            return 'pessoas/' . $filename;
        }
        
        return false;
    }
    
    public function getStats() {
        $query = "SELECT 
                    COUNT(*) as total,
                    COUNT(CASE WHEN created_at >= CURDATE() THEN 1 END) as hoje,
                    COUNT(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as semana,
                    COUNT(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as mes
                  FROM pessoas";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch();
    }
}
?>
