<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Elements;

use Clesson\ElementalEssentials\Constants\ElementFields;
use Clesson\ElementalEssentials\Constants\MediaType;
use Clesson\ElementalEssentials\Constants\VideoMode;
use Clesson\ElementalEssentials\Helpers\MediaHelper;
use Clesson\ElementalEssentials\Traits\EssentialElement;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Image;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;

/**
 * Native video with controls, decorative playback or a preview-image modal.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Elements
 * @property string $VideoMode
 * @property string $AltText
 * @property int $VideoID
 * @property int $PosterID
 * @method File Video()
 * @method Image Poster()
 * @property-read bool $IsModal
 * @property-read bool $IsDecorative
 * @property-read AssetContainer|null $DisplayPoster
 */
class VideoElement extends BaseElement
{
    use EssentialElement;

    /** @var string */
    private static string $table_name = 'ElementalEssentials_VideoElement';
    /** @var string */
    private static string $singular_name = 'Video';
    /** @var string */
    private static string $plural_name = 'Video elements';
    /** @var string */
    private static string $class_description = 'A video with controls, decorative playback or a preview modal.';
    /** @var bool */
    private static bool $inline_editable = true;
    /** @var string */
    private static string $icon = 'font-icon-block-media';
    /** @var array */
    private static array $db = [
        ElementFields::VIDEO_MODE => 'Varchar(10)',
        ElementFields::ALT_TEXT => 'Varchar(255)',
    ];
    /** @var array */
    private static array $has_one = [
        ElementFields::VIDEO => File::class,
        ElementFields::POSTER => Image::class,
    ];
    /** Publish media without cascade-deleting shared library assets. @var array */
    private static array $owns = [ElementFields::VIDEO, ElementFields::POSTER];

    /** Default to inline native controls. */
    public function populateDefaults(): void
    {
        parent::populateDefaults();
        $this->VideoMode = VideoMode::CONTROLS;
    }

    /** Return schema-compatible video, poster and presentation fields. */
    public function getCMSFields(): FieldList
    {
        $fields = parent::getCMSFields();
        $fields->removeByName(array_keys(ElementFields::options()));
        /** @var DropdownField $videoModeField */
        $videoModeField = DropdownField::create(ElementFields::VIDEO_MODE, $this->fieldLabel(ElementFields::VIDEO_MODE), VideoMode::options());
        $videoModeField->setDescription(_t(__CLASS__ . '.MODE_HELP', 'Modal requires a preview image. Decorative video is muted, loops and respects reduced motion.'));
        $fields->addFieldsToTab(ElementFields::MAIN_TAB, [
            $videoModeField,
            MediaHelper::uploadField(ElementFields::VIDEO, MediaType::VIDEO),
            MediaHelper::uploadField(ElementFields::POSTER, MediaType::IMAGE),
            MediaHelper::altTextField(),
        ]);
        return $fields;
    }

    /** Require a valid video and a poster when modal mode is selected. */
    protected function validateContent(ValidationResult $result, bool $required): void
    {
        MediaHelper::choice($result, ElementFields::VIDEO_MODE, (string) $this->VideoMode, VideoMode::options());
        MediaHelper::asset($result, $this->Video(), ElementFields::VIDEO, MediaType::VIDEO, $required);
        MediaHelper::asset($result, $this->Poster(), ElementFields::POSTER, MediaType::IMAGE, $this->getIsModal());
    }

    /** Detect the pristine initial empty video element. */
    protected function isEmptyContent(): bool
    {
        return !$this->VideoID && !$this->PosterID && !$this->AltText && $this->VideoMode === VideoMode::CONTROLS;
    }

    /** Return the selected video title for the collapsed overview. */
    public function getSummary(): string
    {
        return $this->Video()->Title ?: _t(__CLASS__ . '.EMPTY', 'No video selected');
    }

    /** Return the translated element type. */
    public function getType(): string
    {
        return _t(__CLASS__ . '.TYPE', 'Video');
    }

    /** Indicate modal presentation. */
    public function getIsModal(): bool
    {
        return $this->VideoMode === VideoMode::MODAL;
    }

    /** Indicate muted looping presentation. */
    public function getIsDecorative(): bool
    {
        return $this->VideoMode === VideoMode::DECORATIVE;
    }

    /** Return a width-limited preview image. */
    public function getDisplayPoster(): ?AssetContainer
    {
        return MediaHelper::displayImage($this->Poster());
    }
}
