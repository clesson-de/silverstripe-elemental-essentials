<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Elements;

use Clesson\ElementalEssentials\Constants\ElementFields;
use Clesson\ElementalEssentials\Constants\ListTheme;
use Clesson\ElementalEssentials\Constants\PageRelation;
use Clesson\ElementalEssentials\Constants\PageSort;
use Clesson\ElementalEssentials\Constants\PageSource;
use Clesson\ElementalEssentials\Constants\SortDirection;
use Clesson\ElementalEssentials\Helpers\MediaHelper;
use Clesson\ElementalEssentials\Helpers\PageListHelper;
use Clesson\ElementalEssentials\Traits\EssentialElement;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\ListboxField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TreeDropdownField;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * Lists the child or sibling pages of a starting page.
 *
 * The starting page is the page the element is placed on or a page selected in the site tree.
 * Editors filter by page type and menu visibility, limit the number of pages, choose the sort
 * order and pick a presentation theme. The page the element is placed on is marked as current.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Elements
 * @property string $SourceMode
 * @property string $PageRelation
 * @property bool $IncludeSourcePage
 * @property string $ListTheme
 * @property string $PageTypes
 * @property bool $OnlyInMenus
 * @property int $MaxItems
 * @property int $SkipItems
 * @property string $SortField
 * @property string $SortDirection
 * @property bool $ShowSummary
 * @property bool $ShowImage
 * @property int $SourcePageID
 * @method SiteTree SourcePage()
 * @property-read ArrayList $Items
 * @property-read DBHTMLText $ThemedList
 * @property-read string $ThemeClass
 */
class PageListElement extends BaseElement
{
    use EssentialElement;

    /** @var string */
    private static string $table_name = 'ElementalEssentials_PageListElement';
    /** @var string */
    private static string $singular_name = 'Page list';
    /** @var string */
    private static string $plural_name = 'Page lists';
    /** @var string */
    private static string $class_description = 'Lists the child or sibling pages of the current or a selected page.';
    /** @var bool */
    private static bool $inline_editable = true;
    /** @var string */
    private static string $icon = 'font-icon-sitemap';
    /** @var array */
    private static array $db = [
        ElementFields::SOURCE_MODE => 'Varchar(10)',
        ElementFields::PAGE_RELATION => 'Varchar(10)',
        ElementFields::INCLUDE_SOURCE_PAGE => 'Boolean',
        ElementFields::LIST_THEME => 'Varchar(30)',
        ElementFields::PAGE_TYPES => 'Text',
        ElementFields::ONLY_IN_MENUS => 'Boolean',
        ElementFields::MAX_ITEMS => 'Int',
        ElementFields::SKIP_ITEMS => 'Int',
        ElementFields::SORT_FIELD => 'Varchar(10)',
        ElementFields::SORT_DIRECTION => 'Varchar(4)',
        ElementFields::SHOW_SUMMARY => 'Boolean',
        ElementFields::SHOW_IMAGE => 'Boolean',
    ];
    /** The selected page is only referenced; it is neither owned nor published with the element. @var array */
    private static array $has_one = [ElementFields::SOURCE_PAGE => SiteTree::class];

    /**
     * Additional project themes as key => English label. Each theme needs an include template,
     * e.g. key `timeline` renders `Clesson/ElementalEssentials/Includes/PageList/Timeline.ss`.
     *
     * @var array
     */
    private static array $extra_themes = [];

    /**
     * has_one image relations checked in order for a page's preview image, e.g. `[ListImage]`.
     *
     * @var array
     */
    private static array $image_relations = [];

    /** Default to the menu children of the current page in site tree order as a list. */
    public function populateDefaults(): void
    {
        parent::populateDefaults();
        $this->SourceMode = PageSource::CURRENT;
        $this->PageRelation = PageRelation::CHILDREN;
        $this->IncludeSourcePage = false;
        $this->ListTheme = ListTheme::LIST;
        $this->OnlyInMenus = true;
        $this->MaxItems = 0;
        $this->SkipItems = 0;
        $this->SortField = PageSort::MENU;
        $this->SortDirection = SortDirection::ASC;
        $this->ShowSummary = true;
        $this->ShowImage = true;
    }

