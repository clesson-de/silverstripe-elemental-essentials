<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

/**
 * Pages listed relative to the starting page of a page list.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class PageRelation
{
    /** Direct children of the starting page. */
    public const CHILDREN = 'children';
    /** Pages with the same parent as the starting page. */
    public const SIBLINGS = 'siblings';

    /** Return translated relation choices. */
    public static function options(): array
    {
        return [
            self::CHILDREN => _t(__CLASS__ . '.CHILDREN', 'Child pages'),
            self::SIBLINGS => _t(__CLASS__ . '.SIBLINGS', 'Sibling pages'),
        ];
    }

    /** Resolve a relation label. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }
}
