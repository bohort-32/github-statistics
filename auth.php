<?php
require_once 'config.php';

use League\OAuth2\Client\Provider\Github;

$provider = new Github([
    'clientId'     => GITHUB_CLIENT_ID,
    'clientSecret' => GITHUB_CLIENT_SECRET,
    'redirectUri'  => GITHUB_REDIRECT_URI,
]);

// Génère l'URL d'authentification
$authUrl = $provider->getAuthorizationUrl([
    'scope' => ['user:email'] // Demande l'email de l'utilisateur
]);

// Stocke l'état CSRF pour la sécurité
$_SESSION['oauth2state'] = $provider->getState();

// Redirige vers GitHub
header('Location: ' . $authUrl);
exit();