    /** Return inline-compatible source, filter, sort and presentation fields. */
    public function getCMSFields(): FieldList
    {
        $fields = parent::getCMSFields();
        $fields->removeByName([...array_keys(ElementFields::options()), ElementFields::SOURCE_PAGE . 'ID']);
        $fields->addFieldsToTab(ElementFields::MAIN_TAB, [
            ...$this->sourceFields(),
            ...$this->filterFields(),
            ...$this->countFields(),
            ...$this->sortFields(),
            ...$this->presentationFields(),
        ]);
        return $fields;
    }

    /** Reject unknown choices, a missing selected page and out-of-range counts. */
    protected function validateContent(ValidationResult $result, bool $required): void
    {
        MediaHelper::choice($result, ElementFields::SOURCE_MODE, (string) $this->SourceMode, PageSource::options());
        MediaHelper::choice($result, ElementFields::PAGE_RELATION, (string) $this->PageRelation, PageRelation::options());
        MediaHelper::choice($result, ElementFields::LIST_THEME, (string) $this->ListTheme, ListTheme::options());
        MediaHelper::choice($result, ElementFields::SORT_FIELD, (string) $this->SortField, PageSort::options());
        MediaHelper::choice($result, ElementFields::SORT_DIRECTION, (string) $this->SortDirection, SortDirection::options());
        $this->validateSourcePage($result);
        $this->validateRange($result, ElementFields::MAX_ITEMS);
        $this->validateRange($result, ElementFields::SKIP_ITEMS);
    }

    /** The element has no required content; every state is validated. */
    protected function isEmptyContent(): bool
    {
        return false;
    }

    /** Return relation, starting page, theme and sort order for the collapsed overview. */
    public function getSummary(): string
    {
        $sort = PageSort::label($this->SortField);
        if ($this->SortField !== PageSort::RANDOM) {
            $sort .= ' (' . SortDirection::label($this->SortDirection) . ')';
        }
        return implode(' · ', [
            PageRelation::label($this->PageRelation),
            $this->getSourceLabel(),
            ListTheme::label($this->ListTheme),
            $sort,
        ]);
    }

    /** Return the translated element type. */
    public function getType(): string
    {
        return _t(__CLASS__ . '.TYPE', 'Page list');
    }

    /** Return the filtered, sorted and viewable pages wrapped for the theme templates. */
    public function getItems(): ArrayList
    {
        $source = $this->getSourcePageRecord();
        if ($source === null) {
            return ArrayList::create();
        }
        $sorted = PageListHelper::sort($this->getRelatedPages($source), (string) $this->SortField, $this->getSortDirectionValue());
        $pages = PageListHelper::viewable($sorted, max(0, (int) $this->MaxItems), max(0, (int) $this->SkipItems));
        $relations = $this->ShowImage ? (array) $this->config()->get('image_relations') : [];
        $current = $this->getPage();
        return PageListHelper::items($pages, $relations, $current instanceof SiteTree ? (int) $current->ID : 0);
    }

    /** Return the starting page: the selected page or the page the element is placed on. */
    public function getSourcePageRecord(): ?SiteTree
    {
        $page = $this->SourceMode === PageSource::SELECTED ? $this->SourcePage() : $this->getPage();
        return $page instanceof SiteTree && $page->exists() ? $page : null;
    }

    /** Render the items with the include template of the selected theme, falling back to the list theme. */
    public function getThemedList(): DBHTMLText
    {
        return $this->customise(['Items' => $this->getItems()])->renderWith([
            ListTheme::template($this->getThemeValue()),
            ListTheme::template(ListTheme::LIST),
        ]);
    }

