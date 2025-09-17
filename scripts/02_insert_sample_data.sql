-- Inserção de dados de exemplo
USE sistema_web;

-- Usuário administrador padrão (senha: admin123)
INSERT INTO users (username, email, password_hash, full_name) VALUES 
('admin', 'admin@sistema.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador do Sistema');

-- Pessoas de exemplo
INSERT INTO pessoas (nome, email, telefone, cpf, data_nascimento, endereco, created_by) VALUES 
('João Silva', 'joao@email.com', '(11) 99999-9999', '123.456.789-00', '1990-05-15', 'Rua das Flores, 123 - São Paulo/SP', 1),
('Maria Santos', 'maria@email.com', '(11) 88888-8888', '987.654.321-00', '1985-10-20', 'Av. Paulista, 456 - São Paulo/SP', 1),
('Pedro Oliveira', 'pedro@email.com', '(11) 77777-7777', '456.789.123-00', '1992-03-08', 'Rua da Consolação, 789 - São Paulo/SP', 1);

-- Itens de exemplo
INSERT INTO itens (nome, descricao, categoria, preco, quantidade, created_by) VALUES 
('Notebook Dell', 'Notebook Dell Inspiron 15 3000', 'Eletrônicos', 2500.00, 10, 1),
('Mouse Logitech', 'Mouse óptico sem fio', 'Periféricos', 89.90, 25, 1),
('Teclado Mecânico', 'Teclado mecânico RGB', 'Periféricos', 299.99, 15, 1),
('Monitor 24"', 'Monitor LED 24 polegadas Full HD', 'Eletrônicos', 899.00, 8, 1);

-- Notificações de exemplo
INSERT INTO notifications (user_id, title, message, type) VALUES 
(1, 'Bem-vindo!', 'Bem-vindo ao sistema de gerenciamento!', 'success'),
(1, 'Backup realizado', 'Backup automático realizado com sucesso.', 'info'),
(1, 'Estoque baixo', 'O item "Monitor 24"" está com estoque baixo.', 'warning');
