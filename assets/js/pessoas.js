// Variáveis globais
let currentPage = 1
let currentSearch = ""
let currentFilters = {}
let editingPersonId = null

// Inicialização
document.addEventListener("DOMContentLoaded", () => {
  loadPessoas()
  setupEventListeners()
})

function setupEventListeners() {
  // Formulário de pessoa
  document.getElementById("personForm").addEventListener("submit", handlePersonSubmit)

  // Busca
  document.getElementById("searchPessoas").addEventListener("keyup", debounce(searchPessoas, 300))

  // Filtros
  document.getElementById("filterStatus").addEventListener("change", filterPessoas)

  // Máscaras de input
  setupInputMasks()
}

// Carregar lista de pessoas
async function loadPessoas(page = 1) {
  try {
    const params = new URLSearchParams({
      page: page,
      limit: 10,
      search: currentSearch,
      ...currentFilters,
    })

    const response = await fetch(`api/pessoas.php?${params}`)
    const result = await response.json()

    if (result.success) {
      renderPessoasTable(result.data.data)
      renderPagination(result.data)
      currentPage = page
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao carregar pessoas:", error)
    showMessage("Erro ao carregar dados", "error")
  }
}

// Renderizar tabela de pessoas
function renderPessoasTable(pessoas) {
  const tbody = document.getElementById("pessoasTableBody")

  if (pessoas.length === 0) {
    tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <p>Nenhuma pessoa encontrada</p>
                    </div>
                </td>
            </tr>
        `
    return
  }

  tbody.innerHTML = pessoas
    .map(
      (pessoa) => `
        <tr>
            <td>
                <div class="person-avatar">
                    ${
                      pessoa.foto
                        ? `<img src="uploads/${pessoa.foto}" alt="${pessoa.nome}" class="avatar-sm">`
                        : `<div class="avatar-placeholder"><i class="fas fa-user"></i></div>`
                    }
                </div>
            </td>
            <td>
                <div class="person-info">
                    <strong>${pessoa.nome}</strong>
                    <small>Cadastrado em ${pessoa.created_at_formatted}</small>
                </div>
            </td>
            <td>${pessoa.email || "-"}</td>
            <td>${pessoa.telefone || "-"}</td>
            <td>${pessoa.cpf || "-"}</td>
            <td>${pessoa.data_nascimento_formatted || "-"}</td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-sm btn-secondary" onclick="viewPerson(${pessoa.id})" title="Visualizar">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-primary" onclick="editPerson(${pessoa.id})" title="Editar">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deletePerson(${pessoa.id}, '${pessoa.nome}')" title="Excluir">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `,
    )
    .join("")
}

// Renderizar paginação
function renderPagination(data) {
  const pagination = document.getElementById("pagination")

  if (data.total_pages <= 1) {
    pagination.innerHTML = ""
    return
  }

  let paginationHTML = '<div class="pagination-controls">'

  // Botão anterior
  if (data.page > 1) {
    paginationHTML += `<button class="btn btn-sm btn-secondary" onclick="loadPessoas(${data.page - 1})">
            <i class="fas fa-chevron-left"></i> Anterior
        </button>`
  }

  // Números das páginas
  const startPage = Math.max(1, data.page - 2)
  const endPage = Math.min(data.total_pages, data.page + 2)

  for (let i = startPage; i <= endPage; i++) {
    const isActive = i === data.page ? "active" : ""
    paginationHTML += `<button class="btn btn-sm btn-secondary ${isActive}" onclick="loadPessoas(${i})">${i}</button>`
  }

  // Botão próximo
  if (data.page < data.total_pages) {
    paginationHTML += `<button class="btn btn-sm btn-secondary" onclick="loadPessoas(${data.page + 1})">
            Próximo <i class="fas fa-chevron-right"></i>
        </button>`
  }

  paginationHTML += "</div>"
  paginationHTML += `<div class="pagination-info">
        Mostrando ${(data.page - 1) * data.limit + 1} a ${Math.min(data.page * data.limit, data.total)} de ${data.total} registros
    </div>`

  pagination.innerHTML = paginationHTML
}

// Buscar pessoas
function searchPessoas() {
  currentSearch = document.getElementById("searchPessoas").value
  currentPage = 1
  loadPessoas()
}

// Filtrar pessoas
function filterPessoas() {
  const status = document.getElementById("filterStatus").value
  currentFilters = status ? { status } : {}
  currentPage = 1
  loadPessoas()
}

// Mostrar modal de adicionar pessoa
function showAddPersonModal() {
  editingPersonId = null
  document.getElementById("modalTitle").textContent = "Nova Pessoa"
  document.getElementById("personForm").reset()
  document.getElementById("personId").value = ""
  document.getElementById("imagePreview").classList.add("hidden")
  document.getElementById("personModal").classList.remove("hidden")
}

// Editar pessoa
async function editPerson(id) {
  try {
    const response = await fetch(`api/pessoas.php?id=${id}`)
    const result = await response.json()

    if (result.success) {
      const pessoa = result.data
      editingPersonId = id

      document.getElementById("modalTitle").textContent = "Editar Pessoa"
      document.getElementById("personId").value = pessoa.id
      document.getElementById("nome").value = pessoa.nome
      document.getElementById("email").value = pessoa.email || ""
      document.getElementById("telefone").value = pessoa.telefone || ""
      document.getElementById("cpf").value = pessoa.cpf || ""
      document.getElementById("data_nascimento").value = pessoa.data_nascimento || ""
      document.getElementById("endereco").value = pessoa.endereco || ""
      document.getElementById("observacoes").value = pessoa.observacoes || ""

      // Mostrar foto se existir
      if (pessoa.foto) {
        document.getElementById("previewImg").src = `uploads/${pessoa.foto}`
        document.getElementById("imagePreview").classList.remove("hidden")
      } else {
        document.getElementById("imagePreview").classList.add("hidden")
      }

      document.getElementById("personModal").classList.remove("hidden")
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao carregar pessoa:", error)
    showMessage("Erro ao carregar dados", "error")
  }
}

// Visualizar pessoa
async function viewPerson(id) {
  try {
    const response = await fetch(`api/pessoas.php?id=${id}`)
    const result = await response.json()

    if (result.success) {
      const pessoa = result.data
      renderPersonDetails(pessoa)
      document.getElementById("viewPersonModal").classList.remove("hidden")
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao carregar pessoa:", error)
    showMessage("Erro ao carregar dados", "error")
  }
}

// Renderizar detalhes da pessoa
function renderPersonDetails(pessoa) {
  const detailsContainer = document.getElementById("personDetails")

  detailsContainer.innerHTML = `
        <div class="person-detail-card">
            <div class="person-header">
                ${
                  pessoa.foto
                    ? `<img src="uploads/${pessoa.foto}" alt="${pessoa.nome}" class="person-photo">`
                    : `<div class="person-photo-placeholder"><i class="fas fa-user"></i></div>`
                }
                <div class="person-basic-info">
                    <h3>${pessoa.nome}</h3>
                    <p class="text-muted">Cadastrado em ${pessoa.created_at_formatted}</p>
                </div>
            </div>
            
            <div class="person-details-grid">
                <div class="detail-item">
                    <label>Email:</label>
                    <span>${pessoa.email || "Não informado"}</span>
                </div>
                <div class="detail-item">
                    <label>Telefone:</label>
                    <span>${pessoa.telefone || "Não informado"}</span>
                </div>
                <div class="detail-item">
                    <label>CPF:</label>
                    <span>${pessoa.cpf || "Não informado"}</span>
                </div>
                <div class="detail-item">
                    <label>Data de Nascimento:</label>
                    <span>${pessoa.data_nascimento_formatted || "Não informado"}</span>
                </div>
                <div class="detail-item full-width">
                    <label>Endereço:</label>
                    <span>${pessoa.endereco || "Não informado"}</span>
                </div>
                <div class="detail-item full-width">
                    <label>Observações:</label>
                    <span>${pessoa.observacoes || "Nenhuma observação"}</span>
                </div>
            </div>
            
            <div class="person-actions">
                <button class="btn btn-primary" onclick="editPerson(${pessoa.id}); closeModal('viewPersonModal')">
                    <i class="fas fa-edit"></i> Editar
                </button>
                <button class="btn btn-danger" onclick="deletePerson(${pessoa.id}, '${pessoa.nome}'); closeModal('viewPersonModal')">
                    <i class="fas fa-trash"></i> Excluir
                </button>
            </div>
        </div>
    `
}

// Excluir pessoa
async function deletePerson(id, nome) {
  if (!confirm(`Tem certeza que deseja excluir "${nome}"?`)) {
    return
  }

  try {
    const response = await fetch(`api/pessoas.php?id=${id}`, {
      method: "DELETE",
    })

    const result = await response.json()

    if (result.success) {
      showMessage("Pessoa excluída com sucesso", "success")
      loadPessoas(currentPage)
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao excluir pessoa:", error)
    showMessage("Erro ao excluir pessoa", "error")
  }
}

// Manipular envio do formulário
async function handlePersonSubmit(e) {
  e.preventDefault()

  const formData = new FormData(e.target)
  const method = editingPersonId ? "PUT" : "POST"

  try {
    let response

    if (method === "POST") {
      response = await fetch("api/pessoas.php", {
        method: "POST",
        body: formData,
      })
    } else {
      // Para PUT, converter FormData para URLSearchParams
      const params = new URLSearchParams()
      for (const [key, value] of formData.entries()) {
        if (key !== "foto") {
          // Não incluir arquivo no PUT
          params.append(key, value)
        }
      }

      response = await fetch("api/pessoas.php", {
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
      closePersonModal()
      loadPessoas(currentPage)
    } else {
      showMessage(result.message, "error")
    }
  } catch (error) {
    console.error("Erro ao salvar pessoa:", error)
    showMessage("Erro ao salvar dados", "error")
  }
}

// Preview de imagem
function previewImage(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader()

    reader.onload = (e) => {
      document.getElementById("previewImg").src = e.target.result
      document.getElementById("imagePreview").classList.remove("hidden")
    }

    reader.readAsDataURL(input.files[0])
  }
}

// Remover imagem
function removeImage() {
  document.getElementById("foto").value = ""
  document.getElementById("imagePreview").classList.add("hidden")
}

// Fechar modal de pessoa
function closePersonModal() {
  document.getElementById("personModal").classList.add("hidden")
  document.getElementById("personForm").reset()
  document.getElementById("imagePreview").classList.add("hidden")
  editingPersonId = null
}

// Exportar pessoas
function exportPessoas() {
  window.open(`api/export.php?type=pessoas&search=${currentSearch}&${new URLSearchParams(currentFilters)}`)
}

// Configurar máscaras de input
function setupInputMasks() {
  // Máscara para telefone
  document.getElementById("telefone").addEventListener("input", (e) => {
    let value = e.target.value.replace(/\D/g, "")
    if (value.length <= 11) {
      value = value.replace(/(\d{2})(\d{5})(\d{4})/, "($1) $2-$3")
      if (value.length < 14) {
        value = value.replace(/(\d{2})(\d{4})(\d{4})/, "($1) $2-$3")
      }
    }
    e.target.value = value
  })

  // Máscara para CPF
  document.getElementById("cpf").addEventListener("input", (e) => {
    let value = e.target.value.replace(/\D/g, "")
    value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, "$1.$2.$3-$4")
    e.target.value = value
  })
}

// Funções utilitárias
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
