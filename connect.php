<?php
// ══════════════════════════════════════════════════════
//  connect.php — Connexion PDO (Local + AwardSpace)
// ══════════════════════════════════════════════════════

// ── LOCAL (XAMPP) ──────────────────────────────────────
$host   = "localhost";
$dbname = "ecombd";
$user   = "root";
$pass   = "";

// ── PRODUCTION (AwardSpace) — décommenter pour déployer ──
// $host   = "fdb1033.awardspace.net";
// $dbname = "4747183_ecombd";
// $user   = "4747183_eshopb";
// $pass   = "MASWbhYi1B1NSv{d";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log("Erreur connexion BD : " . $e->getMessage());
    die("Impossible de se connecter à la base de données. Veuillez réessayer plus tard.");
}
?>
