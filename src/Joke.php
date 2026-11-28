<?php

declare(strict_types=1);

namespace App;

use DomainException;

final class Joke
{
    public const TYPES = ['single', 'twopart'];
    public const FIELDS = ['type', 'joke', 'setup', 'delivery'];

    public static function normalize(array $data): array
    {
        $type = $data['type'] ?? null;
        if (!in_array($type, self::TYPES, true)) {
            throw new DomainException('Tip šale mora biti single ili twopart.');
        }

        // Svaki tip čuva samo svoja tekstualna polja. MySQL TEXT prima do 65.535 bajtova.
        $fields = $type === 'single' ? ['joke'] : ['setup', 'delivery'];
        $joke = ['type' => $type, 'joke' => null, 'setup' => null, 'delivery' => null];
        foreach ($fields as $field) {
            $value = $data[$field] ?? null;
            if (!is_string($value) || preg_match('/^\s*$/u', $value) === 1) {
                throw new DomainException("Polje {$field} mora sadržati neprazan tekst.");
            }
            if (strlen($value) > 65535) {
                throw new DomainException("Tekst u polju {$field} je predugačak.");
            }
            $joke[$field] = $value;
        }

        return $joke;
    }
}
