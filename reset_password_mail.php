<?php
session_start();
include "db.php";

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars(trim($_POST["email"]));
    
    // Validation
    if (empty($email)) {
        $_SESSION['erreur'] = "Veuillez entrer votre email";
        header("Location: forgot_password.php");
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['erreur'] = "Email invalide";
        header("Location: forgot_password.php");
        exit;
    }
    
    // Vérifier si l'email existe
    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        $_SESSION['erreur'] = "Erreur du serveur";
        header("Location: forgot_password.php");
        exit;
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Sécurité : Ne pas révéler si l'email existe ou non
        $_SESSION['success'] = "Si ce compte existe, un email de réinitialisation sera envoyé";
        header("Location: forgot_password.php");
        exit;
    }
    
    $row = $result->fetch_assoc();
    $user_id = $row['id'];
    
    // Générer un code de réinitialisation aléatoire et sécurisé
    $reset_code = bin2hex(random_bytes(32)); // Code de 64 caractères
    $reset_expire = date('Y-m-d H:i:s', strtotime('+2 hours')); // Valide 2 heures
    
    // Sauvegarder le code en base de données
    $sql_update = "UPDATE users SET reset_code = ?, reset_expire = ? WHERE id = ?";
    $stmt_update = $conn->prepare($sql_update);
    
    if (!$stmt_update) {
        $_SESSION['erreur'] = "Erreur du serveur";
        header("Location: forgot_password.php");
        exit;
    }
    
    $stmt_update->bind_param("ssi", $reset_code, $reset_expire, $user_id);
    
    if ($stmt_update->execute()) {
        // Créer le lien de réinitialisation
        $reset_link = "http://localhost/DevoirColis/reset_password.php?code=" . $reset_code;
        
        // Contenu de l'email
        $subject = "Réinitialisation de votre mot de passe - DevoirColis";
        $message = "
        <html>
            <body style='font-family: Arial, sans-serif;'>
                <h2 style='color: #1A535C;'>Réinitialisation de mot de passe</h2>
                <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>
                <p>Cliquez sur le lien ci-dessous pour réinitialiser votre mot de passe :</p>
                <p><a href='" . $reset_link . "' style='background-color: #4ECDC4; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Réinitialiser mon mot de passe</a></p>
                <p><strong>Ce lien expire dans 2 heures.</strong></p>
                <p>Si vous n'avez pas demandé cette réinitialisation, ignorez cet email.</p>
                <hr>
                <p style='color: #999; font-size: 12px;'>Cet email a été généré automatiquement, veuillez ne pas y répondre.</p>
            </body>
        </html>";
        
        // Headers pour envoyer un email HTML
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
        
        // Envoyer l'email
        if (mail($email, $subject, $message, $headers)) {
            $_SESSION['success'] = "Un email de réinitialisation a été envoyé. Veuillez vérifier votre inbox.";
            header("Location: forgot_password.php");
            exit;
        } else {
            $_SESSION['erreur'] = "Erreur lors de l'envoi de l'email. Veuillez réessayer.";
            header("Location: forgot_password.php");
            exit;
        }
    } else {
        $_SESSION['erreur'] = "Erreur lors de la sauvegarde du code";
        header("Location: forgot_password.php");
        exit;
    }
    
    $stmt->close();
    $stmt_update->close();
}

$conn->close();
?>
