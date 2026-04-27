<?php
session_start();
require_once 'config/connectionBDD.php';
$pdo = BDD();

if (!isset($_SESSION['role'])) {
    die("Accès interdit.");
}
if (isset($_SESSION['role'])                            //si on a son rôle
        && (
            $_SESSION['role'] === 'admin' ||                //si il est administrateur
            $_SESSION['role'] === 'président' ||            //le président
            $_SESSION['role'] === 'concepteur'              //un concepteur
        )
    ){
    
    }else {}


$query = $pdo->query("SELECT Num_Membre, Nom, Prenom FROM Membres ORDER BY Nom");
$membres = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Liste - Aéroclub</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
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
        .no-horizontal-padding {
            padding-left: 0px !important;
            padding-right: 0px !important;
        }
    </style>                                                                     <!--fin css (html)-->
</head>
<body class="no-horizontal-padding">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="img/logo.png" alt="Logo" class="img-fluid me-2" style="height: 50px;">
                <span class="fs-5 text-light logo-text">Aéroclub de Merville</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav">

                    <!-- Si NON connecté -->
                    <?php if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])): ?>
                        <li class="nav-item">
                            <a class="nav-link text-light" href="login.php">Se connecter</a>
                        </li>
                    <?php endif; ?>

                    <!-- Si connecté -->
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true): ?>
                        <li class="nav-item">
                            <a class="nav-link text-light" href="deconnexion.php" style="text-shadow: 0 0 1px white;">Se déconnecter</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link text-primary" href="compte.php?id=<?= $_SESSION['user_id'] ?>" style="text-shadow: 0 0 2px blue, 0 0 2px blue;">Mon compte</a>
                        </li>

                        <!-- Bouton Administration -->
                        <?php if (
                            isset($_SESSION['role']) &&
                            (
                                $_SESSION['role'] === 'admin' ||
                                $_SESSION['role'] === 'président' ||
                                $_SESSION['role'] === 'concepteur'
                            )
                        ): ?>
                            <li class="nav-item">
                                <a class="nav-link text-warning" href="admin_membres.php">Consultation des comptes (administrateur)</a>
                            </li>
                        <?php endif; ?>

                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    
    <div class="login-container">
        <h2>Liste des membres</h2>
        <ul>
        <?php foreach ($membres as $m): ?>
            <li>
                <?= htmlspecialchars($m['Nom'].' '.$m['Prenom']) ?> 
                — <a href="compte.php?id=<?= $m['Num_Membre'] ?>">Voir le compte</a>
            </li>
        <?php endforeach; ?>
        </ul>
    </div>
    
</body>
