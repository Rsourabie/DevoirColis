<?php
session_start();

// Nettoyer les messages de connexion (ne doivent pas s'afficher ici)
if (isset($_SESSION['erreur'])) unset($_SESSION['erreur']);
if (isset($_SESSION['success'])) unset($_SESSION['success']);

include "db.php";

// Vérifier s'il existe déjà un admin
$admin_exists = false;
$sql_admin_check = "SELECT COUNT(*) as count FROM users WHERE role = 'admin'";
$result_admin = $conn->query($sql_admin_check);
if ($result_admin) {
    $row_admin = $result_admin->fetch_assoc();
    $admin_exists = $row_admin['count'] > 0;
}

// Traiter l'envoi du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = htmlspecialchars(trim($_POST["nom"] ?? ""));
    $Prenom = htmlspecialchars(trim($_POST["Prenom"] ?? ""));
    $email = htmlspecialchars(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $role = htmlspecialchars(trim($_POST["role"] ?? ""));
    $numCNIB = htmlspecialchars(trim($_POST["numCNIB"] ?? ""));
    $matricule = htmlspecialchars(trim($_POST["matricule"] ?? ""));
    
    // Validation des champs obligatoires
    if (empty($nom) || empty($Prenom) || empty($email) || empty($password) || empty($role)) {
        $_SESSION['erreur'] = "Veuillez remplir tous les champs obligatoires";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['erreur'] = "Email invalide";
   
    } elseif ($role === 'client' && empty($numCNIB)) {
        $_SESSION['erreur'] = "Veuillez entrer votre numéro CNIB";
    } elseif ($role === 'employe' && empty($matricule)) {
        $_SESSION['erreur'] = "Veuillez entrer votre matricule";
    } else {
        // Pour les employés, on fait une vérification différente
        // Pour les autres (client/admin), vérifier si l'email existe déjà
        if ($role !== 'employe') {
            $sql_check = "SELECT id FROM users WHERE email = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("s", $email);
            $stmt_check->execute();
            
            if ($stmt_check->get_result()->num_rows > 0) {
                $_SESSION['erreur'] = "Cet email est déjà utilisé";
                $stmt_check->close();
                header("Location: inscription.php");
                exit;
            }
            $stmt_check->close();
        }
        
        if (!isset($_SESSION['erreur'])) {
            
            // Si admin, vérifier qu'il n'y en a qu'un
            if ($role === 'admin') {
                $sql_admin_check = "SELECT COUNT(*) as count FROM users WHERE role = 'admin'";
                $result_admin = $conn->query($sql_admin_check);
                $row_admin = $result_admin->fetch_assoc();
                
                if ($row_admin['count'] > 0) {
                    $_SESSION['erreur'] = "Un administrateur existe déjà. Impossible de créer un autre compte admin.";
                    header("Location: inscription.php");
                    exit;
                }
            }
            
            // Si employé, vérifier que le matricule existe ET que le nom correspond
            if ($role === 'employe') {
                if (empty($matricule)) {
                    $_SESSION['erreur'] = "Veuillez entrer votre matricule";
                    header("Location: inscription.php");
                    exit;
                }
                
                // Chercher l'employé pré-enregistré par l'admin
                $sql_matric_check = "SELECT id, nom, email FROM users WHERE matricule = ? AND role = 'employe'";
                $stmt_matric = $conn->prepare($sql_matric_check);
                $stmt_matric->bind_param("s", $matricule);
                $stmt_matric->execute();
                $result_matric = $stmt_matric->get_result();
                
                if ($result_matric->num_rows === 0) {
                    $_SESSION['erreur'] = "Matricule invalide ou introuvable";
                    header("Location: inscription.php");
                    exit;
                }
                
                $employe_data = $result_matric->fetch_assoc();
                $stmt_matric->close();
                
                // Vérifier que le NOM correspond 
                if ($employe_data['nom'] !== $nom) {
                    $_SESSION['erreur'] = "Le nom saisi ne correspond pas au matricule fourni";
                    header("Location: inscription.php");
                    exit;
                }
                
                // Vérifier que l'EMAIL correspond à celui créé par l'admin
                if (empty($employe_data['email'])) {
                    $_SESSION['erreur'] = "Cet employé n'a pas encore reçu ses identifiants. Veuillez contacter votre administrateur.";
                    header("Location: inscription.php");
                    exit;
                }
                
                if ($employe_data['email'] !== $email) {
                    $_SESSION['erreur'] = "L'email fourni ne correspond pas à celui associé à ce matricule. Veuillez vérifier votre email.";
                    header("Location: inscription.php");
                    exit;
                }
            }
            
            // Si client, vérifier l'unicité du numCNIB
            if ($role === 'client' && !empty($numCNIB)) {
                $sql_cnib_check = "SELECT id FROM users WHERE numCNIB = ?";
                $stmt_cnib = $conn->prepare($sql_cnib_check);
                $stmt_cnib->bind_param("s", $numCNIB);
                $stmt_cnib->execute();
                
                if ($stmt_cnib->get_result()->num_rows > 0) {
                    $_SESSION['erreur'] = "Ce numéro CNIB est déjà utilisé";
                    header("Location: inscription.php");
                    exit;
                }
                $stmt_cnib->close();
            }
            
            // Hasher le mot de passe
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Si employé: UPDATE au lieu d'INSERT
            if ($role === 'employe') {
                $sql_update = "UPDATE users SET email = ?, password = ?, Prenom = ? WHERE matricule = ? AND role = 'employe'";
                $stmt_update = $conn->prepare($sql_update);
                
                if (!$stmt_update) {
                    $_SESSION['erreur'] = "Erreur du serveur: " . $conn->error;
                } else {
                    $stmt_update->bind_param("ssss", $email, $password_hash, $Prenom, $matricule);
                    
                    if ($stmt_update->execute()) {
                        $_SESSION['success'] = "Inscription réussie! Vous pouvez maintenant vous connecter avec votre email et mot de passe.";
                        header("Location: Page de connexion.php");
                        exit;
                    } else {
                        $_SESSION['erreur'] = "Erreur lors de l'inscription: " . $conn->error;
                    }
                    $stmt_update->close();
                }
            } 
            // SINON: INSERT pour client et admin
            else {
                $sql_insert = "INSERT INTO users(nom, Prenom, email, password, role, numCNIB, matricule) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt_insert = $conn->prepare($sql_insert);
                
                if (!$stmt_insert) {
                    $_SESSION['erreur'] = "Erreur du serveur: " . $conn->error;
                } else {
                    $stmt_insert->bind_param("sssssss", $nom, $Prenom, $email, $password_hash, $role, $numCNIB, $matricule);
                    
                    if ($stmt_insert->execute()) {
                        $_SESSION['success'] = "Inscription réussie! Vous pouvez maintenant vous connecter.";
                        header("Location: Page de connexion.php");
                        exit;
                    } else {
                        $_SESSION['erreur'] = "Erreur lors de l'inscription: " . $conn->error;
                    }
                    
                    $stmt_insert->close();
                }
            }
        }
        }
    }

