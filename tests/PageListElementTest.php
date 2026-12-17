<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Tests;

use Clesson\ElementalEssentials\Constants\ListTheme;
use Clesson\ElementalEssentials\Constants\PageRelation;
use Clesson\ElementalEssentials\Constants\PageSort;
use Clesson\ElementalEssentials\Constants\PageSource;
use Clesson\ElementalEssentials\Constants\SortDirection;
use Clesson\ElementalEssentials\Elements\PageListElement;
use Clesson\ElementalEssentials\Helpers\PageListHelper;
use DNADesign\Elemental\Extensions\ElementalPageExtension;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Versioned\Versioned;

/**
 * Exercise sources, relations, filters, sorting, validation and theme rendering of the page list element.
 *
 * Site tree used by most tests:
 * Parent > [Current (holds the element) > [Hidden, Beta, Alpha], Sister, Brother]
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Tests
 */
class PageListElementTest extends SapphireTest
{
    /** @var bool */
    protected $usesDatabase = true;
    /** @var array */
    protected static $extra_dataobjects = [PageListTestPage::class];
    /** @var array */
    protected static $required_extensions = [PageListTestPage::class => [ElementalPageExtension::class]];

    /** @var array<string, SiteTree> Pages of the test site tree by title */
    private array $pages = [];

    /** Set up the draft stage, an administrator and isolated file storage. */
    protected function setUp(): void
    {
        parent::setUp();
        Versioned::set_stage(Versioned::DRAFT);
        $this->logInWithPermission('ADMIN');
        TestAssetStore::activate('ElementalEssentialsPageListTest');
    }

    /** Remove only this suite's temporary asset store. */
    protected function tearDown(): void
    {
        TestAssetStore::reset();
        parent::tearDown();
    }

    /** Defaults are valid and list the menu children of the current page in site tree order. */
    public function testDefaultsAndMenuFilter(): void
    {
        $element = $this->element();
        self::assertTrue($element->validate()->isValid());
        self::assertSame(PageSource::CURRENT, $element->SourceMode);
        self::assertSame(PageRelation::CHILDREN, $element->PageRelation);
        self::assertSame(['Beta', 'Alpha'], $this->titles($element));
        $element->OnlyInMenus = false;
        self::assertSame(['Hidden', 'Beta', 'Alpha'], $this->titles($element));
    }

    /** Sort criteria, direction, page types and limit narrow the list. */
    public function testSortingTypesAndLimit(): void
    {
        $element = $this->element();
        $element->OnlyInMenus = false;
        $element->SortField = PageSort::TITLE;
        $element->SortDirection = SortDirection::DESC;
        self::assertSame(['Hidden', 'Beta', 'Alpha'], $this->titles($element));
        $element->PageTypes = json_encode([SiteTree::class]);
        self::assertSame(['Hidden', 'Alpha'], $this->titles($element));
        $element->MaxItems = 1;
        self::assertSame(['Hidden'], $this->titles($element));
        $element->SortField = PageSort::RANDOM;
        self::assertCount(1, $element->getItems());
    }

    /** Skipped pages continue a list split across elements, with or without a limit. */
    public function testSkipItems(): void
    {
        $element = $this->element();
        $element->OnlyInMenus = false;
        self::assertSame(0, (int) $element->SkipItems);
        $element->MaxItems = 1;
        $element->SkipItems = 1;
        self::assertSame(['Beta'], $this->titles($element));
        $element->MaxItems = 0;
        $element->SkipItems = 2;
        self::assertSame(['Alpha'], $this->titles($element));
        $element->SkipItems = 5;
        self::assertSame([], $this->titles($element));
    }

    /** Siblings exclude the starting page unless it is included, which is then marked as current. */
    public function testSiblingsOfCurrentPage(): void
    {
        $element = $this->element();
        $element->PageRelation = PageRelation::SIBLINGS;
        self::assertSame(['Sister', 'Brother'], $this->titles($element));
        $element->IncludeSourcePage = true;
        self::assertSame(['Current', 'Sister', 'Brother'], $this->titles($element));
        self::assertSame([true, false, false], $this->currentFlags($element));
        $html = $element->forTemplate();
        self::assertSame(1, substr_count($html, 'aria-current="page"'));
        self::assertStringContainsString('ee__page--current', $html);
    }

    /** A selected starting page replaces the current page; the current page stays marked. */
    public function testSelectedStartingPage(): void
    {
        $element = $this->element();
        $element->SourceMode = PageSource::SELECTED;
        $element->SourcePageID = $this->pages['Parent']->ID;
        self::assertSame(['Current', 'Sister', 'Brother'], $this->titles($element));
        self::assertSame([true, false, false], $this->currentFlags($element));
        self::assertStringContainsString('Parent', $element->getSummary());
        $element->SourcePageID = $this->pages['Sister']->ID;
        $element->PageRelation = PageRelation::SIBLINGS;
        self::assertSame(['Current', 'Brother'], $this->titles($element));
    }

