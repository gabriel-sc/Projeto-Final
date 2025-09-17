// Variáveis globais
let notificationsLoaded = false
let globalSearchTimeout = null

// Inicialização
document.addEventListener("DOMContentLoaded", () => {
  loadDashboardStats()
  loadRecentActivities()
  loadNotifications()
  setupGlobalSearch()
  setupEventListeners()
})

function setupEventListeners() {
  // Busca global
  const globalSearchInput = document.getElementById("globalSearch")
  if (globalSearchInput) {
    globalSearchInput.addEventListener("input", handleGlobalSearch)
    globalSearchInput.addEventListener("focus", showGlobalSearchResults)
  }

  // Fechar dropdowns ao clicar fora
  document.addEventListener("click", (e) => {
    if (!e.target.closest(".profile-dropdown")) {
      document.getElementById("profileMenu").classList.add("hidden")
    }
    if (!e.target.closest(".notification-btn") && !e.target.closest("#notificationPanel")) {
      document.getElementById("notificationPanel").classList.add("hidden")
    }
    if (!e.target.closest(".search-bar")) {
      hideGlobalSearchResults()
    }
  })
}

// Carregar estatísticas do dashboard
async function loadDashboardStats() {
  try {
    // Carregar estatísticas de pessoas
    const pessoasResponse = await fetch("api/pessoas.php?stats=1")
    const pessoasResult = await pessoasResponse.json()

    if (pessoasResult.success) {
      document.getElementById("totalPessoas").textContent = pessoasResult.data.total
    }

    // Carregar estatísticas de itens
    const itensResponse = await fetch("api/itens.php?stats=1")
    const itensResult = await itensResponse.json()

    if (itensResult.success) {
      const stats = itensResult.data
      document.getElementById("totalItens").textContent = stats.total
      document.getElementById("valorTotal").textContent = formatCurrency(stats.valor_total)
      document.getElementById("atividades").textContent = stats.hoje
    }
  } catch (error) {
    console.error("Erro ao carregar estatísticas:", error)
  }
}

// Carregar atividades recentes
async function loadRecentActivities() {
  try {
    const response = await fetch("api/activities.php?recent=1")
    const result = await response.json()

    if (result.success) {
      renderRecentActivities(result.data)
    }
  } catch (error) {
    console.error("Erro ao carregar atividades:", error)
    document.getElementById("recentActivities").innerHTML = '<p class="text-muted">Erro ao carregar atividades</p>'
  }
}

// Renderizar atividades recentes
function renderRecentActivities(activities) {
  const container = document.getElementById("recentActivities")

  if (activities.length === 0) {
    container.innerHTML = '<p class="text-muted">Nenhuma atividade recente</p>'
    return
  }

  container.innerHTML = activities
    .map(
      (activity) => `
        <div class="activity-item">
            <div class="activity-icon ${getActivityIconClass(activity.action)}">
                <i class="fas ${getActivityIcon(activity.action)}"></i>
            </div>
            <div class="activity-content">
                <p class="activity-description">${getActivityDescription(activity)}</p>
                <small class="activity-time">${activity.created_at_formatted}</small>
            </div>
        </div>
    `,
    )
    .join("")
}

// Carregar notificações
async function loadNotifications() {
  try {
    const response = await fetch("api/notifications.php")
    const result = await response.json()

    if (result.success) {
      renderNotifications(result.data)
      updateNotificationCount(result.data.filter((n) => !n.is_read).length)
      notificationsLoaded = true
    }
  } catch (error) {
    console.error("Erro ao carregar notificações:", error)
  }
}

