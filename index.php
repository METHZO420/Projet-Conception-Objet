<?php
require 'innit.php';
require 'db.php';
$pdo = db();
if (isset($_GET['aliment'])) {
 $nomAliment = $_GET['aliment'];
} else {
 $nomAliment = 'Aliment';
}
$st = $pdo->prepare('SELECT id, nom FROM aliments WHERE nom = ?');
$st->execute([$nomAliment]);
$aliment = $st->fetch();
if (!$aliment) {
 exit('Aliment inconnu');
}
$st = $pdo->prepare('SELECT a.nom FROM hierarchie h JOIN aliments a ON a.id = h.sous_id
 WHERE h.super_id = ? ORDER BY a.nom');
$st->execute([$aliment['id']]);
$sousCategories = $st->fetchAll(PDO::FETCH_COLUMN);

$chemin = [];
$st = $pdo->prepare('SELECT a.id, a.nom FROM hierarchie h JOIN aliments a ON a.id = h.super_id
 WHERE h.sous_id = ? LIMIT 1');
$st->execute([$aliment['id']]);
$parent = $st->fetch();
while ($parent) {
 array_unshift($chemin, $parent);
 $st->execute([$parent['id']]);
 $parent = $st->fetch();
}

if (isset($_GET['aliment'])) {
 $st = $pdo->prepare('SELECT DISTINCT r.id, r.titre, r.ingredients, r.preparation, r.photo
 FROM recettes r
 JOIN recette_aliment ra ON ra.recette_id = r.id
 JOIN descendants d ON d.descendant_id = ra.aliment_id
 WHERE d.aliment_id = ?
 ORDER BY r.titre');
 $st->execute([$aliment['id']]);
} else {
 $st = $pdo->query('SELECT id, titre, ingredients, preparation, photo
 FROM recettes ORDER BY RAND() LIMIT 12');
}
$recettes = $st->fetchAll();
require 'pages/entete.php';
?>




<div class="page">
    <aside>
        <p>
            <?php foreach ($chemin as $etape) { ?>
            <a href="index.php?aliment=<?php echo urlencode($etape['nom']); ?>">
            <?php echo htmlspecialchars($etape['nom']); ?></a> &gt;
            <?php } ?>
            <?php echo htmlspecialchars($aliment['nom']); ?>
        </p>
    <ul>
        <?php foreach ($sousCategories as $nom) { ?>
        <li><a href="index.php?aliment=<?php echo urlencode($nom); ?>">
        <?php echo htmlspecialchars($nom); ?></a></li>
        <?php } ?>
    </ul>
        <form action="recherche.php" method="get">
        <input name="souhaits[]" placeholder="Un aliment">
        <button>Chercher</button>
        </form>
    </aside>

    <main>
        <?php foreach ($recettes as $r) { ?>
         <article>
             <?php if ($r['photo'] != '') { ?>
               <img src="../Photos/<?php echo $r['photo']; ?>"
                alt="<?php echo htmlspecialchars($r['titre']); ?>">
            <?php } ?>
            <h2><?php echo htmlspecialchars($r['titre']); ?></h2>
            <ul>
              <?php foreach (explode('|', $r['ingredients']) as $ing) { ?>
              <li><?php echo htmlspecialchars($ing); ?></li>
            <?php } ?>
            </ul>
            <p><?php echo htmlspecialchars($r['preparation']); ?></p>
                <form method="post" action="favori_action.php">
                <input type="hidden" name="recette" value="<?php echo $r['id']; ?>">
            <?php if (isset($_SESSION['favoris'][$r['id']])) { ?>
                <input type="hidden" name="action" value="supprimer">
                <button>Retirer des favoris</button>
             <?php } else { ?>
                <input type="hidden" name="action" value="ajouter">
                <button>Ajouter aux favoris</button>
            <?php } ?>
            </form>
         </article>
        <?php } ?>
    </main>
</div>
<?php require 'pied.php'; ?>