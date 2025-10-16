<?php
session_start();

// Remplacez par vos valeurs (depuis GitHub)
define('GITHUB_CLIENT_ID', 'identifiant client');
define('GITHUB_CLIENT_SECRET', 'MDP Client');
define('GITHUB_REDIRECT_URI', 'http://localhost:8080/callback.php');

// Autoload Composer
require_once __DIR__ . '/vendor/autoload.php';
