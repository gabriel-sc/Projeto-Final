// Variáveis globais
let currentTab = "pessoas"
const currentSearchResults = {}

// Função para renderizar paginação
function renderSearchPagination(paginationId, data, tabType) {
  const paginationContainer = document.getElementById(paginationId)
  let paginationHtml = ""

  for (let i = 1; i <= data.total_pages; i++) {
    paginationHtml += `
            <button class="btn btn-sm ${i === data.current_page ? "btn-primary" : "btn-secondary"}" onclick="loadPage(${i}, '${tabType}')">
                ${i}
            </button>
        `
  }

  paginationContainer.innerHTML = paginationHtml
}

// Função para carregar uma página específica
async function loadPage(page, tabType) {
  let filters = {}
  let searchTerm = ""
  let searchInPessoas = false
  let searchInItens = false

  if (tabType === "pessoas") {
    filters = {
      nome: document.getElementById("pessoaNome").value,
      email: document.getElementById("pessoaEmail").value,
      cpf: document.getElementById("pessoaCpf").value,
      telefone: document.getElementById("pessoaTelefone").value,
      idade_min: document.getElementById("pessoaIdadeMin").value,
      idade_max: document.getElementById("pessoaIdadeMax").value,
      data_cadastro_inicio: document.getElementById("pessoaDataCadastroInicio").value,
      data_cadastro_fim: document.getElementById("pessoaDataCadastroFim").value,
    }
  } else if (tabType === "itens") {
    filters = {
      nome: document.getElementById("itemNome").value,
      categoria: document.getElementById("itemCategoria").value,
      status: document.getElementById("itemStatus").value,
      preco_min: document.getElementById("itemPrecoMin").value,
      preco_max: document.getElementById("itemPrecoMax").value,
      quantidade_min: document.getElementById("itemQuantidadeMin").value,
      quantidade_max: document.getElementById("itemQuantidadeMax").value,
      estoque: document.getElementById("itemEstoque").value,
    }
  } else if (tabType === "global") {
    searchTerm = document.getElementById("globalSearchTerm").value.trim()
    searchInPessoas = document.getElementById("searchInPessoas").checked
    searchInItens = document.getElementById("searchInItens").checked
  }

  // Remover filtros vazios
  Object.keys(filters).forEach((key) => {
    if (!filters[key]) delete filters[key]
  })

  try {
    let params = new URLSearchParams({
      type: tabType,
      page: page,
      limit: 20,
      ...filters,
    })

    if (tabType === "global") {
      params = new URLSearchParams({
        type: "global",
        term: searchTerm,
        pessoas: searchInPessoas,
        itens: searchInItens,
        page: page,
        limit: 20,
      })
    }

    const response = await fetch(`api/search.php?${params}`)
    const result = await response.json()

    if (result.success) {
      if (tabType === "pessoas") {
        currentSearchResults.pessoas = { filters, results: result.data }
        renderPessoasResults(result.data)
      } else if (tabType === "itens") {
        currentSearchResults.itens = { filters, results: result.data }
        renderItensResults(result.data)
      } else if (tabType === "global") {
        currentSearchResults.global = { term: searchTerm, results: result.data }
        renderGlobalResults(result.data)
      }
      document.getElementById(tabType + "Results").style.display = "block"
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro na busca:", error)
    showMessage("Erro ao realizar busca", "error")
  }
}

// Inicialização
document.addEventListener("DOMContentLoaded", () => {
  setupEventListeners()
  loadSavedSearches()
})

function setupEventListeners() {
  // Formulário de salvar busca
  document.getElementById("saveSearchForm").addEventListener("submit", handleSaveSearch)

  // Máscaras de input
  setupInputMasks()

  // Enter key para busca global
  document.getElementById("globalSearchTerm").addEventListener("keypress", (e) => {
    if (e.key === "Enter") {
      performGlobalSearch()
    }
  })
}

// Alternar entre abas
function switchTab(tab) {
  currentTab = tab

  // Atualizar botões das abas
  document.querySelectorAll(".tab-btn").forEach((btn) => btn.classList.remove("active"))
  document.getElementById(tab + "Tab").classList.add("active")

  // Mostrar/ocultar seções
  document.querySelectorAll(".search-section").forEach((section) => {
    section.classList.remove("active")
  })
  document.getElementById(tab + "Search").classList.add("active")
}

// Buscar pessoas
async function searchPessoas() {
  const filters = {
    nome: document.getElementById("pessoaNome").value,
    email: document.getElementById("pessoaEmail").value,
    cpf: document.getElementById("pessoaCpf").value,
    telefone: document.getElementById("pessoaTelefone").value,
    idade_min: document.getElementById("pessoaIdadeMin").value,
    idade_max: document.getElementById("pessoaIdadeMax").value,
    data_cadastro_inicio: document.getElementById("pessoaDataCadastroInicio").value,
    data_cadastro_fim: document.getElementById("pessoaDataCadastroFim").value,
  }

  // Remover filtros vazios
  Object.keys(filters).forEach((key) => {
    if (!filters[key]) delete filters[key]
  })

  try {
    const params = new URLSearchParams({
      type: "pessoas",
      page: 1,
      limit: 20,
      ...filters,
    })

    const response = await fetch(`api/search.php?${params}`)
    const result = await response.json()

    if (result.success) {
      currentSearchResults.pessoas = { filters, results: result.data }
      renderPessoasResults(result.data)
      document.getElementById("pessoasResults").style.display = "block"
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro na busca:", error)
    showMessage("Erro ao realizar busca", "error")
  }
}

// Buscar itens
async function searchItens() {
  const filters = {
    nome: document.getElementById("itemNome").value,
    categoria: document.getElementById("itemCategoria").value,
    status: document.getElementById("itemStatus").value,
    preco_min: document.getElementById("itemPrecoMin").value,
    preco_max: document.getElementById("itemPrecoMax").value,
    quantidade_min: document.getElementById("itemQuantidadeMin").value,
    quantidade_max: document.getElementById("itemQuantidadeMax").value,
    estoque: document.getElementById("itemEstoque").value,
  }

  // Remover filtros vazios
  Object.keys(filters).forEach((key) => {
    if (!filters[key]) delete filters[key]
  })

  try {
    const params = new URLSearchParams({
      type: "itens",
      page: 1,
      limit: 20,
      ...filters,
    })

    const response = await fetch(`api/search.php?${params}`)
    const result = await response.json()

    if (result.success) {
      currentSearchResults.itens = { filters, results: result.data }
      renderItensResults(result.data)
      document.getElementById("itensResults").style.display = "block"
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro na busca:", error)
    showMessage("Erro ao realizar busca", "error")
  }
}

// Busca global
async function performGlobalSearch() {
  const term = document.getElementById("globalSearchTerm").value.trim()

  if (!term) {
    showMessage("Digite um termo para buscar", "warning")
    return
  }

  const searchInPessoas = document.getElementById("searchInPessoas").checked
  const searchInItens = document.getElementById("searchInItens").checked

  if (!searchInPessoas && !searchInItens) {
    showMessage("Selecione pelo menos uma opção de busca", "warning")
    return
  }

  try {
    const params = new URLSearchParams({
      type: "global",
      term: term,
      pessoas: searchInPessoas,
      itens: searchInItens,
    })

    const response = await fetch(`api/search.php?${params}`)
    const result = await response.json()

    if (result.success) {
      currentSearchResults.global = { term, results: result.data }
      renderGlobalResults(result.data)
      document.getElementById("globalResults").style.display = "block"
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro na busca global:", error)
    showMessage("Erro ao realizar busca", "error")
  }
}

// Renderizar resultados de pessoas
function renderPessoasResults(data) {
  const container = document.getElementById("pessoasResultsContent")
  const countElement = document.getElementById("pessoasCount")

  countElement.textContent = `${data.total} resultado${data.total !== 1 ? "s" : ""}`

  if (data.data.length === 0) {
    container.innerHTML = `
            <div class="empty-results">
                <i class="fas fa-search"></i>
                <p>Nenhuma pessoa encontrada com os filtros aplicados</p>
            </div>
        `
    return
  }

  container.innerHTML = `
        <div class="results-grid">
            ${data.data
              .map(
                (pessoa) => `
                <div class="result-card">
                    <div class="result-avatar">
                        ${
                          pessoa.foto
                            ? `<img src="uploads/${pessoa.foto}" alt="${pessoa.nome}">`
                            : `<div class="avatar-placeholder"><i class="fas fa-user"></i></div>`
                        }
                    </div>
                    <div class="result-info">
                        <h4>${pessoa.nome}</h4>
                        <p class="result-details">
                            ${pessoa.email ? `<span><i class="fas fa-envelope"></i> ${pessoa.email}</span>` : ""}
                            ${pessoa.telefone ? `<span><i class="fas fa-phone"></i> ${pessoa.telefone}</span>` : ""}
                            ${pessoa.cpf ? `<span><i class="fas fa-id-card"></i> ${pessoa.cpf}</span>` : ""}
                        </p>
                        <p class="result-meta">
                            ${pessoa.idade ? `${pessoa.idade} anos • ` : ""}
                            Cadastrado em ${pessoa.created_at_formatted}
                        </p>
                    </div>
                    <div class="result-actions">
                        <button class="btn btn-sm btn-primary" onclick="viewPerson(${pessoa.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-secondary" onclick="editPerson(${pessoa.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                    </div>
                </div>
            `,
              )
              .join("")}
        </div>
    `
}

// Renderizar resultados de itens
function renderItensResults(data) {
  const container = document.getElementById("itensResultsContent")
  const countElement = document.getElementById("itensCount")

  countElement.textContent = `${data.total} resultado${data.total !== 1 ? "s" : ""}`

  if (data.data.length === 0) {
    container.innerHTML = `
            <div class="empty-results">
                <i class="fas fa-search"></i>
                <p>Nenhum item encontrado com os filtros aplicados</p>
            </div>
        `
    return
  }

  container.innerHTML = `
        <div class="results-grid">
            ${data.data
              .map(
                (item) => `
                <div class="result-card">
                    <div class="result-image">
                        ${
                          item.imagem
                            ? `<img src="uploads/${item.imagem}" alt="${item.nome}">`
                            : `<div class="image-placeholder"><i class="fas fa-box"></i></div>`
                        }
                        <span class="status-badge ${item.status}">${item.status}</span>
                    </div>
                    <div class="result-info">
                        <h4>${item.nome}</h4>
                        <p class="result-category">${item.categoria}</p>
                        <p class="result-details">
                            ${item.preco ? `<span class="price">${formatCurrency(item.preco)}</span>` : ""}
                            <span class="quantity ${getQuantityClass(item.quantidade)}">
                                <i class="fas fa-boxes"></i> ${item.quantidade} un.
                            </span>
                        </p>
                        <p class="result-meta">Cadastrado em ${item.created_at_formatted}</p>
                    </div>
                    <div class="result-actions">
                        <button class="btn btn-sm btn-primary" onclick="viewItem(${item.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-secondary" onclick="editItem(${item.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                    </div>
                </div>
            `,
              )
              .join("")}
        </div>
    `
}

// Renderizar resultados globais
function renderGlobalResults(data) {
  // Resultados de pessoas
  const pessoasContainer = document.getElementById("globalPessoasContent")
  const pessoasCount = document.getElementById("globalPessoasCount")

  if (data.pessoas) {
    pessoasCount.textContent = `${data.pessoas.length} resultado${data.pessoas.length !== 1 ? "s" : ""}`

    if (data.pessoas.length === 0) {
      pessoasContainer.innerHTML = '<p class="no-results">Nenhuma pessoa encontrada</p>'
    } else {
      pessoasContainer.innerHTML = `
                <div class="global-results-list">
                    ${data.pessoas
                      .map(
                        (pessoa) => `
                        <div class="global-result-item">
                            <div class="result-icon">
                                ${
                                  pessoa.image
                                    ? `<img src="uploads/${pessoa.image}" alt="${pessoa.title}">`
                                    : `<i class="fas fa-user"></i>`
                                }
                            </div>
                            <div class="result-content">
                                <h5>${pessoa.title}</h5>
                                <p>${pessoa.subtitle || "Sem email"}</p>
                                <small>Cadastrado em ${pessoa.date_formatted}</small>
                            </div>
                            <div class="result-actions">
                                <button class="btn btn-sm btn-primary" onclick="viewPerson(${pessoa.id})">
                                    Ver
                                </button>
                            </div>
                        </div>
                    `,
                      )
                      .join("")}
                </div>
            `
    }
  }

  // Resultados de itens
  const itensContainer = document.getElementById("globalItensContent")
  const itensCount = document.getElementById("globalItensCount")

  if (data.itens) {
    itensCount.textContent = `${data.itens.length} resultado${data.itens.length !== 1 ? "s" : ""}`

    if (data.itens.length === 0) {
      itensContainer.innerHTML = '<p class="no-results">Nenhum item encontrado</p>'
    } else {
      itensContainer.innerHTML = `
                <div class="global-results-list">
                    ${data.itens
                      .map(
                        (item) => `
                        <div class="global-result-item">
                            <div class="result-icon">
                                ${
                                  item.image
                                    ? `<img src="uploads/${item.image}" alt="${item.title}">`
                                    : `<i class="fas fa-box"></i>`
                                }
                            </div>
                            <div class="result-content">
                                <h5>${item.title}</h5>
                                <p>${item.subtitle}</p>
                                <small>Cadastrado em ${item.date_formatted}</small>
                            </div>
                            <div class="result-actions">
                                <button class="btn btn-sm btn-primary" onclick="viewItem(${item.id})">
                                    Ver
                                </button>
                            </div>
                        </div>
                    `,
                      )
                      .join("")}
                </div>
            `
    }
  }
}

// Limpar filtros
function clearPessoasFilters() {
  document.getElementById("pessoaNome").value = ""
  document.getElementById("pessoaEmail").value = ""
  document.getElementById("pessoaCpf").value = ""
  document.getElementById("pessoaTelefone").value = ""
  document.getElementById("pessoaIdadeMin").value = ""
  document.getElementById("pessoaIdadeMax").value = ""
  document.getElementById("pessoaDataCadastroInicio").value = ""
  document.getElementById("pessoaDataCadastroFim").value = ""

  document.getElementById("pessoasResults").style.display = "none"
}

function clearItensFilters() {
  document.getElementById("itemNome").value = ""
  document.getElementById("itemCategoria").value = ""
  document.getElementById("itemStatus").value = ""
  document.getElementById("itemPrecoMin").value = ""
  document.getElementById("itemPrecoMax").value = ""
  document.getElementById("itemQuantidadeMin").value = ""
  document.getElementById("itemQuantidadeMax").value = ""
  document.getElementById("itemEstoque").value = ""

  document.getElementById("itensResults").style.display = "none"
}

// Salvar busca atual
function saveCurrentSearch() {
  if (!currentSearchResults[currentTab]) {
    showMessage("Realize uma busca primeiro", "warning")
    return
  }

  document.getElementById("saveSearchModal").classList.remove("hidden")
}

// Manipular salvamento de busca
async function handleSaveSearch(e) {
  e.preventDefault()

  const formData = new FormData(e.target)
  const searchData = {
    name: formData.get("name"),
    description: formData.get("description"),
    type: currentTab,
    filters: currentSearchResults[currentTab].filters,
  }

  try {
    const response = await fetch("api/search.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(searchData),
    })

    const result = await response.json()

    if (result.success) {
      showMessage("Busca salva com sucesso", "success")
      closeModal("saveSearchModal")
      loadSavedSearches()
      document.getElementById("saveSearchForm").reset()
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao salvar busca:", error)
    showMessage("Erro ao salvar busca", "error")
  }
}

// Carregar buscas salvas
async function loadSavedSearches() {
  try {
    const response = await fetch("api/search.php?saved=1")
    const result = await response.json()

    if (result.success) {
      renderSavedSearches(result.data)
    }
  } catch (error) {
    console.error("Erro ao carregar buscas salvas:", error)
  }
}

// Renderizar buscas salvas
function renderSavedSearches(searches) {
  const container = document.getElementById("savedSearches")

  if (searches.length === 0) {
    container.innerHTML = '<p class="no-saved-searches">Nenhuma busca salva</p>'
    return
  }

  container.innerHTML = searches
    .map(
      (search) => `
        <div class="saved-search-item">
            <div class="saved-search-info">
                <h4>${search.name}</h4>
                <p class="search-type">
                    <i class="fas fa-${search.search_type === "pessoas" ? "users" : search.search_type === "itens" ? "box" : "search"}"></i>
                    ${search.search_type === "pessoas" ? "Pessoas" : search.search_type === "itens" ? "Itens" : "Global"}
                </p>
                ${search.description ? `<p class="search-description">${search.description}</p>` : ""}
                <small>Salva em ${search.created_at_formatted}</small>
            </div>
            <div class="saved-search-actions">
                <button class="btn btn-sm btn-primary" onclick="loadSavedSearch(${search.id}, '${search.search_type}', '${search.filters}')">
                    <i class="fas fa-play"></i>
                    Executar
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteSavedSearch(${search.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `,
    )
    .join("")
}

// Carregar busca salva
function loadSavedSearch(id, type, filtersJson) {
  try {
    const filters = JSON.parse(filtersJson)

    // Mudar para a aba correta
    switchTab(type)

    // Preencher filtros
    if (type === "pessoas") {
      Object.keys(filters).forEach((key) => {
        const element = document.getElementById("pessoa" + key.charAt(0).toUpperCase() + key.slice(1))
        if (element) {
          element.value = filters[key]
        }
      })
      setTimeout(() => searchPessoas(), 100)
    } else if (type === "itens") {
      Object.keys(filters).forEach((key) => {
        const element = document.getElementById("item" + key.charAt(0).toUpperCase() + key.slice(1))
        if (element) {
          element.value = filters[key]
        }
      })
      setTimeout(() => searchItens(), 100)
    }

    showMessage("Busca carregada com sucesso", "success")
  } catch (error) {
    console.error("Erro ao carregar busca:", error)
    showMessage("Erro ao carregar busca", "error")
  }
}

// Excluir busca salva
async function deleteSavedSearch(id) {
  if (!confirm("Tem certeza que deseja excluir esta busca salva?")) {
    return
  }

  try {
    const response = await fetch(`api/search.php?id=${id}`, {
      method: "DELETE",
    })

    const result = await response.json()

    if (result.success) {
      showMessage("Busca excluída com sucesso", "success")
      loadSavedSearches()
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao excluir busca:", error)
    showMessage("Erro ao excluir busca", "error")
  }
}

// Exportar resultados
function exportPessoasResults() {
  if (!currentSearchResults.pessoas) {
    showMessage("Realize uma busca primeiro", "warning")
    return
  }

  const params = new URLSearchParams({
    type: "pessoas",
    export: "csv",
    ...currentSearchResults.pessoas.filters,
  })

  window.open(`api/export.php?${params}`)
}

function exportItensResults() {
  if (!currentSearchResults.itens) {
    showMessage("Realize uma busca primeiro", "warning")
    return
  }

  const params = new URLSearchParams({
    type: "itens",
    export: "csv",
    ...currentSearchResults.itens.filters,
  })

  window.open(`api/export.php?${params}`)
}

// Configurar máscaras de input
function setupInputMasks() {
  // Máscara para CPF
  const cpfInput = document.getElementById("pessoaCpf")
  if (cpfInput) {
    cpfInput.addEventListener("input", (e) => {
      let value = e.target.value.replace(/\D/g, "")
      value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, "$1.$2.$3-$4")
      e.target.value = value
    })
  }

  // Máscara para telefone
  const telefoneInput = document.getElementById("pessoaTelefone")
  if (telefoneInput) {
    telefoneInput.addEventListener("input", (e) => {
      let value = e.target.value.replace(/\D/g, "")
      if (value.length <= 11) {
        value = value.replace(/(\d{2})(\d{5})(\d{4})/, "($1) $2-$3")
        if (value.length < 14) {
          value = value.replace(/(\d{2})(\d{4})(\d{4})/, "($1) $2-$3")
        }
      }
      e.target.value = value
    })
  }
}

// Funções utilitárias
function formatCurrency(value) {
  return new Intl.NumberFormat("pt-BR", {
    style: "currency",
    currency: "BRL",
  }).format(value)
}

function getQuantityClass(quantity) {
  if (quantity <= 5) return "low"
  if (quantity <= 10) return "medium"
  return "high"
}

function showMessage(message, type) {
  // Implementar sistema de notificação toast
  console.log(`${type.toUpperCase()}: ${message}`)
}

function closeModal(modalId) {
  document.getElementById(modalId).classList.add("hidden")
}

// Funções de navegação (implementar conforme necessário)
function viewPerson(id) {
  window.location.href = `pessoas.php#view=${id}`
}

function editPerson(id) {
  window.location.href = `pessoas.php#edit=${id}`
}

function viewItem(id) {
  window.location.href = `itens.php#view=${id}`
}

function editItem(id) {
  window.location.href = `itens.php#edit=${id}`
}
