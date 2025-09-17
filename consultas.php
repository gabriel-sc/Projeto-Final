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
    <title>Consultas Avançadas - Sistema de Gerenciamento</title>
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
                    <input type="text" id="globalSearch" placeholder="Busca global...">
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
                            <a href="itens.php"><i class="fas fa-box"></i> Itens</a>
                            <a href="api/logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Consultas Avançadas</h1>
                <p class="page-subtitle">Realize buscas detalhadas em pessoas e itens</p>
            </div>
            
            <!-- Search Tabs -->
            <div class="search-tabs">
                <button class="tab-btn active" onclick="switchTab('pessoas')" id="pessoasTab">
                    <i class="fas fa-users"></i>
                    Pessoas
                </button>
                <button class="tab-btn" onclick="switchTab('itens')" id="itensTab">
                    <i class="fas fa-box"></i>
                    Itens
                </button>
                <button class="tab-btn" onclick="switchTab('global')" id="globalTab">
                    <i class="fas fa-search"></i>
                    Busca Global
                </button>
            </div>
            
            <!-- Pessoas Search -->
            <div id="pessoasSearch" class="search-section active">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Filtros para Pessoas</h2>
                        <button class="btn btn-secondary btn-sm" onclick="clearPessoasFilters()">
                            <i class="fas fa-times"></i>
                            Limpar Filtros
                        </button>
                    </div>
                    <div class="card-content">
                        <div class="filters-grid">
                            <div class="filter-group">
                                <label for="pessoaNome">Nome</label>
                                <input type="text" id="pessoaNome" placeholder="Digite o nome...">
                            </div>
                            
                            <div class="filter-group">
                                <label for="pessoaEmail">Email</label>
                                <input type="email" id="pessoaEmail" placeholder="Digite o email...">
                            </div>
                            
                            <div class="filter-group">
                                <label for="pessoaCpf">CPF</label>
                                <input type="text" id="pessoaCpf" placeholder="000.000.000-00">
                            </div>
                            
                            <div class="filter-group">
                                <label for="pessoaTelefone">Telefone</label>
                                <input type="text" id="pessoaTelefone" placeholder="(11) 99999-9999">
                            </div>
                            
                            <div class="filter-group">
                                <label for="pessoaIdadeMin">Idade Mínima</label>
                                <input type="number" id="pessoaIdadeMin" min="0" max="120">
                            </div>
                            
                            <div class="filter-group">
                                <label for="pessoaIdadeMax">Idade Máxima</label>
                                <input type="number" id="pessoaIdadeMax" min="0" max="120">
                            </div>
                            
                            <div class="filter-group">
                                <label for="pessoaDataCadastroInicio">Cadastrado Após</label>
                                <input type="date" id="pessoaDataCadastroInicio">
                            </div>
                            
                            <div class="filter-group">
                                <label for="pessoaDataCadastroFim">Cadastrado Antes</label>
                                <input type="date" id="pessoaDataCadastroFim">
                            </div>
                        </div>
                        
                        <div class="filter-actions">
                            <button class="btn btn-primary" onclick="searchPessoas()">
                                <i class="fas fa-search"></i>
                                Buscar Pessoas
                            </button>
                            <button class="btn btn-secondary" onclick="exportPessoasResults()">
                                <i class="fas fa-download"></i>
                                Exportar Resultados
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Resultados Pessoas -->
                <div class="card" id="pessoasResults" style="display: none;">
                    <div class="card-header">
                        <h2 class="card-title">Resultados da Busca</h2>
                        <span class="results-count" id="pessoasCount">0 resultados</span>
                    </div>
                    <div class="card-content">
                        <div id="pessoasResultsContent">
                            <!-- Carregado via JavaScript -->
                        </div>
                        <div class="pagination" id="pessoasPagination">
                            <!-- Carregado via JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Itens Search -->
            <div id="itensSearch" class="search-section">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Filtros para Itens</h2>
                        <button class="btn btn-secondary btn-sm" onclick="clearItensFilters()">
                            <i class="fas fa-times"></i>
                            Limpar Filtros
                        </button>
                    </div>
                    <div class="card-content">
                        <div class="filters-grid">
                            <div class="filter-group">
                                <label for="itemNome">Nome do Item</label>
                                <input type="text" id="itemNome" placeholder="Digite o nome...">
                            </div>
                            
                            <div class="filter-group">
                                <label for="itemCategoria">Categoria</label>
                                <select id="itemCategoria">
                                    <option value="">Todas as categorias</option>
                                    <option value="Eletrônicos">Eletrônicos</option>
                                    <option value="Periféricos">Periféricos</option>
                                    <option value="Móveis">Móveis</option>
                                    <option value="Escritório">Escritório</option>
                                    <option value="Outros">Outros</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label for="itemStatus">Status</label>
                                <select id="itemStatus">
                                    <option value="">Todos</option>
                                    <option value="ativo">Ativo</option>
                                    <option value="inativo">Inativo</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label for="itemPrecoMin">Preço Mínimo (R$)</label>
                                <input type="number" id="itemPrecoMin" step="0.01" min="0">
                            </div>
                            
                            <div class="filter-group">
                                <label for="itemPrecoMax">Preço Máximo (R$)</label>
                                <input type="number" id="itemPrecoMax" step="0.01" min="0">
                            </div>
                            
                            <div class="filter-group">
                                <label for="itemQuantidadeMin">Quantidade Mínima</label>
                                <input type="number" id="itemQuantidadeMin" min="0">
                            </div>
                            
                            <div class="filter-group">
                                <label for="itemQuantidadeMax">Quantidade Máxima</label>
                                <input type="number" id="itemQuantidadeMax" min="0">
                            </div>
                            
                            <div class="filter-group">
                                <label for="itemEstoque">Nível de Estoque</label>
                                <select id="itemEstoque">
                                    <option value="">Todos</option>
                                    <option value="baixo">Estoque Baixo (≤5)</option>
                                    <option value="medio">Estoque Médio (6-10)</option>
                                    <option value="alto">Estoque Alto (>10)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="filter-actions">
                            <button class="btn btn-primary" onclick="searchItens()">
                                <i class="fas fa-search"></i>
                                Buscar Itens
                            </button>
                            <button class="btn btn-secondary" onclick="exportItensResults()">
                                <i class="fas fa-download"></i>
                                Exportar Resultados
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Resultados Itens -->
                <div class="card" id="itensResults" style="display: none;">
                    <div class="card-header">
                        <h2 class="card-title">Resultados da Busca</h2>
                        <span class="results-count" id="itensCount">0 resultados</span>
                    </div>
                    <div class="card-content">
                        <div id="itensResultsContent">
                            <!-- Carregado via JavaScript -->
                        </div>
                        <div class="pagination" id="itensPagination">
                            <!-- Carregado via JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Global Search -->
            <div id="globalSearch" class="search-section">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Busca Global</h2>
                        <p class="card-subtitle">Busque em pessoas e itens simultaneamente</p>
                    </div>
                    <div class="card-content">
                        <div class="global-search-form">
                            <div class="search-input-group">
                                <input type="text" id="globalSearchTerm" placeholder="Digite sua busca..." class="global-search-input">
                                <button class="btn btn-primary" onclick="performGlobalSearch()">
                                    <i class="fas fa-search"></i>
                                    Buscar
                                </button>
                            </div>
                            
                            <div class="search-options">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="searchInPessoas" checked>
                                    <span class="checkmark"></span>
                                    Buscar em Pessoas
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" id="searchInItens" checked>
                                    <span class="checkmark"></span>
                                    Buscar em Itens
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Resultados Globais -->
                <div id="globalResults" style="display: none;">
                    <!-- Pessoas Results -->
                    <div class="card" id="globalPessoasResults">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-users"></i>
                                Pessoas Encontradas
                            </h3>
                            <span class="results-count" id="globalPessoasCount">0 resultados</span>
                        </div>
                        <div class="card-content">
                            <div id="globalPessoasContent">
                                <!-- Carregado via JavaScript -->
                            </div>
                        </div>
                    </div>
                    
                    <!-- Itens Results -->
                    <div class="card" id="globalItensResults">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-box"></i>
                                Itens Encontrados
                            </h3>
                            <span class="results-count" id="globalItensCount">0 resultados</span>
                        </div>
                        <div class="card-content">
                            <div id="globalItensContent">
                                <!-- Carregado via JavaScript -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Saved Searches -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Buscas Salvas</h2>
                    <button class="btn btn-primary btn-sm" onclick="saveCurrentSearch()">
                        <i class="fas fa-save"></i>
                        Salvar Busca Atual
                    </button>
                </div>
                <div class="card-content">
                    <div id="savedSearches" class="saved-searches-list">
                        <!-- Carregado via JavaScript -->
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Save Search Modal -->
    <div id="saveSearchModal" class="modal hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Salvar Busca</h2>
                <button class="close-modal" onclick="closeModal('saveSearchModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="saveSearchForm" class="modal-form">
                <div class="form-group">
                    <label for="searchName">Nome da Busca</label>
                    <input type="text" id="searchName" name="name" required>
                </div>
                <div class="form-group">
                    <label for="searchDescription">Descrição (opcional)</label>
                    <textarea id="searchDescription" name="description" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('saveSearchModal')">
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
    
    <script src="assets/js/consultas.js"></script>
</body>
</html>
