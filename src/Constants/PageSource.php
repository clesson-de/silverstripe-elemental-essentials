<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

/**
 * Starting page of a page list.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class PageSource
{
    /** The page the element is placed on. */
    public const CURRENT = 'current';
    /** A page selected in the site tree. */
    public const SELECTED = 'selected';

    /** Return translated source choices. */
    public static function options(): array
    {
        return [
            self::CURRENT => _t(__CLASS__ . '.CURRENT', 'Current page'),
            self::SELECTED => _t(__CLASS__ . '.SELECTED', 'Selected page'),
        ];
    }

    /** Resolve a source label. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }
}
