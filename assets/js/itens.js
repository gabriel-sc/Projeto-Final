// Variáveis globais
let currentPage = 1
let currentSearch = ""
let currentFilters = {}
let editingItemId = null
let currentView = "grid"

// Inicialização
document.addEventListener("DOMContentLoaded", () => {
  loadItens()
  loadStats()
  setupEventListeners()
})

function setupEventListeners() {
  // Formulário de item
  document.getElementById("itemForm").addEventListener("submit", handleItemSubmit)

  // Busca
  document.getElementById("searchItens").addEventListener("keyup", debounce(searchItens, 300))

  // Filtros
  document.getElementById("filterCategoria").addEventListener("change", filterItens)
  document.getElementById("filterStatus").addEventListener("change", filterItens)

  // Máscaras de input
  setupInputMasks()
}

// Carregar estatísticas
async function loadStats() {
  try {
    const response = await fetch("api/itens.php?stats=1")
    const result = await response.json()

    if (result.success) {
      const stats = result.data
      document.getElementById("totalItens").textContent = stats.total
      document.getElementById("itensAtivos").textContent = stats.ativos
      document.getElementById("valorTotal").textContent = formatCurrency(stats.valor_total)
      document.getElementById("estoquesBaixos").textContent = stats.estoque_baixo
    }
  } catch (error) {
    console.error("Erro ao carregar estatísticas:", error)
  }
}