    /** Return a CSS-safe modifier of the selected theme. */
    public function getThemeClass(): string
    {
        return strtolower(preg_replace('/[^a-z0-9-]+/i', '-', $this->getThemeValue()) ?? '');
    }

    /** Return the selected page classes. */
    public function getPageTypeList(): array
    {
        return PageListHelper::decodePageTypes($this->PageTypes);
    }

    /** Return the unsorted children or siblings of the starting page. */
    private function getRelatedPages(SiteTree $source): DataList
    {
        $pageTypes = $this->getPageTypeList();
        if ($this->PageRelation === PageRelation::SIBLINGS) {
            return PageListHelper::siblings($source, $pageTypes, (bool) $this->OnlyInMenus, (bool) $this->IncludeSourcePage);
        }
        return PageListHelper::children($source, $pageTypes, (bool) $this->OnlyInMenus);
    }

    /** Return the selected page's title, or the label of the source mode. */
    private function getSourceLabel(): string
    {
        if ($this->SourceMode === PageSource::SELECTED && $this->SourcePage()->exists()) {
            return (string) $this->SourcePage()->MenuTitle;
        }
        return PageSource::label($this->SourceMode);
    }

    /** Require an existing page when the starting page is selected in the site tree. */
    private function validateSourcePage(ValidationResult $result): void
    {
        if ($this->SourceMode !== PageSource::SELECTED || $this->SourcePage()->exists()) {
            return;
        }
        $result->addFieldError(ElementFields::SOURCE_PAGE . 'ID', _t(
            Form::class . '.FIELDISREQUIRED',
            '{name} is required',
            ['name' => $this->fieldLabel(ElementFields::SOURCE_PAGE)]
        ));
    }

    /** Keep a count field (limit or skipped pages) between 0 and the upper bound. */
    private function validateRange(ValidationResult $result, string $field): void
    {
        $value = (int) $this->getField($field);
        if ($value >= 0 && $value <= ElementFields::MAX_ITEMS_LIMIT) {
            return;
        }
        $result->addFieldError($field, _t(
            __CLASS__ . '.MAX_ITEMS_RANGE',
            'Enter a number between 0 and {max}.',
            ['max' => ElementFields::MAX_ITEMS_LIMIT]
        ));
    }

    /** Return a known theme, falling back to the list theme. */
    private function getThemeValue(): string
    {
        $theme = (string) $this->ListTheme;
        return array_key_exists($theme, ListTheme::options()) ? $theme : ListTheme::LIST;
    }

    /** Return a known sort direction, falling back to ascending. */
    private function getSortDirectionValue(): string
    {
        $direction = (string) $this->SortDirection;
        return array_key_exists($direction, SortDirection::options()) ? $direction : SortDirection::ASC;
    }

    /** Build the starting page and relation fields. */
    private function sourceFields(): array
    {
        /** @var DropdownField $sourceModeField */
        $sourceModeField = DropdownField::create(ElementFields::SOURCE_MODE, $this->fieldLabel(ElementFields::SOURCE_MODE), PageSource::options());
        /** @var TreeDropdownField $sourcePageField */
        $sourcePageField = TreeDropdownField::create(ElementFields::SOURCE_PAGE . 'ID', $this->fieldLabel(ElementFields::SOURCE_PAGE), SiteTree::class);
        $sourcePageField->setDescription(_t(__CLASS__ . '.SOURCE_PAGE_HELP', 'Only used when the starting page is "Selected page".'));
        /** @var DropdownField $pageRelationField */
        $pageRelationField = DropdownField::create(ElementFields::PAGE_RELATION, $this->fieldLabel(ElementFields::PAGE_RELATION), PageRelation::options());
        /** @var CheckboxField $includeSourcePageField */
        $includeSourcePageField = CheckboxField::create(ElementFields::INCLUDE_SOURCE_PAGE, $this->fieldLabel(ElementFields::INCLUDE_SOURCE_PAGE));
        $includeSourcePageField->setDescription(_t(__CLASS__ . '.INCLUDE_SOURCE_PAGE_HELP', 'Only for sibling pages. The page the element is placed on is always marked in the list.'));
        return [$sourceModeField, $sourcePageField, $pageRelationField, $includeSourcePageField];
    }

