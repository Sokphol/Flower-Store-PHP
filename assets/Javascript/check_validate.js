// Function to validate password
function validatePassword(password) {
  // Minimum 6 characters
  if (password.length < 6) {
    alert("Password must be at least 6 characters long.");
    return false;
  }

  // Must contain at least one uppercase letter
  if (!/[A-Z]/.test(password)) {
    alert("Password must contain at least one uppercase letter.");
    return false;
  }

  // Must contain at least one lowercase letter
  if (!/[a-z]/.test(password)) {
    alert("Password must contain at least one lowercase letter.");
    return false;
  }

  // Must contain at least one digit
  if (!/\d/.test(password)) {
    alert("Password must contain at least one number.");
    return false;
  }

  // Must contain at least one special character like @#$%
  if (!/[@$!%*?&]/.test(password)) {
    alert(
      "Password must contain at least one special character like @, $, !, %, *, ?, &."
    );
    return false;
  }

  return true;
}

// Attach event to signup form
const signupForm = document.getElementById("signup-form");
signupForm.addEventListener("submit", function (e) {
  const password = this.password.value;

  if (!validatePassword(password)) {
    e.preventDefault(); // Stop form submission
  }
});
