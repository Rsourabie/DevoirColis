<?php
session_start();

// Nettoyer les messages de connexion (ne doivent pas s'afficher ici)
if (isset($_SESSION['erreur'])) unset($_SESSION['erreur']);
if (isset($_SESSION['success'])) unset($_SESSION['success']);

include "db.php";
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Mot de passe oublié</title>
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
                padding: 12px 15px;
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
            
            .back-link {
                color: #4ECDC4;
                font-size: 14px;
                font-weight: 500;
                text-decoration: none;
                display: inline-block;
                margin-top: 20px;
            }
            
            .back-link:hover {
                text-decoration: underline;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-5">
                    <div class="card reset-card">
                        <div class="card-body">
                            <h2 class="reset-title text-center">Mot de passe oublié</h2>
                            <h5 class="reset-subtitle text-center">Entrez votre email pour réinitialiser votre mot de passe</h5>

                            <?php if (isset($_SESSION['erreur'])): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php echo htmlspecialchars($_SESSION['erreur']); unset($_SESSION['erreur']); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['success'])): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="post" action="reset_password_mail.php">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Adresse Email</label>
                                    <input type="email" class="form-control" id="email" name="email" placeholder="Entrez votre email" required>
                                </div>

                                <div class="d-grid gap-2 mb-3">
                                    <button type="submit" class="btn btn-reset btn-lg">
                                        Envoyer le code de réinitialisation
                                    </button>
                                </div>

                                <div class="text-center">
                                    <a href="Page de connexion.php" class="back-link">Retour à la connexion</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
