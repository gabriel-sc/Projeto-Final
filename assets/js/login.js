// Variáveis globais
let loginAttempts = 0
const maxAttempts = 3

// Inicialização
document.addEventListener("DOMContentLoaded", () => {
  initializeLogin()
})

function initializeLogin() {
  const loginForm = document.getElementById("loginForm")
  const registerForm = document.getElementById("registerForm")

  // Event listeners
  loginForm.addEventListener("submit", handleLogin)
  registerForm.addEventListener("submit", handleRegister)

  // Validação em tempo real
  setupRealTimeValidation()

  // Refresh CAPTCHA automaticamente a cada 5 minutos
  setInterval(refreshCaptcha, 300000)
}

// Manipulação do login
async function handleLogin(e) {
  e.preventDefault()

  if (loginAttempts >= maxAttempts) {
    showMessage("Muitas tentativas de login. Tente novamente em alguns minutos.", "error")
    return
  }

  const formData = new FormData(e.target)
  const loginData = {
    username: formData.get("username"),
    password: formData.get("password"),
    captcha: formData.get("captcha"),
    remember: formData.get("remember") === "on",
  }

  // Validação client-side
  if (!validateLoginForm(loginData)) {
    return
  }

  showLoading(true)

  try {
    const response = await fetch("api/login.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(loginData),
    })

    const result = await response.json()

    if (result.success) {
      showMessage("Login realizado com sucesso! Redirecionando...", "success")
      setTimeout(() => {
        window.location.href = "dashboard.php"
      }, 1500)
    } else {
      loginAttempts++
      showMessage(result.message || "Erro ao fazer login", "error")
      refreshCaptcha()

      if (loginAttempts >= maxAttempts) {
        disableLoginForm()
      }
    }
  } catch (error) {
    console.error("Erro no login:", error)
    showMessage("Erro de conexão. Tente novamente.", "error")
  } finally {
    showLoading(false)
  }
}

// Validação do formulário de login
function validateLoginForm(data) {
  let isValid = true

  // Limpar mensagens de erro anteriores
  clearErrors()

  // Validar username
  if (!data.username || data.username.trim().length < 3) {
    showFieldError("username", "Nome de usuário deve ter pelo menos 3 caracteres")
    isValid = false
  }

  // Validar senha
  if (!data.password || data.password.length < 6) {
    showFieldError("password", "Senha deve ter pelo menos 6 caracteres")
    isValid = false
  }

  // Validar CAPTCHA
  if (!data.captcha || data.captcha.trim().length !== 5) {
    showFieldError("captcha", "Digite o código de verificação")
    isValid = false
  }

  return isValid
}

// Manipulação do registro
async function handleRegister(e) {
  e.preventDefault()

  const formData = new FormData(e.target)
  const registerData = {
    fullname: formData.get("fullname"),
    username: formData.get("username"),
    email: formData.get("email"),
    password: formData.get("password"),
    confirm_password: formData.get("confirm_password"),
  }

  if (!validateRegisterForm(registerData)) {
    return
  }

  try {
    const response = await fetch("api/register.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(registerData),
    })

    const result = await response.json()

    if (result.success) {
      showMessage("Conta criada com sucesso! Você pode fazer login agora.", "success")
      closeModal("registerModal")
      document.getElementById("registerForm").reset()
    } else {
      showMessage(result.message || "Erro ao criar conta", "error")
    }
  } catch (error) {
    console.error("Erro no registro:", error)
    showMessage("Erro de conexão. Tente novamente.", "error")
  }
}

// Validação do formulário de registro
function validateRegisterForm(data) {
  let isValid = true

  // Validar nome completo
  if (!data.fullname || data.fullname.trim().length < 2) {
    isValid = false
  }

  // Validar username
  if (!data.username || data.username.trim().length < 3) {
    isValid = false
  }

  // Validar email
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  if (!data.email || !emailRegex.test(data.email)) {
    isValid = false
  }

  // Validar senha
  if (!data.password || data.password.length < 6) {
    isValid = false
  }

  // Validar confirmação de senha
  if (data.password !== data.confirm_password) {
    isValid = false
  }

  return isValid
}

