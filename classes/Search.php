<?php
require_once 'config/database.php';
require_once 'config/config.php';

class Search {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function searchPessoas($filters, $page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;
        $where_conditions = [];
        $params = [];
        
        // Filtros de texto
        if (!empty($filters['nome'])) {
            $where_conditions[] = "nome LIKE :nome";
            $params[':nome'] = "%{$filters['nome']}%";
        }
        
        if (!empty($filters['email'])) {
            $where_conditions[] = "email LIKE :email";
            $params[':email'] = "%{$filters['email']}%";
        }
        
        if (!empty($filters['cpf'])) {
            $where_conditions[] = "cpf LIKE :cpf";
            $params[':cpf'] = "%{$filters['cpf']}%";
        }
        
        if (!empty($filters['telefone'])) {
            $where_conditions[] = "telefone LIKE :telefone";
            $params[':telefone'] = "%{$filters['telefone']}%";
        }
        
        // Filtros de idade
        if (!empty($filters['idade_min']) || !empty($filters['idade_max'])) {
            if (!empty($filters['idade_min'])) {
                $where_conditions[] = "TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) >= :idade_min";
                $params[':idade_min'] = $filters['idade_min'];
            }
            
            if (!empty($filters['idade_max'])) {
                $where_conditions[] = "TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) <= :idade_max";
                $params[':idade_max'] = $filters['idade_max'];
            }
        }
        
        // Filtros de data de cadastro
        if (!empty($filters['data_cadastro_inicio'])) {
            $where_conditions[] = "DATE(created_at) >= :data_inicio";
            $params[':data_inicio'] = $filters['data_cadastro_inicio'];
        }
        
        if (!empty($filters['data_cadastro_fim'])) {
            $where_conditions[] = "DATE(created_at) <= :data_fim";
            $params[':data_fim'] = $filters['data_cadastro_fim'];
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        // Query principal
        $query = "SELECT *, 
                    DATE_FORMAT(data_nascimento, '%d/%m/%Y') as data_nascimento_formatted,
                    DATE_FORMAT(created_at, '%d/%m/%Y %H:%i') as created_at_formatted,
                    TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) as idade
                  FROM pessoas 
                  $where_clause 
                  ORDER BY nome ASC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($query);
        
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
    
    public function searchItens($filters, $page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;
        $where_conditions = [];
        $params = [];
        
        // Filtros de texto
        if (!empty($filters['nome'])) {
            $where_conditions[] = "(nome LIKE :nome OR descricao LIKE :nome)";
            $params[':nome'] = "%{$filters['nome']}%";
        }
        
        if (!empty($filters['categoria'])) {
            $where_conditions[] = "categoria = :categoria";
            $params[':categoria'] = $filters['categoria'];
        }
        
        if (!empty($filters['status'])) {
            $where_conditions[] = "status = :status";
            $params[':status'] = $filters['status'];
        }
        
        // Filtros de preço
        if (!empty($filters['preco_min'])) {
            $where_conditions[] = "preco >= :preco_min";
            $params[':preco_min'] = $filters['preco_min'];
        }
        
        if (!empty($filters['preco_max'])) {
            $where_conditions[] = "preco <= :preco_max";
            $params[':preco_max'] = $filters['preco_max'];
        }
        
        // Filtros de quantidade
        if (!empty($filters['quantidade_min'])) {
            $where_conditions[] = "quantidade >= :quantidade_min";
            $params[':quantidade_min'] = $filters['quantidade_min'];
        }
        
        if (!empty($filters['quantidade_max'])) {
            $where_conditions[] = "quantidade <= :quantidade_max";
            $params[':quantidade_max'] = $filters['quantidade_max'];
        }
        
        // Filtro de nível de estoque
        if (!empty($filters['estoque'])) {
            switch ($filters['estoque']) {
                case 'baixo':
                    $where_conditions[] = "quantidade <= 5";
                    break;
                case 'medio':
                    $where_conditions[] = "quantidade BETWEEN 6 AND 10";
                    break;
                case 'alto':
                    $where_conditions[] = "quantidade > 10";
                    break;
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
    
    public function globalSearch($term, $options = ['pessoas' => true, 'itens' => true]) {
        $results = [];
        
        if ($options['pessoas']) {
            $pessoas_query = "SELECT 'pessoa' as type, id, nome as title, email as subtitle, foto as image, 
                                DATE_FORMAT(created_at, '%d/%m/%Y') as date_formatted
                              FROM pessoas 
                              WHERE nome LIKE :term OR email LIKE :term OR cpf LIKE :term OR telefone LIKE :term
                              ORDER BY nome ASC 
                              LIMIT 10";
            
            $stmt = $this->db->prepare($pessoas_query);
            $stmt->execute([':term' => "%$term%"]);
            $results['pessoas'] = $stmt->fetchAll();
        }
        
        if ($options['itens']) {
            $itens_query = "SELECT 'item' as type, id, nome as title, categoria as subtitle, imagem as image,
                              DATE_FORMAT(created_at, '%d/%m/%Y') as date_formatted
                            FROM itens 
                            WHERE nome LIKE :term OR descricao LIKE :term OR categoria LIKE :term
                            ORDER BY nome ASC 
                            LIMIT 10";
            
            $stmt = $this->db->prepare($itens_query);
            $stmt->execute([':term' => "%$term%"]);
            $results['itens'] = $stmt->fetchAll();
        }
        
        return $results;
    }
    
    public function saveSearch($user_id, $name, $description, $type, $filters) {
        $query = "INSERT INTO saved_searches (user_id, name, description, search_type, filters, created_at) 
                  VALUES (:user_id, :name, :description, :type, :filters, NOW())";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':user_id' => $user_id,
            ':name' => $name,
            ':description' => $description,
            ':type' => $type,
            ':filters' => json_encode($filters)
        ]);
    }
    
    public function getSavedSearches($user_id) {
        $query = "SELECT *, DATE_FORMAT(created_at, '%d/%m/%Y %H:%i') as created_at_formatted 
                  FROM saved_searches 
                  WHERE user_id = :user_id 
                  ORDER BY created_at DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetchAll();
    }
    
    public function deleteSavedSearch($id, $user_id) {
        $query = "DELETE FROM saved_searches WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([':id' => $id, ':user_id' => $user_id]);
    }
}
?>
