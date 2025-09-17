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
    <title>Gerenciar Itens - Sistema de Gerenciamento</title>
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
                    <input type="text" id="globalSearch" placeholder="Buscar itens...">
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
                            <a href="pessoas.php"><i class="fas fa-users"></i> Pessoas</a>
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
                <h1 class="page-title">Gerenciar Itens</h1>
                <p class="page-subtitle">Cadastre e gerencie seu inventário de itens</p>
            </div>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-4 mb-6">
                <div class="card">
                    <div class="card-content">
                        <div class="stat-card">
                            <div class="stat-icon bg-blue">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="totalItens">0</h3>
                                <p>Total de Itens</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-content">
                        <div class="stat-card">
                            <div class="stat-icon bg-green">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="itensAtivos">0</h3>
                                <p>Itens Ativos</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-content">
                        <div class="stat-card">
                            <div class="stat-icon bg-yellow">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="valorTotal">R$ 0,00</h3>
                                <p>Valor Total</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-content">
                        <div class="stat-card">
                            <div class="stat-icon bg-red">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="estoquesBaixos">0</h3>
                                <p>Estoques Baixos</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Actions Bar -->
            <div class="actions-bar">
                <button class="btn btn-primary" onclick="showAddItemModal()">
                    <i class="fas fa-plus"></i>
                    Novo Item
                </button>
                
                <div class="filters">
                    <select id="filterCategoria" onchange="filterItens()">
                        <option value="">Todas as categorias</option>
                        <option value="Eletrônicos">Eletrônicos</option>
                        <option value="Periféricos">Periféricos</option>
                        <option value="Móveis">Móveis</option>
                        <option value="Escritório">Escritório</option>
                        <option value="Outros">Outros</option>
                    </select>
                    
                    <select id="filterStatus" onchange="filterItens()">
                        <option value="">Todos os status</option>
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                    </select>
                    
                    <input type="text" id="searchItens" placeholder="Buscar por nome ou descrição..." 
                           onkeyup="searchItens()">
                </div>
            </div>
            
            <!-- Items Grid/Table Toggle -->
            <div class="view-toggle">
                <button class="btn btn-sm btn-secondary active" id="gridViewBtn" onclick="toggleView('grid')">
                    <i class="fas fa-th"></i> Grade
                </button>
                <button class="btn btn-sm btn-secondary" id="tableViewBtn" onclick="toggleView('table')">
                    <i class="fas fa-list"></i> Lista
                </button>
            </div>
            
            <!-- Items Grid View -->
            <div id="gridView" class="items-grid">
                <!-- Carregado via JavaScript -->
            </div>
            
            <!-- Items Table View -->
            <div id="tableView" class="card hidden">
                <div class="card-header">
                    <h2 class="card-title">Lista de Itens</h2>
                    <div class="card-actions">
                        <button class="btn btn-secondary btn-sm" onclick="exportItens()">
                            <i class="fas fa-download"></i>
                            Exportar
                        </button>
                    </div>
                </div>
                <div class="card-content">
                    <div class="table-container">
                        <table class="table" id="itensTable">
                            <thead>
                                <tr>
                                    <th>Imagem</th>
                                    <th>Nome</th>
                                    <th>Categoria</th>
                                    <th>Preço</th>
                                    <th>Quantidade</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="itensTableBody">
                                <!-- Carregado via JavaScript -->
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="pagination" id="tablePagination">
                        <!-- Carregado via JavaScript -->
                    </div>
                </div>
            </div>
            
            <!-- Grid Pagination -->
            <div class="pagination" id="gridPagination">
                <!-- Carregado via JavaScript -->
            </div>
        </main>
    </div>
    
    <!-- Add/Edit Item Modal -->
    <div id="itemModal" class="modal hidden">
        <div class="modal-content large">
            <div class="modal-header">
                <h2 id="itemModalTitle">Novo Item</h2>
                <button class="close-modal" onclick="closeItemModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="itemForm" class="modal-form" enctype="multipart/form-data">
                <input type="hidden" id="itemId" name="id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nome">Nome do Item *</label>
                        <input type="text" id="nome" name="nome" required>
                        <span class="error-message" id="nome-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria">Categoria *</label>
                        <select id="categoria" name="categoria" required>
                            <option value="">Selecione uma categoria</option>
                            <option value="Eletrônicos">Eletrônicos</option>
                            <option value="Periféricos">Periféricos</option>
                            <option value="Móveis">Móveis</option>
                            <option value="Escritório">Escritório</option>
                            <option value="Outros">Outros</option>
                        </select>
                        <span class="error-message" id="categoria-error"></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição</label>
                    <textarea id="descricao" name="descricao" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="preco">Preço (R$)</label>
                        <input type="number" id="preco" name="preco" step="0.01" min="0">
                        <span class="error-message" id="preco-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantidade">Quantidade</label>
                        <input type="number" id="quantidade" name="quantidade" min="0" value="0">
                        <span class="error-message" id="quantidade-error"></span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="imagem">Imagem do Item</label>
                        <div class="file-upload">
                            <input type="file" id="imagem" name="imagem" accept="image/*" onchange="previewItemImage(this)">
                            <label for="imagem" class="file-upload-label">
                                <i class="fas fa-cloud-upload-alt"></i>
                                Escolher arquivo
                            </label>
                        </div>
                        <div id="itemImagePreview" class="image-preview hidden">
                            <img id="itemPreviewImg" src="/placeholder.svg" alt="Preview">
                            <button type="button" onclick="removeItemImage()" class="remove-image">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeItemModal()">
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
    
    <!-- View Item Modal -->
    <div id="viewItemModal" class="modal hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detalhes do Item</h2>
                <button class="close-modal" onclick="closeModal('viewItemModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="item-details" id="itemDetails">
                <!-- Carregado via JavaScript -->
            </div>
        </div>
    </div>
    
    <script src="assets/js/itens.js"></script>
</body>
</html>