    /** Siblings of a top-level page are the other top-level pages. */
    public function testTopLevelSiblings(): void
    {
        $element = $this->element();
        $other = SiteTree::create(['Title' => 'Other', 'Sort' => 9]);
        $other->write();
        $element->SourceMode = PageSource::SELECTED;
        $element->SourcePageID = $this->pages['Parent']->ID;
        $element->PageRelation = PageRelation::SIBLINGS;
        self::assertSame(['Other'], $this->titles($element));
    }

    /** Unknown choices, a missing selected page and out-of-range counts are rejected. */
    public function testValidation(): void
    {
        $element = $this->element();
        foreach (['SourceMode', 'PageRelation', 'ListTheme', 'SortField', 'SortDirection'] as $field) {
            $copy = clone $element;
            $copy->$field = 'invalid';
            self::assertFalse($copy->validate()->isValid(), $field);
        }
        $element->SourceMode = PageSource::SELECTED;
        self::assertFalse($element->validate()->isValid());
        $element->SourcePageID = $this->pages['Parent']->ID;
        self::assertTrue($element->validate()->isValid());
        foreach (['MaxItems', 'SkipItems'] as $field) {
            foreach ([-1, 101] as $value) {
                $element->$field = $value;
                self::assertFalse($element->validate()->isValid(), $field . ' ' . $value);
            }
            $element->$field = 100;
            self::assertTrue($element->validate()->isValid(), $field);
        }
    }

    /** Every theme renders the visible pages with its own markup. */
    public function testThemeRendering(): void
    {
        $element = $this->element();
        foreach (array_keys(ListTheme::options()) as $theme) {
            $element->ListTheme = $theme;
            $html = $element->forTemplate();
            self::assertStringContainsString('ee--page-list-' . $theme, $html);
            self::assertStringContainsString('ee__pages--' . $theme, $html);
            self::assertStringContainsString('Alpha', $html);
            self::assertStringNotContainsString('Hidden', $html);
        }
        $element->ShowSummary = false;
        self::assertStringNotContainsString('ee__page-summary', $element->forTemplate());
    }

    /** Preview images come from the configured relations and can be switched off. */
    public function testPreviewImages(): void
    {
        PageListElement::config()->set('image_relations', ['ListImage']);
        $element = $this->element();
        $element->ListTheme = ListTheme::CARDS;
        self::assertStringContainsString('ee__card-image', $element->forTemplate());
        $element->ShowImage = false;
        self::assertStringNotContainsString('ee__card-image', $element->forTemplate());
    }

    /** Project themes are selectable and map to include templates; test page types are not offered. */
    public function testExtraThemesAndPageTypeOptions(): void
    {
        PageListElement::config()->set('extra_themes', ['link-grid' => 'Link grid']);
        self::assertSame('Link grid', ListTheme::label('link-grid'));
        self::assertSame('Clesson\\ElementalEssentials\\Includes\\PageList\\LinkGrid', ListTheme::template('link-grid'));
        self::assertArrayNotHasKey(PageListTestPage::class, PageListHelper::pageTypeOptions());
        self::assertArrayHasKey(SiteTree::class, PageListHelper::pageTypeOptions());
    }

    /** Elements outside a page render an empty list without errors. */
    public function testWithoutPage(): void
    {
        $element = PageListElement::create();
        self::assertCount(0, $element->getItems());
        self::assertNotSame('', $element->getSummary());
        self::assertNotSame('', $element->getType());
    }

    /** Build the test site tree and place an element on the page "Current". */
    private function element(): PageListElement
    {
        $image = Image::create();
        $image->setFromLocalFile(__DIR__ . '/fixtures/image.png', 'image.png');
        $image->write();
        $this->page('Parent', SiteTree::class, 0, 1);
        $this->page('Current', PageListTestPage::class, $this->pages['Parent']->ID, 1);
        $this->page('Sister', SiteTree::class, $this->pages['Parent']->ID, 2);
        $this->page('Brother', SiteTree::class, $this->pages['Parent']->ID, 3);
        $this->page('Hidden', SiteTree::class, $this->pages['Current']->ID, 1, ['ShowInMenus' => false]);
        $this->page('Beta', PageListTestPage::class, $this->pages['Current']->ID, 2, ['ListImageID' => $image->ID]);
        $this->page('Alpha', SiteTree::class, $this->pages['Current']->ID, 3);
        $element = PageListElement::create(['ParentID' => $this->pages['Current']->ElementalAreaID]);
        $element->write();
        return $element;
    }

    /** Write a page of the given class below a parent. */
    private function page(string $title, string $class, int $parentId, int $sort, array $data = []): void
    {
        $page = $class::create(array_merge([
            'Title' => $title,
            'ParentID' => $parentId,
            'Sort' => $sort,
            'Content' => '<p>Summary of ' . $title . '</p>',
        ], $data));
        $page->write();
        $this->pages[$title] = $page;
    }

    /** Return the menu titles of the listed pages. */
    private function titles(PageListElement $element): array
    {
        return array_map(static fn ($item): string => $item->Page->MenuTitle, $element->getItems()->toArray());
    }

    /** Return the current-page flags of the listed pages. */
    private function currentFlags(PageListElement $element): array
    {
        return array_map(static fn ($item): bool => (bool) $item->IsCurrent, $element->getItems()->toArray());
    }
}
