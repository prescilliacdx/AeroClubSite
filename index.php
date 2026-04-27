<?php
session_start();
require_once 'config/connectionBDD.php';

$pdo = BDD();

$avions = countAvions($pdo);
$instructeurs = countInstructeurs($pdo);

//Déconnecter la base de données
$pdo = null;
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Aéroclub de Merville</title>
        <link rel="icon" type="image/png" href="img/logo.png">
        <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">

        <style>
            html, body {                                                                     /*css*/
                background-color: #212529;
                margin: 0;
                padding: 0;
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
    
    <body class="d-flex flex-column min-vh-100">
        
        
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

                        

                        <?php if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])): ?>
                            <li class="nav-item">
                                <a class="nav-link text-light" href="login.php">Se connecter</a>
                            </li>
                        <?php endif; ?>

                            

                        <?php if (isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true): ?>
                            <li class="nav-item">
                                <a class="nav-link text-light" href="deconnexion.php" style="text-shadow: 0 0 1px white;">Se déconnecter</a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link text-primary" href="compte.php?id=<?= $_SESSION['user_id'] ?>" style="text-shadow: 0 0 2px blue, 0 0 2px blue;">Mon compte</a>
                            </li>

                            

                            <?php
                                if (
                                        isset($_SESSION['role']) &&
                                        (
                                        $_SESSION['role'] === 'admin' ||
                                        $_SESSION['role'] === 'président' ||
                                        $_SESSION['role'] === 'concepteur'
                                        )
                                ):
                            ?>
                                <li class="nav-item">
                                    <a class="nav-link text-warning" href="admin_membres.php">Consultation des comptes (administrateur)</a>
                                </li>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>

        
        
        <section class="accueil d-flex justify-content-center align-items-center">
            <div class="container">
                <div class="row">
                    <main class="col-lg-7 text-white p-4"> 
                        <h2 class="border-bottom pb-2 mb-3 fs-3">✈️ Bienvenue à l'Aéroclub de Merville</h2>
                        <p>Depuis 1982, l'Aéroclub de Merville vous accueille sur son site historique,
                            une véritable place forte pour partager la passion de l'aviation.
                            <br>Que vous rêviez d'obtenir votre Brevet de Pilote Privé (PPL), de faire un Vol d'Initiation d'un réalisme saisissant
                            ou d'un vol de découverte en ULM (Ultra-Léger Motorisé) pour des sensations différentes,
                            nous offrons un cadre unique pour l'apprentissage, le loisir et la découverte.
                            <br>Notre équipe d'instructeurs qualifiés et de bénévoles est là pour vous accompagner,
                            en utilisant une flotte moderne et diversifiée.
                            <br>Envolez-vous avec nous et découvrez la beauté de la région vue du ciel !</p>
                    </main>

                    
                    <div class="right-column col-lg-5 d-flex flex-column"> 
                        <article class="pub p-3 flex-grow-1 mb-3"> 
                            <div class="text-center">
                                <h4 class="text-light fw-bold mb-1 fs-4">🎁 Idée Cadeau Parfaite !</h4>
                                <p class="text-warning mb-2 fs-6">Offrez un moment inoubliable avec les leçons privées.</p>
                            </div>
                        </article>

                        <aside class="text-white p-4 flex-grow-1"> 
                            <h5 class="mb-3">Informations Pratiques</h5> 
                            <p>
                                <span>Flotte :</span> <?php echo $avions; ?> appareils<br>
                                <span>Instructeurs :</span> <?php echo $instructeurs; ?> instructeurs qualifiés<br>
                                <span>Ouverture :</span> Du mardi au dimanche, de 9h à 18h<br>
                                <span>Réservation :</span> En ligne ou par téléphone<br>
                            </p>
                        </aside>
                    </div>
                    
                    
                </div>
            </div>
        </section>

        
        
        <footer class="bg-dark text-light py-3 mt-auto">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center px-0"> 

                    <p class="copyright-no-wrap mb-0 me-3">
                        &copy; 2025 Aéroclub de Merville. Tous droits réservés.
                    </p>

                    <div>
                        <a href="mentions_legales.php" class="text-light">Mentions Légales</a>
                    </div>

                </div>
            </div>
        </footer>
        
    <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>