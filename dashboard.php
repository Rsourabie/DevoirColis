<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    header("Location: Page de connexion.php");
    exit;
}

include "db.php";

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Récupérer les informations de l'utilisateur
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: Page de connexion.php");
    exit;
}

// ==================== VARIABLES COMMUNES ====================
// Nettoyage des messages de session
if (isset($_SESSION['erreur'])) $erreur = $_SESSION['erreur']; unset($_SESSION['erreur']);
if (isset($_SESSION['success'])) $success = $_SESSION['success']; unset($_SESSION['success']);

// ==================== CONTENU ADMIN ====================
$admin_content = '';
if ($user_role === 'admin') {
    // Récupérer tous les employés
    $sql_employes = "SELECT id, nom, Prenom, email, matricule, role FROM users WHERE role = 'employe' ORDER BY id DESC";
    $result_employes = $conn->query($sql_employes);

    // Récupérer tous les clients
    $sql_clients = "SELECT id, nom, Prenom, email, numCNIB FROM users WHERE role = 'client' ORDER BY id DESC";
    $result_clients = $conn->query($sql_clients);
}

// ==================== CONTENU EMPLOYE ====================
$employe_content = '';
if ($user_role === 'employe') {
    // Récupérer les colis traités par cet employé
    $sql_colis = "SELECT c.*, u.nom, u.Prenom, u.numCNIB, u.email 
                  FROM colis c 
                  JOIN users u ON c.client_id = u.id 
                  WHERE c.employe_id = ? 
                  ORDER BY c.date_creation DESC 
                  LIMIT 20";
    $stmt_colis = $conn->prepare($sql_colis);
    $stmt_colis->bind_param("i", $user_id);
    $stmt_colis->execute();
    $result_colis = $stmt_colis->get_result();
    $stmt_colis->close();

    // Traitement des actions (ajout/modification de colis)
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
        if ($_POST['action'] === 'update_statut') {
            $id_colis = htmlspecialchars(trim($_POST['id_colis'] ?? ''));
            $nouveau_statut = htmlspecialchars(trim($_POST['nouveau_statut'] ?? ''));
            $ville_transition = htmlspecialchars(trim($_POST['ville_transition'] ?? ''));
            
            if (empty($id_colis) || empty($nouveau_statut)) {
                $_SESSION['erreur'] = "Données manquantes";
            } elseif (!in_array($nouveau_statut, ['en_attente', 'en_transit', 'livré'])) {
                $_SESSION['erreur'] = "Statut invalide";
            } else {
                $sql_check = "SELECT id_colis, statut, client_id FROM colis WHERE id_colis = ?";
                $stmt_check = $conn->prepare($sql_check);
                $stmt_check->bind_param("i", $id_colis);
                $stmt_check->execute();
                $result_check = $stmt_check->get_result();
                
                if ($result_check->num_rows === 0) {
                    $_SESSION['erreur'] = "Colis non trouvé";
                } else {
                    $colis_data = $result_check->fetch_assoc();
                    $ancien_statut = $colis_data['statut'];
                    $client_id = $colis_data['client_id'];
                    $stmt_check->close();
                    
                    $sql_update = "UPDATE colis SET statut = ? WHERE id_colis = ?";
                    $stmt_update = $conn->prepare($sql_update);
                    $stmt_update->bind_param("si", $nouveau_statut, $id_colis);
                    
                    if ($stmt_update->execute()) {
                        $stmt_update->close();
                        
                        $sql_update_suivi = "UPDATE suivi SET statut = ?, ville_actuelle = ? WHERE id_colis = ?";
                        $stmt_update_suivi = $conn->prepare($sql_update_suivi);
                        $stmt_update_suivi->bind_param("ssi", $nouveau_statut, $ville_transition, $id_colis);
                        $stmt_update_suivi->execute();
                        $stmt_update_suivi->close();
                        
                        $titre = "Mise à jour du colis";
                        $statut_labels = [
                            'en_attente' => 'En Attente',
                            'en_transit' => 'En Transit',
                            'livré' => 'Livré'
                        ];
                        
                        if ($nouveau_statut === 'en_transit') {
                            $message = "Votre colis est maintenant en transit!" . ($ville_transition ? " (Transitant par " . htmlspecialchars($ville_transition) . ")" : "");
                        } elseif ($nouveau_statut === 'livré') {
                            $message = "Félicitations! Votre colis a été livré avec succès!";
                        } else {
                            $message = "Statut de votre colis mis à jour: " . $statut_labels[$nouveau_statut];
                        }
                        
                        $sql_notif = "INSERT INTO notifications(client_id, colis_id, titre, message, ancien_statut, nouveau_statut, ville_transition, employe_id) 
                                     VALUES(?, ?, ?, ?, ?, ?, ?, ?)";
                        $stmt_notif = $conn->prepare($sql_notif);
                        
                        if ($stmt_notif) {
                            $stmt_notif->bind_param("iisssssi", $client_id, $id_colis, $titre, $message, $ancien_statut, $nouveau_statut, $ville_transition, $user_id);
                            $stmt_notif->execute();
                            $stmt_notif->close();
                        }
                        
                        $_SESSION['success'] = "Statut du colis mis à jour avec succès!";
                        header("Location: dashboard.php");
                        exit;
                    } else {
                        $_SESSION['erreur'] = "Erreur lors de la mise à jour: " . $conn->error;
                    }
                }
            }
        } elseif ($_POST['action'] === 'add_colis') {
            $numCNIB_client = htmlspecialchars(trim($_POST['numCNIB_client'] ?? ''));
            $expediteur = htmlspecialchars(trim($_POST['expediteur'] ?? ''));
            $destinataire = htmlspecialchars(trim($_POST['destinataire'] ?? ''));
            $description = htmlspecialchars(trim($_POST['description'] ?? ''));
            $poids = htmlspecialchars(trim($_POST['poids'] ?? ''));
            
            if (empty($numCNIB_client) || empty($expediteur) || empty($destinataire)) {
                $_SESSION['erreur'] = "Veuillez remplir les champs obligatoires";
            } else {
                $sql_check_client = "SELECT id FROM users WHERE numCNIB = ? AND role = 'client'";
                $stmt_check = $conn->prepare($sql_check_client);
                $stmt_check->bind_param("s", $numCNIB_client);
                $stmt_check->execute();
                $result_check = $stmt_check->get_result();
                
                if ($result_check->num_rows === 0) {
                    $_SESSION['erreur'] = "Client non trouvé avec ce numéro CNIB";
                } else {
                    $client = $result_check->fetch_assoc();
                    $client_id = $client['id'];
                    
                    $numero_suivi = 'SUIVI-' . strtoupper(bin2hex(random_bytes(6))) . '-' . date('Ymd');
                    $code_suivi = strtoupper(bin2hex(random_bytes(8)));
                    
                    $sql_insert = "INSERT INTO colis (client_id, expediteur, destinataire, description, poids, numero_suivi, employe_id, statut) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente')";
                    $stmt_insert = $conn->prepare($sql_insert);
                    
                    if ($stmt_insert) {
                        $stmt_insert->bind_param("isssssi", $client_id, $expediteur, $destinataire, $description, $poids, $numero_suivi, $user_id);
                        
                        if ($stmt_insert->execute()) {
                            $id_colis = $conn->insert_id;
                            $stmt_insert->close();
                            
                            $sql_suivi = "INSERT INTO suivi (id_colis, code_suivi, statut) VALUES (?, ?, 'en_attente')";
                            $stmt_suivi = $conn->prepare($sql_suivi);
                            
                            if ($stmt_suivi) {
                                $stmt_suivi->bind_param("is", $id_colis, $code_suivi);
                                if ($stmt_suivi->execute()) {
                                    $stmt_suivi->close();
                                    $_SESSION['success'] = "Colis ajouté avec succès! Numéro de suivi: <strong>" . htmlspecialchars($numero_suivi) . "</strong>";
                                    $_SESSION['numero_suivi_genere'] = $numero_suivi;
                                    header("Location: dashboard.php");
                                    exit;
                                } else {
                                    $_SESSION['erreur'] = "Erreur lors de la création du suivi: " . $conn->error;
                                }
                                $stmt_suivi->close();
                            }
                        } else {
                            $_SESSION['erreur'] = "Erreur lors de l'ajout du colis: " . $conn->error;
                        }
                        $stmt_insert->close();
                    }
                }
                $stmt_check->close();
            }
        }
    }
}

