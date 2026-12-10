<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent cast for vector embeddings.
 *
 * Stores vectors as compact JSON array strings ("[0.1,0.2,...]"), which are
 * accepted natively by both PostgreSQL pgvector (`vector(1536)`) and SQLite `json` columns.
 *
 * @implements CastsAttributes<list<float>|null, list<float>|string|null>
 */
class VectorCast implements CastsAttributes
{
    /**
     * Cast the given value from storage to a PHP float array.
     *
     * @param  array<string, mixed>  $attributes
     * @return list<float>|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return array_values(array_map('floatval', $value));
        }

        if (! is_string($value)) {
            return null;
        }

        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            return null;
        }

        return array_values(array_map('floatval', $decoded));
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $value = $decoded;
            } else {
                return null;
            }
        }

        if (! is_array($value) || $value === []) {
            return null;
        }

        $floats = array_values(array_map('floatval', $value));

        return json_encode($floats, JSON_THROW_ON_ERROR);
    }
}
