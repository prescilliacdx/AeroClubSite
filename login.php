<?php
session_start();

// Connexion à la base de données
require_once 'config/connectionBDD.php';
$pdo = BDD();

// Redirection si déjà connecté
if (isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true) {
    header('Location: index.php');
    exit;
}

// Traitement du formulaire
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = $_POST['user'] ?? '';
    $password = $_POST['mdp'] ?? '';

    // 🔥 récupération user + champ valide
    $stmt = $pdo->prepare("
        SELECT id, Num_Membre, mot_de_passe, role, valide 
        FROM Utilisateurs 
        WHERE login = :identifiant
    ");

    $stmt->execute(['identifiant' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // ❌ utilisateur inexistant
    if (!$user) {
        $error = "Identifiant ou mot de passe incorrect.";
    }

    // ❌ mot de passe incorrect
    elseif (!password_verify($password, $user['mot_de_passe'])) {
        $error = "Identifiant ou mot de passe incorrect.";
    }

    // ❌ compte non validé
    elseif ((int)$user['valide'] !== 1) {
        $error = "Votre compte n'est pas encore activé.";
    }

    // ✅ connexion OK
    else {
        $_SESSION['user_id'] = $user['Num_Membre']; 
        $_SESSION['logged_in'] = true;
        $_SESSION['role'] = $user['role'];

        header('Location: index.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - Aéroclub</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #1f2a36;
            color: #ecf0f1;
        }

        .login-container {
            max-width: 400px;
            margin: 100px auto;
            padding: 2em;
            background-color: #2c3e50;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
        }

        .form-control {
            background-color: #bdc3c7;
            color: #212529;
            border: none;
        }

        .form-control:focus {
            background-color: #d5d8dc;
            box-shadow: 0 0 5px rgba(255,255,255,0.2);
        }

        .btn-primary {
            background-color: #3f51b5;
            border: none;
        }

        .btn-primary:hover {
            background-color: #303f9f;
        }
    </style>
</head>

<body>

<div class="login-container">

    <h2 class="text-center mb-4">Connexion</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger text-center">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label class="form-label">Identifiant</label>
            <input type="text" name="user" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Mot de passe</label>
            <input type="password" name="mdp" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            Se connecter
        </button>

    </form>

</div>

</body>
</html>