// ==================== CONTENU CLIENT ====================
$client_content = '';
if ($user_role === 'client') {
    // Récupérer le nombre de notifications non lues
    $sql_notif = "SELECT COUNT(*) as count FROM notifications WHERE client_id = ? AND lu = FALSE";
    $stmt_notif = $conn->prepare($sql_notif);
    $stmt_notif->bind_param("i", $user_id);
    $stmt_notif->execute();
    $result_notif = $stmt_notif->get_result();
    $notif_row = $result_notif->fetch_assoc();
    $notif_count = $notif_row['count'];
    $stmt_notif->close();

    // Récupérer les 3 dernières notifications
    $sql_recent = "SELECT n.*, c.numero_suivi 
                  FROM notifications n 
                  LEFT JOIN colis c ON n.colis_id = c.id_colis 
                  WHERE n.client_id = ? 
                  ORDER BY n.date_creation DESC 
                  LIMIT 3";
    $stmt_recent = $conn->prepare($sql_recent);
    $stmt_recent->bind_param("i", $user_id);
    $stmt_recent->execute();
    $result_recent = $stmt_recent->get_result();
    $recent_notifs = [];
    while ($r = $result_recent->fetch_assoc()) { $recent_notifs[] = $r; }
    $stmt_recent->close();

    // Variables pour la recherche
    $colis_trouve = null;
    $numero_suivi_recherche = '';
    $erreur_suivi = '';

    // Traiter la recherche par numéro de suivi
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['numero_suivi_search'])) {
        $numero_suivi_recherche = htmlspecialchars(trim($_POST['numero_suivi_search']));
        
        if (empty($numero_suivi_recherche)) {
            $erreur_suivi = "Veuillez entrer un numéro de suivi";
        } else {
            $sql_search = "SELECT c.*, s.code_suivi, s.ville_actuelle 
                           FROM colis c 
                           LEFT JOIN suivi s ON c.id_colis = s.id_colis
                           WHERE (c.numero_suivi = ? OR s.code_suivi = ?) AND c.client_id = ?";
            $stmt_search = $conn->prepare($sql_search);
            $stmt_search->bind_param("ssi", $numero_suivi_recherche, $numero_suivi_recherche, $user_id);
            $stmt_search->execute();
            $result_search = $stmt_search->get_result();
            
            if ($result_search->num_rows === 1) {
                $colis_trouve = $result_search->fetch_assoc();
            } else {
                $erreur_suivi = "Aucun colis trouvé avec ce numéro de suivi";
            }
            $stmt_search->close();
        }
    }

    // Récupérer tous les colis du client
    $sql_colis = "SELECT * FROM colis WHERE client_id = ? ORDER BY date_creation DESC";
    $stmt_colis = $conn->prepare($sql_colis);
    $stmt_colis->bind_param("i", $user_id);
    $stmt_colis->execute();
    $result_colis = $stmt_colis->get_result();
    $stmt_colis->close();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - DevoirColis</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4ECDC4;
            --secondary-color: #1A535C;
            --dark-color: #0F3340;
            --text-dark: #494949;
            --text-secondary: #666;
            --light-bg: #f8f9fa;
            --border-radius: 15px;
            --box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar-custom {
            background: linear-gradient(135deg, var(--secondary-color) 0%, var(--dark-color) 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-custom .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
            font-size: 24px;
        }

        .navbar-custom .nav-link {
            color: white !important;
            transition: color 0.3s ease;
        }

        .navbar-custom .nav-link:hover {
            color: var(--primary-color) !important;
        }

        .navbar-welcome {
            color: white;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .navbar-welcome span {
            font-weight: 600;
        }

        .card-dashboard {
            background: white;
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .card-header-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
        }

        .card-header-custom h3 {
            margin: 0;
            font-weight: 700;
            font-size: 20px;
        }

        .card-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 600;
            color: #1A535C;
            margin-bottom: 8px;
        }

        .btn-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 205, 196, 0.4);
            color: white;
        }

        .btn-delete {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 12px;
            cursor: pointer;
        }

        .btn-delete:hover {
            background-color: #c0392b;
        }

        .table-custom {
            margin-bottom: 0;
        }

        .table-custom thead {
            background: #f8f9fa;
        }

        .table-custom th {
            border-bottom: 2px solid var(--primary-color);
            color: #1A535C;
            font-weight: 700;
        }

        .table-custom tbody tr:hover {
            background: #f0f8f7;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 13px;
        }

        .status-en_attente { background-color: #fff3cd; color: #856404; }
        .status-en_transit { background-color: #cfe2ff; color: #084298; }
        .status-livré { background-color: #d1e7dd; color: #0f5132; }

        .info-box {
            background: var(--light-bg);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
        }

        .welcome-title {
            color: white;
            font-weight: 700;
            font-size: 32px;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .subtitle {
            color: #e0e0e0;
            font-size: 16px;
            margin-bottom: 30px;
        }

        .container {
            padding-left: 40px;
            padding-right: 40px;
        }

        .alert {
            border-radius: 10px;
            border-left: 4px solid var(--primary-color);
        }

        .notification-badge {
            position: relative;
            display: inline-block;
            background: #ff4444;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 11px;
            font-weight: 700;
            margin-left: 5px;
            vertical-align: top;
        }

        .notification-item {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }

        .notification-item:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .notification-item.unread {
            background: #f0f8ff;
            border-left-color: #ff4444;
        }

        .notification-title {
            font-weight: 700;
            color: #1A535C;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .notification-message {
            color: #555;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .notification-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            color: #999;
        }

        .badge-unread {
            background: #ff4444;
            color: white;
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 20px;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .container {
                padding-left: 20px;
                padding-right: 20px;
            }

            .welcome-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-box"></i> DevoirColis
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if ($user_role === 'client'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
                                <?php if ($notif_count > 0): ?>
                                    <span class="notification-badge"><?php echo $notif_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="navbar-welcome">
                        <span>
                            <?php if ($user_role === 'admin'): ?>
                                <i class="fas fa-user-shield"></i> Admin - <?php echo htmlspecialchars($user['Prenom']); ?>
                            <?php elseif ($user_role === 'employe'): ?>
                                <i class="fas fa-user-tie"></i> Employé - <?php echo htmlspecialchars($user['Prenom']); ?>
                            <?php else: ?>
                                <i class="fas fa-user"></i> Client - <?php echo htmlspecialchars($user['Prenom']); ?>
                            <?php endif; ?>
                        </span>
                        <a href="logout.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenu Principal -->
    <div class="container my-5">
        <!-- Messages d'alerte -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($erreur)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $erreur; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- ==================== TABLEAU ADMIN ==================== -->
        <?php if ($user_role === 'admin'): ?>
            <h1 class="welcome-title"><i class="fas fa-cog"></i> Espace Admin</h1>
            <p class="subtitle">Gérez les employés et consultez les clients</p>

            <!-- Formulaire Ajouter Employé -->
            <div class="card-dashboard">
                <div class="card-body">
                    <h4 class="mb-4"><i class="fas fa-user-plus"></i> Ajouter un nouvel employé</h4>
                    <form method="POST" action="admin_actions.php">
                        <input type="hidden" name="action" value="add_employe">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" class="form-control" name="nom" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Prénom</label>
                                <input type="text" class="form-control" name="Prenom" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mot de passe par défaut</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="password" name="password" value="<?php echo bin2hex(random_bytes(4)); ?>" readonly>
                                    <button type="button" class="btn btn-outline-secondary" onclick="generatePassword()">
                                        <i class="fas fa-sync"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Matricule (auto-généré)</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="matricule" name="matricule" value="MAT<?php echo date('YmdHis') . rand(1000, 9999); ?>" readonly>
                                    <button type="button" class="btn btn-outline-secondary" onclick="generateMatricule()">
                                        <i class="fas fa-sync"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-custom">
                            <i class="fas fa-save"></i> Ajouter l'employé
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tableau des Employés -->
            <div class="card-dashboard">
                <div class="card-header-custom">
                    <h3><i class="fas fa-briefcase"></i> Gestion des Employés</h3>
                </div>
                <div class="card-body">
                    <?php if ($result_employes && $result_employes->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Email</th>
                                        <th>Matricule</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $result_employes->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($row['Prenom']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['matricule']); ?></strong></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $row['id']; ?>">
                                                    <i class="fas fa-edit"></i> Modifier
                                                </button>
                                                <form method="POST" action="admin_actions.php" style="display:inline;">
                                                    <input type="hidden" name="action" value="delete_employe">
                                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet employé?')">
                                                        <i class="fas fa-trash"></i> Supprimer
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>

                                        <!-- Modal Modification -->
                                        <div class="modal fade" id="editModal<?php echo $row['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); color: white;">
                                                        <h5 class="modal-title"><i class="fas fa-edit"></i> Modifier l'employé</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST" action="admin_actions.php">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="edit_employe">
                                                            <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Nom</label>
                                                                <input type="text" class="form-control" name="nom" value="<?php echo htmlspecialchars($row['nom']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Prénom</label>
                                                                <input type="text" class="form-control" name="Prenom" value="<?php echo htmlspecialchars($row['Prenom']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Email</label>
                                                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($row['email']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Matricule</label>
                                                                <input type="text" class="form-control" name="matricule" value="<?php echo htmlspecialchars($row['matricule']); ?>" readonly>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                            <button type="submit" class="btn btn-custom">
                                                                <i class="fas fa-save"></i> Enregistrer
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Aucun employé pour le moment.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tableau des Clients -->
            <div class="card-dashboard">
                <div class="card-header-custom">
                    <h3><i class="fas fa-users"></i> Liste des Clients</h3>
                </div>
                <div class="card-body">
                    <?php if ($result_clients && $result_clients->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Email</th>
                                        <th>CNIB</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $result_clients->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($row['Prenom']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><?php echo htmlspecialchars($row['numCNIB']); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Aucun client inscrit pour le moment.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <!-- ==================== TABLEAU EMPLOYE ==================== -->
        <?php elseif ($user_role === 'employe'): ?>
            <h1 class="welcome-title"><i class="fas fa-boxes"></i> Gestion des Colis</h1>
            <p class="subtitle">Ajoutez des colis et gérez les livraisons</p>

            <!-- Formulaire Ajouter un Colis -->
            <div class="card-dashboard">
                <div class="card-header-custom">
                    <h3><i class="fas fa-plus-circle"></i> Ajouter un Nouveau Colis</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="dashboard.php">
                        <input type="hidden" name="action" value="add_colis">

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="numCNIB_client" class="form-label">
                                    <i class="fas fa-id-card"></i> Numéro CNIB du Client *
                                </label>
                                <input type="text" class="form-control" id="numCNIB_client" name="numCNIB_client" 
                                       placeholder="Ex: 00000000000" required>
                                <small class="text-muted">Entrez le numéro CNIB du client</small>
                            </div>
                            <div class="col-md-6">
                                <label for="expediteur" class="form-label">
                                    <i class="fas fa-user"></i> Expéditeur *
                                </label>
                                <input type="text" class="form-control" id="expediteur" name="expediteur" 
                                       placeholder="Nom complet de l'expéditeur" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="destinataire" class="form-label">
                                    <i class="fas fa-user-check"></i> Destinataire *
                                </label>
                                <input type="text" class="form-control" id="destinataire" name="destinataire" 
                                       placeholder="Nom complet du destinataire" required>
                            </div>
                            <div class="col-md-6">
                                <label for="poids" class="form-label">
                                    <i class="fas fa-weight"></i> Poids (en kg)
                                </label>
                                <input type="number" class="form-control" id="poids" name="poids" 
                                       placeholder="Ex: 2.5" step="0.1">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">
                                <i class="fas fa-file-alt"></i> Description du Colis
                            </label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Décrivez le contenu du colis..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-custom">
                            <i class="fas fa-save"></i> Ajouter le Colis
                        </button>
                    </form>
                </div>
            </div>

            <!-- Liste des Colis -->
            <div class="card-dashboard">
                <div class="card-header-custom">
                    <h3><i class="fas fa-list"></i> Mes Colis Traités</h3>
                </div>
                <div class="card-body">
                    <?php if ($result_colis && $result_colis->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th>Numéro de Suivi</th>
                                        <th>Client</th>
                                        <th>Expéditeur → Destinataire</th>
                                        <th>Statut</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($colis = $result_colis->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($colis['numero_suivi']); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($colis['Prenom'] . ' ' . $colis['nom']); ?>
                                                <small class="text-muted"><?php echo htmlspecialchars($colis['numCNIB']); ?></small>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php echo htmlspecialchars(substr($colis['expediteur'], 0, 20)); ?><br>
                                                    <i class="fas fa-arrow-down"></i><br>
                                                    <?php echo htmlspecialchars(substr($colis['destinataire'], 0, 20)); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $colis['statut']; ?>">
                                                    <?php 
                                                        $statut_label = [
                                                            'en_attente' => 'En Attente',
                                                            'en_transit' => 'En Transit',
                                                            'livré' => 'Livré'
                                                        ];
                                                        echo isset($statut_label[$colis['statut']]) ? $statut_label[$colis['statut']] : $colis['statut'];
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-custom" data-bs-toggle="modal" data-bs-target="#updateStatusModal<?php echo $colis['id_colis']; ?>">
                                                    <i class="fas fa-edit"></i> Modifier
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Modal pour mise à jour du statut -->
                                        <div class="modal fade" id="updateStatusModal<?php echo $colis['id_colis']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); color: white;">
                                                        <h5 class="modal-title">Mettre à jour le statut</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST" action="dashboard.php">
                                                        <input type="hidden" name="action" value="update_statut">
                                                        <input type="hidden" name="id_colis" value="<?php echo $colis['id_colis']; ?>">
                                                        
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label">Colis</label>
                                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($colis['numero_suivi']); ?>" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Statut actuel</label>
                                                                <input type="text" class="form-control" value="<?php echo $statut_label[$colis['statut']] ?? $colis['statut']; ?>" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Nouveau statut *</label>
                                                                <select class="form-select" name="nouveau_statut" required>
                                                                    <option value="">Sélectionner...</option>
                                                                    <option value="en_attente" <?php echo $colis['statut'] === 'en_attente' ? 'selected' : ''; ?>>En Attente</option>
                                                                    <option value="en_transit" <?php echo $colis['statut'] === 'en_transit' ? 'selected' : ''; ?>>En Transit</option>
                                                                    <option value="livré" <?php echo $colis['statut'] === 'livré' ? 'selected' : ''; ?>>Livré</option>
                                                                </select>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Ville de transition</label>
                                                                <input type="text" class="form-control" name="ville_transition" placeholder="Ex: Lyon">
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                            <button type="submit" class="btn btn-custom">
                                                                <i class="fas fa-save"></i> Mettre à jour
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Aucun colis à gérer pour le moment.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <!-- ==================== TABLEAU CLIENT ==================== -->
        <?php else: ?>
            <h1 class="welcome-title"><i class="fas fa-location-dot"></i> Suivi de vos Colis</h1>
            <p class="subtitle">Entrez votre numéro de suivi pour suivre votre colis en temps réel</p>

            <!-- Formulaire de Recherche -->
            <div class="card-dashboard">
                <div class="card-header-custom">
                    <h3><i class="fas fa-search"></i> Rechercher un Colis</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="dashboard.php">
                        <div class="row">
                            <div class="col-md-9">
                                <label for="numero_suivi_search" class="form-label">Numéro de Suivi</label>
                                <input type="text" class="form-control" id="numero_suivi_search" name="numero_suivi_search" 
                                       placeholder="Ex: SUIVI-ABCD1234-20260220" 
                                       value="<?php echo htmlspecialchars($numero_suivi_recherche); ?>">
                                <small class="text-muted">Le numéro de suivi vous a été remis lors du dépôt du colis</small>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-custom w-100">
                                    <i class="fas fa-search"></i> Rechercher
                                </button>
                            </div>
                        </div>
                    </form>

                    <?php if ($erreur_suivi): ?>
                        <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($erreur_suivi); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section Notifications -->
            <?php if ($notif_count > 0 || count($recent_notifs) > 0): ?>
                <div class="card-dashboard">
                    <div class="card-header-custom">
                        <h3>
                            <i class="fas fa-bell"></i> Notifications Récentes
                            <?php if ($notif_count > 0): ?>
                                <span class="badge-unread"><?php echo $notif_count; ?> nouvelle(s)</span>
                            <?php endif; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($recent_notifs) > 0): ?>
                            <?php foreach ($recent_notifs as $notif): ?>
                                <div class="notification-item <?php echo !$notif['lu'] ? 'unread' : ''; ?>">
                                    <div class="notification-title">
                                        <i class="fas fa-package" style="color: var(--primary-color);"></i>
                                        <?php echo htmlspecialchars($notif['titre']); ?>
                                    </div>
                                    <div class="notification-message">
                                        <?php echo htmlspecialchars($notif['message']); ?>
                                    </div>
                                    <div class="notification-meta">
                                        <div>
                                            <span class="status-badge status-<?php echo $notif['nouveau_statut']; ?>">
                                                <?php 
                                                    $statut_labels = [
                                                        'en_attente' => 'En Attente',
                                                        'en_transit' => 'En Transit',
                                                        'livré' => 'Livré'
                                                    ];
                                                    echo $statut_labels[$notif['nouveau_statut']] ?? $notif['nouveau_statut'];
                                                ?>
                                            </span>
                                            <?php if (!empty($notif['ville_transition'])): ?>
                                                <span style="color: var(--primary-color); font-weight: 600;">
                                                    <i class="fas fa-city"></i> <?php echo htmlspecialchars($notif['ville_transition']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <i class="fas fa-clock"></i> 
                                            <?php echo date('d/m/Y à H:i', strtotime($notif['date_creation'])); ?>
                                        </div>
                                    </div>
                                    <?php if (!empty($notif['numero_suivi'])): ?>
                                        <div style="margin-top: 10px;">
                                            <small style="color: #999;">
                                                <i class="fas fa-barcode"></i> <?php echo htmlspecialchars($notif['numero_suivi']); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="text-center mt-3">
                                <a href="notifications.php" class="btn btn-custom">
                                    <i class="fas fa-eye"></i> Voir toutes les notifications
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Aucune notification pour le moment.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Résultat de la Recherche -->
            <?php if ($colis_trouve): ?>
                <div class="card-dashboard">
                    <div class="card-header-custom">
                        <h3><i class="fas fa-box-open"></i> Détails du Colis</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-box">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Numéro de Suivi</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($colis_trouve['numero_suivi']); ?>" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Statut</label>
                                        <span class="status-badge status-<?php echo $colis_trouve['statut']; ?>">
                                            <?php echo $statut_label[$colis_trouve['statut']] ?? $colis_trouve['statut']; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Liste de tous les colis du client -->
            <div class="card-dashboard">
                <div class="card-header-custom">
                    <h3><i class="fas fa-list"></i> Mes Colis</h3>
                </div>
                <div class="card-body">
                    <?php if ($result_colis && $result_colis->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th>Numéro de Suivi</th>
                                        <th>Expéditeur</th>
                                        <th>Destinataire</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($colis = $result_colis->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($colis['numero_suivi']); ?></td>
                                            <td><?php echo htmlspecialchars($colis['expediteur']); ?></td>
                                            <td><?php echo htmlspecialchars($colis['destinataire']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $colis['statut']; ?>">
                                                    <?php echo $statut_label[$colis['statut']] ?? $colis['statut']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($colis['date_creation'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Vous n'avez aucun colis pour le moment.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php endif; ?>
    </div>

    <script>
        function generateMatricule() {
            const timestamp = new Date().getTime();
            const random = Math.floor(Math.random() * 10000);
            document.getElementById('matricule').value = 'MAT' + timestamp + random;
        }

        function generatePassword() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            let password = '';
            for (let i = 0; i < 12; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('password').value = password;
        }
    </script>
</body>
</html>
<?php
$conn->close();
?>