?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Créer un compte</title>
        <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
        <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
        <style>
            body {
                background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            
            .signup-card {
                border: none;
                border-radius: 15px;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
                background: white;
            }
            
            .signup-card .card-body {
                padding: 40px;
            }
            
            .signup-title {
                color: #1A535C;
                font-weight: 700;
                font-size: 32px;
                margin-bottom: 10px;
            }
            
            .signup-subtitle {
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
            
            .form-select {
                border-radius: 8px;
                border: 2px solid #e0e0e0;
                padding: 12px 15px;
                font-size: 14px;
            }
            
            .form-select:focus {
                border-color: #4ECDC4;
                box-shadow: 0 0 0 0.2rem rgba(78, 205, 196, 0.25);
            }
            
            .form-label {
                color: #333;
                font-weight: 600;
                margin-bottom: 8px;
            }
            
            .btn-signup {
                background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
                border: none;
                color: white;
                font-weight: 600;
                padding: 12px 20px;
                border-radius: 8px;
                transition: transform 0.2s;
            }
            
            .btn-signup:hover {
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(78, 205, 196, 0.4);
                color: white;
            }
            
            .btn-login {
                color: #4ECDC4;
                border-color: #4ECDC4;
                border-radius: 8px;
                font-weight: 600;
            }
            
            .btn-login:hover {
                background-color: #4ECDC4;
                border-color: #4ECDC4;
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
            
            .field-hidden {
                display: none;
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
                <div class="col-md-6">
                    <div class="card signup-card">
                        <div class="card-body">
                            <h2 class="signup-title text-center">Créer un compte</h2>
                            <h5 class="signup-subtitle text-center">Rejoignez-nous dès aujourd'hui</h5>

                            <?php if (isset($_SESSION['erreur'])): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-left: 4px solid #e74c3c; background-color: #f8d7da; border-radius: 8px;">
                                    <i class="fas fa-exclamation-circle"></i> <strong>Erreur!</strong> 
                                    <?php echo htmlspecialchars($_SESSION['erreur']); unset($_SESSION['erreur']); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['success'])): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-left: 4px solid #28a745; background-color: #d4edda; border-radius: 8px;">
                                    <i class="fas fa-check-circle"></i> <strong>Succès!</strong> 
                                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="inscription.php">
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom</label>
                                    <input type="text" class="form-control" name="nom" id="nom" placeholder="Entrez votre nom" required>
                                </div>

                                <div class="mb-3">
                                    <label for="Prenom" class="form-label">Prénom</label>
                                    <input type="text" class="form-control" name="Prenom" id="Prenom" placeholder="Entrez votre prénom" required>
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">Adresse email</label>
                                    <input type="email" class="form-control" name="email" id="email" placeholder="exemple@email.com" required>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">Mot de passe</label>
                                    <div class="password-container">
                                        <input type="password" class="form-control" name="password" id="password" placeholder="Créez un mot de passe" required>
                                        <button type="button" class="toggle-password" onclick="togglePasswordVisibility('password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="role" class="form-label">Rôle</label>
                                    <select class="form-select" name="role" id="role" required>
                                        <option value="">-- Choisir un rôle --</option>
                                        <option value="client" selected>Client</option>
                                        <option value="employe">Employé</option>
                                        <?php if (!$admin_exists): ?>
                                            <option value="admin">Admin</option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="mb-3 field-hidden" id="client_field">
                                    <label for="numCNIB" class="form-label">Numéro CNIB</label>
                                    <input type="text" class="form-control" name="numCNIB" id="numCNIB" placeholder="Entrez votre numéro CNIB">
                                </div>

                                <div class="mb-3 field-hidden" id="employe_field">
                                    <label for="matricule" class="form-label">Matricule</label>
                                    <input type="text" class="form-control" name="matricule" id="matricule" placeholder="Entrez votre matricule">
                                </div>

                                <div class="d-grid gap-2 mb-3">
                                    <button type="submit" class="btn btn-signup btn-lg">
                                        Créer mon compte
                                    </button>
                                </div>

                                <div class="d-grid gap-2">
                                    <a href="Page de connexion.php" class="btn btn-outline-info btn-login">
                                        Déjà inscrit? Se connecter
                                    </a>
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

        const roleSelect = document.getElementById('role');
        const passwordInput = document.getElementById('password');

        roleSelect.addEventListener('change', () => {
            document.getElementById('client_field').classList.toggle('field-hidden', roleSelect.value !== 'client');
            document.getElementById('employe_field').classList.toggle('field-hidden', roleSelect.value !== 'employe');
        });

      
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
    </script>
</html>
<?php
$conn->close();
?>
