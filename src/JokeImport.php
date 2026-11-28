<?php

declare(strict_types=1);

namespace App;

use GuzzleHttp\ClientInterface;
use PDO;
use RuntimeException;
use Throwable;

final class JokeImport
{
    private const URL = 'https://v2.jokeapi.dev/joke/Programming?amount=10';

    public static function refresh(PDO $db, ClientInterface $client): ?string
    {
        $lock = "SHA2(CONCAT('jokeapi:', DATABASE()), 256)";
        if ((int) $db->query("SELECT GET_LOCK($lock, 0)")->fetchColumn() !== 1) {
            return null;
        }

        try {
            $lastAttempt = $db->query(
                'SELECT date_time < NOW() - INTERVAL 5 MINUTE FROM logs ORDER BY id DESC LIMIT 1'
            )->fetchColumn();
            if ($lastAttempt !== false && !(bool) $lastAttempt) {
                return null;
            }

            $db->prepare('INSERT INTO logs (url) VALUES (?)')->execute([self::URL]);

            $response = $client->request('GET', self::URL, [
                'timeout' => 8,
                'connect_timeout' => 4,
                'allow_redirects' => false,
            ]);
            $payload = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            if ($response->getStatusCode() !== 200 || ($payload['error'] ?? null) !== false
                || !is_array($payload['jokes'] ?? null) || count($payload['jokes']) !== 10) {
                throw new RuntimeException('JokeAPI nije vratio očekivanih deset šala.');
            }

            $db->beginTransaction();
            $insert = $db->prepare(
                'INSERT INTO jokes (type, joke, setup, delivery) VALUES (:type, :joke, :setup, :delivery)'
            );
            foreach ($payload['jokes'] as $joke) {
                $insert->execute(Joke::normalize($joke));
            }
            $db->commit();

            return null;
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log($error->getMessage());
            return 'Trenutno nije moguće preuzeti nove šale sa JokeAPI-ja.';
        } finally {
            $db->query("SELECT RELEASE_LOCK($lock)")->closeCursor();
        }
    }
}
