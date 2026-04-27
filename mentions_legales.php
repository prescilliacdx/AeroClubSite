<?php
// Active la session si elle n'est pas déjà active
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Mentions Légales - Aéroclub de Merville</title>
        <link rel="icon" type="image/png" href="img/logo.png">
        <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css"> 

        <style>
            html, body {
                background-color: #212529; /* Fond sombre de votre site */
                color: #ffffff; /* Texte clair */
                min-height: 100vh;
            }
            .container {
                padding-top: 30px;
                padding-bottom: 50px;
            }
            .no-horizontal-padding {
                padding-left: 0px !important;
                padding-right: 0px !important;
            }
        </style>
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
        <div class="container">
    <h1 class="mb-4 text-warning">Mentions Légales & CGU</h1>
    <hr class="bg-light">

    <h3 class="text-info">1. Informations Générales (Éditeur du Site)</h3>
    <div class="card bg-secondary text-white mb-4">
        <div class="card-body">
            <p><strong>Nom de l'Association :</strong> Aéro-Club de la Lys et de l'Artois (Aéroclub de Merville)</p>
            <p><strong>Statut Juridique :</strong> Association sous statut de la Loi de 1901</p>
            <p><strong>Siège Social :</strong> Aérodrome de Merville, 62136 Merville</p>
            <p><strong>Téléphone :</strong> 03 21 26 17 09</p>
            <p><strong>E-mail :</strong> secretariat@aeroclublys.org</p>
            <p><strong>Directeur de la publication :</strong> André Jonghmans (Président)</p>
            <p><strong>Numéro RNA :</strong> W568568048 | <strong>SIRET :</strong> 987654321 20291</p>
        </div>
    </div>

    <h3 class="text-info">2. Hébergement du Site</h3>
    <div class="card bg-secondary text-white mb-4">
        <div class="card-body">
            <p><strong>Hébergeur :</strong> NetHostia Solutions</p>
            <p><strong>Adresse :</strong> 128 Rue des Arcanes, 75012 Paris, France</p>
            <p><strong>Téléphone :</strong> +33 1 84 92 57 30</p>
        </div>
    </div>

    <h3 class="text-info">3. Propriété Intellectuelle</h3>
    <div class="card bg-secondary text-white mb-4">
        <div class="card-body">
            <p>L'ensemble du contenu (textes, logos, photos d'avions, code source) est la propriété exclusive de l'Aéro-Club de la Lys et de l'Artois.</p>
            <p>Toute reproduction ou adaptation est interdite sans autorisation écrite préalable.</p>
        </div>
    </div>

    <h3 class="text-info">4. Données Personnelles (RGPD)</h3>
    <div class="card bg-secondary text-white mb-4">
        <div class="card-body">
            <p><strong>Finalité :</strong> Gestion des membres, des cotisations et suivi réglementaire des vols.</p>
            <p><strong>Conservation :</strong> Les données sont conservées durant l'adhésion, puis archivées pendant 5 ans.</p>
            <p><strong>Vos droits :</strong> Accès, rectification, effacement et portabilité via secretariat@aeroclublys.org.</p>
            <p><strong>Réclamation :</strong> Vous pouvez adresser une plainte à la CNIL (www.cnil.fr).</p>
        </div>
    </div>

    <h3 class="text-info">5. Litiges et Médiation</h3>
    <div class="card bg-secondary text-white mb-4">
        <div class="card-body">
            <p><strong>Médiateur :</strong> En cas de litige non résolu, vous pouvez saisir le CM2C (www.cm2c.net).</p>
            <p><strong>Juridiction :</strong> Tout litige relève de la compétence du Tribunal Judiciaire de Béthune.</p>
        </div>
    </div>

    <div class="text-center">
        <a href="./index.php" class="btn btn-outline-light">Retourner sur la page d'accueil</a>
    </div>
</div>

        <script src="bootstrap/js/bootstrap.bundle.min.js"></script> 
    </body>
</html>