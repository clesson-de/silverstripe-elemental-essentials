<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

/**
 * Sort criteria for listed child pages.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class PageSort
{
    /** Order of the CMS site tree. */
    public const MENU = 'menu';
    /** Alphabetical by title. */
    public const TITLE = 'title';
    /** By creation date. */
    public const CREATED = 'created';
    /** By date of the last change. */
    public const EDITED = 'edited';
    /** Random order on every request. */
    public const RANDOM = 'random';

    /** Database columns per sort criterion; random has no column. */
    private const COLUMNS = [
        self::MENU => 'Sort',
        self::TITLE => 'Title',
        self::CREATED => 'Created',
        self::EDITED => 'LastEdited',
    ];

    /** Return translated sort choices. */
    public static function options(): array
    {
        return [
            self::MENU => _t(__CLASS__ . '.MENU', 'Site tree order'),
            self::TITLE => _t(__CLASS__ . '.TITLE', 'Title'),
            self::CREATED => _t(__CLASS__ . '.CREATED', 'Creation date'),
            self::EDITED => _t(__CLASS__ . '.EDITED', 'Last changed'),
            self::RANDOM => _t(__CLASS__ . '.RANDOM', 'Random'),
        ];
    }

    /** Resolve a sort label. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }

    /** Return the database column of a criterion, or null for random order. */
    public static function column(string $value): ?string
    {
        return self::COLUMNS[$value] ?? null;
    }
}
