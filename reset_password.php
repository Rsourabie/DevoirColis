<?php
session_start();

// Nettoyer les messages de connexion (ne doivent pas s'afficher ici)
if (isset($_SESSION['erreur'])) unset($_SESSION['erreur']);
if (isset($_SESSION['success'])) unset($_SESSION['success']);

include "db.php";

// Récupérer le code du lien
$reset_code = isset($_GET['code']) ? htmlspecialchars($_GET['code']) : '';

if (empty($reset_code)) {
    $_SESSION['erreur'] = "Code de réinitialisation invalide";
    header("Location: forgot_password.php");
    exit;
}

// Vérifier si le code existe et n'a pas expiré
$sql = "SELECT id, email FROM users WHERE reset_code = ? AND reset_expire > NOW()";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['erreur'] = "Erreur du serveur";
    header("Location: forgot_password.php");
    exit;
}

$stmt->bind_param("s", $reset_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['erreur'] = "Code de réinitialisation invalide ou expiré";
    header("Location: forgot_password.php");
    exit;
}

$user = $result->fetch_assoc();
$user_id = $user['id'];
$stmt->close();
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Réinitialiser le mot de passe</title>
        <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
        <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
        <style>
            body {
                background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .reset-card {
                border: none;
                border-radius: 15px;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
                background: white;
            }
            
            .reset-card .card-body {
                padding: 40px;
            }
            
            .reset-title {
                color: #1A535C;
                font-weight: 700;
                font-size: 28px;
                margin-bottom: 10px;
            }
            
            .reset-subtitle {
                color: #999;
                font-size: 14px;
                margin-bottom: 30px;
                font-weight: 500;
            }
            
            .form-control {
                border-radius: 8px;
                border: 2px solid #e0e0e0;
                padding: 12px 45px 12px 15px;
                font-size: 14px;
            }
            
            .form-control:focus {
                border-color: #4ECDC4;
                box-shadow: 0 0 0 0.2rem rgba(78, 205, 196, 0.25);
            }
            
            .form-label {
                color: #333;
                font-weight: 600;
                margin-bottom: 8px;
            }
            
            .btn-reset {
                background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
                border: none;
                color: white;
                font-weight: 600;
                padding: 12px 20px;
                border-radius: 8px;
                transition: transform 0.2s;
            }
            
            .btn-reset:hover {
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(78, 205, 196, 0.4);
                color: white;
            }
            
            .password-container {
                position: relative;
            }
            
            .toggle-password {
                position: absolute;
                right: 15px;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                cursor: pointer;
                color: #1A535C;
                font-size: 18px;
                padding: 5px;
                transition: color 0.3s;
            }
            
            .toggle-password:hover {
                color: #4ECDC4;
            }
            
            .requirement {
                font-size: 13px;
                margin-top: 10px;
                padding: 10px;
                border-radius: 5px;
                background-color: #f0f0f0;
            }
            
            .requirement.valid {
                color: #28a745;
            }
            
            .requirement.invalid {
                color: #dc3545;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-5">
                    <div class="card reset-card">
                        <div class="card-body">
                            <h2 class="reset-title text-center">Nouveauton mot de passe</h2>
                            <h5 class="reset-subtitle text-center">Entrez un nouveau mot de passe sécurisé</h5>

                            <?php if (isset($_SESSION['erreur'])): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php echo htmlspecialchars($_SESSION['erreur']); unset($_SESSION['erreur']); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="post" action="update_password.php">
                                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                                <input type="hidden" name="reset_code" value="<?php echo htmlspecialchars($reset_code); ?>">

                                <div class="mb-3">
                                    <label for="password" class="form-label">Nouveau mot de passe</label>
                                    <div class="password-container">
                                        <input type="password" class="form-control" id="password" name="password" placeholder="Entrez un nouveau mot de passe" required>
                                        <button type="button" class="toggle-password" onclick="togglePasswordVisibility('password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                                    <div class="password-container">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirmez votre nouveau mot de passe" required>
                                        <button type="button" class="toggle-password" onclick="togglePasswordVisibility('confirm_password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div id="requirements" class="requirement invalid">
                                    <div id="length" style="color: #dc3545;">✗ Au moins 8 caractères</div>
                                    <div id="uppercase" style="color: #dc3545;">✗ Une lettre majuscule</div>
                                    <div id="number" style="color: #dc3545;">✗ Un chiffre</div>
                                    <div id="special" style="color: #dc3545;">✗ Un caractère spécial (@#$%)</div>
                                </div>

                                <div class="d-grid gap-2 mb-3" style="margin-top: 30px;">
                                    <button type="submit" class="btn btn-reset btn-lg" id="submitBtn" disabled>
                                        Réinitialiser le mot de passe
                                    </button>
                                </div>

                                <div class="text-center">
                                    <a href="Page de connexion.php" style="color: #4ECDC4; text-decoration: none; font-size: 14px;">Retour à la connexion</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    <script>
        function togglePasswordVisibility(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const button = event.target.closest('.toggle-password');
            const icon = button.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('confirm_password');
        const submitBtn = document.getElementById('submitBtn');

        function validatePassword() {
            const password = passwordInput.value;
            
            // Vérifications
            const hasLength = password.length >= 8;
            const hasUppercase = /[A-Z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password);
            
            // Mise à jour des indicateurs
            updateRequirement('length', hasLength);
            updateRequirement('uppercase', hasUppercase);
            updateRequirement('number', hasNumber);
            updateRequirement('special', hasSpecial);
            
            // Activer le bouton si toutes les conditions sont remplies et les mots de passe correspondent
            const allValid = hasLength && hasUppercase && hasNumber && hasSpecial;
            const passwordsMatch = password === confirmInput.value && password !== '';
            submitBtn.disabled = !(allValid && passwordsMatch);
        }

        function updateRequirement(id, valid) {
            const element = document.getElementById(id);
            if (valid) {
                element.style.color = '#28a745';
                element.textContent = '✓ ' + element.textContent.substring(2);
            } else {
                element.style.color = '#dc3545';
                element.textContent = '✗ ' + element.textContent.substring(2);
            }
        }

        passwordInput.addEventListener('input', validatePassword);
        confirmInput.addEventListener('input', validatePassword);
    </script>
</html>
<?php
$conn->close();
?>
