<!DOCTYPE html>
<html lang="fr">
    <head>
         <meta charset="UTF-8"><!--Pour l'encodage en francais -->
        <meta name="viewport" content="width=device-width, initial-scale=1.0"><!--Pour le rendre responsive au telephone  -->
        <title>Page de connexion</title><!--Pour le titre de la page-->
        <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css"><!--Pour recuperer le css du bootstrapp -->
        <script src="bootstrap/js/bootstrap.bundle.min.js"></script><!--Pour recuper son code js a bootstrapp -->
        <style>           
            body {
            background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%); /* Pour le fond degradre de l'arriere plan la page */
            min-height: 100vh; /* prend toute la hauteur écran */
            display: flex; /* active Flexbox */
            align-items: center; /* centre verticalement */
            justify-content: center; /* centre horizontalement*/
            }

            .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            background: white;
            }

            .login-card .card-body {
            padding: 40px;
            }

            .login-title {
            color: #1A535C;
            font-weight: 700;
            font-size: 32px;
            margin-bottom: 10px;
            }

            .login-subtitle {
            color: #999;
            font-size: 14px;
            margin-bottom: 30px;
            font-weight: 500;
            }

            .form-control {
            border-radius: 8px;
            border: 2px solid #dff6f0;
            padding: 12px 45px 12px 15px;
            font-size: 14px;
            background-color: #f7fff9; /* blanc-vert léger */
            color: #0F3340;
            }

            .form-control::placeholder {
            color: #7aa79f;
            }

            .form-control:focus {
            border-color: #4ECDC4;
            background-color: #eefefb;
            box-shadow: 0 6px 20px rgba(78, 205, 196, 0.15);
            }

            .form-label {
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            }

            .form-check {
            margin: 20px 0;
            }

            .form-check-input {
            width: 20px;
            height: 20px;
            cursor: pointer;
            margin-top: 3px;
            border: 2px solid #ddd;
            border-radius: 4px;
            }

            .form-check-input:checked {
            background-color: #4ECDC4;
            border-color: #4ECDC4;
            }

            .form-check-label {
            color: #333;
            font-weight: 500;
            cursor: pointer;
            margin-left: 8px;
            font-size: 15px;
            }

            .btn-login {
            background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 8px;
            transition: transform 0.2s;
            }

            .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 205, 196, 0.4);
            color: white;
            }

            .btn-outline-info {
            color: #4ECDC4;
            border-color: #4ECDC4;
            border-radius: 8px;
            font-weight: 600;
            }

            .btn-outline-info:hover {
            background-color: #4ECDC4;
            border-color: #4ECDC4;
            color: white;
            }

            .forgot-password {
            color: #4ECDC4;
            font-size: 14px;
            font-weight: 500;
            }

            .forgot-password:hover {
            text-decoration: underline;
            }

            .password-container {
            position: relative;
            }

            .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(78,205,196,0.12);/*  léger fond blanc-vert */
            border: 1px solid rgba(78,205,196,0.25);
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #cdd1d2; /* icône plus sombre pour contraste */
            font-size: 18px;
            padding: 0;
            transition: all 0.18s ease;
            box-shadow: 0 6px 18px rgba(14,52,64,0.06);
            }

            .toggle-password i { margin: 0; }

            .toggle-password:hover {
            background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
            color: #ffffff;
            transform: translateY(-50%) scale(1.06);
            box-shadow: 0 8px 22px rgba(78,205,196,0.22);
            }

        </style>
    </head>
    <body>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-5">
                    <div class="card login-card">
                        <div class="card-body">
                            <h2 class="login-title text-center">Bienvenue</h2>
                            <h5 class="login-subtitle text-center">Connectez-vous pour continuer</h5>

                            <?php if (isset($_SESSION['erreur'])): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-left: 4px solid #e74c3c; background-color: #f8d7da; border-radius: 8px; margin-bottom: 20px;">
                                    <i class="fas fa-exclamation-circle"></i> <strong>Erreur!</strong> 
                                    <?php echo htmlspecialchars($_SESSION['erreur']); unset($_SESSION['erreur']); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['success'])): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-left: 4px solid #28a745; background-color: #d4edda; border-radius: 8px; margin-bottom: 20px;">
                                    <i class="fas fa-check-circle"></i> <strong>Succès!</strong> 
                                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="post" action="traitement.php">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" placeholder="Entrez votre email" required>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">Mot de passe</label>
                                    <div class="password-container">
                                        <input type="password" class="form-control" id="password" name="password" placeholder="Entrez votre mot de passe" required>
                                        <button type="button" class="toggle-password" id="togglePassword" onclick="togglePasswordVisibility()" aria-label="Afficher / masquer le mot de passe">
                                            <i data-feather="eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="d-grid gap-2 mb-3">
                                    <button type="submit" class="btn btn-login btn-lg">
                                        Connexion
                                    </button>
                                </div>

                                <div class="text-center mb-3">
                                    <a href="inscription.php" class="btn btn-outline-info btn-sm">Créer un nouveau compte</a>
                                </div>

                                <div class="text-center">
                                    <a href="forgot_password.php" class="forgot-password text-decoration-none">Mot de passe oublié?</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    <script src="https://unpkg.com/feather-icons"></script>
    <script>
        // Initialiser Feather icons une fois le DOM chargé
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof feather !== 'undefined') feather.replace();
        });

        // Toggle affichage/masquage du mot de passe et mise à jour de l'icône Feather
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleButton = document.getElementById('togglePassword');
            const icon = toggleButton.querySelector('i');

            if (!passwordInput) return;

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                if (icon) icon.setAttribute('data-feather', 'eye-off');
            } else {
                passwordInput.type = 'password';
                if (icon) icon.setAttribute('data-feather', 'eye');
            }

            if (typeof feather !== 'undefined') feather.replace();
        }
    </script>
</html>
