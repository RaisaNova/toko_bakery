<?php
require_once __DIR__ . '/auth/auth_helper.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_role'])) {
    redirectByRole($_SESSION['user_role'], '');
}

$authError = $_SESSION['auth_error'] ?? null;
$oldName = $_SESSION['old_name'] ?? '';
$oldEmail = $_SESSION['old_email'] ?? '';
unset($_SESSION['auth_error'], $_SESSION['old_name'], $_SESSION['old_email']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | Bake Borneo</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="css/register.css">
</head>

<body>

    <main class="auth-page">

        <div class="auth-card">

            <!-- BRAND -->
            <a href="index.php" class="brand">
                Bake <span>Borneo.</span>
            </a>

            <p class="brand-tagline">
                Freshly baked with love.
            </p>

            <div class="auth-heading">
                <h1>Create Account</h1>
                <p>Daftar sebagai customer untuk menjelajahi menu dan memesan roti hangat kami.</p>
            </div>

            <?php if ($authError): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($authError) ?></span>
                </div>
            <?php endif; ?>

            <!-- REGISTER FORM -->
            <form action="auth/register_proses.php" method="POST" class="auth-form">

                <div class="form-group">
                    <label for="name">Full Name</label>

                    <div class="input-wrapper">
                        <i class="fa-regular fa-user"></i>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="<?= htmlspecialchars($oldName) ?>"
                            placeholder="Enter your full name"
                            autocomplete="name"
                            required
                        >
                    </div>
                </div>


                <div class="form-group">
                    <label for="email">Email Address</label>

                    <div class="input-wrapper">
                        <i class="fa-regular fa-envelope"></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($oldEmail) ?>"
                            placeholder="Enter your email"
                            autocomplete="email"
                            required
                        >
                    </div>
                </div>


                <div class="form-group">
                    <label for="password">Password</label>

                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock"></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create your password (min. 8 chars)"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            aria-label="Show password"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>


                <div class="form-group">
                    <label for="confirm-password">
                        Confirm Password
                    </label>

                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock"></i>

                        <input
                            type="password"
                            id="confirm-password"
                            name="confirm_password"
                            placeholder="Confirm your password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            aria-label="Show password"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>


                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" required>
                        <span>
                            I agree to the Terms & Conditions.
                        </span>
                    </label>
                </div>


                <button type="submit" class="submit-button">
                    Create Account
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

            </form>


            <!-- LOGIN LINK -->
            <div class="auth-switch">
                <p>
                    Already have an account?
                    <a href="login.php">Sign In</a>
                </p>
            </div>


            <div class="auth-footer">
                <p>© 2026 Bake Borneo. Made with love.</p>
            </div>

        </div>

    </main>


    <script>
        const toggleButtons = document.querySelectorAll(".toggle-password");

        toggleButtons.forEach(function (button) {

            button.addEventListener("click", function () {

                const input = this.parentElement.querySelector("input");

                const isPassword = input.type === "password";

                input.type = isPassword ? "text" : "password";

                this.innerHTML = isPassword
                    ? '<i class="fa-regular fa-eye-slash"></i>'
                    : '<i class="fa-regular fa-eye"></i>';

                this.setAttribute(
                    "aria-label",
                    isPassword ? "Hide password" : "Show password"
                );

            });

        });

        const registerForm = document.querySelector(".auth-form");

        registerForm.addEventListener("submit", function (e) {
            const password = document.querySelector("#password").value;
            const confirmPassword = document.querySelector("#confirm-password").value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert("Password dan Confirm Password tidak cocok!");
            }
        });
    </script>

</body>
</html>
