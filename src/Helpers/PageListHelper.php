<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Helpers;

use Clesson\ElementalEssentials\Constants\PageSort;
use ReflectionClass;
use SilverStripe\Assets\Image;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBField;

/**
 * Query, filter and prepare child pages for page list elements.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Helpers
 */
final class PageListHelper
{
    /** Number of words in a summary generated from page content. */
    public const SUMMARY_WORDS = 30;

    /** Return selectable page types as class name => translated singular name. */
    public static function pageTypeOptions(): array
    {
        $options = [];
        foreach (ClassInfo::subclassesFor(SiteTree::class) as $class) {
            if (self::isSelectablePageType($class)) {
                $options[$class] = SiteTree::singleton($class)->i18n_singular_name();
            }
        }
        asort($options, SORT_NATURAL | SORT_FLAG_CASE);
        return $options;
    }

    /**
     * Return the direct children of a page, applying the stage, hierarchy rules and the filters.
     *
     * An unsaved page (ID 0) stands for the site root and returns the top-level pages.
     *
     * @param string[] $pageTypes Exact page classes, empty for all
     */
    public static function children(SiteTree $parent, array $pageTypes, bool $onlyInMenus): DataList
    {
        $children = $parent->stageChildren(!$onlyInMenus);
        if ($pageTypes !== []) {
            $children = $children->filter('ClassName', $pageTypes);
        }
        return $children;
    }

    /**
     * Return the pages with the same parent as a page; for a top-level page the other top-level pages.
     *
     * @param string[] $pageTypes Exact page classes, empty for all
     * @param bool $includePage Keep the page itself in the list
     */
    public static function siblings(SiteTree $page, array $pageTypes, bool $onlyInMenus, bool $includePage): DataList
    {
        $parent = $page->ParentID ? $page->Parent() : null;
        $source = $parent instanceof SiteTree && $parent->exists() ? $parent : SiteTree::singleton();
        $siblings = self::children($source, $pageTypes, $onlyInMenus);
        return $includePage ? $siblings : $siblings->exclude('ID', $page->ID);
    }

    /** Sort a list by a {@see PageSort} criterion and direction. */
    public static function sort(DataList $pages, string $sort, string $direction): DataList
    {
        $column = PageSort::column($sort);
        if ($column === null) {
            return $pages->shuffle();
        }
        return $pages->sort([$column => $direction, 'ID' => $direction]);
    }

    /**
     * Keep viewable pages only, skip the first ones and limit the result, 0 meaning unlimited.
     *
     * Permissions are checked before skipping and limiting so that hidden pages do not shift the list.
     */
    public static function viewable(DataList $pages, int $maxItems, int $skipItems = 0): ArrayList
    {
        $viewable = ArrayList::create();
        foreach ($pages as $page) {
            if (!$page->canView()) {
                continue;
            }
            if ($skipItems-- > 0) {
                continue;
            }
            $viewable->push($page);
            if ($maxItems > 0 && $viewable->count() >= $maxItems) {
                break;
            }
        }
        return $viewable;
    }

    /**
     * Wrap pages for the theme templates: Page, Summary, Image and IsCurrent.
     *
     * @param string[] $imageRelations has_one relations checked in order for a preview image
     * @param int $currentPageId ID of the page the element is placed on
     */
    public static function items(ArrayList $pages, array $imageRelations, int $currentPageId = 0): ArrayList
    {
        $items = ArrayList::create();
        foreach ($pages as $page) {
            $items->push(ArrayData::create([
                'Page' => $page,
                'Summary' => self::summary($page),
                'Image' => self::image($page, $imageRelations),
                'IsCurrent' => $currentPageId > 0 && $page->ID === $currentPageId,
            ]));
        }
        return $items;
    }

    /** Return the meta description, or the beginning of the page content as plain text. */
    public static function summary(SiteTree $page): string
    {
        $description = trim((string) $page->MetaDescription);
        if ($description !== '') {
            return $description;
        }
        $content = DBField::create_field('HTMLText', (string) $page->Content)->Plain();
        return DBField::create_field('Text', $content)->Summary(self::SUMMARY_WORDS);
    }

    /**
     * Return the first existing image of the configured has_one relations.
     *
     * @param string[] $relations
     */
    public static function image(SiteTree $page, array $relations): ?Image
    {
        foreach ($relations as $relation) {
            $class = DataObject::getSchema()->hasOneComponent($page::class, $relation);
            if (!$class || !is_a($class, Image::class, true)) {
                continue;
            }
            $image = $page->getComponent($relation);
            if ($image instanceof Image && $image->exists()) {
                return $image;
            }
        }
        return null;
    }

    /** Decode the stored page type selection, ignoring classes that no longer exist. */
    public static function decodePageTypes(?string $value): array
    {
        $types = json_decode((string) $value, true);
        if (!is_array($types)) {
            return [];
        }
        return array_values(array_filter($types, static fn (mixed $type): bool => is_string($type)
            && is_a($type, SiteTree::class, true)));
    }

    /** Exclude abstract and test-only page classes from the selection. */
    private static function isSelectablePageType(string $class): bool
    {
        if (ClassInfo::classImplements($class, TestOnly::class)) {
            return false;
        }
        return !(new ReflectionClass($class))->isAbstract();
    }
}
