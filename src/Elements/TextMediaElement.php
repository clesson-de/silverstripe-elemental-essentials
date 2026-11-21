<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Elements;

use Clesson\ElementalEssentials\Constants\ElementFields;
use Clesson\ElementalEssentials\Constants\MediaPosition;
use Clesson\ElementalEssentials\Constants\MediaType;
use Clesson\ElementalEssentials\Helpers\MediaHelper;
use Clesson\ElementalEssentials\Traits\EssentialElement;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Image;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\ORM\FieldType\DBField;

/**
 * Rich text with optional image, video or audio.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Elements
 * @property string $Body
 * @property string $MediaType
 * @property string $MediaPosition
 * @property string $AltText
 * @property int $ImageID
 * @property int $VideoID
 * @property int $AudioID
 * @method Image Image()
 * @method File Video()
 * @method File Audio()
 * @property-read AssetContainer|null $DisplayImage
 * @property-read bool $HasMedia
 * @property-read bool $IsImage
 * @property-read bool $IsVideo
 * @property-read bool $IsAudio
 * @property-read bool $MediaFirst
 */
class TextMediaElement extends BaseElement
{
    use EssentialElement;

    /** @var string */
    private static string $table_name = 'ElementalEssentials_TextMediaElement';
    /** @var string */
    private static string $singular_name = 'Text/Media';
    /** @var string */
    private static string $plural_name = 'Text/Media elements';
    /** @var string */
    private static string $class_description = 'Rich text with an optional image, video or audio file.';
    /** @var bool */
    private static bool $inline_editable = true;
    /** @var string */
    private static string $icon = 'font-icon-block-content';
    /** @var array */
    private static array $db = [
        ElementFields::BODY => 'HTMLText',
        ElementFields::MEDIA_TYPE => 'Varchar(5)',
        ElementFields::MEDIA_POSITION => 'Varchar(6)',
        ElementFields::ALT_TEXT => 'Varchar(255)',
    ];
    /** @var array */
    private static array $has_one = [
        ElementFields::IMAGE => Image::class,
        ElementFields::VIDEO => File::class,
        ElementFields::AUDIO => File::class,
    ];
    /** Publish selected library assets without deleting shared files when removing a block. @var array */
    private static array $owns = [ElementFields::IMAGE, ElementFields::VIDEO, ElementFields::AUDIO];

    /** Set text-only defaults for Elemental's empty initial insertion. */
    public function populateDefaults(): void
    {
        parent::populateDefaults();
        $this->MediaType = MediaType::NONE;
        $this->MediaPosition = MediaPosition::RIGHT;
    }

    /** Build schema-compatible fields with all media selectors clearly labelled. */
    public function getCMSFields(): FieldList
    {
        $fields = parent::getCMSFields();
        $fields->removeByName(array_keys(ElementFields::options()));
        $this->addTextFields($fields);
        $fields->addFieldsToTab(ElementFields::MAIN_TAB, [
            MediaHelper::uploadField(ElementFields::IMAGE, MediaType::IMAGE),
            MediaHelper::altTextField(),
            MediaHelper::uploadField(ElementFields::VIDEO, MediaType::VIDEO),
            MediaHelper::uploadField(ElementFields::AUDIO, MediaType::AUDIO),
        ]);
        return $fields;
    }

    /** Configure the rich-text editor and media choices. */
    private function addTextFields(FieldList $fields): void
    {
        /** @var HTMLEditorField $bodyField */
        $bodyField = HTMLEditorField::create(ElementFields::BODY, $this->fieldLabel(ElementFields::BODY));
        $bodyField->setEditorConfig(ElementFields::EDITOR_CONFIG);
        /** @var DropdownField $mediaTypeField */
        $mediaTypeField = DropdownField::create(ElementFields::MEDIA_TYPE, $this->fieldLabel(ElementFields::MEDIA_TYPE), MediaType::options());
        $mediaTypeField->setDescription(_t(__CLASS__ . '.MEDIA_HELP', 'Only the selected media type is displayed. Other selections are retained.'));
        /** @var DropdownField $mediaPositionField */
        $mediaPositionField = DropdownField::create(ElementFields::MEDIA_POSITION, $this->fieldLabel(ElementFields::MEDIA_POSITION), MediaPosition::options());
        $fields->addFieldsToTab(ElementFields::MAIN_TAB, [$bodyField, $mediaTypeField, $mediaPositionField]);
    }

    /** Validate choices, text and all attached assets. */
    protected function validateContent(ValidationResult $result, bool $required): void
    {
        MediaHelper::choice($result, ElementFields::MEDIA_TYPE, (string) $this->MediaType, MediaType::options());
        MediaHelper::choice($result, ElementFields::MEDIA_POSITION, (string) $this->MediaPosition, MediaPosition::options());
        if ($required && !MediaHelper::hasText($this->Body)) {
            MediaHelper::required($result, ElementFields::BODY);
        }
        MediaHelper::asset($result, $this->Image(), ElementFields::IMAGE, MediaType::IMAGE, $this->MediaType === MediaType::IMAGE);
        MediaHelper::asset($result, $this->Video(), ElementFields::VIDEO, MediaType::VIDEO, $this->MediaType === MediaType::VIDEO);
        MediaHelper::asset($result, $this->Audio(), ElementFields::AUDIO, MediaType::AUDIO, $this->MediaType === MediaType::AUDIO);
    }

    /** Recognise only a pristine empty insertion as exempt from required text. */
    protected function isEmptyContent(): bool
    {
        return !$this->Body && !$this->ImageID && !$this->VideoID && !$this->AudioID;
    }

    /** Return plain text for Elemental's collapsed overview. */
    public function getSummary(): string
    {
        return DBField::create_field('HTMLText', $this->Body)->Summary(20);
    }

    /** Return the translated element type. */
    public function getType(): string
    {
        return _t(__CLASS__ . '.TYPE', 'Text/Media');
    }

    /** Return the normal image variant. */
    public function getDisplayImage(): ?AssetContainer
    {
        return MediaHelper::displayImage($this->Image());
    }

    /** Indicate whether an accompanying medium is selected. */
    public function getHasMedia(): bool
    {
        return $this->getIsImage() || $this->getIsVideo() || $this->getIsAudio();
    }

    /** Indicate image output. */
    public function getIsImage(): bool
    {
        return $this->MediaType === MediaType::IMAGE;
    }

    /** Indicate video output. */
    public function getIsVideo(): bool
    {
        return $this->MediaType === MediaType::VIDEO;
    }

    /** Indicate audio output. */
    public function getIsAudio(): bool
    {
        return $this->MediaType === MediaType::AUDIO;
    }

    /** Keep DOM reading order consistent with the selected media position. */
    public function getMediaFirst(): bool
    {
        return in_array($this->MediaPosition, [MediaPosition::LEFT, MediaPosition::TOP], true);
    }
}
