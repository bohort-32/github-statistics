<?php
require_once 'config.php';

use League\OAuth2\Client\Provider\Github;

// Vérification CSRF
if (empty($_GET['state']) || ($_GET['state'] !== $_SESSION['oauth2state'])) {
    die('État CSRF invalide. Tentative de piratage ?');
}

// Initialisation du provider
$provider = new Github([
    'clientId'     => GITHUB_CLIENT_ID,
    'clientSecret' => GITHUB_CLIENT_SECRET,
    'redirectUri'  => GITHUB_REDIRECT_URI,
]);

try {
    // Échange du code contre un token
    $token = $provider->getAccessToken('authorization_code', [
        'code' => $_GET['code']
    ]);

    // Récupération des infos utilisateur
    $user = $provider->getResourceOwner($token);

    // Stocker le token et les données utilisateur en session
    $_SESSION['user'] = [
        'id'        => $user->getId(),
        'login'     => $user->getNickname(),
        'email'     => $user->getEmail(),
        'avatar'    => $user->toArray()['avatar_url'],
        'name'      => $user->getName(),
        'token'     => $token->getToken(), // <-- Ajout du token pour les requêtes API
    ];

    // Redirection vers la page de profil
    header('Location: profile.php');
    exit();

} catch (Exception $e) {
    die('Erreur d\'authentification : ' . $e->getMessage());
}