// Renderizar notificações
function renderNotifications(notifications) {
  const container = document.getElementById("notifications")
  const panelContainer = document.querySelector("#notificationPanel .notification-content")

  if (notifications.length === 0) {
    const emptyMessage = '<p class="text-muted">Nenhuma notificação</p>'
    container.innerHTML = emptyMessage
    if (panelContainer) panelContainer.innerHTML = emptyMessage
    return
  }

  const notificationHTML = notifications
    .slice(0, 5)
    .map(
      (notification) => `
        <div class="notification-item ${notification.is_read ? "read" : "unread"}" data-id="${notification.id}">
            <div class="notification-icon ${notification.type}">
                <i class="fas ${getNotificationIcon(notification.type)}"></i>
            </div>
            <div class="notification-content">
                <h5 class="notification-title">${notification.title}</h5>
                <p class="notification-message">${notification.message}</p>
                <small class="notification-time">${notification.created_at_formatted}</small>
            </div>
            ${
              !notification.is_read
                ? `
                <button class="mark-read-btn" onclick="markNotificationAsRead(${notification.id})">
                    <i class="fas fa-check"></i>
                </button>
            `
                : ""
            }
        </div>
    `,
    )
    .join("")

  container.innerHTML = notificationHTML

  if (panelContainer) {
    panelContainer.innerHTML = `
            <div class="notification-list">
                ${notifications
                  .map(
                    (notification) => `
                    <div class="notification-item ${notification.is_read ? "read" : "unread"}" data-id="${notification.id}">
                        <div class="notification-icon ${notification.type}">
                            <i class="fas ${getNotificationIcon(notification.type)}"></i>
                        </div>
                        <div class="notification-content">
                            <h5 class="notification-title">${notification.title}</h5>
                            <p class="notification-message">${notification.message}</p>
                            <small class="notification-time">${notification.created_at_formatted}</small>
                        </div>
                        <div class="notification-actions">
                            ${
                              !notification.is_read
                                ? `
                                <button class="btn btn-sm btn-primary" onclick="markNotificationAsRead(${notification.id})">
                                    Marcar como lida
                                </button>
                            `
                                : ""
                            }
                            <button class="btn btn-sm btn-secondary" onclick="deleteNotification(${notification.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `,
                  )
                  .join("")}
            </div>
            <div class="notification-footer">
                <button class="btn btn-secondary btn-sm" onclick="markAllNotificationsAsRead()">
                    Marcar todas como lidas
                </button>
                <button class="btn btn-secondary btn-sm" onclick="clearAllNotifications()">
                    Limpar todas
                </button>
            </div>
        `
  }
}

// Configurar busca global
function setupGlobalSearch() {
  const searchInput = document.getElementById("globalSearch")
  if (!searchInput) return

  // Criar container de resultados se não existir
  if (!document.getElementById("globalSearchResults")) {
    const resultsContainer = document.createElement("div")
    resultsContainer.id = "globalSearchResults"
    resultsContainer.className = "global-search-results hidden"
    searchInput.parentNode.appendChild(resultsContainer)
  }
}

// Manipular busca global
function handleGlobalSearch(e) {
  const term = e.target.value.trim()

  // Limpar timeout anterior
  if (globalSearchTimeout) {
    clearTimeout(globalSearchTimeout)
  }

  if (term.length < 2) {
    hideGlobalSearchResults()
    return
  }

  // Debounce da busca
  globalSearchTimeout = setTimeout(() => {
    performGlobalSearch(term)
  }, 300)
}

// Realizar busca global
async function performGlobalSearch(term) {
  try {
    const params = new URLSearchParams({
      type: "global",
      term: term,
      pessoas: "true",
      itens: "true",
    })

    const response = await fetch(`api/search.php?${params}`)
    const result = await response.json()

    if (result.success) {
      renderGlobalSearchResults(result.data, term)
      showGlobalSearchResults()
    }
  } catch (error) {
    console.error("Erro na busca global:", error)
  }
}

// Renderizar resultados da busca global
function renderGlobalSearchResults(data, term) {
  const container = document.getElementById("globalSearchResults")

  const totalResults = (data.pessoas?.length || 0) + (data.itens?.length || 0)

  if (totalResults === 0) {
    container.innerHTML = `
            <div class="search-no-results">
                <i class="fas fa-search"></i>
                <p>Nenhum resultado encontrado para "${term}"</p>
            </div>
        `
    return
  }

  let html = `<div class="search-results-header">
        <span>Resultados para "${term}" (${totalResults})</span>
        <a href="consultas.php?q=${encodeURIComponent(term)}" class="view-all-link">
            Ver todos <i class="fas fa-arrow-right"></i>
        </a>
    </div>`

  // Resultados de pessoas
  if (data.pessoas && data.pessoas.length > 0) {
    html += `
            <div class="search-section">
                <h4><i class="fas fa-users"></i> Pessoas</h4>
                <div class="search-items">
                    ${data.pessoas
                      .slice(0, 3)
                      .map(
                        (pessoa) => `
                        <div class="search-item" onclick="goToPerson(${pessoa.id})">
                            <div class="search-item-icon">
                                ${
                                  pessoa.image
                                    ? `<img src="uploads/${pessoa.image}" alt="${pessoa.title}">`
                                    : `<i class="fas fa-user"></i>`
                                }
                            </div>
                            <div class="search-item-content">
                                <h5>${highlightTerm(pessoa.title, term)}</h5>
                                <p>${pessoa.subtitle || "Sem email"}</p>
                            </div>
                        </div>
                    `,
                      )
                      .join("")}
                </div>
                ${data.pessoas.length > 3 ? `<p class="search-more">+${data.pessoas.length - 3} mais pessoas</p>` : ""}
            </div>
        `
  }

  // Resultados de itens
  if (data.itens && data.itens.length > 0) {
    html += `
            <div class="search-section">
                <h4><i class="fas fa-box"></i> Itens</h4>
                <div class="search-items">
                    ${data.itens
                      .slice(0, 3)
                      .map(
                        (item) => `
                        <div class="search-item" onclick="goToItem(${item.id})">
                            <div class="search-item-icon">
                                ${
                                  item.image
                                    ? `<img src="uploads/${item.image}" alt="${item.title}">`
                                    : `<i class="fas fa-box"></i>`
                                }
                            </div>
                            <div class="search-item-content">
                                <h5>${highlightTerm(item.title, term)}</h5>
                                <p>${item.subtitle}</p>
                            </div>
                        </div>
                    `,
                      )
                      .join("")}
                </div>
                ${data.itens.length > 3 ? `<p class="search-more">+${data.itens.length - 3} mais itens</p>` : ""}
            </div>
        `
  }

  container.innerHTML = html
}

// Mostrar resultados da busca global
function showGlobalSearchResults() {
  const container = document.getElementById("globalSearchResults")
  if (container && container.innerHTML.trim()) {
    container.classList.remove("hidden")
  }
}

// Ocultar resultados da busca global
function hideGlobalSearchResults() {
  const container = document.getElementById("globalSearchResults")
  if (container) {
    container.classList.add("hidden")
  }
}

// Toggle do menu de notificações
function toggleNotifications() {
  const panel = document.getElementById("notificationPanel")
  panel.classList.toggle("hidden")

  if (!notificationsLoaded) {
    loadNotifications()
  }
}

// Toggle do menu de perfil
function toggleProfileMenu() {
  const menu = document.getElementById("profileMenu")
  menu.classList.toggle("hidden")
}

// Marcar notificação como lida
async function markNotificationAsRead(id) {
  try {
    const response = await fetch(`api/notifications.php?id=${id}`, {
      method: "PUT",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ is_read: true }),
    })

    const result = await response.json()

    if (result.success) {
      // Atualizar UI
      const notificationElement = document.querySelector(`[data-id="${id}"]`)
      if (notificationElement) {
        notificationElement.classList.remove("unread")
        notificationElement.classList.add("read")

        const markReadBtn = notificationElement.querySelector(".mark-read-btn")
        if (markReadBtn) {
          markReadBtn.remove()
        }
      }

      // Atualizar contador
      const currentCount = Number.parseInt(document.getElementById("notificationCount").textContent)
      updateNotificationCount(Math.max(0, currentCount - 1))
    }
  } catch (error) {
    console.error("Erro ao marcar notificação como lida:", error)
  }
}

// Marcar todas as notificações como lidas
async function markAllNotificationsAsRead() {
  try {
    const response = await fetch("api/notifications.php", {
      method: "PUT",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ mark_all_read: true }),
    })

    const result = await response.json()

    if (result.success) {
      // Recarregar notificações
      loadNotifications()
    }
  } catch (error) {
    console.error("Erro ao marcar todas as notificações como lidas:", error)
  }
}

// Excluir notificação
async function deleteNotification(id) {
  try {
    const response = await fetch(`api/notifications.php?id=${id}`, {
      method: "DELETE",
    })

    const result = await response.json()

    if (result.success) {
      // Remover da UI
      const notificationElement = document.querySelector(`[data-id="${id}"]`)
      if (notificationElement) {
        notificationElement.remove()
      }

      // Atualizar contador se não estava lida
      if (notificationElement && notificationElement.classList.contains("unread")) {
        const currentCount = Number.parseInt(document.getElementById("notificationCount").textContent)
        updateNotificationCount(Math.max(0, currentCount - 1))
      }
    }
  } catch (error) {
    console.error("Erro ao excluir notificação:", error)
  }
}

// Limpar todas as notificações
async function clearAllNotifications() {
  if (!confirm("Tem certeza que deseja limpar todas as notificações?")) {
    return
  }

  try {
    const response = await fetch("api/notifications.php", {
      method: "DELETE",
    })

    const result = await response.json()

    if (result.success) {
      // Recarregar notificações
      loadNotifications()
    }
  } catch (error) {
    console.error("Erro ao limpar notificações:", error)
  }
}

// Atualizar contador de notificações
function updateNotificationCount(count) {
  const badge = document.getElementById("notificationCount")
  if (badge) {
    badge.textContent = count
    badge.style.display = count > 0 ? "flex" : "none"
  }
}

// Funções de navegação
function goToPerson(id) {
  window.location.href = `pessoas.php#view=${id}`
}

