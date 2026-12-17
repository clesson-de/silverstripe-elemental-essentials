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
    /** Presentation theme of a page list. */
    public const LIST_THEME = 'ListTheme';
    /** Page types a page list is restricted to. */
    public const PAGE_TYPES = 'PageTypes';
    /** Restrict a page list to pages shown in menus. */
    public const ONLY_IN_MENUS = 'OnlyInMenus';
    /** Maximum number of listed pages, 0 for all. */
    public const MAX_ITEMS = 'MaxItems';
    /** Number of leading pages to skip in a page list. */
    public const SKIP_ITEMS = 'SkipItems';
    /** Sort criterion of a page list. */
    public const SORT_FIELD = 'SortField';
    /** Sort direction of a page list. */
    public const SORT_DIRECTION = 'SortDirection';
    /** Starting page mode of a page list. */
    public const SOURCE_MODE = 'SourceMode';
    /** Selected starting page of a page list. */
    public const SOURCE_PAGE = 'SourcePage';
    /** Children or siblings of the starting page. */
    public const PAGE_RELATION = 'PageRelation';
    /** Include the starting page in a sibling page list. */
    public const INCLUDE_SOURCE_PAGE = 'IncludeSourcePage';
    /** Show a short summary per listed page. */
    public const SHOW_SUMMARY = 'ShowSummary';
    /** Show a preview image per listed page, where the page has one. */
    public const SHOW_IMAGE = 'ShowImage';
    /** Dedicated rich-text editor configuration. */
    public const EDITOR_CONFIG = 'TextMediaElement_Body_EditorConfig';
    /** Primary CMS tab. */
    public const MAIN_TAB = 'Root.Main';
    /** Maximum inline image width, overridable in templates. */
    public const IMAGE_WIDTH = 1600;
    /** Upper bound for the number of listed and of skipped pages. */
    public const MAX_ITEMS_LIMIT = 100;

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
            self::LIST_THEME => _t(__CLASS__ . '.LIST_THEME', 'Presentation'),
            self::PAGE_TYPES => _t(__CLASS__ . '.PAGE_TYPES', 'Page types'),
            self::ONLY_IN_MENUS => _t(__CLASS__ . '.ONLY_IN_MENUS', 'Only pages shown in menus'),
            self::MAX_ITEMS => _t(__CLASS__ . '.MAX_ITEMS', 'Maximum number of pages'),
            self::SKIP_ITEMS => _t(__CLASS__ . '.SKIP_ITEMS', 'Skip the first pages'),
            self::SORT_FIELD => _t(__CLASS__ . '.SORT_FIELD', 'Sort by'),
            self::SORT_DIRECTION => _t(__CLASS__ . '.SORT_DIRECTION', 'Sort direction'),
            self::SOURCE_MODE => _t(__CLASS__ . '.SOURCE_MODE', 'Starting page'),
            self::SOURCE_PAGE => _t(__CLASS__ . '.SOURCE_PAGE', 'Selected page'),
            self::PAGE_RELATION => _t(__CLASS__ . '.PAGE_RELATION', 'List'),
            self::INCLUDE_SOURCE_PAGE => _t(__CLASS__ . '.INCLUDE_SOURCE_PAGE', 'Include the starting page'),
            self::SHOW_SUMMARY => _t(__CLASS__ . '.SHOW_SUMMARY', 'Show summary'),
            self::SHOW_IMAGE => _t(__CLASS__ . '.SHOW_IMAGE', 'Show preview image'),
        ];
    }

    /** Resolve a field label without hiding unknown identifiers. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }
}
