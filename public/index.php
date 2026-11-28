<?php

declare(strict_types=1);

use App\Database\Db;
use App\JokeImport;
use GuzzleHttp\Client;

$jokes = [];
$message = null;
try {
    require dirname(__DIR__) . '/vendor/autoload.php';
    $db = Db::getInstance();
    $message = JokeImport::refresh($db, new Client());

    $jokes = $db->query('SELECT * FROM jokes ORDER BY id DESC LIMIT 10')->fetchAll();
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $message = 'Trenutno nije moguće učitati šale iz baze.';
}

function escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="sr-Latn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Programerske šale</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main>
        <header class="page-header">
            <h1>Programerske šale</h1>
            <p>Najnovije šale iz baze</p>
        </header>

        <?php if ($message !== null): ?>
            <p class="notice" role="alert"><?= escape($message) ?></p>
        <?php endif; ?>

        <?php if ($jokes === []): ?>
            <p class="empty">Još nema sačuvanih šala.</p>
        <?php else: ?>
            <ol class="jokes">
                <?php foreach ($jokes as $joke): ?>
                    <li class="joke">
                        <?php if ($joke['type'] === 'single'): ?>
                            <p><?= escape($joke['joke']) ?></p>
                        <?php else: ?>
                            <p><?= escape($joke['setup']) ?></p>
                            <p class="delivery"><?= escape($joke['delivery']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </main>
</body>
</html>
