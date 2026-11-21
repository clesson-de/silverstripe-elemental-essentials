<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Helpers;

use Clesson\ElementalEssentials\Constants\ElementFields;
use Clesson\ElementalEssentials\Constants\MediaType;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Image;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\FieldType\DBField;

/**
 * Shared media fields and server-side validation.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Helpers
 */
final class MediaHelper
{
    /** Return a width-limited variant without changing the original image. */
    public static function displayImage(Image $image): ?AssetContainer
    {
        return $image->exists() ? $image->ScaleMaxWidth(ElementFields::IMAGE_WIDTH) : null;
    }

    /** Browser-oriented formats; application upload policies may restrict these further. */
    public static function extensions(string $type): array
    {
        $extensions = match ($type) {
            MediaType::IMAGE => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            MediaType::VIDEO => ['mp4', 'webm', 'ogv'],
            MediaType::AUDIO => ['mp3', 'm4a', 'ogg', 'wav'],
            default => [],
        };
        return array_values(array_intersect($extensions, File::getAllowedExtensions()));
    }

    /** Build a single-asset selector with matching upload restrictions. */
    public static function uploadField(string $name, string $type): UploadField
    {
        /** @var UploadField $uploadField */
        $uploadField = UploadField::create($name, ElementFields::label($name));
        $uploadField->setAllowedMaxFileNumber(1);
        $uploadField->getValidator()->setAllowedExtensions(self::extensions($type));
        $uploadField->setDescription(_t(
            __CLASS__ . '.FORMATS',
            'Allowed formats: {formats}. Browser playback also depends on the codec.',
            ['formats' => implode(', ', self::extensions($type))]
        ));
        return $uploadField;
    }

    /** Build the optional alternative-text field. */
    public static function altTextField(): TextField
    {
        /** @var TextField $altTextField */
        $altTextField = TextField::create(ElementFields::ALT_TEXT, ElementFields::label(ElementFields::ALT_TEXT));
        $altTextField->setDescription(_t(
            __CLASS__ . '.ALT_HELP',
            'Describe meaningful images. Leave empty only for decorative images.'
        ));
        return $altTextField;
    }

    /** Test rich text for visible text rather than empty editor markup. */
    public static function hasText(?string $html): bool
    {
        $text = DBField::create_field('HTMLText', $html ?? '')->Plain();
        return trim(str_replace(["\xc2\xa0", "\xe2\x80\x8b"], '', $text)) !== '';
    }

    /** Add the standard required-field error. */
    public static function required(ValidationResult $result, string $field): void
    {
        $result->addFieldError($field, _t(
            Form::class . '.FIELDISREQUIRED',
            '{name} is required',
            ['name' => ElementFields::label($field)]
        ));
    }

    /** Reject unknown persisted choices as well as forged form values. */
    public static function choice(ValidationResult $result, string $field, string $value, array $options): void
    {
        if (!array_key_exists($value, $options)) {
            $result->addFieldError($field, _t(__CLASS__ . '.INVALID_CHOICE', 'Please select a valid option.'));
        }
    }

    /** Validate selected assets even when the asset picker is bypassed. */
    public static function asset(
        ValidationResult $result,
        File $file,
        string $field,
        string $type,
        bool $required
    ): void {
        if (!$file->ID) {
            if ($required) {
                self::required($result, $field);
            }
            return;
        }
        if (!self::validAsset($file, $type)) {
            $result->addFieldError($field, _t(__CLASS__ . '.INVALID_ASSET', 'Select an existing, supported media file.'));
        }
    }

    /** Require a real file of the expected kind without changing asset permissions. */
    public static function validAsset(File $file, string $type): bool
    {
        if (!$file->exists() || !in_array(strtolower($file->getExtension()), self::extensions($type), true)) {
            return false;
        }
        if ($type === MediaType::IMAGE && !$file instanceof Image) {
            return false;
        }
        return str_starts_with((string) $file->getMimeType(), $type . '/');
    }
}
