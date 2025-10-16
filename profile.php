<?php
session_start();
// Masquer les warnings
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit();
}

session_start();
require_once 'github_api.php';

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit();
}



$user = $_SESSION['user'];
$accessToken = $user['token'];

// Récupérer les dépôts (avec cache)
$repos = getUserRepos($accessToken);
$cachedRepos = json_decode(file_get_contents('cache/repos.json'), true) ?? [];
if (empty($cachedRepos)) {
    file_put_contents('cache/repos.json', json_encode($repos));
} else {
    $repos = $cachedRepos;
}

// Calculer les statistiques globales
$totalStars = 0;
$totalForks = 0;
$totalSize = 0;
$languages = [];
$starsPerRepo = [];
$forksPerRepo = [];
$sizesPerRepo = [];
$reposByLanguage = [];
$recentUpdates = [];

foreach ($repos as $repo) {
    $totalStars += $repo['stargazers_count'];
    $totalForks += $repo['forks_count'];
    $totalSize += $repo['size'];

    // Récupérer les langages pour chaque dépôt (avec cache)
    $cacheFile = "cache/{$repo['name']}_languages.json";
    if (file_exists($cacheFile)) {
        $repoLanguages = json_decode(file_get_contents($cacheFile), true);
    } else {
        $repoLanguages = getRepoLanguages($accessToken, $repo['owner']['login'], $repo['name']);
        file_put_contents($cacheFile, json_encode($repoLanguages));
    }

    foreach ($repoLanguages as $lang => $bytes) {
        if (!isset($languages[$lang])) {
            $languages[$lang] = 0;
        }
        $languages[$lang] += $bytes;

        if (!isset($reposByLanguage[$lang])) {
            $reposByLanguage[$lang] = 0;
        }
        $reposByLanguage[$lang]++;
    }

    // Pour les graphiques
    $starsPerRepo[] = ['name' => $repo['name'], 'stars' => $repo['stargazers_count']];
    $forksPerRepo[] = ['name' => $repo['name'], 'forks' => $repo['forks_count']];
    $sizesPerRepo[] = ['name' => $repo['name'], 'size' => $repo['size']];

    // Dernières mises à jour
    $recentUpdates[] = [
        'name' => $repo['name'],
        'updated_at' => $repo['updated_at'],
        'url' => $repo['html_url']
    ];
}

// Trier les mises à jour récentes
usort($recentUpdates, function($a, $b) {
    return strtotime($b['updated_at']) - strtotime($a['updated_at']);
});
$recentUpdates = array_slice($recentUpdates, 0, 5);

// Trier les dépôts par stars (pour le tableau)
usort($repos, function($a, $b) {
    return $b['stargazers_count'] - $a['stargazers_count'];
});

// Couleurs pour les langages (pour le graphique)
$languageColors = [
    'JavaScript' => '#f1e05a',
    'Python' => '#3572A5',
    'PHP' => '#4F5D95',
    'Java' => '#b07219',
    'C++' => '#f34b7d',
    'C#' => '#178600',
    'Ruby' => '#701516',
    'Go' => '#00ADD8',
    'TypeScript' => '#2b7489',
    'HTML' => '#e34c26',
    'CSS' => '#563d7c',
    'Swift' => '#ffac45',
    'Kotlin' => '#F18E33',
    'Rust' => '#dea584',
    'Scala' => '#c22d40',
    'Shell' => '#89e051',
    'Other' => '#6e6e6e'
];

// Préparer les données pour les graphiques
$topLanguages = array_slice($languages, 0, 5);
$languageLabels = array_keys($topLanguages);
$languageData = array_values($topLanguages);
$languageColorsData = array_map(function($lang) use ($languageColors) {
    return $languageColors[$lang] ?? '#6e6e6e';
}, $languageLabels);

// Top 5 dépôts par stars
$topReposByStars = array_slice($starsPerRepo, 0, 5);
$topReposByStars = array_reverse($topReposByStars); // Pour Chart.js
$topRepoNames = array_column($topReposByStars, 'name');
$topRepoStars = array_column($topReposByStars, 'stars');

// Créer le dossier de cache s'il n'existe pas
if (!file_exists('cache')) {
    mkdir('cache', 0777, true);
}
?>

