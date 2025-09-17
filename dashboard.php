<?php
require_once 'config/config.php';
require_once 'classes/Auth.php';

$auth = new Auth();

// Verificar se está logado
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
    <title>Dashboard - Sistema de Gerenciamento</title>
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
                    <input type="text" id="globalSearch" placeholder="Buscar em todo o sistema...">
                </div>
                
                <div class="header-actions">
                    <button class="notification-btn" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge" id="notificationCount">3</span>
                    </button>
                    
                    <div class="profile-dropdown">
                        <button class="profile-btn" onclick="toggleProfileMenu()">
                            <img src="<?php echo $user['avatar'] ?: 'assets/images/default-avatar.png'; ?>" 
                                 alt="Avatar" class="avatar">
                            <span><?php echo htmlspecialchars($user['full_name']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        
                        <div class="profile-menu hidden" id="profileMenu">
                            <a href="profile.php"><i class="fas fa-user"></i> Meu Perfil</a>
                            <a href="settings.php"><i class="fas fa-cog"></i> Configurações</a>
                            <hr>
                            <a href="api/logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Dashboard</h1>
                <p class="page-subtitle">Bem-vindo ao sistema de gerenciamento</p>
            </div>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-4 mb-8">
                <div class="card">
                    <div class="card-content">
                        <div class="stat-card">
                            <div class="stat-icon bg-blue">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="totalPessoas">0</h3>
                                <p>Total de Pessoas</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-content">
                        <div class="stat-card">
                            <div class="stat-icon bg-green">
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
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="atividades">0</h3>
                                <p>Atividades Hoje</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card mb-8">
                <div class="card-header">
                    <h2 class="card-title">Ações Rápidas</h2>
                </div>
                <div class="card-content">
                    <div class="quick-actions">
                        <a href="pessoas.php" class="quick-action-btn">
                            <i class="fas fa-user-plus"></i>
                            <span>Gerenciar Pessoas</span>
                        </a>
                        <a href="itens.php" class="quick-action-btn">
                            <i class="fas fa-plus-circle"></i>
                            <span>Gerenciar Itens</span>
                        </a>
                        <a href="consultas.php" class="quick-action-btn">
                            <i class="fas fa-search"></i>
                            <span>Consultas</span>
                        </a>
                        <a href="relatorios.php" class="quick-action-btn">
                            <i class="fas fa-chart-bar"></i>
                            <span>Relatórios</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activities -->
            <div class="grid grid-cols-2">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Atividades Recentes</h2>
                    </div>
                    <div class="card-content">
                        <div id="recentActivities" class="activity-list">
                            <!-- Carregado via JavaScript -->
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Notificações</h2>
                    </div>
                    <div class="card-content">
                        <div id="notifications" class="notification-list">
                            <!-- Carregado via JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Notification Panel -->
    <div id="notificationPanel" class="notification-panel hidden">
        <div class="notification-header">
            <h3>Notificações</h3>
            <button onclick="toggleNotifications()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="notification-content">
            <!-- Carregado via JavaScript -->
        </div>
    </div>
    
    <script src="assets/js/dashboard.js"></script>
</body>
</html>
