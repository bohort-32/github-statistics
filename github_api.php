<?php
function getUserRepos($accessToken) {
    $cacheFile = 'cache/user_repos.json';
    $cacheTime = 3600; // 1 heure

    // Vérifier si le cache existe et n'est pas expiré
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
        return json_decode(file_get_contents($cacheFile), true);
    }

    $url = "https://api.github.com/user/repos?sort=pushed&per_page=100";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: token $accessToken",
        "User-Agent: GitHub-Stats-App",
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $repos = json_decode($response, true);
        file_put_contents($cacheFile, $response); // Mettre en cache
        return $repos;
    } else {
        // En cas d'erreur, retourner le cache s'il existe
        if (file_exists($cacheFile)) {
            return json_decode(file_get_contents($cacheFile), true);
        }
        return [];
    }
}

function getRepoLanguages($accessToken, $repoOwner, $repoName) {
    $cacheFile = "cache/{$repoOwner}_{$repoName}_languages.json";
    $cacheTime = 86400; // 24 heures

    // Vérifier le cache
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
        return json_decode(file_get_contents($cacheFile), true);
    }

    $url = "https://api.github.com/repos/$repoOwner/$repoName/languages";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: token $accessToken",
        "User-Agent: GitHub-Stats-App",
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $languages = json_decode($response, true);
        // Créer le dossier cache s'il n'existe pas
        if (!file_exists('cache')) {
            mkdir('cache', 0777, true);
        }
        file_put_contents($cacheFile, $response);
        return $languages;
    } else {
        // Retourner le cache s'il existe
        if (file_exists($cacheFile)) {
            return json_decode(file_get_contents($cacheFile), true);
        }
        return [];
    }
}
