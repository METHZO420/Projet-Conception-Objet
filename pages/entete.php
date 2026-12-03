<!DOCTYPE html>
<html lang="fr">
<head>
 <meta charset="utf-8">
 <title>Recettes de boissons</title>
 <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
 <a href="index.php">Accueil</a>
 <a href="favoris.php">Mes recettes préférées (<?php echo count($_SESSION['favoris']); ?>)</a>
 <a href="recherche.php">Recherche</a>
 <?php if (isset($_SESSION['user_id'])) { ?>
 <a href="profil.php">Mon profil</a>
 <a href="deconnexion.php">Déconnexion</a>
 <?php } else { ?>
 <a href="connexion.php">Connexion</a>
 <a href="inscription.php">Inscription</a>
 <?php } ?>
</header>
