<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

/**
 * Supported video presentation modes.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class VideoMode
{
    /** Inline video with native controls. */
    public const CONTROLS = 'controls';
    /** Muted looping inline video. */
    public const DECORATIVE = 'decorative';
    /** Clickable poster opens a video dialog. */
    public const MODAL = 'modal';

    /** Return translated presentation choices. */
    public static function options(): array
    {
        return [
            self::CONTROLS => _t(__CLASS__ . '.CONTROLS', 'Inline with controls'),
            self::DECORATIVE => _t(__CLASS__ . '.DECORATIVE', 'Decorative (muted and looping)'),
            self::MODAL => _t(__CLASS__ . '.MODAL', 'Preview image with video modal'),
        ];
    }

    /** Resolve a presentation label. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }
}
