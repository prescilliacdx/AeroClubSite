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

    // CORRECTION 1 : Inclure 'Num_Membre' dans la sélection
    $stmt = $pdo->prepare("SELECT id, Num_Membre, mot_de_passe, role FROM Utilisateurs WHERE login = :identifiant");
    $stmt->execute(['identifiant' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Vérification du mot de passe haché
    if ($user && password_verify($password, $user['mot_de_passe'])) {
        // CORRECTION 2 : Stocker le Num_Membre sous la clé 'user_id' 
        // puisque c'est celle que 'compte.php' utilise pour la requête.
        $_SESSION['user_id'] = $user['Num_Membre']; 
        $_SESSION['logged_in'] = true;
        $_SESSION['role'] = $user['role'];
        
        // La ligne $_SESSION['num_membre'] est redondante si vous stockez l'ID membre dans 'user_id'
        
        header('Location: index.php');

        exit;
    } else {
        $error = 'Identifiant ou mot de passe incorrect.';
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
        body {                                                                     /*css*/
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
            background-color: #34495e;
            color: #ecf0f1;
        }
        .form-control::placeholder {
            color: #bdc3c7;
        }
        .btn-primary {
            background-color: #3f51b5;
            border: none;
        }

        .btn-primary:hover {
            background-color: #303f9f;
        }
        .form-control {
            background-color: #bdc3c7;
            color: #212529;
            border: none;
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        .form-control:hover,
        .form-control:focus {
            background-color: #d5d8dc;
            box-shadow: 0 0 5px rgba(255, 255, 255, 0.2);
            outline: none;
        }

        .form-control::placeholder {
            color: #7f8c8d;
        }

        a.text-warning {
            text-decoration: none;
            transition: color 0.3s ease, text-shadow 0.3s ease;
        }

        a.text-warning:hover {
            color: #f1c40f;
            text-shadow: 0 0 5px rgba(241, 196, 15, 0.6);
        }
        .nav-link {
            transition: color 0.3s ease, text-shadow 0.3s ease;
        }

        .nav-link:hover {
            color: #f1c40f !important; /* jaune chaud */
            text-shadow: 0 0 5px rgba(241, 196, 15, 0.6);
        }
    </style>
</head>
<body>

    <div class="login-container">
        <h2 class="text-center mb-4">Connexion</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="user" class="form-label">Identifiant</label>
                <input type="text" class="form-control" id="user" name="user" placeholder="Votre identifiant" required>
            </div>
            <div class="mb-3">
                <label for="mdp" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="mdp" name="mdp" placeholder="Votre mot de passe" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Se connecter</button>
        </form>

        <div class="text-center mt-3">
            <a href="index.php" class="text-warning">← Retour à l'accueil</a>
        </div>
    </div>

    <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
