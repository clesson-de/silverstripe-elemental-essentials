<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Helpers;

use SilverStripe\Assets\File;
use SilverStripe\Assets\Image;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Model\ArrayData;

/**
 * Builds schema.org nodes for the elements as plain arrays.
 *
 * Used by the optional JSON-LD extensions (clesson-de/silverstripe-json-ld). The helper
 * itself does not depend on that module.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Helpers
 */
class JsonLdHelper
{
    /** schema.org type of an image. */
    public const string TYPE_IMAGE = 'ImageObject';

    /** schema.org type of a video. */
    public const string TYPE_VIDEO = 'VideoObject';

    /** schema.org type of an audio file. */
    public const string TYPE_AUDIO = 'AudioObject';

    /** schema.org type of a page list. */
    public const string TYPE_ITEM_LIST = 'ItemList';

    /** schema.org type of one list entry. */
    public const string TYPE_LIST_ITEM = 'ListItem';

    /** Prefix of the node id fragment, followed by the element ID. */
    public const string ID_PREFIX = 'element-';

    /**
     * Returns an ImageObject node, or an empty array without a published image file.
     *
     * @param Image $image
     * @param string $id Node @id.
     * @param string $name Element title; the file title is used if empty.
     * @param string $description Alternative text.
     * @return array<string, mixed>
     */
    public static function imageNode(Image $image, string $id, string $name, string $description): array
    {
        $node = self::mediaNode(self::TYPE_IMAGE, $image, $id, $name, $description);
        if ($node === []) {
            return [];
        }
        return self::withoutEmpty($node + [
            'width' => $image->getWidth() ?: null,
            'height' => $image->getHeight() ?: null,
        ]);
    }

    /**
     * Returns a VideoObject node with poster and upload date, or an empty array without a video file.
     *
     * @param File $video
     * @param Image|null $poster
     * @param string $id
     * @param string $name
     * @param string $description
     * @return array<string, mixed>
     */
    public static function videoNode(File $video, ?Image $poster, string $id, string $name, string $description): array
    {
        $node = self::mediaNode(self::TYPE_VIDEO, $video, $id, $name, $description);
        if ($node === []) {
            return [];
        }
        return self::withoutEmpty($node + [
            'thumbnailUrl' => $poster?->exists() ? $poster->getAbsoluteURL() : null,
            'uploadDate' => $video->dbObject('Created')->Rfc3339(),
        ]);
    }

    /**
     * Returns an AudioObject node, or an empty array without an audio file.
     *
     * @param File $audio
     * @param string $id
     * @param string $name
     * @param string $description
     * @return array<string, mixed>
     */
    public static function audioNode(File $audio, string $id, string $name, string $description): array
    {
        return self::mediaNode(self::TYPE_AUDIO, $audio, $id, $name, $description);
    }

    /**
     * Returns an ItemList node for the page list items, or an empty array without items.
     *
     * @param iterable<ArrayData> $items Items as returned by PageListElement::getItems().
     * @param string $id
     * @param string $name
     * @return array<string, mixed>
     */
    public static function itemListNode(iterable $items, string $id, string $name): array
    {
        $entries = [];
        foreach ($items as $item) {
            $entries[] = self::listItem($item, count($entries) + 1);
        }
        if ($entries === []) {
            return [];
        }
        return self::withoutEmpty([
            '@type' => self::TYPE_ITEM_LIST,
            '@id' => $id,
            'name' => $name,
            'numberOfItems' => count($entries),
            'itemListElement' => $entries,
        ]);
    }

    /**
     * Returns the common properties of a media node.
     *
     * @param string $type
     * @param File $file
     * @param string $id
     * @param string $name
     * @param string $description
     * @return array<string, mixed>
     */
    private static function mediaNode(string $type, File $file, string $id, string $name, string $description): array
    {
        $url = $file->exists() ? $file->getAbsoluteURL() : null;
        if (!$url) {
            return [];
        }
        return self::withoutEmpty([
            '@type' => $type,
            '@id' => $id,
            'name' => $name !== '' ? $name : (string) $file->Title,
            'description' => $description,
            'contentUrl' => $url,
            'encodingFormat' => $file->getMimeType(),
        ]);
    }

    /**
     * Returns one ListItem of a page list.
     *
     * @param ArrayData $item
     * @param int $position 1-based position.
     * @return array<string, mixed>
     */
    private static function listItem(ArrayData $item, int $position): array
    {
        $page = $item->getField('Page');
        $image = $item->getField('Image');
        return self::withoutEmpty([
            '@type' => self::TYPE_LIST_ITEM,
            'position' => $position,
            'url' => $page instanceof SiteTree ? $page->AbsoluteLink() : null,
            'name' => $page instanceof SiteTree ? (string) $page->Title : null,
            'image' => $image instanceof File && $image->exists() ? $image->getAbsoluteURL() : null,
        ]);
    }

    /**
     * Removes null values and empty strings.
     *
     * @param array<string, mixed> $node
     * @return array<string, mixed>
     */
    private static function withoutEmpty(array $node): array
    {
        return array_filter($node, static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
