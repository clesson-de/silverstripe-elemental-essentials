<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Tests;

use Clesson\ElementalEssentials\Constants\MediaType;
use Clesson\ElementalEssentials\Constants\VideoMode;
use Clesson\ElementalEssentials\Elements\ImageElement;
use Clesson\ElementalEssentials\Elements\PageListElement;
use Clesson\ElementalEssentials\Elements\TextMediaElement;
use Clesson\ElementalEssentials\Elements\VideoElement;
use Clesson\JsonLd\Services\JsonLdCollector;
use DNADesign\Elemental\Extensions\ElementalPageExtension;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Image;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Versioned\Versioned;

/**
 * Checks the optional schema.org nodes of the elements (clesson-de/silverstripe-json-ld).
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Tests
 */
class JsonLdTest extends SapphireTest
{
    /** @var bool */
    protected $usesDatabase = true;
    /** @var array */
    protected static $extra_dataobjects = [EssentialsTestPage::class];
    /** @var array */
    protected static $required_extensions = [EssentialsTestPage::class => [ElementalPageExtension::class]];

    /** Set up the draft stage, an administrator and isolated file storage. */
    protected function setUp(): void
    {
        parent::setUp();
        Versioned::set_stage(Versioned::DRAFT);
        $this->logInWithPermission('ADMIN');
        TestAssetStore::activate('ElementalEssentialsJsonLdTest');
    }

    /** Remove only this suite's temporary asset store. */
    protected function tearDown(): void
    {
        TestAssetStore::reset();
        parent::tearDown();
    }

    /** An image element becomes an ImageObject with title, alternative text and size. */
    public function testImageElement(): void
    {
        $page = $this->page();
        $this->add($page, ImageElement::create([
            'Title' => 'Team photo',
            'AltText' => 'Five people at a table',
            'ImageID' => $this->asset('image.png', Image::class)->ID,
        ]));

        $node = $this->onlyNode($page);

        self::assertSame('ImageObject', $node['@type']);
        self::assertSame('Team photo', $node['name']);
        self::assertSame('Five people at a table', $node['description']);
        self::assertStringContainsString('image.png', $node['contentUrl']);
        self::assertGreaterThan(0, $node['width']);
        self::assertStringEndsWith('#element-' . $page->ElementalArea()->Elements()->first()->ID, $node['@id']);
    }

    /** A video with controls becomes a VideoObject; the file title replaces a missing element title. */
    public function testVideoElement(): void
    {
        $page = $this->page();
        $this->add($page, VideoElement::create([
            'VideoMode' => VideoMode::CONTROLS,
            'VideoID' => $this->asset('video.mp4', File::class)->ID,
            'PosterID' => $this->asset('image.png', Image::class)->ID,
        ]));

        $node = $this->onlyNode($page);

        self::assertSame('VideoObject', $node['@type']);
        self::assertSame('video', $node['name']);
        self::assertStringContainsString('image.png', $node['thumbnailUrl']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', $node['uploadDate']);
    }

    /** Decorative videos are not content and produce no JSON-LD. */
    public function testDecorativeVideoIsSkipped(): void
    {
        $page = $this->page();
        $this->add($page, VideoElement::create([
            'VideoMode' => VideoMode::DECORATIVE,
            'VideoID' => $this->asset('video.mp4', File::class)->ID,
        ]));

        self::assertTrue(JsonLdCollector::singleton()->collect($page)->isEmpty());
    }

    /** The medium of a text/media element is described; text without medium adds nothing. */
    public function testTextMediaElement(): void
    {
        $page = $this->page();
        $this->add($page, TextMediaElement::create(['Body' => '<p>Text only</p>', 'MediaType' => MediaType::NONE]));
        self::assertTrue(JsonLdCollector::singleton()->collect($page)->isEmpty());

        $this->add($page, TextMediaElement::create([
            'Title' => 'Interview',
            'Body' => '<p>Listen</p>',
            'MediaType' => MediaType::AUDIO,
            'AudioID' => $this->asset('audio.mp3', File::class)->ID,
        ]));

        $node = $this->onlyNode($page);
        self::assertSame('AudioObject', $node['@type']);
        self::assertSame('Interview', $node['name']);
    }

    /** A page list becomes an ItemList with positions, names and URLs. */
    public function testPageListElement(): void
    {
        $page = $this->page();
        foreach (['First', 'Second'] as $sort => $title) {
            SiteTree::create(['Title' => $title, 'ParentID' => $page->ID, 'Sort' => $sort + 1])->write();
        }
        $this->add($page, PageListElement::create(['Title' => 'Services']));

        $node = $this->onlyNode($page);

        self::assertSame('ItemList', $node['@type']);
        self::assertSame(2, $node['numberOfItems']);
        self::assertSame([1, 2], array_column($node['itemListElement'], 'position'));
        self::assertSame(['First', 'Second'], array_column($node['itemListElement'], 'name'));
        self::assertStringContainsString('/page/first', $node['itemListElement'][0]['url']);
    }

    /** Write a page with an elemental area. */
    private function page(): EssentialsTestPage
    {
        $page = EssentialsTestPage::create(['Title' => 'Page', 'URLSegment' => 'page']);
        $page->write();
        return $page;
    }

    /** Add an element to the area of the page. */
    private function add(EssentialsTestPage $page, BaseElement $element): void
    {
        $element->ParentID = $page->ElementalAreaID;
        $element->write();
    }

    /** Import a fixture file into the temporary asset store. */
    private function asset(string $filename, string $class): File
    {
        $file = $class::create();
        $file->setFromLocalFile(__DIR__ . '/fixtures/' . $filename, $filename);
        $file->write();
        return $file;
    }

    /** Return the only node of the page graph. */
    private function onlyNode(SiteTree $page): array
    {
        $nodes = JsonLdCollector::singleton()->collect($page)->getNodes();
        self::assertCount(1, $nodes);
        return $nodes[0];
    }
}
