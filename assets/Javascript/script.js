function showLogin() {
  document.getElementById("login-form").style.display = "block";
  document.getElementById("signup-form").style.display = "none";
  document.getElementById("login-tab").classList.add("active");
  document.getElementById("signup-tab").classList.remove("active");
}

function showSignup() {
  document.getElementById("login-form").style.display = "none";
  document.getElementById("signup-form").style.display = "block";
  document.getElementById("login-tab").classList.remove("active");
  document.getElementById("signup-tab").classList.add("active");
}
