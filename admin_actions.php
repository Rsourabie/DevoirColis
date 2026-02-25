<?php
session_start();
include "db.php";

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: Page de connexion.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';
    
    // AJOUTER UN EMPLOYÉ
    if ($action === 'add_employe') {
        $nom = htmlspecialchars(trim($_POST['nom'] ?? ''));
        $Prenom = htmlspecialchars(trim($_POST['Prenom'] ?? ''));
        $email = htmlspecialchars(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $matricule = htmlspecialchars(trim($_POST['matricule'] ?? ''));
        
        // Validation
        if (empty($nom) || empty($Prenom) || empty($email) || empty($password) || empty($matricule)) {
            $_SESSION['erreur'] = "Tous les champs sont obligatoires";
            header("Location: dashboard.php");
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['erreur'] = "Email invalide";
            header("Location: dashboard.php");
            exit;
        }
        
        // Vérifier que l'email n'existe pas
        $sql_check_email = "SELECT id FROM users WHERE email = ?";
        $stmt_check = $conn->prepare($sql_check_email);
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        
        if ($stmt_check->get_result()->num_rows > 0) {
            $_SESSION['erreur'] = "Cet email est déjà utilisé";
            header("Location: dashboard.php");
            exit;
        }
        $stmt_check->close();
        
        // Vérifier que le matricule n'existe pas
        $sql_check_matric = "SELECT id FROM users WHERE matricule = ?";
        $stmt_check2 = $conn->prepare($sql_check_matric);
        $stmt_check2->bind_param("s", $matricule);
        $stmt_check2->execute();
        
        if ($stmt_check2->get_result()->num_rows > 0) {
            $_SESSION['erreur'] = "Ce matricule existe déjà";
            header("Location: dashboard.php");
            exit;
        }
        $stmt_check2->close();
        
        // Hasher le mot de passe par défaut
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insérer l'employé AVEC mot de passe par défaut et EMAIL
        $sql_insert = "INSERT INTO users(nom, Prenom, email, password, role, matricule) VALUES (?, ?, ?, ?, 'employe', ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        
        if (!$stmt_insert) {
            $_SESSION['erreur'] = "Erreur du serveur: " . $conn->error;
            header("Location: dashboard.php");
            exit;
        }
        
        $stmt_insert->bind_param("sssss", $nom, $Prenom, $email, $password_hash, $matricule);
        
        if ($stmt_insert->execute()) {
            $_SESSION['success'] = " Employé créé avec succès!<br>
                                    <strong>Matricule:</strong> $matricule<br>
                                    <strong>Email:</strong> $email<br>
                                    <strong>Password temporaire:</strong> $password<br>
                                    <strong>À partager avec l'employé</strong><br>
                                    (L'employé pourra modifier son mot de passe lors de l'inscription)";
            $stmt_insert->close();
            header("Location: dashboard.php");
            exit;
        } else {
            $_SESSION['erreur'] = "Erreur lors de l'ajout: " . $conn->error;
            $stmt_insert->close();
            header("Location: dashboard.php");
            exit;
        }
    }
    
    // MODIFIER UN EMPLOYÉ
    elseif ($action === 'edit_employe') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $nom = htmlspecialchars(trim($_POST['nom'] ?? ''));
        $Prenom = htmlspecialchars(trim($_POST['Prenom'] ?? ''));
        $email = htmlspecialchars(trim($_POST['email'] ?? ''));
        
        // Validation
        if ($user_id <= 0 || empty($nom) || empty($Prenom) || empty($email)) {
            $_SESSION['erreur'] = "Tous les champs sont obligatoires";
            header("Location: dashboard.php");
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['erreur'] = "Email invalide";
            header("Location: dashboard.php");
            exit;
        }
        
        // Vérifier que c'est bien un employé
        $sql_check = "SELECT email, role FROM users WHERE id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($result->num_rows === 0) {
            $_SESSION['erreur'] = "Employé introuvable";
            header("Location: dashboard.php");
            exit;
        }
        
        $employe_data = $result->fetch_assoc();
        if ($employe_data['role'] !== 'employe') {
            $_SESSION['erreur'] = "Cet utilisateur n'est pas un employé";
            header("Location: dashboard.php");
            exit;
        }
        $stmt_check->close();
        
        // Vérifier que le nouvel email n'existe pas (sauf celui de l'employé actuel)
        if ($email !== $employe_data['email']) {
            $sql_check_email = "SELECT id FROM users WHERE email = ?";
            $stmt_check_email = $conn->prepare($sql_check_email);
            $stmt_check_email->bind_param("s", $email);
            $stmt_check_email->execute();
            
            if ($stmt_check_email->get_result()->num_rows > 0) {
                $_SESSION['erreur'] = "Cet email est déjà utilisé";
                header("Location: dashboard.php");
                exit;
            }
            $stmt_check_email->close();
        }
        
        // Mettre à jour l'employé
        $sql_update = "UPDATE users SET nom = ?, Prenom = ?, email = ? WHERE id = ? AND role = 'employe'";
        $stmt_update = $conn->prepare($sql_update);
        
        if (!$stmt_update) {
            $_SESSION['erreur'] = "Erreur du serveur: " . $conn->error;
            header("Location: dashboard.php");
            exit;
        }
        
        $stmt_update->bind_param("sssi", $nom, $Prenom, $email, $user_id);
        
        if ($stmt_update->execute()) {
            $_SESSION['success'] = "✓ Employé modifié avec succès!";
            $stmt_update->close();
            header("Location: dashboard.php");
            exit;
        } else {
            $_SESSION['erreur'] = "Erreur lors de la modification: " . $conn->error;
            $stmt_update->close();
            header("Location: dashboard.php");
            exit;
        }
    }
    
    // SUPPRIMER UN EMPLOYÉ
    elseif ($action === 'delete_employe') {
        $user_id = intval($_POST['user_id'] ?? 0);
        
        if ($user_id <= 0) {
            $_SESSION['erreur'] = "ID invalide";
            header("Location: dashboard.php");
            exit;
        }
        
        // Vérifier que c'est bien un employé
        $sql_check = "SELECT role FROM users WHERE id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($result->num_rows === 0 || $result->fetch_assoc()['role'] !== 'employe') {
            $_SESSION['erreur'] = "Employé introuvable";
            header("Location: dashboard.php");
            exit;
        }
        $stmt_check->close();
        
        // 1. Supprimer d'abord le suivi associé aux colis de cet employé
        $sql_delete_suivi = "DELETE FROM suivi WHERE id_colis IN (SELECT id_colis FROM colis WHERE employe_id = ?)";
        $stmt_delete_suivi = $conn->prepare($sql_delete_suivi);
        $stmt_delete_suivi->bind_param("i", $user_id);
        
        if (!$stmt_delete_suivi->execute()) {
            $_SESSION['erreur'] = "Erreur lors de la suppression du suivi: " . $conn->error;
            $stmt_delete_suivi->close();
            header("Location: dashboard.php");
            exit;
        }
        $stmt_delete_suivi->close();
        
        // 2. Supprimer les colis associés à cet employé
        $sql_delete_colis = "DELETE FROM colis WHERE employe_id = ?";
        $stmt_delete_colis = $conn->prepare($sql_delete_colis);
        $stmt_delete_colis->bind_param("i", $user_id);
        
        if (!$stmt_delete_colis->execute()) {
            $_SESSION['erreur'] = "Erreur lors de la suppression des colis: " . $conn->error;
            $stmt_delete_colis->close();
            header("Location: dashboard.php");
            exit;
        }
        $stmt_delete_colis->close();
        
        // 3. Supprimer les notifications associées aux colis supprimés
        $sql_delete_notif = "DELETE FROM notifications WHERE colis_id NOT IN (SELECT id_colis FROM colis) AND client_id IN (SELECT id FROM users WHERE id = ?)";
        $stmt_delete_notif = $conn->prepare($sql_delete_notif);
        $stmt_delete_notif->bind_param("i", $user_id);
        $stmt_delete_notif->execute();
        $stmt_delete_notif->close();
        
        // 4. Finalement, supprimer l'employé
        $sql_delete = "DELETE FROM users WHERE id = ? AND role = 'employe'";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $user_id);
        
        if ($stmt_delete->execute()) {
            $_SESSION['success'] = "✓ Employé et ses colis supprimés avec succès!";
            $stmt_delete->close();
            header("Location: dashboard.php");
            exit;
        } else {
            $_SESSION['erreur'] = "Erreur lors de la suppression: " . $conn->error;
            $stmt_delete->close();
            header("Location: dashboard.php");
            exit;
        }
    }
}

$conn->close();
header("Location: dashboard.php");
exit;
?>
