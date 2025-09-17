<?php
require_once 'config/config.php';
require_once 'classes/Auth.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header('Location: index.html');
    exit;
}

$user = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Pessoas - Sistema de Gerenciamento</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-user-shield"></i>
                    <span>Sistema de Gerenciamento</span>
                </div>
                
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" id="globalSearch" placeholder="Buscar pessoas...">
                </div>
                
                <div class="header-actions">
                    <button class="notification-btn" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                    
                    <div class="profile-dropdown">
                        <button class="profile-btn" onclick="toggleProfileMenu()">
                            <img src="<?php echo $user['avatar'] ?: 'assets/images/default-avatar.png'; ?>" 
                                 alt="Avatar" class="avatar">
                            <span><?php echo htmlspecialchars($user['full_name']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        
                        <div class="profile-menu hidden" id="profileMenu">
                            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                            <a href="profile.php"><i class="fas fa-user"></i> Meu Perfil</a>
                            <a href="api/logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Gerenciar Pessoas</h1>
                <p class="page-subtitle">Cadastre e gerencie informações de pessoas</p>
            </div>
            
            <!-- Actions Bar -->
            <div class="actions-bar">
                <button class="btn btn-primary" onclick="showAddPersonModal()">
                    <i class="fas fa-user-plus"></i>
                    Nova Pessoa
                </button>
                
                <div class="filters">
                    <select id="filterStatus" onchange="filterPessoas()">
                        <option value="">Todos</option>
                        <option value="ativo">Ativos</option>
                        <option value="inativo">Inativos</option>
                    </select>
                    
                    <input type="text" id="searchPessoas" placeholder="Buscar por nome, email ou CPF..." 
                           onkeyup="searchPessoas()">
                </div>
            </div>
            
            <!-- People Table -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Lista de Pessoas</h2>
                    <div class="card-actions">
                        <button class="btn btn-secondary btn-sm" onclick="exportPessoas()">
                            <i class="fas fa-download"></i>
                            Exportar
                        </button>
                    </div>
                </div>
                <div class="card-content">
                    <div class="table-container">
                        <table class="table" id="pessoasTable">
                            <thead>
                                <tr>
                                    <th>Foto</th>
                                    <th>Nome</th>
                                    <th>Email</th>
                                    <th>Telefone</th>
                                    <th>CPF</th>
                                    <th>Data Nasc.</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="pessoasTableBody">
                                <!-- Carregado via JavaScript -->
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="pagination" id="pagination">
                        <!-- Carregado via JavaScript -->
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add/Edit Person Modal -->
    <div id="personModal" class="modal hidden">
        <div class="modal-content large">
            <div class="modal-header">
                <h2 id="modalTitle">Nova Pessoa</h2>
                <button class="close-modal" onclick="closePersonModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="personForm" class="modal-form" enctype="multipart/form-data">
                <input type="hidden" id="personId" name="id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nome">Nome Completo *</label>
                        <input type="text" id="nome" name="nome" required>
                        <span class="error-message" id="nome-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                        <span class="error-message" id="email-error"></span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="telefone">Telefone</label>
                        <input type="tel" id="telefone" name="telefone" placeholder="(11) 99999-9999">
                        <span class="error-message" id="telefone-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="cpf">CPF</label>
                        <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00">
                        <span class="error-message" id="cpf-error"></span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="data_nascimento">Data de Nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento">
                    </div>
                    
                    <div class="form-group">
                        <label for="foto">Foto</label>
                        <div class="file-upload">
                            <input type="file" id="foto" name="foto" accept="image/*" onchange="previewImage(this)">
                            <label for="foto" class="file-upload-label">
                                <i class="fas fa-cloud-upload-alt"></i>
                                Escolher arquivo
                            </label>
                        </div>
                        <div id="imagePreview" class="image-preview hidden">
                            <img id="previewImg" src="/placeholder.svg" alt="Preview">
                            <button type="button" onclick="removeImage()" class="remove-image">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="endereco">Endereço</label>
                    <textarea id="endereco" name="endereco" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="observacoes">Observações</label>
                    <textarea id="observacoes" name="observacoes" rows="3"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closePersonModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Person Modal -->
    <div id="viewPersonModal" class="modal hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detalhes da Pessoa</h2>
                <button class="close-modal" onclick="closeModal('viewPersonModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="person-details" id="personDetails">
                <!-- Carregado via JavaScript -->
            </div>
        </div>
    </div>
    
    <script src="assets/js/pessoas.js"></script>
</body>
</html>
