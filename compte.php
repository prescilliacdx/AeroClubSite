<?php

//debug
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

//connexion bdd
require_once 'config/connectionBDD.php';
$pdo = BDD();


//Vérification de la session utilisateur
if (isset($_SESSION['user_id'])) {
    $num_membre = $_SESSION['user_id'];

    //vérification des autorisations
    if (
            isset($_SESSION['role'])
            && (
            $_SESSION['role'] === 'admin' ||
            $_SESSION['role'] === 'président' ||
            $_SESSION['role'] === 'concepteur'
            ) && isset($_GET['id'])
    ) {
        $num_membre = intval($_GET['id']);
    }
} else {                                               //redirection
    header('Location: index.php');
    exit;
}

//                                                         assignation des variables 

try {
    $query = 'SELECT * FROM Membres WHERE Num_Membre= :num';    //              Informations Partie 1
    $prep = $pdo->prepare($query);
    $prep->bindValue(":num", $num_membre, PDO::PARAM_INT);
    $prep->execute();
    $compte = $prep->fetch(PDO::FETCH_ASSOC);


    // --- Partie 1 : Informations personnelles ---
// Utilisation de l'opérateur Null Coalescing (??) pour garantir l'existence de la valeur

    $nom = $compte['Nom'] ?? 'Non renseigné';
    $prenom = $compte['Prenom'] ?? 'Non renseigné';


// Gestion de la civilité (Num_Civilite)
    $num_civilite = $compte['Num_Civilite'] ?? 0;
    $civilite = '';
    if ($num_civilite == 1) {
        $civilite = "Monsieur";
    } elseif ($num_civilite == 2) {
        $civilite = "Madame";
    } else {
        $civilite = "Non renseigné";
    }

    $date_entree = $compte['Date_Entree'] ?? 'Non renseigné';

// Sous section 2 (Adresse)
    $adresse = $compte['Adresse'] ?? 'Non renseignée';                          //syntaxe avec ??
    //c'est la même chose que
    //if(isset($compte['Adresse'])){
    //$adresse = $compte['Adresse'];
    //}else{
    //$adresse = 'Non renseignée';
    //}

    $code_postal = $compte['Code_Postal'] ?? 'Non renseigné';
    $ville = $compte['Ville'] ?? 'Non renseigné';

// Sous section 3 (Contact)
    $tel = $compte['Tel'] ?? 'Non renseigné';
    $portable = $compte['Portable'] ?? 'Non renseigné';
    $email = $compte['Email'] ?? 'Non renseigné';

// Sous section 4 (État Civil)
    $lieu_naissance = $compte['Lieu_Naissance'] ?? 'Non renseigné';
    $date_naissance = $compte['Date_Naissance'] ?? 'Non renseigné';
    $profession = $compte['Profession'] ?? 'Non renseigné';

// Sous section 5 (Carte Fédérale)
    $carte_federale = $compte['Carte_Federale'] ?? 'Non renseigné';

// Sous section 6 (Date attestation)
    $date_attestation = $compte['Date_Attestation'] ?? 'Non renseigné';

// Sous section 7 (Brevet de Base - BB)
    $numero_BB = $compte['Numero_BB'] ?? 'Non renseigné';
    $date_theorique_BB = $compte['Date_Theorique_BB'] ?? 'Non renseigné';

// Sous section 8 (Licence PPL-A)
    $numero_PPLA = $compte['Numero_PPLA'] ?? 'Non renseigné';
    $date_theorique_PPLA = $compte['Date_Theorique_PPLA'] ?? 'Non renseigné';
// Sous section 9 (Statut Membre)
// Membre actif/inactif
    $actif_status = $compte['Membre_Actif'] ?? 0;
    $actif = ($actif_status == 1) ? "Membre actif" : "Membre inactif";

// Membre inscrit/non inscrit
    $inscrit_status = $compte['Membre_Inscrit'] ?? 0;
    $inscrit = ($inscrit_status == 1) ? "Membre inscrit" : "Membre non inscrit";

// Qualification
    $num_qualif = $compte['Num_Qualif'] ?? 0;
    switch ($num_qualif) {
        case 0:
            $qualification = "aucune";
            break;
        case 1:
            $qualification = "ST";
            break;
        case 2:
            $qualification = "BB";
            break;
        case 3:
            $qualification = "PPL-A";
            break;
        case 4:
            $qualification = "TT";
            break;
        case 5:
            $qualification = "PP";
            break;
        default:
            $qualification = "aucune";
    }
} catch (Exception $e) {                                                           //gestion des erreurs
    // Gérer les formats de date invalides
    echo "Erreur lors de l'exécution de la requête : " . $e->getMessage();
    die(); // Arrêter le script
}
?>



