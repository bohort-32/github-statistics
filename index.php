<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
    <title>TP GitHub OAuth</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; margin: 100px; }
        a { display: inline-block; padding: 10px 20px; background: #333; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>TP : Authentification GitHub</h1>
    <?php if (!isset($_SESSION['user'])): ?>
        <a href="auth.php">Se connecter avec GitHub</a>
    <?php else: ?>
        <p>Vous êtes déjà connecté. <a href="profile.php">Voir votre profil</a>.</p>
    <?php endif; ?>
</body>
</html>
