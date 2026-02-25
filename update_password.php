<?php
session_start();

// Nettoyer les messages de connexion (ne doivent pas s'afficher ici)
if (isset($_SESSION['erreur'])) unset($_SESSION['erreur']);
if (isset($_SESSION['success'])) unset($_SESSION['success']);

include "db.php";

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $reset_code = isset($_POST['reset_code']) ? htmlspecialchars($_POST['reset_code']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Validation
    if (empty($user_id) || empty($reset_code) || empty($password) || empty($confirm_password)) {
        $_SESSION['erreur'] = "Données manquantes";
        header("Location: forgot_password.php");
        exit;
    }
    
    // Vérifier que les mots de passe correspondent
    if ($password !== $confirm_password) {
        $_SESSION['erreur'] = "Les mots de passe ne correspondent pas";
        header("Location: reset_password.php?code=" . $reset_code);
        exit;
    }
    
    // Valider la force du mot de passe
    if (strlen($password) < 8) {
        $_SESSION['erreur'] = "Le mot de passe doit contenir au moins 8 caractères";
        header("Location: reset_password.php?code=" . $reset_code);
        exit;
    }
    
    // Vérifier le code de réinitialisation
    $sql_check = "SELECT id FROM users WHERE id = ? AND reset_code = ? AND reset_expire > NOW()";
    $stmt_check = $conn->prepare($sql_check);
    
    if (!$stmt_check) {
        $_SESSION['erreur'] = "Erreur du serveur";
        header("Location: reset_password.php?code=" . $reset_code);
        exit;
    }
    
    $stmt_check->bind_param("is", $user_id, $reset_code);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['erreur'] = "Code de réinitialisation invalide ou expiré";
        header("Location: forgot_password.php");
        exit;
    }
    
    $stmt_check->close();
    
    // Hasher le nouveau mot de passe
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Mettre à jour le mot de passe et supprimer le code de réinitialisation
    $sql_update = "UPDATE users SET password = ?, reset_code = NULL, reset_expire = NULL WHERE id = ?";
    $stmt_update = $conn->prepare($sql_update);
    
    if (!$stmt_update) {
        $_SESSION['erreur'] = "Erreur du serveur";
        header("Location: reset_password.php?code=" . $reset_code);
        exit;
    }
    
    $stmt_update->bind_param("si", $password_hash, $user_id);
    
    if ($stmt_update->execute()) {
        $_SESSION['success'] = "Mot de passe réinitialisé avec succès! Vous pouvez maintenant vous connecter.";
        header("Location: Page de connexion.php");
        exit;
    } else {
        $_SESSION['erreur'] = "Erreur lors de la mise à jour du mot de passe";
        header("Location: reset_password.php?code=" . $reset_code);
        exit;
    }
    
    $stmt_update->close();
}

$conn->close();
?>