// Validação em tempo real
function setupRealTimeValidation() {
  const inputs = document.querySelectorAll("input")

  inputs.forEach((input) => {
    input.addEventListener("blur", function () {
      validateField(this)
    })

    input.addEventListener("input", function () {
      clearFieldError(this.id)
    })
  })
}

function validateField(field) {
  const value = field.value.trim()
  const fieldName = field.name

  switch (fieldName) {
    case "username":
      if (value.length < 3) {
        showFieldError(field.id, "Mínimo 3 caracteres")
      }
      break
    case "password":
      if (value.length < 6) {
        showFieldError(field.id, "Mínimo 6 caracteres")
      }
      break
    case "email":
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
      if (!emailRegex.test(value)) {
        showFieldError(field.id, "Email inválido")
      }
      break
  }
}

// Funções utilitárias
function togglePassword() {
  const passwordInput = document.getElementById("password")
  const toggleBtn = document.querySelector(".toggle-password i")

  if (passwordInput.type === "password") {
    passwordInput.type = "text"
    toggleBtn.className = "fas fa-eye-slash"
  } else {
    passwordInput.type = "password"
    toggleBtn.className = "fas fa-eye"
  }
}

function refreshCaptcha() {
  const captchaImage = document.getElementById("captcha-image")
  const captchaInput = document.getElementById("captcha")

  captchaImage.src = "captcha.php?" + new Date().getTime()
  captchaInput.value = ""
  clearFieldError("captcha")
}

function showRegisterForm() {
  document.getElementById("registerModal").classList.remove("hidden")
}

function showForgotPassword() {
  alert("Funcionalidade de recuperação de senha será implementada em breve.")
}

function closeModal(modalId) {
  document.getElementById(modalId).classList.add("hidden")
}

function showLoading(show) {
  const loginForm = document.getElementById("loginForm")
  const loading = document.getElementById("loading")

  if (show) {
    loginForm.classList.add("hidden")
    loading.classList.remove("hidden")
  } else {
    loginForm.classList.remove("hidden")
    loading.classList.add("hidden")
  }
}

function showMessage(message, type) {
  const messageDiv = document.getElementById("message")
  messageDiv.textContent = message
  messageDiv.className = `message ${type}`
  messageDiv.classList.remove("hidden")

  setTimeout(() => {
    messageDiv.classList.add("hidden")
  }, 5000)
}

function showFieldError(fieldId, message) {
  const errorElement = document.getElementById(fieldId + "-error")
  if (errorElement) {
    errorElement.textContent = message
  }
}

function clearFieldError(fieldId) {
  const errorElement = document.getElementById(fieldId + "-error")
  if (errorElement) {
    errorElement.textContent = ""
  }
}

function clearErrors() {
  const errorElements = document.querySelectorAll(".error-message")
  errorElements.forEach((element) => {
    element.textContent = ""
  })
}

function disableLoginForm() {
  const inputs = document.querySelectorAll("#loginForm input")
  const submitBtn = document.querySelector('#loginForm button[type="submit"]')

  inputs.forEach((input) => (input.disabled = true))
  submitBtn.disabled = true
  submitBtn.textContent = "Bloqueado temporariamente"

  setTimeout(() => {
    inputs.forEach((input) => (input.disabled = false))
    submitBtn.disabled = false
    submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Entrar'
    loginAttempts = 0
  }, 300000) // 5 minutos
}

// Fechar modal ao clicar fora
document.addEventListener("click", (e) => {
  if (e.target.classList.contains("modal")) {
    e.target.classList.add("hidden")
  }
})

// Atalhos de teclado
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    const modals = document.querySelectorAll(".modal:not(.hidden)")
    modals.forEach((modal) => modal.classList.add("hidden"))
  }
})
