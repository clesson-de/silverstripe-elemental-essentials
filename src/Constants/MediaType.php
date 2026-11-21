<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

/**
 * Available media kinds for the text element.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class MediaType
{
    /** Text without accompanying media. */
    public const NONE = 'none';
    /** Image media. */
    public const IMAGE = 'image';
    /** Native video media. */
    public const VIDEO = 'video';
    /** Native audio media. */
    public const AUDIO = 'audio';

    /** Return translated media choices. */
    public static function options(): array
    {
        return [
            self::NONE => _t(__CLASS__ . '.NONE', 'Text only'),
            self::IMAGE => _t(__CLASS__ . '.IMAGE', 'Image'),
            self::VIDEO => _t(__CLASS__ . '.VIDEO', 'Video'),
            self::AUDIO => _t(__CLASS__ . '.AUDIO', 'Audio'),
        ];
    }

    /** Resolve a media label. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }
}
