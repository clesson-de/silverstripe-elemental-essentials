<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Tests;

use SilverStripe\Assets\Image;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\TestOnly;

/**
 * Isolated page class with a preview image for page list checks.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Tests
 * @property int $ListImageID
 * @method Image ListImage()
 */
class PageListTestPage extends SiteTree implements TestOnly
{
    /** @var string */
    private static string $table_name = 'ElementalEssentials_PageListTestPage';
    /** @var array */
    private static array $has_one = ['ListImage' => Image::class];
}