function goToItem(id) {
  window.location.href = `itens.php#view=${id}`
}

// Funções utilitárias
function highlightTerm(text, term) {
  const regex = new RegExp(`(${term})`, "gi")
  return text.replace(regex, "<mark>$1</mark>")
}

function formatCurrency(value) {
  return new Intl.NumberFormat("pt-BR", {
    style: "currency",
    currency: "BRL",
  }).format(value)
}

function getActivityIcon(action) {
  const icons = {
    create: "fa-plus",
    update: "fa-edit",
    delete: "fa-trash",
    login: "fa-sign-in-alt",
    logout: "fa-sign-out-alt",
  }
  return icons[action] || "fa-info"
}

function getActivityIconClass(action) {
  const classes = {
    create: "success",
    update: "warning",
    delete: "danger",
    login: "info",
    logout: "secondary",
  }
  return classes[action] || "info"
}

function getActivityDescription(activity) {
  const descriptions = {
    create: `Criou ${activity.table_name === "pessoas" ? "uma pessoa" : "um item"}`,
    update: `Atualizou ${activity.table_name === "pessoas" ? "uma pessoa" : "um item"}`,
    delete: `Excluiu ${activity.table_name === "pessoas" ? "uma pessoa" : "um item"}`,
    login: "Fez login no sistema",
    logout: "Saiu do sistema",
  }
  return descriptions[activity.action] || activity.action
}

function getNotificationIcon(type) {
  const icons = {
    info: "fa-info-circle",
    success: "fa-check-circle",
    warning: "fa-exclamation-triangle",
    error: "fa-times-circle",
  }
  return icons[type] || "fa-bell"
}