<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Compte - Aéroclub</title>

        <link rel="icon" type="image/png" href="img/logo.png">
        <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="style2.css">

        <style>
            html, body {
                height: 100%; /* Important pour que le body prenne toute la hauteur */
                background-color: #FFF5FF;
                margin: 0;
                padding: 0 !important;
                display: flex;
                flex-direction: column;
            }

            .accueil2 {
                flex: 1 0 auto; /* Force cette section à s'étirer pour remplir tout l'espace vide */
                padding-top: 40px !important; 
                padding-bottom: 40px !important;
                display: flex;
                justify-content: center;
            }

            footer {
                flex-shrink: 0; /* Empêche le footer de s'écraser */
            }

            .grid-container {
                display: grid;
                grid-template-columns: 350px 1fr;
                gap: 30px;
                width: 95%;
                max-width: 1400px;
                margin: 0 auto;

                /* FORCE L'ALIGNEMENT EN HAUT (évite l'étirement vers le bas) */
                align-items: start !important; 
            }

            /* Style commun aux blocs blancs bleutés */
            .infos {
                background-color: rgba(234,241,255,0.65);
                padding: 25px;
                border-radius: 2em;
                color: black;
                font-weight: bold;
                font-family: calibri, sans-serif;
                font-size: 1.1em;
                line-height: 1.4em;

                height: auto !important; 
            }
            
            .actions{
                background-color: rgba(128, 255, 255, 0.6);
                margin-top:3em;

            }
            
            /* Conteneur pour empiler le récap vert et le solde à droite */
            .bloc-activite {
                display: flex;
                flex-direction: column;
                gap: 20px;
                height: 100%;
            }

            .historique-container {
                background-color: white;
                padding: 20px;
                border-radius: 15px;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            }

            .info-value {
                color: blue;
                font-family: 'Calibri Light', sans-serif;
                font-weight: normal;
            }


            .grid-container {
                display: grid;
                grid-template-columns: 350px 1fr; 
                gap: 30px;
                width: 95%;
                max-width: 1400px;
                align-items: start; /* Les colonnes commencent au même niveau en haut */
            }

            /* Responsive : sur mobile, on repasse sur une seule colonne */
            @media (max-width: 992px) {
                .grid-container {
                    grid-template-columns: 1fr;
                }
                .infos{
                    padding-left:0;
                    padding-right:0;
                }
                .badge{
                    margin-right:30px;
                }
            }
        </style>
    </head>
    
    
    <body>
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

        
        
        
        <section class="accueil2">
            <div class="grid-container">
                <div class="bloc-profil">
                    <div class='infos'>

                        <?php
                        //affichage des informations 
                                              
                        echo "<h4 style='padding-left: 5px;'> Informations du compte </h4>";
                        echo "<p style='padding-left:10px;'>";
                        echo $civilite . " <span class='info-value'>";
                        echo $nom . " ";
                        echo $prenom . "</span><br>";
                        echo "Numéro de membre: <span class='info-value'>" . $num_membre . "</span> <br>";
                        echo "Inscrit le <span class='info-value'>" . formatage_date($date_entree) . "</span> ";
                        echo "<br>";
                        echo "<br>";

                        echo "Adresse: <span class='info-value'><br>" . $adresse . "<br>";
                        echo $code_postal . " " . $ville;
                        echo "</span><br>";

                        echo "<br>Téléphone: <span class='info-value'>" . $tel . "</span><br>";
                        echo "Téléphone portable: <span class='info-value'>" . $portable . "</span><br>";
                        echo "Email: <span class='info-value'>" . $email;
                        echo "</span><br>";
                        echo "<br>";

                        echo "Date de naissance:<span class='info-value'> " . formatage_date($date_naissance) . "</span><br>";
                        echo "Lieu de naissance:<span class='info-value'> " . $lieu_naissance . "</span><br>";
                        echo "Profession: <span class='info-value'>" . $profession. "</span><br>";
                        echo "<br>";

                        echo "Numéro BB: <span class='info-value'>" . $numero_BB . "</span><br> Date Théorique BB: <span class='info-value'>" . formatage_date($date_theorique_BB);
                        echo "</span><br>";
                        echo "<br>";

                        echo "Numéro PPLA: <span class='info-value'>" . $numero_PPLA . "</span><br> Date Théorique PPLA: <span class='info-value'>" . formatage_date($date_theorique_PPLA);
                        echo "</span><br>";
                        echo "<br>";

                        if ($actif == "Membre actif") {
                            echo "<span class='add'>" . $actif . "</span><br>";
                        } else {
                            echo "<span class='negate'>" . $actif . "</span><br>";
                        }

                        if ($inscrit == "Membre inscrit") {
                            echo "<span class='add'>" . $inscrit . "</span><br>";
                        } else {
                            echo "<span class='negate'>" . $inscrit . "</span><br>";
                        }

                        echo "Qualification: <span class='info-value'>" . $qualification;
                        echo "</span><br>";
                        
                        echo "</p>";
                        ?>
                        </div>
                    
                    
                    <div class='infos actions'>
                        <p style="font-size: 20px; padding-left:10px;">
                            <span style="color:white; display: inline-block; padding-bottom: 1em; font-size:24px;">
                                Si vous voulez:
                            </span>
                            <br>
                            -Renouveler un abonnement, <br>
                            -Payer des cotisations, <br>
                            -Réserver un vol, <br>
                            -ou Réapprovisionner votre compte, <br>
                            <br>
                            <span style="font-weight:700;">cliquez <a href='actions.php'>ici</a></span>
                        </p>
                    </div>
                </div>


                
                
                <div class="bloc-activite">
                    <div class="historique-container mb-4" style="background-color: rgba(234,255,234,0.65); border: 1px solid #77ff77;">
    <h4 style="color: green;">Récapitulatif des vols</h4>
    <?php
    try {
        // Requête optimisée : on compte les vols et on somme le temps depuis Seq_Vol
        // Mais on prend le TOTAL FACTURÉ directement depuis la table Comptes pour la fiabilité
        $query_vols = 'SELECT 
            (SELECT COUNT(*) FROM Seq_Vol WHERE Num_Membre = :num) AS TotalVols,
            (SELECT SUM(Temps) FROM Seq_Vol WHERE Num_Membre = :num) AS TotalTemps,
            (SELECT MAX(Date) FROM Seq_Vol WHERE Num_Membre = :num) AS DernierVol,
            (SELECT SUM(Debit) FROM Comptes WHERE Num_Membre = :num AND (Comment LIKE "Vol%" OR Num_Seq IS NOT NULL)) AS TotalFacture';

        $prep_vols = $pdo->prepare($query_vols);
        $prep_vols->bindValue(":num", $num_membre, PDO::PARAM_INT);
        $prep_vols->execute();
        $recap_vols = $prep_vols->fetch(PDO::FETCH_ASSOC);

        if ($recap_vols && $recap_vols['TotalVols'] > 0) {
            echo "<ul>";
            echo "<li>Vols enregistrés : <strong>" . $recap_vols['TotalVols'] . "</strong></li>";
            
            // Calcul du temps (si TotalTemps est NULL, on affiche 0)
            $total_minutes = $recap_vols['TotalTemps'] ?? 0;
            $heures = floor($total_minutes / 60);
            $minutes = $total_minutes % 60;
            
            echo "<li>Total Heures de Vol : <strong>" . $heures . "h " . str_pad($minutes, 2, "0", STR_PAD_LEFT) . "min</strong></li>";
            echo "<li>Dernier vol : <strong>" . formatage_date($recap_vols['DernierVol']) . "</strong></li>";
            
            // Affichage du total facturé (3600€ si on suit ton historique)
            $montant_total = $recap_vols['TotalFacture'] ?? 0;
            echo "<li>Total facturé pour les vols : <strong>" . number_format((float)$montant_total, 2, ',', ' ') . " €</strong></li>";
            echo "</ul>";
        } else {
            echo "<p>Aucun vol enregistré pour ce membre.</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color:red;'>Erreur de récupération des vols : " . $e->getMessage() . "</p>";
    }
    ?>
</div>


                        <?php
                        //Compte (argent)
                            try {
                                // Récupération du solde de départ en BDD
                                $query = 'SELECT Solde FROM Comptes WHERE Num_Membre = :num ORDER BY Date DESC, Num_Seq DESC LIMIT 1';
                                $prep = $pdo->prepare($query);
                                $prep->bindValue(":num", $num_membre, PDO::PARAM_INT);
                                $prep->execute();
                                $res_solde = $prep->fetch(PDO::FETCH_ASSOC);

                                // Récupération de toutes les transactions pour le tableau et le calcul
                                $query_trans = 'SELECT * FROM Comptes WHERE Num_Membre = :num ORDER BY Date DESC, id DESC';
                                $prep_trans = $pdo->prepare($query_trans);
                                $prep_trans->bindValue(":num", $num_membre, PDO::PARAM_INT);
                                $prep_trans->execute();
                                $toutes_transactions = $prep_trans->fetchAll(PDO::FETCH_ASSOC);

                                $solde_initial_brut = null;
                                $solde_final_texte = "Calcul impossible";
                                $solde_initial_texte = "Non renseigné";

                                if ($res_solde && isset($res_solde['Solde'])) {
                                    $solde_initial_brut = (float)$res_solde['Solde'];
                                    $solde_initial_texte = number_format($solde_initial_brut, 2, ',', ' ') . " €";

                                    // ON CALCULE LE SOLDE FINAL ICI, AVANT D'AFFICHER QUOI QUE CE SOIT
                                    $cumul = $solde_initial_brut;
                                    foreach ($toutes_transactions as $t) {
                                        $cumul = $cumul - (float)$t['Debit'] + (float)$t['Credit'];
                                    }
                                    $solde_final_texte = number_format($cumul, 2, ',', ' ') . " €";
                                }

                            } catch (Exception $e) {
                                $solde_final_texte = "Erreur : " . $e->getMessage();
                            }
                        ?>

                    <div class='infos'>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0" style="padding-left:10px;">État du compte</h3>
        <span class="badge bg-primary fs-5">
            Solde actuel : <?php echo $solde_final_texte; ?>
        </span>
    </div>

    <div class="historique-container mt-4">
        <h4 class="mb-3">Historique des transactions</h4>
        
        <?php if (empty($toutes_transactions)): ?>
            <p class="text-muted italic">Aucune transaction enregistrée pour le moment.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover border">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Débit</th>
                            <th>Crédit</th>
                            <th>Solde après op.</th>
                            <th>Commentaire</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($toutes_transactions as $t): ?>
                        <tr>
                            <td><?php echo formatage_date($t['Date']); ?></td>
                            <td class="text-danger fw-bold">
                                <?= ($t['Debit'] > 0) ? '-' . number_format((float)$t['Debit'], 2, ',', ' ') . ' €' : '' ?>
                            </td>
                            <td class="text-success fw-bold">
                                <?= ($t['Credit'] > 0) ? '+' . number_format((float)$t['Credit'], 2, ',', ' ') . ' €' : '' ?>
                            </td>
                            <td class="bg-light fw-bold">
                                <?php echo number_format((float)$t['Solde'], 2, ',', ' '); ?> €
                            </td>
                            <td class="text-muted small">
                                <?php echo htmlspecialchars($t['Comment'] ?? ''); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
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