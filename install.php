<?php
require __DIR__ . '/config.php';
require __DIR__ . '/Donnees.inc.php';
if (file_exists(__DIR__ . '/install.lock')) {
 exit('Déjà installé. Supprime install.lock pour recommencer.');
}
$opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
try {
 $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
 $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4');
} catch (PDOException $e) {
 // hébergeur sans droit CREATE DATABASE : la base existe déjà, on continue
}
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
 DB_USER, DB_PASS, $opts);



 $pdo->exec("CREATE TABLE IF NOT EXISTS utilisateurs (
 id INT AUTO_INCREMENT PRIMARY KEY,
 login VARCHAR(50) NOT NULL UNIQUE,
 mdp_hash VARCHAR(255) NOT NULL,
 nom VARCHAR(80), prenom VARCHAR(80),
 sexe ENUM('homme','femme') NULL,
 email VARCHAR(120), naissance DATE NULL,
 adresse VARCHAR(200), code_postal VARCHAR(10),
 ville VARCHAR(80), telephone VARCHAR(20)
)");


$pdo->exec("CREATE TABLE IF NOT EXISTS recettes (
 id INT PRIMARY KEY, titre VARCHAR(200) NOT NULL,
 ingredients TEXT NOT NULL, preparation TEXT NOT NULL,
  photo VARCHAR(200) NOT NULL DEFAULT ''
)");


$pdo->exec("CREATE TABLE IF NOT EXISTS aliments (
 id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(150) NOT NULL UNIQUE
)");


$pdo->exec("CREATE TABLE IF NOT EXISTS hierarchie (
 sous_id INT NOT NULL, super_id INT NOT NULL,
 PRIMARY KEY (sous_id, super_id),
 FOREIGN KEY (sous_id) REFERENCES aliments(id) ON DELETE CASCADE,
 FOREIGN KEY (super_id) REFERENCES aliments(id) ON DELETE CASCADE
)");


$pdo->exec("CREATE TABLE IF NOT EXISTS recette_aliment (
 recette_id INT NOT NULL, aliment_id INT NOT NULL,
 PRIMARY KEY (recette_id, aliment_id),
 FOREIGN KEY (recette_id) REFERENCES recettes(id) ON DELETE CASCADE,
 FOREIGN KEY (aliment_id) REFERENCES aliments(id) ON DELETE CASCADE
)");


$pdo->exec("CREATE TABLE IF NOT EXISTS favoris (
 utilisateur_id INT NOT NULL, recette_id INT NOT NULL,
 PRIMARY KEY (utilisateur_id, recette_id),
 FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
 FOREIGN KEY (recette_id) REFERENCES recettes(id) ON DELETE CASCADE
)");





// Cette partie remplace tout le bloc d'insertion de install.php,
// à partir de la ligne function idAliment(...) jusqu'à la fin.
// Elle vient après la construction des 6 tables.
// $pdo, $Recettes et $Hierarchie existent déjà à cet endroit.

try {
    // Transaction : si une erreur arrive, rien n'est écrit dans la base.
    $pdo->beginTransaction();

    // ---------- 1. Les aliments ----------
    // On rassemble tous les noms d'aliments dans un tableau.
    $noms = [];
    foreach ($Hierarchie as $nom => $infos) {
        $noms[] = $nom;
        foreach ($infos['super-categorie'] ?? [] as $super) {
            $noms[] = $super;
        }
        foreach ($infos['sous-categorie'] ?? [] as $sous) {
            $noms[] = $sous;
        }
    }
    foreach ($Recettes as $recette) {
        foreach ($recette['index'] as $aliment) {
            $noms[] = $aliment;
        }
    }
    // array_unique supprime les noms qui apparaissent plusieurs fois.
    $noms = array_unique($noms);

    $requete = $pdo->prepare('INSERT INTO aliments (nom) VALUES (?)');
    foreach ($noms as $nom) {
        $requete->execute([$nom]);
    }

    // On relit la table pour connaître le numéro de chaque aliment.
    // $id['Orange'] donne le numéro de l'orange.
    $id = [];
    foreach ($pdo->query('SELECT id, nom FROM aliments') as $ligne) {
        $id[$ligne['nom']] = $ligne['id'];
    }

    // ---------- 2. La hiérarchie ----------
    // Chaque lien parent-enfant apparaît deux fois dans les données :
    // Agrume liste Orange en sous-catégorie, et Orange liste Agrume en super-catégorie.
    // Une clé de tableau n'existe qu'une fois, ce qui supprime les doublons.
    $liens = [];
    foreach ($Hierarchie as $nom => $infos) {
        foreach ($infos['super-categorie'] ?? [] as $super) {
            $liens[$nom . '|' . $super] = [$nom, $super];
        }
        foreach ($infos['sous-categorie'] ?? [] as $sous) {
            $liens[$sous . '|' . $nom] = [$sous, $nom];
        }
    }

    $requete = $pdo->prepare('INSERT INTO hierarchie (sous_id, super_id) VALUES (?, ?)');
    foreach ($liens as $lien) {
        $sous = $lien[0];
        $super = $lien[1];
        $requete->execute([$id[$sous], $id[$super]]);
    }

    $requeteRecette = $pdo->prepare(
        'INSERT INTO recettes (id, titre, ingredients, preparation) VALUES (?, ?, ?, ?)'
    );
    $requeteLien = $pdo->prepare(
        'INSERT INTO recette_aliment (recette_id, aliment_id) VALUES (?, ?)'
    );
    foreach ($Recettes as $numero => $recette) {
        $requeteRecette->execute([
            $numero,
            $recette['titre'],
            $recette['ingredients'],
            $recette['preparation']
        ]);
        // array_unique : un aliment cité deux fois dans une recette n'est inséré qu'une fois.
        foreach (array_unique($recette['index']) as $aliment) {
            $requeteLien->execute([$numero, $id[$aliment]]);
        }
    }

    $pdo->commit();
    file_put_contents(__DIR__ . '/install.lock', date('c'));
    echo 'Installation terminée.';

} catch (Exception $e) {
    $pdo->rollBack();
    exit('Erreur pendant l\'installation : ' . $e->getMessage());
}