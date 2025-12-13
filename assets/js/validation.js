// assets/js/validation.js

function validateRegisterForm(event) {
  const form = event.target;
  const password = form.password.value;
  const passwordConfirm = form.password_confirm.value;

  let errors = [];

  if (password.length < 10) {
    errors.push("Le mot de passe doit faire au moins 10 caractères.");
  }
  if (!/[A-Z]/.test(password)) {
    errors.push("Le mot de passe doit contenir au moins une majuscule.");
  }
  if (!/[a-z]/.test(password)) {
    errors.push("Le mot de passe doit contenir au moins une minuscule.");
  }
  if (!/[0-9]/.test(password)) {
    errors.push("Le mot de passe doit contenir au moins un chiffre.");
  }
  if (!/[^A-Za-z0-9]/.test(password)) {
    errors.push("Le mot de passe doit contenir au moins un caractère spécial.");
  }
  if (password !== passwordConfirm) {
    errors.push("Les mots de passe ne correspondent pas.");
  }

  if (errors.length > 0) {
    event.preventDefault();
    //chercher le conteneur d'erreurs existant
    let errorsBox = document.querySelector(".errors-js");
    //si le conteneur n'existe pas, on le crée
    if (!errorsBox) {
      const card = document.querySelector(".card");
      errorsBox = document.createElement("div");
      errorsBox.className = "errors errors-js";
      card.insertBefore(errorsBox, card.querySelector("form"));
    }
    //remplir le bloc avec les erreurs
    errorsBox.innerHTML = errors.map((msg) => `<div>- ${msg}</div>`).join("");
  }
}
function setupPasswordToggles() {
  const toggles = document.querySelectorAll("[data-toggle-password]");
  toggles.forEach((btn) => {
    const targetId = btn.getAttribute("data-toggle-password");
    const input = document.getElementById(targetId);
    if (!input) return;
    btn.addEventListener("click", (event) => {
      event.preventDefault();
      if (input.type === "password") {
        input.type = "text";
        btn.textContent = "Masquer";
      } else {
        input.type = "password";
        btn.textContent = "Afficher";
      }
    });
  });
}

function attachValidation() {
  const registerForm = document.querySelector("form");
  if (
    registerForm &&
    registerForm.querySelector('input[name="password_confirm"]')
  ) {
    registerForm.addEventListener("submit", validateRegisterForm);
  }
}

document.addEventListener("DOMContentLoaded", () => {
  attachValidation();
  setupPasswordToggles();
});
