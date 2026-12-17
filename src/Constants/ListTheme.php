<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Constants;

use Clesson\ElementalEssentials\Elements\PageListElement;
use SilverStripe\Core\Config\Config;

/**
 * Presentation themes of the page list element.
 *
 * Projects may register further themes through the `extra_themes` config of
 * {@see PageListElement}; each theme needs a matching include template.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Constants
 */
final class ListTheme
{
    /** Stacked entries with title, summary and optional image. */
    public const LIST = 'list';
    /** Responsive grid of cards. */
    public const CARDS = 'cards';
    /** Compact link list. */
    public const LINKS = 'links';

    /** Return translated theme choices, including project-specific themes. */
    public static function options(): array
    {
        $options = [
            self::LIST => _t(__CLASS__ . '.LIST', 'List'),
            self::CARDS => _t(__CLASS__ . '.CARDS', 'Cards'),
            self::LINKS => _t(__CLASS__ . '.LINKS', 'Compact links'),
        ];
        $extraThemes = (array) Config::inst()->get(PageListElement::class, 'extra_themes');
        foreach ($extraThemes as $key => $label) {
            $options[(string) $key] = _t(__CLASS__ . '.' . self::translationKey((string) $key), (string) $label);
        }
        return $options;
    }

    /** Resolve a theme label. */
    public static function label(mixed $value): string
    {
        return self::options()[$value] ?? (string) $value;
    }

    /** Return the include template name for a theme key, e.g. `link-grid` becomes `LinkGrid`. */
    public static function template(string $theme): string
    {
        $name = str_replace(' ', '', ucwords(preg_replace('/[^a-z0-9]+/i', ' ', $theme) ?? ''));
        return 'Clesson\\ElementalEssentials\\Includes\\PageList\\' . $name;
    }

    /** Build the translation key for a theme, e.g. `link-grid` becomes `LINK_GRID`. */
    private static function translationKey(string $theme): string
    {
        return strtoupper(preg_replace('/[^a-z0-9]+/i', '_', $theme) ?? $theme);
    }
}
