<?php
session_start();

// Vérifier si l'utilisateur est connecté ET est client
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: Page de connexion.php");
    exit;
}

// Nettoyer les messages de connexion (ne doivent pas s'afficher ici)
if (isset($_SESSION['erreur'])) unset($_SESSION['erreur']);
if (isset($_SESSION['success'])) unset($_SESSION['success']);

include "db.php";

// Récupérer les informations de l'utilisateur
$user_id = $_SESSION['user_id'];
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

// TRAITER LE MARQUAGE COMME LU
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'mark_as_read') {
    $notif_id = htmlspecialchars(trim($_POST['notif_id'] ?? ''));
    
    if (!empty($notif_id)) {
        // Vérifier que cette notification appartient à ce client
        $sql_check = "SELECT id_notification FROM notifications WHERE id_notification = ? AND client_id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("ii", $notif_id, $user_id);
        $stmt_check->execute();
        
        if ($stmt_check->get_result()->num_rows > 0) {
            $stmt_check->close();
            
            // Marquer comme lu
            $sql_update = "UPDATE notifications SET lu = TRUE WHERE id_notification = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("i", $notif_id);
            $stmt_update->execute();
            $stmt_update->close();
        }
    }
}

// Récupérer le nombre de notifications non lues
$sql_count = "SELECT COUNT(*) as count FROM notifications WHERE client_id = ? AND lu = FALSE";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param("i", $user_id);
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$count_row = $result_count->fetch_assoc();
$notif_non_lues = $count_row['count'];
$stmt_count->close();

// Récupérer les notifications non lues
$sql_notif_unread = "SELECT n.*, c.numero_suivi 
                     FROM notifications n 
                     JOIN colis c ON n.colis_id = c.id_colis 
                     WHERE n.client_id = ? AND n.lu = FALSE 
                     ORDER BY n.date_creation DESC";
$stmt_unread = $conn->prepare($sql_notif_unread);
$stmt_unread->bind_param("i", $user_id);
$stmt_unread->execute();
$result_unread = $stmt_unread->get_result();
$stmt_unread->close();

// Récupérer toutes les notifications (lues et non lues)
$sql_notif_all = "SELECT n.*, c.numero_suivi 
                  FROM notifications n 
                  JOIN colis c ON n.colis_id = c.id_colis 
                  WHERE n.client_id = ? 
                  ORDER BY n.date_creation DESC 
                  LIMIT 50";
