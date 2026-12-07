
<?php
// GITHUB INTELLIGENCE — Developer Analytics Engine

declare(strict_types=1);

function githubAPI(string $endpoint): array {
    $url = "https://api.github.com/" . $endpoint;

    $context = stream_context_create([
        "http" => [
            "method" => "GET",
            "header" => [
                "User-Agent: GitHub-Intelligence-App",
                "Accept: application/vnd.github+json"
            ],
            "timeout" => 10
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        throw new Exception("Unable to connect to GitHub API.");
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        throw new Exception("Invalid response from GitHub.");
    }

    return $data;
}

function escape(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$user = null;
$repos = [];
$error = null;
$languageStats = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");

    if (!preg_match('/^[a-zA-Z0-9-]{1,39}$/', $username)) {
        $error = "Invalid GitHub username.";
    } else {
        try {
            $user = githubAPI("users/" . rawurlencode($username));
            $repos = githubAPI(
                "users/" . rawurlencode($username) . "/repos?per_page=100&sort=updated"
            );

            if (isset($user["message"])) {
                throw new Exception("GitHub user not found.");
            }

            if (!is_array($repos)) {
                throw new Exception("Unable to retrieve repositories.");
            }

            foreach ($repos as $repo) {
                if (!empty($repo["language"])) {
                    $lang = $repo["language"];
                    $languageStats[$lang] = ($languageStats[$lang] ?? 0) + 1;
                }
            }

            arsort($languageStats);

            usort($repos, function ($a, $b) {
                return ($b["stargazers_count"] ?? 0)
                     <=> ($a["stargazers_count"] ?? 0);
            });

        } catch (Throwable $e) {
            $error = $e->getMessage();
            $user = null;
            $repos = [];
        }
    }
}

$totalStars = array_sum(array_column($repos, "stargazers_count"));
$totalForks = array_sum(array_column($repos, "forks_count"));
$totalRepos = count($repos);
$topLanguage = array_key_first($languageStats) ?? "Not detected";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GitHub Intelligence | Developer Analytics</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #080b14;
    color: #e8edff;
    font-family: Arial, sans-serif;
    min-height: 100vh;
}

header {
    padding: 25px 8%;
    border-bottom: 1px solid #20283b;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    color: #8c9eff;
}

.logo span {
    color: white;
}

.status {
    color: #55e6a5;
    font-size: 12px;
}

main {
    max-width: 1100px;
    margin: 65px auto;
    padding: 20px;
}

.hero {
    text-align: center;
    margin-bottom: 45px;
}

.hero h1 {
    font-size: clamp(32px, 6vw, 55px);
    margin-bottom: 15px;
    background: linear-gradient(90deg, #fff, #8298ff);
    background-clip: text;
    color: transparent;
}

.hero p {
    color: #929db8;
    line-height: 1.7;
}

.search {
    display: flex;
    max-width: 600px;
    margin: 30px auto;
    background: #121a2b;
    border: 1px solid #303e5e;
    border-radius: 12px;
    padding: 7px;
}

.search input {
    flex: 1;
    min-width: 0;
    background: transparent;
    border: none;
    outline: none;
    color: white;
    padding: 14px;
    font-size: 15px;
}

.search button {
    background: #7189ff;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
}

.search button:hover {
    background: #526cff;
}

.error {
    background: #381d2a;
    color: #ff9bad;
    padding: 15px;
    border-radius: 8px;
    margin: 20px auto;
    max-width: 600px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 20px;
    background: #111a2b;
    border: 1px solid #263451;
    border-radius: 15px;
    padding: 25px;
    margin: 35px 0 20px;
}

.avatar {
    width: 90px;
    height: 90px;
    border-radius: 50%;
}

.profile h2 {
    margin-bottom: 8px;
}

.profile p {
    color: #9aa8c5;
    font-size: 14px;
    margin-top: 5px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin: 20px 0;
}

.card {
    background: #111a2b;
    border: 1px solid #263451;
    border-radius: 12px;
    padding: 23px;
}

.card small {
    color: #8e9bb7;
}

.card h2 {
    font-size: 30px;
    margin-top: 12px;
    color: #8da0ff;
}

.section-title {
    margin: 35px 0 17px;
}

.repo {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    align-items: center;
    background: #111a2b;
    border: 1px solid #263451;
    padding: 18px;
    border-radius: 10px;
    margin-bottom: 10px;
}

.repo a {
    color: #9aaeff;
    text-decoration: none;
    font-weight: bold;
}

.repo p {
    color: #8794af;
    font-size: 13px;
    margin-top: 7px;
}

.repo-stats {
    color: #c1cbed;
    white-space: nowrap;
    font-size: 13px;
}

.language {
    display: flex;
    justify-content: space-between;
    padding: 13px 0;
    border-bottom: 1px solid #263451;
    color: #b7c4e4;
}

footer {
    text-align: center;
    color: #65728e;
    padding: 40px 15px;
    font-size: 12px;
}

@media(max-width: 650px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .profile {
        align-items: flex-start;
    }

    .avatar {
        width: 65px;
        height: 65px;
    }

    .repo {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">GITHUB<span> INTELLIGENCE.</span></div>
    <div class="status">● SYSTEM ONLINE</div>
</header>

<main>

<section class="hero">
    <h1>Know Your Code.</h1>
    <p>
        An intelligent developer analytics engine.<br>
        Explore GitHub profiles, repositories and programming statistics.
    </p>

    <form class="search" method="POST">
        <input
            type="text"
            name="username"
            placeholder="Enter GitHub username..."
            maxlength="39"
            required
        >
        <button type="submit">Analyze →</button>
    </form>
</section>

<?php if ($error): ?>
    <div class="error"><?= escape($error) ?></div>
<?php endif; ?>

<?php if ($user): ?>

<section class="profile">
    <img class="avatar"
         src="<?= escape($user["avatar_url"]) ?>"
         alt="GitHub avatar">

    <div>
        <h2><?= escape($user["name"] ?? $user["login"]) ?></h2>
        <p>@<?= escape($user["login"]) ?></p>
        <p><?= escape($user["bio"] ?? "No biography available.") ?></p>
        <p>
            Followers: <?= (int)$user["followers"] ?>
            · Following: <?= (int)$user["following"] ?>
        </p>
        <p>
            <a href="<?= escape($user["html_url"]) ?>"
               target="_blank" rel="noopener"
               style="color:#91a5ff">View GitHub Profile ↗</a>
        </p>
    </div>
</section>

<h3 class="section-title">Developer Statistics</h3>

<section class="stats">
    <div class="card">
        <small>PUBLIC REPOSITORIES</small>
        <h2><?= number_format($totalRepos) ?></h2>
    </div>

    <div class="card">
        <small>TOTAL STARS</small>
        <h2><?= number_format($totalStars) ?></h2>
    </div>

    <div class="card">
        <small>TOTAL FORKS</small>
        <h2><?= number_format($totalForks) ?></h2>
    </div>

    <div class="card">
        <small>TOP LANGUAGE</small>
        <h2 style="font-size:22px">
            <?= escape($topLanguage) ?>
        </h2>
    </div>
</section>

<h3 class="section-title">Programming Language Analysis</h3>

<div class="card">
    <?php if ($languageStats): ?>
        <?php foreach ($languageStats as $language => $count): ?>
            <div class="language">
                <span><?= escape($language) ?></span>
                <strong><?= (int)$count ?> repositories</strong>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No language information available.</p>
    <?php endif; ?>
</div>

<h3 class="section-title">Top Repositories</h3>

<?php foreach (array_slice($repos, 0, 10) as $repo): ?>
    <div class="repo">
        <div>
            <a href="<?= escape($repo["html_url"]) ?>"
               target="_blank" rel="noopener">
                <?= escape($repo["name"]) ?> ↗
            </a>
            <p><?= escape($repo["description"] ?? "No description") ?></p>
            <p><?= escape($repo["language"] ?? "Unknown language") ?></p>
        </div>

        <div class="repo-stats">
            ★ <?= (int)$repo["stargazers_count"] ?>
            &nbsp;⑂ <?= (int)$repo["forks_count"] ?>
        </div>
    </div>
<?php endforeach; ?>

<?php endif; ?>

</main>

<footer>
    GITHUB INTELLIGENCE ENGINE · POWERED BY PHP & GITHUB REST API
</footer>

</body>
</html>
