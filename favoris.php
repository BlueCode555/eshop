<?php
session_start();

if(!isset($_SESSION['favoris'])){
    $_SESSION['favoris'] = [];
}

if(isset($_GET['id'])){
    $id = $_GET['id'];

    if(isset($_SESSION['favoris'][$id])){
        unset($_SESSION['favoris'][$id]);
    } else {
        $_SESSION['favoris'][$id] = true;
    }
}

// Redirection vers la page précédente
$referer = $_SERVER['HTTP_REFERER'] ?? 'produits.php';
$allowed = ['index.php','produits.php','produit.php','categorie.php',
            'promotions.php','nouveautes.php','recherche.php'];
$ok = false;
foreach ($allowed as $a) {
    if (strpos($referer, $a) !== false) { $ok = true; break; }
}
header("Location: " . ($ok ? $referer : 'produits.php'));
exit();