    /** Build the page type and menu filter fields. */
    private function filterFields(): array
    {
        /** @var ListboxField $pageTypesField */
        $pageTypesField = ListboxField::create(ElementFields::PAGE_TYPES, $this->fieldLabel(ElementFields::PAGE_TYPES), PageListHelper::pageTypeOptions());
        $pageTypesField->setDescription(_t(__CLASS__ . '.PAGE_TYPES_HELP', 'Leave empty to list pages of every type.'));
        /** @var CheckboxField $onlyInMenusField */
        $onlyInMenusField = CheckboxField::create(ElementFields::ONLY_IN_MENUS, $this->fieldLabel(ElementFields::ONLY_IN_MENUS));
        return [$pageTypesField, $onlyInMenusField];
    }

    /** Build the limit and skipped pages fields. */
    private function countFields(): array
    {
        /** @var NumericField $maxItemsField */
        $maxItemsField = NumericField::create(ElementFields::MAX_ITEMS, $this->fieldLabel(ElementFields::MAX_ITEMS));
        $maxItemsField->setHTML5(true)->setScale(0);
        $maxItemsField->setDescription(_t(__CLASS__ . '.MAX_ITEMS_HELP', '0 lists all pages.'));
        /** @var NumericField $skipItemsField */
        $skipItemsField = NumericField::create(ElementFields::SKIP_ITEMS, $this->fieldLabel(ElementFields::SKIP_ITEMS));
        $skipItemsField->setHTML5(true)->setScale(0);
        $skipItemsField->setDescription(_t(__CLASS__ . '.SKIP_ITEMS_HELP', 'Continues a list split across several elements, e.g. 3 starts with the fourth page. Use the same filters and sort order in every part; random order does not work here.'));
        return [$maxItemsField, $skipItemsField];
    }

    /** Build the sort criterion and direction fields. */
    private function sortFields(): array
    {
        /** @var DropdownField $sortFieldField */
        $sortFieldField = DropdownField::create(ElementFields::SORT_FIELD, $this->fieldLabel(ElementFields::SORT_FIELD), PageSort::options());
        /** @var DropdownField $sortDirectionField */
        $sortDirectionField = DropdownField::create(ElementFields::SORT_DIRECTION, $this->fieldLabel(ElementFields::SORT_DIRECTION), SortDirection::options());
        $sortDirectionField->setDescription(_t(__CLASS__ . '.SORT_DIRECTION_HELP', 'Ignored for random order.'));
        return [$sortFieldField, $sortDirectionField];
    }

    /** Build the theme and display option fields. */
    private function presentationFields(): array
    {
        /** @var DropdownField $listThemeField */
        $listThemeField = DropdownField::create(ElementFields::LIST_THEME, $this->fieldLabel(ElementFields::LIST_THEME), ListTheme::options());
        /** @var CheckboxField $showSummaryField */
        $showSummaryField = CheckboxField::create(ElementFields::SHOW_SUMMARY, $this->fieldLabel(ElementFields::SHOW_SUMMARY));
        if ((array) $this->config()->get('image_relations') === []) {
            return [$listThemeField, $showSummaryField];
        }
        /** @var CheckboxField $showImageField */
        $showImageField = CheckboxField::create(ElementFields::SHOW_IMAGE, $this->fieldLabel(ElementFields::SHOW_IMAGE));
        $showImageField->setDescription(_t(__CLASS__ . '.SHOW_IMAGE_HELP', 'Only for pages with a preview image. Not used by the compact link theme.'));
        return [$listThemeField, $showSummaryField, $showImageField];
    }
}
