<?php
session_start();
include "db.php"; // Récupère le fichier db.php

if($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Vérifier si c'est une connexion ou une inscription
    if (isset($_POST["email"]) && isset($_POST["password"]) && !isset($_POST["nom"])) {
        // TRAITEMENT DE LA CONNEXION
        $email = htmlspecialchars(trim($_POST["email"]));
        $password = $_POST["password"];
        
        // Validation
        if (empty($email) || empty($password)) {
            $_SESSION['erreur'] = "Veuillez remplir tous les champs";
            header("Location: Page de connexion.php");
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['erreur'] = "Email invalide";
            header("Location: Page de connexion.php");
            exit;
        }
        
        // Rechercher l'utilisateur dans la base de données
        $sql = "SELECT id, Prenom, email, password, role FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            $_SESSION['erreur'] = "Erreur du serveur";
            header("Location: Page de connexion.php");
            exit;
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            
            // Vérifier le mot de passe
            if (password_verify($password, $row['password'])) {
                // Connexion réussie
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['Prenom'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_role'] = $row['role'];
                
                $_SESSION['success'] = "Connexion réussie! Bienvenue " . htmlspecialchars($row['Prenom']);
                
                // Redirection selon le rôle
                if ($row['role'] === 'admin') {
                    header("Location: PageAdmin.php");
                } elseif ($row['role'] === 'employe') {
                    header("Location: PageEmploye.php");
                } else {
                    header("Location: suivi_colis.php");
                }
                exit;
            } else {
                $_SESSION['erreur'] = "Email ou mot de passe incorrect";
                header("Location: Page de connexion.php");
                exit;
            }
        } else {
            $_SESSION['erreur'] = "Email ou mot de passe incorrect";
            header("Location: Page de connexion.php");
            exit;
        }
        
        $stmt->close();
        
    } else if (isset($_POST["nom"]) && isset($_POST["Prenom"]) && isset($_POST["email"])) {
        // TRAITEMENT DE L'INSCRIPTION
        $nom = htmlspecialchars(trim($_POST["nom"]));
        $Prenom = htmlspecialchars(trim($_POST["Prenom"]));
        $email = htmlspecialchars(trim($_POST["email"]));
        $password = isset($_POST["password"]) ? $_POST["password"] : "";
        $role = htmlspecialchars(trim($_POST["role"] ?? ""));
        $numCNIB = htmlspecialchars(trim($_POST["numCNIB"] ?? ""));
        $matricule = htmlspecialchars(trim($_POST["matricule"] ?? ""));
        
        // Validation des champs obligatoires
        if (empty($nom) || empty($Prenom) || empty($email) || empty($password) || empty($role)) {
            $_SESSION['erreur'] = "Veuillez remplir tous les champs obligatoires";
            header("Location: inscription.php");
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['erreur'] = "Email invalide";
            header("Location: inscription.php");
            exit;
        }
        
        // Validation de la force du mot de passe
        if (strlen($password) < 8) {
            $_SESSION['erreur'] = "Le mot de passe doit contenir au moins 8 caractères";
            header("Location: inscription.php");
            exit;
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $_SESSION['erreur'] = "Le mot de passe doit contenir au moins une lettre majuscule";
            header("Location: inscription.php");
            exit;
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $_SESSION['erreur'] = "Le mot de passe doit contenir au moins un chiffre";
            header("Location: inscription.php");
            exit;
        }
        
        if (!preg_match('/[@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) {
            $_SESSION['erreur'] = "Le mot de passe doit contenir au moins un caractère spécial (@#$%)";
            header("Location: inscription.php");
            exit;
        }
        
        // Validation des champs conditionnels
        if ($role === 'client' && empty($numCNIB)) {
            $_SESSION['erreur'] = "Veuillez entrer votre numéro CNIB";
            header("Location: inscription.php");
            exit;
        }
        
        if ($role === 'employe' && empty($matricule)) {
            $_SESSION['erreur'] = "Veuillez entrer votre matricule";
            header("Location: inscription.php");
            exit;
        }
        
        // Vérifier si l'email existe déjà (mais PAS pour les employés qui font leur inscription)
        if ($role !== 'employe') {
            $sql_check = "SELECT id FROM users WHERE email = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("s", $email);
            $stmt_check->execute();
            
            if ($stmt_check->get_result()->num_rows > 0) {
                $_SESSION['erreur'] = "Cet email est déjà utilisé";
                header("Location: inscription.php");
                exit;
            }
            
            $stmt_check->close();
        }
        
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
        

        // Hasher le mot de passe
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Si employé: UPDATE au lieu d'INSERT
        if ($role === 'employe') {
            $sql_update = "UPDATE users SET email = ?, password = ?, Prenom = ? WHERE matricule = ? AND role = 'employe'";
            $stmt_update = $conn->prepare($sql_update);
            
            if (!$stmt_update) {
                $_SESSION['erreur'] = "Erreur du serveur: " . $conn->error;
                header("Location: inscription.php");
                exit;
            }
            
            $stmt_update->bind_param("ssss", $email, $password_hash, $Prenom, $matricule);
            
            if ($stmt_update->execute()) {
                $_SESSION['success'] = "Inscription réussie! Vous pouvez maintenant vous connecter avec votre email et mot de passe.";
                header("Location: Page de connexion.php");
                exit;
            } else {
                $_SESSION['erreur'] = "Erreur lors de l'inscription: " . $conn->error;
                header("Location: inscription.php");
                exit;
            }
            $stmt_update->close();
        } 
        // SINON: INSERT pour client et admin
        else {
            $sql_insert = "INSERT INTO users(nom, Prenom, email, password, role, numCNIB, matricule) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            
            if (!$stmt_insert) {
                $_SESSION['erreur'] = "Erreur du serveur: " . $conn->error;
                header("Location: inscription.php");
                exit;
            }
            
            $stmt_insert->bind_param("sssssss", $nom, $Prenom, $email, $password_hash, $role, $numCNIB, $matricule);
            
            if ($stmt_insert->execute()) {
                $_SESSION['success'] = "Inscription réussie! Vous pouvez maintenant vous connecter.";
                header("Location: Page de connexion.php");
                exit;
            } else {
                $_SESSION['erreur'] = "Erreur lors de l'inscription: " . $conn->error;
                header("Location: inscription.php");
                exit;
            }
            
            $stmt_insert->close();
        }
    }
}

$conn->close();
?>