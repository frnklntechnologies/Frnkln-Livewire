<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Case- and accent-insensitive "contains" matching for search boxes, on PostgreSQL, MySQL/MariaDB and SQLite.
 * "andre", "Andre" and "ANDRÉ" all match "André".
 *
 * Usage (registered as an Eloquent macro in AppServiceProvider):
 *     User::query()->whereSearch(['name', 'email'], $term)->get();
 */
class SearchQuery
{
    /**
     * Accented characters (both cases) and their plain lowercase equivalents.
     *
     * @var array<string, string>
     */
    public const ACCENT_MAP = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'Á' => 'a', 'À' => 'a', 'Â' => 'a', 'Ã' => 'a', 'Ä' => 'a', 'Å' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'Ó' => 'o', 'Ò' => 'o', 'Ô' => 'o', 'Õ' => 'o', 'Ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
        'ç' => 'c', 'Ç' => 'c', 'ñ' => 'n', 'Ñ' => 'n', 'ý' => 'y', 'ÿ' => 'y', 'Ý' => 'y',
    ];

    /**
     * Normalize a search term the same way the column expression normalizes stored values.
     */
    public static function normalize(string $term): string
    {
        return Str::lower(strtr(trim($term), self::ACCENT_MAP));
    }

    /**
     * SQL expression that lowercases and strips accents from a (wrapped) column for the given driver.
     */
    public static function columnExpression(string $wrappedColumn, string $driver): string
    {
        $lowered = "lower({$wrappedColumn})";

        return match ($driver) {
            // PostgreSQL: translate() maps character by character, no extension needed.
            'pgsql' => sprintf(
                "translate(%s, '%s', '%s')",
                $lowered,
                implode('', array_keys(self::ACCENT_MAP)),
                implode('', array_values(self::ACCENT_MAP)),
            ),
            // SQLite: lower() only folds ASCII, so every accented variant is replaced explicitly.
            'sqlite' => array_reduce(
                array_keys(self::ACCENT_MAP),
                fn (string $sql, string $from): string => "replace({$sql}, '{$from}', '".self::ACCENT_MAP[$from]."')",
                $lowered,
            ),
            // MySQL/MariaDB: the default *_ci collations already ignore case and accents.
            default => $lowered,
        };
    }

    /**
     * Constrain the query to rows where any of the columns contains the term.
     *
     * @param  array<int, string>|string  $columns
     */
    public static function apply(Builder $query, array|string $columns, string $term): Builder
    {
        $normalized = self::normalize($term);
        if ($normalized === '') {
            return $query;
        }

        $baseQuery = $query->getQuery();
        $driver = $baseQuery->getConnection()->getDriverName();
        $grammar = $baseQuery->getGrammar();
        $pattern = '%'.$normalized.'%';

        return $query->where(function (Builder $inner) use ($columns, $driver, $grammar, $pattern): void {
            foreach ((array) $columns as $column) {
                $inner->orWhereRaw(self::columnExpression($grammar->wrap($column), $driver).' like ?', [$pattern]);
            }
        });
    }
}