// Carregar lista de itens
async function loadItens(page = 1) {
  try {
    const params = new URLSearchParams({
      page: page,
      limit: currentView === "grid" ? 12 : 10,
      search: currentSearch,
      ...currentFilters,
    })

    const response = await fetch(`api/itens.php?${params}`)
    const result = await response.json()

    if (result.success) {
      if (currentView === "grid") {
        renderItensGrid(result.data.data)
        renderGridPagination(result.data)
      } else {
        renderItensTable(result.data.data)
        renderTablePagination(result.data)
      }
      currentPage = page
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao carregar itens:", error)
    showMessage("Erro ao carregar dados", "error")
  }
}

// Renderizar grade de itens
function renderItensGrid(itens) {
  const gridContainer = document.getElementById("gridView")

  if (itens.length === 0) {
    gridContainer.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>Nenhum item encontrado</h3>
                <p>Adicione novos itens ao seu inventário</p>
                <button class="btn btn-primary" onclick="showAddItemModal()">
                    <i class="fas fa-plus"></i> Adicionar Item
                </button>
            </div>
        `
    return
  }

  gridContainer.innerHTML = `
        <div class="items-grid-container">
            ${itens
              .map(
                (item) => `
                <div class="item-card">
                    <div class="item-image">
                        ${
                          item.imagem
                            ? `<img src="uploads/${item.imagem}" alt="${item.nome}" loading="lazy">`
                            : `<div class="item-placeholder"><i class="fas fa-box"></i></div>`
                        }
                        <div class="item-status ${item.status}">
                            ${item.status === "ativo" ? "Ativo" : "Inativo"}
                        </div>
                    </div>
                    
                    <div class="item-content">
                        <h3 class="item-name">${item.nome}</h3>
                        <p class="item-category">${item.categoria}</p>
                        
                        ${item.descricao ? `<p class="item-description">${truncateText(item.descricao, 80)}</p>` : ""}
                        
                        <div class="item-details">
                            <div class="item-price">
                                ${item.preco ? formatCurrency(item.preco) : "Sem preço"}
                            </div>
                            <div class="item-quantity ${getQuantityClass(item.quantidade)}">
                                <i class="fas fa-boxes"></i>
                                ${item.quantidade} un.
                            </div>
                        </div>
                        
                        <div class="item-actions">
                            <button class="btn btn-sm btn-secondary" onclick="viewItem(${item.id})" title="Visualizar">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-primary" onclick="editItem(${item.id})" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteItem(${item.id}, '${item.nome}')" title="Excluir">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `,
              )
              .join("")}
        </div>
    `
}

// Renderizar tabela de itens
function renderItensTable(itens) {
  const tbody = document.getElementById("itensTableBody")

  if (itens.length === 0) {
    tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>Nenhum item encontrado</p>
                    </div>
                </td>
            </tr>
        `
    return
  }

  tbody.innerHTML = itens
    .map(
      (item) => `
        <tr>
            <td>
                <div class="item-image-sm">
                    ${
                      item.imagem
                        ? `<img src="uploads/${item.imagem}" alt="${item.nome}" class="table-image">`
                        : `<div class="image-placeholder"><i class="fas fa-box"></i></div>`
                    }
                </div>
            </td>
            <td>
                <div class="item-info">
                    <strong>${item.nome}</strong>
                    ${item.descricao ? `<small>${truncateText(item.descricao, 50)}</small>` : ""}
                </div>
            </td>
            <td><span class="category-badge">${item.categoria}</span></td>
            <td>${item.preco ? formatCurrency(item.preco) : "-"}</td>
            <td>
                <span class="quantity-badge ${getQuantityClass(item.quantidade)}">
                    ${item.quantidade}
                </span>
            </td>
            <td>
                <span class="status-badge ${item.status}">
                    ${item.status === "ativo" ? "Ativo" : "Inativo"}
                </span>
            </td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-sm btn-secondary" onclick="viewItem(${item.id})" title="Visualizar">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-primary" onclick="editItem(${item.id})" title="Editar">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteItem(${item.id}, '${item.nome}')" title="Excluir">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `,
    )
    .join("")
}

// Alternar entre visualizações
function toggleView(view) {
  currentView = view

  // Atualizar botões
  document.getElementById("gridViewBtn").classList.toggle("active", view === "grid")
  document.getElementById("tableViewBtn").classList.toggle("active", view === "table")

  // Mostrar/ocultar visualizações
  document.getElementById("gridView").classList.toggle("hidden", view !== "grid")
  document.getElementById("tableView").classList.toggle("hidden", view !== "table")
  document.getElementById("gridPagination").classList.toggle("hidden", view !== "grid")

  // Recarregar dados
  loadItens(1)
}

// Buscar itens
function searchItens() {
  currentSearch = document.getElementById("searchItens").value
  currentPage = 1
  loadItens()
}

// Filtrar itens
function filterItens() {
  const categoria = document.getElementById("filterCategoria").value
  const status = document.getElementById("filterStatus").value

  currentFilters = {}
  if (categoria) currentFilters.categoria = categoria
  if (status) currentFilters.status = status

  currentPage = 1
  loadItens()
}

// Mostrar modal de adicionar item
function showAddItemModal() {
  editingItemId = null
  document.getElementById("itemModalTitle").textContent = "Novo Item"
  document.getElementById("itemForm").reset()
  document.getElementById("itemId").value = ""
  document.getElementById("itemImagePreview").classList.add("hidden")
  document.getElementById("itemModal").classList.remove("hidden")
}

// Editar item
async function editItem(id) {
  try {
    const response = await fetch(`api/itens.php?id=${id}`)
    const result = await response.json()

    if (result.success) {
      const item = result.data
      editingItemId = id

      document.getElementById("itemModalTitle").textContent = "Editar Item"
      document.getElementById("itemId").value = item.id
      document.getElementById("nome").value = item.nome
      document.getElementById("descricao").value = item.descricao || ""
      document.getElementById("categoria").value = item.categoria
      document.getElementById("preco").value = item.preco || ""
      document.getElementById("quantidade").value = item.quantidade
      document.getElementById("status").value = item.status

      // Mostrar imagem se existir
      if (item.imagem) {
        document.getElementById("itemPreviewImg").src = `uploads/${item.imagem}`
        document.getElementById("itemImagePreview").classList.remove("hidden")
      } else {
        document.getElementById("itemImagePreview").classList.add("hidden")
      }

      document.getElementById("itemModal").classList.remove("hidden")
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao carregar item:", error)
    showMessage("Erro ao carregar dados", "error")
  }
}

// Visualizar item
async function viewItem(id) {
  try {
    const response = await fetch(`api/itens.php?id=${id}`)
    const result = await response.json()

    if (result.success) {
      const item = result.data
      renderItemDetails(item)
      document.getElementById("viewItemModal").classList.remove("hidden")
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao carregar item:", error)
    showMessage("Erro ao carregar dados", "error")
  }
}

// Renderizar detalhes do item
function renderItemDetails(item) {
  const detailsContainer = document.getElementById("itemDetails")

  detailsContainer.innerHTML = `
        <div class="item-detail-card">
            <div class="item-header">
                ${
                  item.imagem
                    ? `<img src="uploads/${item.imagem}" alt="${item.nome}" class="item-photo">`
                    : `<div class="item-photo-placeholder"><i class="fas fa-box"></i></div>`
                }
                <div class="item-basic-info">
                    <h3>${item.nome}</h3>
                    <p class="item-category">${item.categoria}</p>
                    <span class="status-badge ${item.status}">${item.status === "ativo" ? "Ativo" : "Inativo"}</span>
                </div>
            </div>
            
            <div class="item-details-grid">
                <div class="detail-item">
                    <label>Preço:</label>
                    <span>${item.preco ? formatCurrency(item.preco) : "Não informado"}</span>
                </div>
                <div class="detail-item">
                    <label>Quantidade:</label>
                    <span class="quantity-badge ${getQuantityClass(item.quantidade)}">${item.quantidade} unidades</span>
                </div>
                <div class="detail-item">
                    <label>Valor Total:</label>
                    <span>${item.preco ? formatCurrency(item.preco * item.quantidade) : "N/A"}</span>
                </div>
                <div class="detail-item">
                    <label>Cadastrado em:</label>
                    <span>${item.created_at_formatted}</span>
                </div>
                <div class="detail-item full-width">
                    <label>Descrição:</label>
                    <span>${item.descricao || "Nenhuma descrição"}</span>
                </div>
            </div>
            
            <div class="item-actions">
                <button class="btn btn-primary" onclick="editItem(${item.id}); closeModal('viewItemModal')">
                    <i class="fas fa-edit"></i> Editar
                </button>
                <button class="btn btn-danger" onclick="deleteItem(${item.id}, '${item.nome}'); closeModal('viewItemModal')">
                    <i class="fas fa-trash"></i> Excluir
                </button>
            </div>
        </div>
    `
}

// Excluir item
async function deleteItem(id, nome) {
  if (!confirm(`Tem certeza que deseja excluir "${nome}"?`)) {
    return
  }

  try {
    const response = await fetch(`api/itens.php?id=${id}`, {
      method: "DELETE",
    })

    const result = await response.json()

    if (result.success) {
      showMessage("Item excluído com sucesso", "success")
      loadItens(currentPage)
      loadStats()
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao excluir item:", error)
    showMessage("Erro ao excluir item", "error")
  }
}

// Manipular envio do formulário
async function handleItemSubmit(e) {
  e.preventDefault()

  const formData = new FormData(e.target)
  const method = editingItemId ? "PUT" : "POST"

  try {
    let response

    if (method === "POST") {
      response = await fetch("api/itens.php", {
        method: "POST",
        body: formData,
      })
    } else {
      // Para PUT, converter FormData para URLSearchParams
      const params = new URLSearchParams()
      for (const [key, value] of formData.entries()) {
        if (key !== "imagem") {
          // Não incluir arquivo no PUT
          params.append(key, value)
        }
      }

      response = await fetch("api/itens.php", {
        method: "PUT",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: params.toString(),
      })
    }

    const result = await response.json()

    if (result.success) {
      showMessage(result.message, "success")
      closeItemModal()
      loadItens(currentPage)
      loadStats()
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao salvar item:", error)
    showMessage("Erro ao salvar dados", "error")
  }
}

// Preview de imagem do item
function previewItemImage(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader()

    reader.onload = (e) => {
      document.getElementById("itemPreviewImg").src = e.target.result
      document.getElementById("itemImagePreview").classList.remove("hidden")
    }

    reader.readAsDataURL(input.files[0])
  }
}

// Remover imagem do item
function removeItemImage() {
  document.getElementById("imagem").value = ""
  document.getElementById("itemImagePreview").classList.add("hidden")
}

// Fechar modal de item
function closeItemModal() {
  document.getElementById("itemModal").classList.add("hidden")
  document.getElementById("itemForm").reset()
  document.getElementById("itemImagePreview").classList.add("hidden")
  editingItemId = null
}

// Renderizar paginação da grade
function renderGridPagination(data) {
  renderPagination("gridPagination", data)
}

// Renderizar paginação da tabela
function renderTablePagination(data) {
  renderPagination("tablePagination", data)
}

// Renderizar paginação genérica
function renderPagination(containerId, data) {
  const pagination = document.getElementById(containerId)

  if (data.total_pages <= 1) {
    pagination.innerHTML = ""
    return
  }

  let paginationHTML = '<div class="pagination-controls">'

  // Botão anterior
  if (data.page > 1) {
    paginationHTML += `<button class="btn btn-sm btn-secondary" onclick="loadItens(${data.page - 1})">
            <i class="fas fa-chevron-left"></i> Anterior
        </button>`
  }

  // Números das páginas
  const startPage = Math.max(1, data.page - 2)
  const endPage = Math.min(data.total_pages, data.page + 2)

  for (let i = startPage; i <= endPage; i++) {
    const isActive = i === data.page ? "active" : ""
    paginationHTML += `<button class="btn btn-sm btn-secondary ${isActive}" onclick="loadItens(${i})">${i}</button>`
  }

  // Botão próximo
  if (data.page < data.total_pages) {
    paginationHTML += `<button class="btn btn-sm btn-secondary" onclick="loadItens(${data.page + 1})">
            Próximo <i class="fas fa-chevron-right"></i>
        </button>`
  }

  paginationHTML += "</div>"
  paginationHTML += `<div class="pagination-info">
        Mostrando ${(data.page - 1) * data.limit + 1} a ${Math.min(data.page * data.limit, data.total)} de ${data.total} registros
    </div>`

  pagination.innerHTML = paginationHTML
}

// Exportar itens
function exportItens() {
  window.open(`api/export.php?type=itens&search=${currentSearch}&${new URLSearchParams(currentFilters)}`)
}

// Configurar máscaras de input
function setupInputMasks() {
  // Máscara para preço
  document.getElementById("preco").addEventListener("input", (e) => {
    const value = e.target.value.replace(/[^\d.,]/g, "")
    e.target.value = value
  })
}

// Funções utilitárias
function formatCurrency(value) {
  return new Intl.NumberFormat("pt-BR", {
    style: "currency",
    currency: "BRL",
  }).format(value)
}

function truncateText(text, maxLength) {
  if (text.length <= maxLength) return text
  return text.substr(0, maxLength) + "..."
}

function getQuantityClass(quantity) {
  if (quantity <= 5) return "low"
  if (quantity <= 10) return "medium"
  return "high"
}

function debounce(func, wait) {
  let timeout
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout)
      func(...args)
    }
    clearTimeout(timeout)
    timeout = setTimeout(later, wait)
  }
}

function showMessage(message, type) {
  // Implementar sistema de notificação toast
  console.log(`${type.toUpperCase()}: ${message}`)
}

function closeModal(modalId) {
  document.getElementById(modalId).classList.add("hidden")
}