<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil GitHub - <?php echo htmlspecialchars($user['login']); ?></title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/luxon@3.0.1"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-luxon@1.2.0"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="user-info">
                <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" class="user-avatar">
                <div class="user-details">
                    <h1><?php echo htmlspecialchars($user['name'] ?? $user['login']); ?></h1>
                    <p>@<?php echo htmlspecialchars($user['login']); ?></p>
                    <p><?php echo htmlspecialchars($user['email'] ?? 'Email non fourni'); ?></p>
                </div>
            </div>
            <button class="theme-toggle" id="themeToggle">
                🌙 Thème sombre
            </button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>📂 Dépôts publics</h3>
                <div class="stat-value"><?php echo count($repos); ?></div>
                <div class="stat-desc">Nombre total de dépôts</div>
            </div>
            <div class="stat-card">
                <h3>⭐ Stars totales</h3>
                <div class="stat-value"><?php echo number_format($totalStars); ?></div>
                <div class="stat-desc">Popularité de vos projets</div>
            </div>
            <div class="stat-card">
                <h3>🍴 Forks totaux</h3>
                <div class="stat-value"><?php echo number_format($totalForks); ?></div>
                <div class="stat-desc">Nombre de copies de vos projets</div>
            </div>
            <div class="stat-card">
                <h3>💾 Espace utilisé</h3>
                <div class="stat-value"><?php echo number_format($totalSize / 1024, 1); ?> Mo</div>
                <div class="stat-desc">Taille totale de vos dépôts</div>
            </div>
            <div class="stat-card">
                <h3>🌐 Langages utilisés</h3>
                <div class="stat-value"><?php echo count($languages); ?></div>
                <div class="stat-desc">Diversité de vos projets</div>
            </div>
            <div class="stat-card">
                <h3>🕒 Dernière activité</h3>
                <div class="stat-value">
                    <?php echo date('d/m/Y', strtotime($recentUpdates[0]['updated_at'] ?? 'now')); ?>
                </div>
                <div class="stat-desc">Mise à jour du projet <?php echo htmlspecialchars($recentUpdates[0]['name'] ?? ''); ?></div>
            </div>
        </div>

        <div class="charts-container">
            <div class="chart-card">
                <h3>📊 Top 5 dépôts par stars</h3>
                <canvas id="starsChart"></canvas>
            </div>
            <div class="chart-card">
                <h3>🍴 Top 5 dépôts par forks</h3>
                <canvas id="forksChart"></canvas>
            </div>
        </div>

        <div class="charts-container">
            <div class="chart-card">
                <h3>🎨 Répartition des langages (Top 5)</h3>
                <canvas id="languagesChart"></canvas>
            </div>
            <div class="chart-card">
                <h3>📦 Taille des dépôts (Top 5)</h3>
                <canvas id="sizesChart"></canvas>
            </div>
        </div>

        <div class="repos-section">
            <div class="repos-header">
                <h2>📋 Vos dépôts GitHub</h2>
                <div class="repo-filters">
                    <select id="sortSelect">
                        <option value="stars">⭐ Trier par stars</option>
                        <option value="forks">🍴 Trier par forks</option>
                        <option value="size">💾 Trier par taille</option>
                        <option value="updated">🕒 Trier par mise à jour</option>
                    </select>
                    <input type="text" id="searchInput" placeholder="Rechercher un dépôt...">
                </div>
            </div>

            <div class="repo-table-container">
                <table class="repo-table">
                    <thead>
                        <tr>
                            <th>Dépôt</th>
                            <th>⭐ Stars</th>
                            <th>🍴 Forks</th>
                            <th>🌐 Langage</th>
                            <th>💾 Taille</th>
                            <th>🕒 Mis à jour</th>
                        </tr>
                    </thead>
                    <tbody id="reposTableBody">
                        <?php foreach ($repos as $repo): ?>
                            <tr>
                                <td class="repo-name">
                                    <span class="language-color" style="background: <?php echo $languageColors[$repo['language'] ?? 'Other'] ?? '#6e6e6e'; ?>;"></span>
                                    <a href="<?php echo htmlspecialchars($repo['html_url']); ?>" target="_blank">
                                        <?php echo htmlspecialchars($repo['name']); ?>
                                    </a>
                                </td>
                                <td><?php echo number_format($repo['stargazers_count']); ?></td>
                                <td><?php echo number_format($repo['forks_count']); ?></td>
                                <td><?php echo htmlspecialchars($repo['language'] ?? 'Aucun'); ?></td>
                                <td><?php echo number_format($repo['size']); ?> Ko</td>
                                <td><?php echo date('d/m/Y', strtotime($repo['updated_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="recent-updates">
            <h2>🔄 Dernières mises à jour</h2>
            <div class="updates-list">
                <?php foreach ($recentUpdates as $update): ?>
                    <div class="update-item">
                        <a href="<?php echo htmlspecialchars($update['url']); ?>" target="_blank">
                            <?php echo htmlspecialchars($update['name']); ?>
                        </a>
                        <span>mis à jour le <?php echo date('d/m/Y à H:i', strtotime($update['updated_at'])); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script src="assets/js/theme.js"></script>
    <script>
        // Graphique des stars
        const starsCtx = document.getElementById('starsChart').getContext('2d');
        const starsChart = new Chart(starsCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_reverse($topRepoNames)); ?>,
                datasets: [{
                    label: 'Nombre de stars',
                    data: <?php echo json_encode(array_reverse($topRepoStars)); ?>,
                    backgroundColor: 'rgba(88, 101, 242, 0.7)',
                    borderColor: 'rgba(88, 101, 242, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.raw + ' stars';
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Graphique des forks
        const forksData = <?php echo json_encode(array_slice($forksPerRepo, 0, 5)); ?>;
        const forksRepoNames = forksData.map(item => item.name).reverse();
        const forksRepoForks = forksData.map(item => item.forks).reverse();

        const forksCtx = document.getElementById('forksChart').getContext('2d');
        const forksChart = new Chart(forksCtx, {
            type: 'bar',
            data: {
                labels: forksRepoNames,
                datasets: [{
                    label: 'Nombre de forks',
                    data: forksRepoForks,
                    backgroundColor: 'rgba(71, 82, 196, 0.7)',
                    borderColor: 'rgba(71, 82, 196, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.raw + ' forks';
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Graphique des langages
        const languagesCtx = document.getElementById('languagesChart').getContext('2d');
        const languagesChart = new Chart(languagesCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($languageLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($languageData); ?>,
                    backgroundColor: <?php echo json_encode($languageColorsData); ?>,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'right' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${percentage}%`;
                            }
                        }
                    }
                }
            }
        });

        // Graphique des tailles
        const sizesData = <?php echo json_encode(array_slice($sizesPerRepo, 0, 5)); ?>;
        const sizesRepoNames = sizesData.map(item => item.name).reverse();
        const sizesRepoSizes = sizesData.map(item => item.size).reverse();

        const sizesCtx = document.getElementById('sizesChart').getContext('2d');
        const sizesChart = new Chart(sizesCtx, {
            type: 'bar',
            data: {
                labels: sizesRepoNames,
                datasets: [{
                    label: 'Taille (Ko)',
                    data: sizesRepoSizes,
                    backgroundColor: 'rgba(241, 196, 15, 0.7)',
                    borderColor: 'rgba(241, 196, 15, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.raw + ' Ko';
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Tri et recherche des dépôts
        document.getElementById('sortSelect').addEventListener('change', function() {
            sortRepos(this.value);
        });

        document.getElementById('searchInput').addEventListener('input', function() {
            searchRepos(this.value);
        });

        function sortRepos(criterion) {
            const tableBody = document.getElementById('reposTableBody');
            const rows = Array.from(tableBody.querySelectorAll('tr'));
            const repos = <?php echo json_encode($repos); ?>;

            let sortedRepos;
            switch (criterion) {
                case 'stars':
                    sortedRepos = [...repos].sort((a, b) => b.stargazers_count - a.stargazers_count);
                    break;
                case 'forks':
                    sortedRepos = [...repos].sort((a, b) => b.forks_count - a.forks_count);
                    break;
                case 'size':
                    sortedRepos = [...repos].sort((a, b) => b.size - a.size);
                    break;
                case 'updated':
                    sortedRepos = [...repos].sort((a, b) => new Date(b.updated_at) - new Date(a.updated_at));
                    break;
                default:
                    sortedRepos = repos;
            }

            tableBody.innerHTML = '';
            sortedRepos.forEach(repo => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td class="repo-name">
                        <span class="language-color" style="background: ${getLanguageColor(repo.language)};"></span>
                        <a href="${repo.html_url}" target="_blank">
                            ${repo.name}
                        </a>
                    </td>
                    <td>${numberFormat(repo.stargazers_count)}</td>
                    <td>${numberFormat(repo.forks_count)}</td>
                    <td>${repo.language || 'Aucun'}</td>
                    <td>${numberFormat(repo.size)} Ko</td>
                    <td>${new Date(repo.updated_at).toLocaleDateString('fr-FR')}</td>
                `;
                tableBody.appendChild(row);
            });
        }

        function searchRepos(query) {
            const tableBody = document.getElementById('reposTableBody');
            const rows = tableBody.querySelectorAll('tr');
            const lowerQuery = query.toLowerCase();

            rows.forEach(row => {
                const repoName = row.querySelector('a').textContent.toLowerCase();
                if (repoName.includes(lowerQuery)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function getLanguageColor(language) {
            const colors = <?php echo json_encode($languageColors); ?>;
            return colors[language] || '#6e6e6e';
        }

        function numberFormat(num) {
            return new Intl.NumberFormat('fr-FR').format(num);
        }
    </script>
</body>
</html>