$stmt_all = $conn->prepare($sql_notif_all);
$stmt_all->bind_param("i", $user_id);
$stmt_all->execute();
$result_all = $stmt_all->get_result();
$stmt_all->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - DevoirColis</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4ECDC4;
            --secondary-color: #1A535C;
            --dark-color: #0F3340;
        }

        body {
            background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar-custom {
            background: linear-gradient(135deg, #1A535C 0%, #0F3340 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-custom .navbar-brand {
            font-weight: 700;
            color: #4ECDC4 !important;
            font-size: 24px;
        }

        .navbar-custom .nav-link {
            color: white !important;
            transition: color 0.3s ease;
        }

        .navbar-custom .nav-link:hover {
            color: #4ECDC4 !important;
        }

        .card-client {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .card-header-custom {
            background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
            color: white;
            padding: 20px;
            border-radius: 15px 15px 0 0;
        }

        .card-header-custom h3 {
            margin: 0;
            font-weight: 700;
            font-size: 20px;
        }

        .card-body {
            padding: 30px;
        }

        .notification-item {
            background: #f8f9fa;
            border-left: 4px solid #4ECDC4;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .notification-item.unread {
            background: #e7f8f7;
            border-left-color: #4ECDC4;
            box-shadow: 0 2px 8px rgba(78, 205, 196, 0.2);
        }

        .notification-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .notification-title {
            font-weight: 700;
            color: #1A535C;
            margin-bottom: 8px;
            font-size: 16px;
        }

        .notification-message {
            color: #555;
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .notification-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            font-size: 12px;
            color: #999;
        }

        .notification-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 600;
            margin-right: 10px;
        }

        .status-en_transit {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .status-livré {
            background-color: #d4edda;
            color: #155724;
        }

        .status-en_attente {
            background-color: #fff3cd;
            color: #856404;
        }

        .badge-unread {
            background: #4ECDC4;
            color: white;
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 20px;
            font-weight: 700;
        }

        .welcome-title {
            color: #1A535C;
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #666;
            font-size: 16px;
            margin-bottom: 30px;
        }

        .container {
            padding-left: 40px;
            padding-right: 40px;
        }

        .btn-custom {
            background: linear-gradient(135deg, #4ECDC4 0%, #1A535C 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 205, 196, 0.4);
            color: white;
        }

        .btn-back {
            background: #6c757d;
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn-back:hover {
            background: #5a6268;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 64px;
            color: #ccc;
            margin-bottom: 20px;
            display: block;
        }

        .empty-state h3 {
            color: #999;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #bbb;
        }

        .notification-icon {
            font-size: 20px;
            margin-right: 10px;
        }

        @media (max-width: 768px) {
            .container {
                padding-left: 20px;
                padding-right: 20px;
            }

            .welcome-title {
                font-size: 24px;
            }

            .card-body {
                padding: 20px;
            }

            .notification-meta {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="PageClient.php">
                <i class="fas fa-bell"></i> DevoirColis - Notifications
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenu Principal -->
    <div class="container my-5">
        <h1 class="welcome-title"><i class="fas fa-bell"></i> Vos Notifications</h1>
        <p class="subtitle">Suivez les mises à jour de vos colis</p>

        <!-- Badge de notifications non lues -->
        <?php if ($notif_non_lues > 0): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle"></i>
                Vous avez <strong><?php echo $notif_non_lues; ?></strong> nouvelle(s) notification(s)!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Notifications Non Lues -->
        <?php if ($result_unread && $result_unread->num_rows > 0): ?>
            <div class="card-client">
                <div class="card-header-custom">
                    <h3>
                        <i class="fas fa-star"></i> Nouvelles Notifications 
                        <span class="badge-unread"><?php echo $notif_non_lues; ?> nouveau(x)</span>
                    </h3>
                </div>
                <div class="card-body">
                    <?php 
                    $result_unread->data_seek(0);
                    while ($notif = $result_unread->fetch_assoc()): 
                    ?>
                        <div class="notification-item unread">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="notification-title">
                                    <i class="notification-icon fas fa-package" style="color: #4ECDC4;"></i>
                                    <?php echo htmlspecialchars($notif['titre']); ?>
                                </div>
                                <form method="POST" action="notifications.php" style="display: inline;">
                                    <input type="hidden" name="action" value="mark_as_read">
                                    <input type="hidden" name="notif_id" value="<?php echo $notif['id_notification']; ?>">
                                    <button type="submit" class="btn-custom" style="padding: 5px 12px; font-size: 12px;">
                                        <i class="fas fa-check"></i> Lu
                                    </button>
                                </form>
                            </div>

                            <div class="notification-message">
                                <strong><?php echo htmlspecialchars($notif['message']); ?></strong>
                            </div>

                            <div class="notification-meta">
                                <div>
                                    <span class="notification-badge status-<?php echo $notif['nouveau_statut']; ?>">
                                        <i class="fas fa-arrow-right"></i> 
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
                                        <span style="color: #4ECDC4; font-weight: 600;">
                                            <i class="fas fa-city"></i> <?php echo htmlspecialchars($notif['ville_transition']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <i class="fas fa-clock"></i> 
                                    <?php echo date('d/m/Y à H:i', strtotime($notif['date_creation'])); ?>
                                </div>
                            </div>

                            <div style="margin-top: 10px;">
                                <small style="color: #999;">
                                    <i class="fas fa-barcode"></i> <?php echo htmlspecialchars(substr($notif['numero_suivi'], 0, 30)); ?>...
                                </small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Toutes les Notifications -->
        <div class="card-client">
            <div class="card-header-custom">
                <h3>
                    <i class="fas fa-history"></i> Historique des Notifications
                </h3>
            </div>
            <div class="card-body">
                <?php if ($result_all && $result_all->num_rows > 0): ?>
                    <?php while ($notif = $result_all->fetch_assoc()): ?>
                        <div class="notification-item <?php echo !$notif['lu'] ? 'unread' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="notification-title">
                                    <i class="notification-icon fas fa-package" style="color: <?php echo $notif['lu'] ? '#999' : '#4ECDC4'; ?>;"></i>
                                    <?php echo htmlspecialchars($notif['titre']); ?>
                                    <?php if ($notif['lu']): ?>
                                        <i class="fas fa-check" style="color: #27ae60; margin-left: 10px;"></i>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="notification-message">
                                <?php echo htmlspecialchars($notif['message']); ?>
                            </div>

                            <div class="notification-meta">
                                <div>
                                    <span class="notification-badge status-<?php echo $notif['nouveau_statut']; ?>">
                                        <i class="fas fa-arrow-right"></i> 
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
                                        <span style="color: #4ECDC4; font-weight: 600;">
                                            <i class="fas fa-city"></i> <?php echo htmlspecialchars($notif['ville_transition']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <i class="fas fa-clock"></i> 
                                    <?php echo date('d/m/Y à H:i', strtotime($notif['date_creation'])); ?>
                                </div>
                            </div>

                            <div style="margin-top: 10px;">
                                <small style="color: #999;">
                                    <i class="fas fa-barcode"></i> <?php echo htmlspecialchars(substr($notif['numero_suivi'], 0, 30)); ?>...
                                </small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Aucune notification</h3>
                        <p>Vous n'avez pas encore de notifications</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer style="color: white; text-align: center; padding: 20px; margin-top: 50px;">
        <p>&copy; 2026 DevoirColis. Tous droits réservés.</p>
    </footer>
</body>
</html>

<?php $conn->close(); ?>
