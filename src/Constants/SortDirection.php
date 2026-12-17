<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

/**
 * Sort directions.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class SortDirection
{
    /** Ascending: A to Z, oldest first. */
    public const ASC = 'ASC';
    /** Descending: Z to A, newest first. */
    public const DESC = 'DESC';

    /** Return translated direction choices. */
    public static function options(): array
    {
        return [
            self::ASC => _t(__CLASS__ . '.ASC', 'Ascending'),
            self::DESC => _t(__CLASS__ . '.DESC', 'Descending'),
        ];
    }

    /** Resolve a direction label. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }
}
