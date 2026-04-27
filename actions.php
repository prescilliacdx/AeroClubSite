<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'config/connectionBDD.php';
$pdo = BDD();

// Récupération du num_membre depuis la session
$num_membre = $_SESSION['user_id'] ?? null;
if (!$num_membre) {
    die("Accès interdit. Veuillez vous connecter.");
}

$action = $_GET['choix_action'] ?? 'menu';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- CAS : RENOUVELLEMENT ABONNEMENT ---
    if (isset($_POST['souscrire'])) {
    $id_abo = intval($_POST['id_abo']);
    $duree  = intval($_POST['duree']);
    
    // On récupère le prix et le nom pour le log comptable
    $stmtPrix = $pdo->prepare("SELECT prix, nom FROM Abonnements WHERE id_abonnement = ?");
    $stmtPrix->execute([$id_abo]);
    $abo = $stmtPrix->fetch();
    
    if ($abo) {
        $prix = $abo['prix'];
        $nomAbo = $abo['nom'];

        $pdo->beginTransaction();
        try {
            // 1. Insertion du lien membre/abonnement
            $stmt = $pdo->prepare("INSERT INTO Membres_Abonnements (num_membre, id_abonnement, date_debut, date_fin, statut) VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? MONTH), 'actif')");
            $stmt->execute([$num_membre, $id_abo, $duree]);

            // 2. Calcul du solde (Soustraction)
            $stmtSolde = $pdo->prepare("SELECT Solde FROM Comptes WHERE Num_Membre = ? ORDER BY id DESC LIMIT 1");
            $stmtSolde->execute([$num_membre]);
            $dernierSolde = $stmtSolde->fetchColumn() ?: 0;
            $nouveauSolde = $dernierSolde - $prix; 

            // 3. Journal de bord (Débit)
            $commentaire = "Souscription : " . $nomAbo;
            $stmtC = $pdo->prepare("INSERT INTO Comptes (Num_Membre, Num_Seq, Date, Credit, Debit, Comment, Solde) VALUES (?, NULL, NOW(), 0, ?, ?, ?)"); 
            $stmtC->execute([$num_membre, $prix, $commentaire, $nouveauSolde]);

            $pdo->commit();
            header("Location: actions.php?choix_action=menu&msg=abo_ok");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            die("Erreur : " . $e->getMessage());
        }
    }
}

    // --- CAS : PAIEMENT COTISATION ---
    if (isset($_POST['payer_cotis'])) {
        $montant  = floatval($_POST['montant']);
        $id_cotis = intval($_POST['id_cotisation']);

        $pdo->beginTransaction();
        try {
            $stmtSolde = $pdo->prepare("SELECT Solde FROM Comptes WHERE Num_Membre = ? ORDER BY id DESC LIMIT 1");
            $stmtSolde->execute([$num_membre]);
            $dernierSolde = $stmtSolde->fetchColumn() ?: 0;
            $nouveauSolde = $dernierSolde - $montant;

            $stmt = $pdo->prepare("INSERT INTO Comptes (Num_Membre, Num_Seq, Date, Credit, Debit, Comment, Solde) VALUES (?, NULL, NOW(), 0, ?, 'Paiement Cotisation', ?)");  
            $stmt->execute([$num_membre, $montant, $nouveauSolde]);

            $upd = $pdo->prepare("UPDATE Cotisations SET Statut = 'payé' WHERE id = ? AND Num_Membre = ?");
            $upd->execute([$id_cotis, $num_membre]);

            $pdo->commit();
            header("Location: actions.php?choix_action=menu&msg=pay_ok");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            die("Erreur : " . $e->getMessage());
        }
    }

    // --- CAS : RÉSERVATION VOL ---
    if (isset($_POST['reserver_vol'])) {
        $num_avion = intval($_POST['avion']);
        $date_vol  = $_POST['date_vol'];
        $num_instr = !empty($_POST['instructeur']) ? intval($_POST['instructeur']) : null;
        $temps_min = floatval($_POST['temps']); 
        $motif     = $_POST['motif'] ?? 'Vol';

        $pdo->beginTransaction();
        try {
            $stmtTarif = $pdo->prepare("SELECT taux FROM Avions WHERE num_avion = ?");
            $stmtTarif->execute([$num_avion]);
            $tarif_avion = $stmtTarif->fetchColumn() ?: 0;

            $tarif_instr = 0;
            if ($num_instr) {
                $stmtInst = $pdo->prepare("SELECT Taux_Instructeur FROM Instructeurs WHERE Num_Instructeur = ?");
                $stmtInst->execute([$num_instr]);
                $tarif_instr = $stmtInst->fetchColumn() ?: 0;
            }

            $cout_total = (($tarif_avion + $tarif_instr) / 60) * $temps_min;

            $stmtVol = $pdo->prepare("INSERT INTO Seq_Vol (Num_Membre, Num_Instructeur, Num_Avion, Date, Temps, Taux, Taux_Instructeur, Motif, FortFait_Initiation) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)");
            $stmtVol->execute([$num_membre, $num_instr, $num_avion, $date_vol, $temps_min, $tarif_avion, $tarif_instr, $motif]);
            $num_seq = $pdo->lastInsertId();

            $stmtSolde = $pdo->prepare("SELECT Solde FROM Comptes WHERE Num_Membre = ? ORDER BY id DESC LIMIT 1");
            $stmtSolde->execute([$num_membre]);
            $dernierSolde = $stmtSolde->fetchColumn() ?: 0;
            $nouveauSolde = $dernierSolde - $cout_total; 

            $comment = "Vol : " . $motif . " (" . $temps_min . " min)";
            $stmtC = $pdo->prepare("INSERT INTO Comptes (Num_Membre, Num_Seq, Date, Credit, Debit, Comment, Solde) VALUES (?, ?, NOW(), 0, ?, ?, ?)"); 
            $stmtC->execute([$num_membre, $num_seq, $cout_total, $comment, $nouveauSolde]);

            $pdo->commit();
            header("Location: actions.php?choix_action=menu&msg=vol_ok");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            die("Erreur : " . $e->getMessage());
        }
    }
    
    // --- CAS : RÉAPPROVISIONNER LE SOLDE ---
    if (isset($_POST['recharger_solde'])) {
        $montant = floatval($_POST['montant_recharge']);

        if ($montant <= 0) {
            die("Le montant doit être supérieur à 0.");
        }

        $pdo->beginTransaction();
        try {
            // 1. On récupère le dernier solde
            $stmtSolde = $pdo->prepare("SELECT Solde FROM Comptes WHERE Num_Membre = ? ORDER BY id DESC LIMIT 1");
            $stmtSolde->execute([$num_membre]);
            $dernierSolde = $stmtSolde->fetchColumn() ?: 0;

            // 2. Calcul du nouveau solde (ADDITION ici !)
            $nouveauSolde = $dernierSolde + $montant;

            // 3. Insertion dans la table Comptes (On utilise la colonne CREDIT)
            $stmt = $pdo->prepare("INSERT INTO Comptes (Num_Membre, Num_Seq, Date, Credit, Debit, Comment, Solde) VALUES (?, NULL, NOW(), ?, 0, 'Réapprovisionnement compte', ?)");  
            $stmt->execute([$num_membre, $montant, $nouveauSolde]);

            $pdo->commit();
            header("Location: actions.php?choix_action=menu&msg=recharge_ok");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            die("Erreur lors de la recharge : " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actions - Aéroclub</title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="style2.css">
    <link rel="icon" type="image/png" href="img/logo.png">
    <style>
        body { background-color: #1f2a36; color: #ecf0f1; }
        .plaque-grise { background-color: rgba(112, 112, 112, 0.5); border-radius: 2rem; padding: 2.5rem; }
        .table-custom { background-color: white !important; color: #212529 !important; border-radius: 10px; overflow: hidden; }
        
        .plaque-bleue{
            background-color: rgba(192, 192, 255, 0.85);
            border-radius: 2rem;
            color: #212529; 
        }
        
        @media (min-width: 663px){
            .plaque-bleue {
            padding: 10px;
            }
        }
        @media (max-width: 662px) {
            .plaque-bleue {
                padding-right:40px;
                padding-left:40px;
            }
            form{
                min-width:4rem;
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

    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">

                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success text-center w-75">Action effectuée avec succès !</div>
                <?php endif; ?>

                <?php switch ($action):
                    case 'abonnement': ?>
                        <div class="col-12 col-md-11 plaque-grise">
                            <h2 class="text-center mb-4">Abonnements disponibles</h2>
                            <div class="table-responsive">
                                <table class="table table-custom">
                                    <thead>
                                        <tr>
                                            <th>Offre</th>
                                            <th>Prix</th>
                                            <th>Durée</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $abos = $pdo->query("SELECT * FROM Abonnements")->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($abos as $a): ?>
                                        <tr>
                                            <td class="fw-bold"><?= htmlspecialchars($a['nom']) ?></td>
                                            <td><?= number_format($a['prix'], 2, ',', ' ') ?> €</td>
                                            <td><?= $a['duree_mois'] ?> mois</td>
                                            <td class="text-center">
                                                <form method="POST" onsubmit="return confirm('Confirmer la souscription à l\'offre <?= addslashes($a['nom']) ?> ?');">
                                                    <input type="hidden" name="id_abo" value="<?= $a['id_abonnement'] ?>">
                                                    <input type="hidden" name="duree" value="<?= $a['duree_mois'] ?>">
                                                    <button type="submit" name="souscrire" class="btn btn-success">
                                                        Souscrire
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3"><a href="?" class="btn btn-outline-light">Retour au menu</a></div>
                        </div>
                    <?php break;

                    case 'cotisations': ?>
    <div class="col-10 plaque-grise text-center">
        <h2 class="mb-4">Cotisations</h2>

        <h4 class="text-warning mb-3">À régler</h4>
        <?php 
        $stmt = $pdo->prepare("SELECT * FROM Cotisations WHERE Num_Membre = ? AND Statut = 'en attente'");
        $stmt->execute([$num_membre]);
        $cotis = $stmt->fetchAll();
        
        if (empty($cotis)): 
            echo "<p class='text-light'>Aucune cotisation due.</p>";
        else: ?>
            <table class="table table-custom mb-5">
                <?php foreach ($cotis as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['Commentaire']) ?></td>
                    <td class="fw-bold"><?= number_format($c['Montant'], 2, ',', ' ') ?> €</td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Procéder au paiement de cette cotisation ?');">
                            <input type="hidden" name="id_cotisation" value="<?= $c['id'] ?>">
                            <input type="hidden" name="montant" value="<?= $c['Montant'] ?>">
                            <button type="submit" name="payer_cotis" class="btn btn-warning btn-sm">Payer maintenant</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <hr class="my-4 border-secondary">

        <h4 class="text-info mb-3">10 derniers paiements effectués</h4>
        <?php 
        // On va chercher dans la table Comptes les lignes de type Cotisation
        $stmtHist = $pdo->prepare("SELECT Date, Debit, Comment FROM Comptes 
                                   WHERE Num_Membre = ? AND Comment LIKE '%Cotisation%' 
                                   ORDER BY Date DESC, id DESC LIMIT 10");
        $stmtHist->execute([$num_membre]);
        $historique = $stmtHist->fetchAll();

        if (empty($historique)):
            echo "<p class='text-muted small'>Aucun historique de paiement.</p>";
        else: ?>
            <table class="table table-sm table-dark table-hover" style="border-radius: 8px; overflow: hidden;">
                <thead class="table-secondary text-dark">
                    <tr>
                        <th>Date</th>
                        <th>Désignation</th>
                        <th class="text-end">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historique as $h): ?>
                    <tr>
                        <td class="small"><?= date('d/m/Y', strtotime($h['Date'])) ?></td>
                        <td class="small text-start"><?= htmlspecialchars($h['Comment']) ?></td>
                        <td class="text-end text-danger small">- <?= number_format($h['Debit'], 2, ',', ' ') ?> €</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <a href="?" class="btn btn-outline-light mt-4">Retour au menu</a>
    </div>
<?php break;

                    case 'vol': ?>
                        <div class="col-8 plaque-grise">
                            <h2 class="text-center mb-4">Réserver un vol</h2>
                            <form method="POST" onsubmit="return confirm('Voulez-vous confirmer cette réservation et le débit de votre solde ?');">
                                <div class="mb-3">
                                    <label>Avion :</label>
                                    <select name="avion" id="select_avion" class="form-select" required onchange="calculerPrix()">
                                        <option value="" data-tarif="0">-- Sélectionner --</option>
                                        <?php $avions = $pdo->query("SELECT num_avion, immatriculation, type, taux FROM Avions")->fetchAll();
                                        foreach ($avions as $av): ?>
                                            <option value="<?= $av['num_avion'] ?>" data-tarif="<?= $av['taux'] ?>">
                                                <?= htmlspecialchars($av['immatriculation']) ?> (<?= $av['type'] ?>) - <?= $av['taux'] ?>€/h
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label>Instructeur :</label>
                                    <select name="instructeur" id="select_instr" class="form-select" onchange="calculerPrix()">
                                        <option value="" data-tarif="0">Solo (0€/h)</option>
                                        <?php 
                                        // CORRECTION ICI : Ajout de 'Prenom' dans la requête
                                        $profs = $pdo->query("SELECT Num_Instructeur, Nom, Prenom, Taux_Instructeur FROM Instructeurs")->fetchAll();
                                        foreach ($profs as $p): ?>
                                            <option value="<?= $p['Num_Instructeur'] ?>" data-tarif="<?= $p['Taux_Instructeur'] ?>">
                                                <?= htmlspecialchars($p['Prenom'] . " " . $p['Nom']) ?> (+<?= $p['Taux_Instructeur'] ?>€/h)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label>Type de séance :</label>
                                    <select name="motif" class="form-select">
                                        <option value="Loisir">Loisir</option>
                                        <option value="Instruction">Instruction / École</option>
                                        <option value="Examen">Examen / Test</option>
                                        <option value="Baptême">Baptême de l'air</option>
                                        <option value="Autre">Autre</option>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Date :</label>
                                        <input type="date" name="date_vol" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Durée (min) :</label>
                                        <input type="number" name="temps" id="temps_minutes" class="form-control" 
                                                min="10" max="1440" step="5" 
                                                placeholder="Ex: 60" required oninput="calculerPrix()">
                                    </div>
                                </div>
                                <div class="p-3 mb-3 bg-dark text-warning text-center rounded">
                                    <h4 class="mb-0">Total estimé : <span id="display_prix">0.00</span> €</h4>
                                    <small id="detail_tarif" class="text-white"></small>
                                </div>
                                <button type="submit" name="reserver_vol" class="btn btn-primary w-100">Confirmer le vol</button>
                            </form>
                            <div class="text-center mt-3"><a href="?" class="btn btn-outline-light">Retour</a></div>
                        </div>
                    <?php break;
                    
                    case 'recharger': ?>
                        <div class="col-12 col-md-6 plaque-grise text-center">
                            <h2 class="mb-4">Réapprovisionner mon compte</h2>
                            <p class="text-light mb-4">Entrez le montant que vous souhaitez ajouter à votre solde virtuel.</p>
                            
                            <form method="POST" onsubmit="return confirm('Voulez-vous vraiment ajouter ce montant à votre solde ?');">
                                <div class="mb-3">
                                    <label class="form-label">Montant (€) :</label>
                                    <input type="number" name="montant_recharge" class="form-control form-control-lg text-center" placeholder="ex: 100" step="0.01" min="1" required>
                                </div>
                                <button type="submit" name="recharger_solde" class="btn btn-success btn-lg w-100">
                                    Créditer mon compte
                                </button>
                            </form>
                            
                            <div class="mt-4">
                                <a href="?" class="btn btn-outline-light">Retour au menu</a>
                            </div>
                        </div>
                    <?php break;

                    default: ?>
                        <div class="col-8 plaque-bleue text-center">
                            <h3 class="mb-4">Que voulez-vous faire ?</h3>
                            <form method="GET">
                                <select name="choix_action" class="form-select w-75 mx-auto mb-4">
                                    <option value="abonnement">Prendre un abonnement</option>
                                    <option value="cotisations">Régler mes cotisations</option>
                                    <option value="vol">Enregistrer un vol</option>
                                    <option value="recharger">Réapprovisionner mon solde</option> </select>
                                </select>
                                <button type="submit" class="btn btn-primary px-5">Continuer</button>
                            </form>
                            <div class="mt-4"><a href="compte.php" class="text-muted">Retour au profil</a></div>
                        </div>
                    <?php break;
                endswitch; ?>
            </div>
        </div>
    </section>

    <footer class="bg-dark text-light py-3 mt-auto" style="position:absolute; bottom:0; left:0; right:0;">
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
    <script>
    function calculerPrix() {
    const sAvion = document.getElementById('select_avion');
    const sInstr = document.getElementById('select_instr');
    const mins = parseFloat(document.getElementById('temps_minutes').value) || 0;
    
    const tAvion = parseFloat(sAvion.options[sAvion.selectedIndex].getAttribute('data-tarif')) || 0;
    const tInstr = parseFloat(sInstr.options[sInstr.selectedIndex].getAttribute('data-tarif')) || 0;
    
    const totalHeure = tAvion + tInstr;
    const totalFinal = ((totalHeure / 60) * mins).toFixed(2);
    
    document.getElementById('display_prix').innerText = totalFinal;
    
    // UX : Afficher le détail du coût horaire s'il est > 0
    const detail = document.getElementById('detail_tarif');
    if(totalHeure > 0) {
        detail.innerText = `(Base : ${totalHeure}€ / heure)`;
    } else {
        detail.innerText = "";
    }
}
    </script>
    
</body>
</html>