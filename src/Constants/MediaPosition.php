<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

/**
 * Media positions relative to rich text.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class MediaPosition
{
    /** Media before text horizontally. */
    public const LEFT = 'left';
    /** Media after text horizontally. */
    public const RIGHT = 'right';
    /** Media above text. */
    public const TOP = 'top';
    /** Media below text. */
    public const BOTTOM = 'bottom';

    /** Return translated position choices. */
    public static function options(): array
    {
        return [
            self::LEFT => _t(__CLASS__ . '.LEFT', 'Left'),
            self::RIGHT => _t(__CLASS__ . '.RIGHT', 'Right'),
            self::TOP => _t(__CLASS__ . '.TOP', 'Above'),
            self::BOTTOM => _t(__CLASS__ . '.BOTTOM', 'Below'),
        ];
    }

    /** Resolve a position label. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }
}
