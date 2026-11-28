<?php

declare(strict_types=1);

use App\Database\Db;
use App\Joke;

ini_set('display_errors', '0');

function respond(int $status, array $body): never
{
    $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo $json;
    exit;
}

function readJokeInput(): array
{
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($contentType !== 'application/json') {
        respond(415, ['error' => 'Zaglavlje Content-Type mora biti application/json.']);
    }

    try {
        $body = json_decode(file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new DomainException('Telo zahteva nije ispravan JSON.');
    }

    if (!$body instanceof stdClass) {
        throw new DomainException('Telo zahteva mora biti JSON objekat.');
    }

    $data = (array) $body;
    foreach ($data as $field => $value) {
        if (!in_array($field, Joke::FIELDS, true)) {
            throw new DomainException('Dozvoljena polja su type, joke, setup i delivery.');
        }
        if ($value !== null && !is_string($value)) {
            throw new DomainException("Polje {$field} mora biti tekst ili null.");
        }
    }
    return $data;
}

function findJoke(PDO $db, string $id, bool $forUpdate = false): array|false
{
    $sql = 'SELECT * FROM jokes WHERE id = ?';
    $statement = $db->prepare($sql . ($forUpdate ? ' FOR UPDATE' : ''));
    $statement->execute([$id]);
    return $statement->fetch();
}

$db = null;
try {
    require dirname(__DIR__) . '/vendor/autoload.php';

    $path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
    $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    if (str_ends_with($basePath, '/public') && !str_starts_with($path, $basePath . '/')) {
        $basePath = substr($basePath, 0, -strlen('/public'));
    }
    $route = substr($path, strlen($basePath));
    if (preg_match('~^/api/jokes(?:/([^/]+))?/?$~D', $route, $matches) !== 1) {
        respond(404, ['error' => 'Tražena ruta ne postoji.']);
    }

    $id = isset($matches[1]) ? ltrim(rawurldecode($matches[1]), '0') : null;
    if ($id !== null && !ctype_digit($id)) {
        respond(400, ['error' => 'ID mora biti pozitivan ceo broj.']);
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $allowed = $id === null ? ['GET', 'POST'] : ['GET', 'PUT', 'PATCH', 'DELETE'];
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        respond(405, ['error' => 'HTTP metoda nije podržana za ovu rutu.']);
    }

    if ($id === null && $method === 'GET') {
        $type = $_GET['type'] ?? null;
        if ($type !== null && !in_array($type, Joke::TYPES, true)) {
            respond(400, ['error' => 'Filter type mora biti single ili twopart.']);
        }

        $db = Db::getInstance();
        if ($type === null) {
            respond(200, $db->query('SELECT * FROM jokes ORDER BY id DESC')->fetchAll());
        }
        $statement = $db->prepare('SELECT * FROM jokes WHERE type = ? ORDER BY id DESC');
        $statement->execute([$type]);
        respond(200, $statement->fetchAll());
    }

    $input = in_array($method, ['POST', 'PUT', 'PATCH'], true) ? readJokeInput() : [];
    if ($method === 'PATCH' && $input === []) {
        throw new DomainException('Pošaljite najmanje jedno dozvoljeno polje za izmenu.');
    }
    $missingJoke = ['error' => 'Šala sa traženim ID-em ne postoji.'];
    if ($id !== null && (strlen($id) > 10 || (strlen($id) === 10 && strcmp($id, '4294967295') > 0))) {
        respond(404, $missingJoke);
    }

    $db = Db::getInstance();
    if ($method === 'GET') {
        $joke = findJoke($db, $id);
        respond($joke === false ? 404 : 200, $joke === false ? $missingJoke : $joke);
    }

    if ($method === 'DELETE') {
        $statement = $db->prepare('DELETE FROM jokes WHERE id = ?');
        $statement->execute([$id]);
        if ($statement->rowCount() === 0) {
            respond(404, $missingJoke);
        }
        respond(200, ['message' => 'Šala je obrisana.']);
    }

    $db->beginTransaction();
    if ($method === 'POST') {
        $insert = $db->prepare(
            'INSERT INTO jokes (type, joke, setup, delivery) VALUES (:type, :joke, :setup, :delivery)'
        );
        $insert->execute(Joke::normalize($input));
        $id = $db->lastInsertId();
        $saved = findJoke($db, $id);
        $db->commit();
        header('Location: ' . $basePath . '/api/jokes/' . $id);
        respond(201, ['message' => 'Šala je dodata.', 'data' => $saved]);
    }

    $current = findJoke($db, $id, true);
    if ($current === false) {
        $db->rollBack();
        respond(404, $missingJoke);
    }

    if ($method === 'PATCH') {
        if (!array_key_exists('type', $input) || $input['type'] === $current['type']) {
            $input = array_replace($current, $input);
        }
    }
    $data = Joke::normalize($input);
    $statement = $db->prepare(
        'UPDATE jokes SET type = :type, joke = :joke, setup = :setup, delivery = :delivery WHERE id = :id'
    );
    $statement->execute($data + ['id' => $id]);
    $saved = findJoke($db, $id);
    $db->commit();
    respond(200, ['message' => 'Šala je izmenjena.', 'data' => $saved]);
} catch (DomainException $error) {
    if ($db?->inTransaction()) {
        $db->rollBack();
    }
    respond(400, ['error' => $error->getMessage()]);
} catch (Throwable $error) {
    if ($db?->inTransaction()) {
        $db->rollBack();
    }
    error_log($error->getMessage());
    respond(500, ['error' => 'Došlo je do greške na serveru.']);
}
