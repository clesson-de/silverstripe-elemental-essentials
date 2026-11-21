<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Elements;

use Clesson\ElementalEssentials\Constants\ElementFields;
use Clesson\ElementalEssentials\Constants\MediaType;
use Clesson\ElementalEssentials\Helpers\MediaHelper;
use Clesson\ElementalEssentials\Traits\EssentialElement;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Assets\Image;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;

/**
 * A single image with optional original-size modal display.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Elements
 * @property string $AltText
 * @property bool $OpenInModal
 * @property int $ImageID
 * @method Image Image()
 * @property-read AssetContainer|null $DisplayImage
 */
class ImageElement extends BaseElement
{
    use EssentialElement;

    /** @var string */
    private static string $table_name = 'ElementalEssentials_ImageElement';
    /** @var string */
    private static string $singular_name = 'Image';
    /** @var string */
    private static string $plural_name = 'Image elements';
    /** @var string */
    private static string $class_description = 'An image optionally opening its original in a modal.';
    /** @var bool */
    private static bool $inline_editable = true;
    /** @var string */
    private static string $icon = 'font-icon-block-file';
    /** @var array */
    private static array $db = [
        ElementFields::ALT_TEXT => 'Varchar(255)',
        ElementFields::OPEN_IN_MODAL => 'Boolean',
    ];
    /** @var array */
    private static array $has_one = [ElementFields::IMAGE => Image::class];
    /** Publish the image without cascade-deleting a shared library asset. @var array */
    private static array $owns = [ElementFields::IMAGE];

    /** Default to a non-clickable image. */
    public function populateDefaults(): void
    {
        parent::populateDefaults();
        $this->OpenInModal = false;
    }

    /** Return inline-compatible image fields. */
    public function getCMSFields(): FieldList
    {
        $fields = parent::getCMSFields();
        $fields->removeByName(array_keys(ElementFields::options()));
        /** @var CheckboxField $openInModalField */
        $openInModalField = CheckboxField::create(ElementFields::OPEN_IN_MODAL, $this->fieldLabel(ElementFields::OPEN_IN_MODAL));
        $fields->addFieldsToTab(ElementFields::MAIN_TAB, [
            MediaHelper::uploadField(ElementFields::IMAGE, MediaType::IMAGE),
            MediaHelper::altTextField(),
            $openInModalField,
        ]);
        return $fields;
    }

    /** Require an existing supported image after the first empty insertion. */
    protected function validateContent(ValidationResult $result, bool $required): void
    {
        MediaHelper::asset($result, $this->Image(), ElementFields::IMAGE, MediaType::IMAGE, $required);
    }

    /** Detect the initial empty image element. */
    protected function isEmptyContent(): bool
    {
        return !$this->ImageID && !$this->AltText && !$this->OpenInModal;
    }

    /** Return the selected image title for the collapsed overview. */
    public function getSummary(): string
    {
        return $this->Image()->Title ?: _t(__CLASS__ . '.EMPTY', 'No image selected');
    }

    /** Return the translated element type. */
    public function getType(): string
    {
        return _t(__CLASS__ . '.TYPE', 'Image');
    }

    /** Return the normal image variant. */
    public function getDisplayImage(): ?AssetContainer
    {
        return MediaHelper::displayImage($this->Image());
    }
}
