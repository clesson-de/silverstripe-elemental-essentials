<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

/**
 * Shared field identifiers and translated labels.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class ElementFields
{
    /** Rich-text content. */
    public const BODY = 'Body';
    /** Selected media kind. */
    public const MEDIA_TYPE = 'MediaType';
    /** Position relative to text. */
    public const MEDIA_POSITION = 'MediaPosition';
    /** Image relation. */
    public const IMAGE = 'Image';
    /** Video relation. */
    public const VIDEO = 'Video';
    /** Audio relation. */
    public const AUDIO = 'Audio';
    /** Video poster relation. */
    public const POSTER = 'Poster';
    /** Image alternative text. */
    public const ALT_TEXT = 'AltText';
    /** Image modal switch. */
    public const OPEN_IN_MODAL = 'OpenInModal';
    /** Video presentation mode. */
    public const VIDEO_MODE = 'VideoMode';
    /** Dedicated rich-text editor configuration. */
    public const EDITOR_CONFIG = 'TextMediaElement_Body_EditorConfig';
    /** Primary CMS tab. */
    public const MAIN_TAB = 'Root.Main';
    /** Maximum inline image width, overridable in templates. */
    public const IMAGE_WIDTH = 1600;

    /** Return translated field labels. */
    public static function options(): array
    {
        return [
            self::BODY => _t(__CLASS__ . '.BODY', 'Text'),
            self::MEDIA_TYPE => _t(__CLASS__ . '.MEDIA_TYPE', 'Media type'),
            self::MEDIA_POSITION => _t(__CLASS__ . '.MEDIA_POSITION', 'Media position'),
            self::IMAGE => _t(__CLASS__ . '.IMAGE', 'Image'),
            self::VIDEO => _t(__CLASS__ . '.VIDEO', 'Video'),
            self::AUDIO => _t(__CLASS__ . '.AUDIO', 'Audio'),
            self::POSTER => _t(__CLASS__ . '.POSTER', 'Preview image'),
            self::ALT_TEXT => _t(__CLASS__ . '.ALT_TEXT', 'Image alternative text'),
            self::OPEN_IN_MODAL => _t(__CLASS__ . '.OPEN_IN_MODAL', 'Open original image in a modal'),
            self::VIDEO_MODE => _t(__CLASS__ . '.VIDEO_MODE', 'Video presentation'),
        ];
    }

    /** Resolve a field label without hiding unknown identifiers. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }
}
