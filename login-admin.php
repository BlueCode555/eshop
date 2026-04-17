<?php
session_start();

// Si déjà connecté, aller au dashboard
if(isset($_SESSION['admin'])){
    header("Location: dashboard.php");
    exit();
}

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    if($username === "admin" && $password === "eshopAdmin2026"){
        $_SESSION['admin'] = true;
        header("Location: dashboard.php");
        exit();
    } else {
        // Redirection vers la page d'accueil
        header("Location: index.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Login</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

body{
    background: linear-gradient(135deg, #000, #ff7700);
    height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    font-family: 'Segoe UI', sans-serif;
}

/* 💎 CARD PREMIUM */
.login-card{
    width:100%;
    max-width:420px;
    padding:40px 30px;
    border-radius:20px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(15px);
    box-shadow:0 20px 50px rgba(0,0,0,0.4);
    color:#fff;
}

/* TITRE */
.login-card h4{
    font-weight:600;
    letter-spacing:1px;
}

/* INPUT */
.form-control{
    height:50px;
    border-radius:10px;
    background:rgba(255,255,255,0.2);
    border:none;
    color:#fff;
}

.form-control::placeholder{
    color:#ddd;
}

/* ICON INPUT */
.input-group-text{
    background:rgba(255,255,255,0.2);
    border:none;
    color:#fff;
    cursor:pointer;
}

/* BOUTON */
.btn-login{
    height:50px;
    border-radius:10px;
    font-weight:bold;
    background:#ff7700;
    border:none;
    transition:0.3s;
}

.btn-login:hover{
    background:#000;
}

/* ERROR */
.alert{
    border-radius:10px;
}

</style>
</head>

<body>

<div class="login-card">

<h4 class="text-center mb-4">
<i class="fa fa-lock"></i> Admin E-SHOP
</h4>

<?php if(isset($error)): ?>
<div class="alert alert-danger text-center"><?= $error ?></div>
<?php endif; ?>

<form method="POST">

<!-- USERNAME -->
<div class="mb-3">
<div class="input-group">
<span class="input-group-text"><i class="fa fa-user"></i></span>
<input type="text" name="username" class="form-control" placeholder="Identifiant" required>
</div>
</div>

<!-- PASSWORD -->
<div class="mb-3">
<div class="input-group">
<span class="input-group-text"><i class="fa fa-lock"></i></span>

<input type="password" id="password" name="password" class="form-control" placeholder="Mot de passe" required>

<span class="input-group-text" onclick="togglePassword()">
<i class="fa fa-eye" id="eyeIcon"></i>
</span>
</div>
</div>

<button class="btn btn-login w-100" name="login">
Connexion
</button>

</form>

</div>

<script>
function togglePassword(){
    const input = document.getElementById("password");
    const icon = document.getElementById("eyeIcon");

    if(input.type === "password"){
        input.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>

</body>
</html>