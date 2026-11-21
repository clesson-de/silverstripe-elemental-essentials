<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Tests;

use Clesson\ElementalEssentials\Constants\ElementFields;
use Clesson\ElementalEssentials\Constants\MediaPosition;
use Clesson\ElementalEssentials\Constants\MediaType;
use Clesson\ElementalEssentials\Constants\VideoMode;
use Clesson\ElementalEssentials\Elements\ImageElement;
use Clesson\ElementalEssentials\Elements\TextMediaElement;
use Clesson\ElementalEssentials\Elements\VideoElement;
use Clesson\ElementalEssentials\Helpers\MediaHelper;
use DNADesign\Elemental\Controllers\ElementalAreaController;
use DNADesign\Elemental\Extensions\ElementalPageExtension;
use DNADesign\Elemental\Forms\EditFormFactory;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Image;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Manifest\ModuleResourceLoader;
use SilverStripe\Core\Validation\ValidationException;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Forms\Schema\FormSchema;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\Requirements;

/**
 * Exercise creation, schema, validation, permissions, ownership and rendering.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Tests
 */
class ElementsTest extends SapphireTest
{
    /** @var bool */
    protected $usesDatabase = true;
    /** @var array */
    protected static $extra_dataobjects = [EssentialsTestPage::class];
    /** @var array */
    protected static $required_extensions = [EssentialsTestPage::class => [ElementalPageExtension::class]];

    /** Set up isolated database records and file storage. */
    protected function setUp(): void
    {
        parent::setUp();
        Versioned::set_stage(Versioned::DRAFT);
        $this->logInWithPermission('ADMIN');
        TestAssetStore::activate('ElementalEssentialsTest');
    }

    /** Remove only this suite's temporary asset store. */
    protected function tearDown(): void
    {
        TestAssetStore::reset();
        parent::tearDown();
    }

    /** All three blocks can be added empty using the real Elemental endpoint. */
    public function testEmptyCreationAndSubsequentValidation(): void
    {
        foreach ([TextMediaElement::class, ImageElement::class, VideoElement::class] as $class) {
            $element = $this->createThroughEndpoint($class);
            self::assertGreaterThan(0, $element->ID);
            self::assertFalse($element->validate()->isValid());
            $this->assertValidationFailure(static fn () => $element->write());
            $this->assertValidationFailure(static fn () => $element->publishSingle());
            self::assertFalse($element->isPublished());
        }
    }

    /** Missing content is not accepted after the initial empty creation. */
    public function testTextAndMediaValidation(): void
    {
        $element = $this->createThroughEndpoint(TextMediaElement::class);
        foreach (['', '<p><br></p>', '<p>&nbsp;</p>', '<p> </p>'] as $body) {
            $element->Body = $body;
            self::assertFalse($element->validate()->isValid());
        }
        $element->Body = '<p>Essential content</p>';
        foreach ([MediaType::NONE, MediaType::IMAGE, MediaType::VIDEO, MediaType::AUDIO] as $type) {
            $element->MediaType = $type;
            if ($type !== MediaType::NONE) {
                self::assertFalse($element->validate()->isValid());
                $relation = ucfirst($type) . 'ID';
                $element->$relation = $this->asset($type)->ID;
            }
            self::assertTrue($element->validate()->isValid());
            $element->write();
        }
        $element->MediaType = 'invalid';
        self::assertFalse($element->validate()->isValid());
        $element->MediaType = MediaType::NONE;
        $element->MediaPosition = 'invalid';
        self::assertFalse($element->validate()->isValid());
    }

    /** Modal video requires a poster, and every mode requires a playable video asset. */
    public function testVideoValidationAndModes(): void
    {
        $element = $this->createThroughEndpoint(VideoElement::class);
        self::assertSame(VideoMode::CONTROLS, $element->VideoMode);
        $element->VideoID = $this->asset(MediaType::VIDEO)->ID;
        foreach ([VideoMode::CONTROLS, VideoMode::DECORATIVE, VideoMode::MODAL] as $mode) {
            $element->VideoMode = $mode;
            if ($mode === VideoMode::MODAL) {
                self::assertFalse($element->validate()->isValid());
                $element->PosterID = $this->asset(MediaType::IMAGE)->ID;
            }
            self::assertTrue($element->validate()->isValid());
            $element->write();
        }
        $element->VideoMode = 'invalid';
        self::assertFalse($element->validate()->isValid());
    }

    /** Wrong media kinds, unsupported extensions and missing underlying files are rejected. */
    public function testInvalidAssetsAndUploadPolicy(): void
    {
        $element = $this->createThroughEndpoint(VideoElement::class);
        $element->VideoID = $this->asset(MediaType::AUDIO)->ID;
        self::assertFalse($element->validate()->isValid());
        $file = File::create();
        $file->setFromString('Not a video', 'unsupported.txt');
        $file->write();
        $element->VideoID = $file->ID;
        self::assertFalse($element->validate()->isValid());
        $missing = File::create(['Name' => 'missing.mp4']);
        $missing->write();
        $element->VideoID = $missing->ID;
        self::assertFalse($element->validate()->isValid());
        $element->VideoID = 2147483647;
        self::assertFalse($element->validate()->isValid());
        File::config()->merge('allowed_extensions', ['mp4' => false]);
        self::assertNotContains('mp4', MediaHelper::extensions(MediaType::VIDEO));
        self::assertNotContains('mp4', MediaHelper::uploadField(ElementFields::VIDEO, MediaType::VIDEO)->getValidator()->getAllowedExtensions());
    }

    /** Direct creation cannot bypass required fields when any substantive content is supplied. */
    public function testPartiallyPopulatedNewRecordsAreValidated(): void
    {
        $image = ImageElement::create(['AltText' => 'An image']);
        self::assertFalse($image->validate()->isValid());
        $text = TextMediaElement::create(['MediaType' => MediaType::VIDEO]);
        self::assertFalse($text->validate()->isValid());
        $video = VideoElement::create(['VideoMode' => VideoMode::MODAL]);
        self::assertFalse($video->validate()->isValid());
    }

    /** Publication validates pristine empty records even before they have an ID. */
    public function testUnsavedEmptyPublishGuard(): void
    {
        foreach ([TextMediaElement::class, ImageElement::class, VideoElement::class] as $class) {
            $element = $class::create();
            $this->assertValidationFailure(static fn () => $element->onBeforePublish());
        }
    }

    /** Elemental overview metadata is translated and plain text. */
    public function testOverviewMetadata(): void
    {
        foreach ([TextMediaElement::class, ImageElement::class, VideoElement::class] as $class) {
            $element = $class::create();
            self::assertNotSame('', $element->getType());
            self::assertIsString($element->getSummary());
        }
        $text = TextMediaElement::create(['Body' => '<p>Overview content</p>']);
        self::assertStringContainsString('Overview content', $text->getSummary());
        self::assertStringNotContainsString('<p>', $text->getSummary());
    }

    /** Valid block publication publishes owned files, while removal keeps shared assets. */
    public function testPublicationOwnershipAndDuplication(): void
    {
        $element = $this->validImage();
        $element->publishRecursive();
        self::assertTrue($element->isPublished());
        self::assertTrue($element->Image()->isPublished());
        $copy = $element->duplicate();
        self::assertNotSame($element->ID, $copy->ID);
        self::assertSame($element->ImageID, $copy->ImageID);
        $id = $element->ImageID;
        $element->delete();
        self::assertNotNull(Image::get()->byID($id));
    }

    /** Recursive page publication does not publish an invalid child block. */
    public function testPagePublication(): void
    {
        $element = $this->createThroughEndpoint(ImageElement::class);
        $page = $element->getPage();
        $this->assertValidationFailure(static fn () => $page->publishRecursive());
        self::assertFalse($element->isPublished());
        $element->ImageID = $this->asset(MediaType::IMAGE)->ID;
        $element->write();
        $page->publishRecursive();
        self::assertTrue($element->isPublished());
        self::assertTrue($element->Image()->isPublished());
    }

    /** The actual Elemental edit form generates a valid inline schema and persists media. */
    public function testCMSSchemaAndMediaPersistence(): void
    {
        foreach ([TextMediaElement::class, ImageElement::class, VideoElement::class] as $class) {
            $element = $this->createThroughEndpoint($class);
            $request = new HTTPRequest('GET', 'admin/elemental-area/elementForm/' . $element->ID);
            $request->setSession(Controller::curr()->getRequest()->getSession());
            $request->setRouteParams(['ItemID' => $element->ID]);
            $controller = ElementalAreaController::create()->setRequest($request);
            $controller->pushCurrent();
            try {
                $form = $controller->elementForm();
                self::assertNotEmpty(FormSchema::create()->getSchema($form));
                $name = $class === VideoElement::class ? ElementFields::VIDEO : ElementFields::IMAGE;
                $field = $form->Fields()->dataFieldByName(sprintf(EditFormFactory::FIELD_NAMESPACE_TEMPLATE, $element->ID, $name));
                self::assertSame(1, $field->getAllowedMaxFileNumber());
                if ($class === ImageElement::class) {
                    $field->setName(ElementFields::IMAGE);
                    $field->setValue(['Files' => [$this->asset(MediaType::IMAGE)->ID]]);
                    $field->saveInto($element);
                    $element->write();
                    self::assertGreaterThan(0, $element->ImageID);
                }
            } finally {
                $controller->popCurrent();
            }
        }
    }

    /** Public page access and restricted page rights flow through BaseElement unchanged. */
    public function testInheritedPermissionsAndLiveRendering(): void
    {
        $element = $this->validImage();
        $page = $element->getPage();
        $page->CanViewType = 'Anyone';
        $page->write();
        $page->publishRecursive();
        Security::setCurrentUser(null);
        $live = Versioned::get_by_stage(ImageElement::class, Versioned::LIVE)->byID($element->ID);
        self::assertTrue($live->canView());
        self::assertFalse($live->canEdit());
        self::assertFalse($live->canDelete());
        self::assertFalse($live->canCreate());
        self::assertStringContainsString('<img', $live->forTemplate());
        $member = Member::create(['FirstName' => 'Unauthorized']);
        $member->write();
        self::assertFalse($element->canEdit($member));
        self::assertFalse($element->canCreate($member));
        $this->logInWithPermission('CMS_ACCESS_CMSMain');
        self::assertTrue($element->canEdit());
        self::assertTrue($element->canCreate());
        self::assertTrue($element->canDelete());
        $page->CanViewType = 'OnlyTheseUsers';
        $page->write();
        Security::setCurrentUser(null);
        self::assertFalse($element->canView());
    }

    /** Normal and modal image output use variants, original links and escaped attributes. */
    public function testImageRendering(): void
    {
        $element = $this->validImage();
        $element->AltText = 'Image "description" <tag>';
        $element->Title = 'Visible heading';
        $element->ShowTitle = true;
        $html = $element->forTemplate();
        self::assertStringContainsString('Visible heading', $html);
        self::assertStringContainsString('alt="Image &quot;description&quot; &lt;tag&gt;"', $html);
        self::assertStringNotContainsString('<dialog', $html);
        $element->OpenInModal = true;
        $html = $element->forTemplate();
        self::assertStringContainsString('data-ee-dialog="ee-image-dialog-' . $element->ID . '"', $html);
        self::assertStringContainsString('data-ee-src="' . $element->Image()->URL . '"', $html);
        $element->ShowTitle = false;
        self::assertStringNotContainsString('Visible heading', $element->forTemplate());
        $other = $this->validImage();
        $other->OpenInModal = true;
        self::assertStringNotContainsString('id="ee-image-dialog-' . $element->ID . '"', $other->forTemplate());
        $loader = ModuleResourceLoader::singleton();
        $script = $loader->resolvePath('clesson-de/silverstripe-elemental-essentials:client/frontend/dist/bundle.js');
        $style = $loader->resolvePath('clesson-de/silverstripe-elemental-essentials:client/frontend/dist/bundle.css');
        self::assertArrayHasKey($script, Requirements::backend()->getJavascript());
        self::assertArrayHasKey($style, Requirements::backend()->getCSS());
    }

    /** Media positions preserve logical reading order and text-only rendering. */
    public function testTextMediaRendering(): void
    {
        $element = $this->createThroughEndpoint(TextMediaElement::class);
        $element->Body = '<p>Body content</p>';
        $element->MediaType = MediaType::IMAGE;
        $element->ImageID = $this->asset(MediaType::IMAGE)->ID;
        foreach (MediaPosition::options() as $position => $label) {
            $element->MediaPosition = $position;
            $html = $element->forTemplate();
            self::assertStringContainsString('ee__layout--' . $position, $html);
            self::assertSame($element->getMediaFirst(), strpos($html, '<img') < strpos($html, '<p>Body content'));
        }
        $element->MediaType = MediaType::NONE;
        self::assertStringNotContainsString('<img', $element->forTemplate());
        foreach ([MediaType::VIDEO, MediaType::AUDIO] as $type) {
            $element->MediaType = $type;
            $relation = ucfirst($type) . 'ID';
            $element->$relation = $this->asset($type)->ID;
            self::assertStringContainsString('<' . $type . ' controls', $element->forTemplate());
        }
    }

    /** All video modes render safe fallbacks with lazy modal sources. */
    public function testVideoRendering(): void
    {
        $element = $this->createThroughEndpoint(VideoElement::class);
        $element->VideoID = $this->asset(MediaType::VIDEO)->ID;
        self::assertStringContainsString('<video controls playsinline', $element->forTemplate());
        $element->VideoMode = VideoMode::DECORATIVE;
        $html = $element->forTemplate();
        self::assertStringContainsString('muted loop data-ee-decorative', $html);
        self::assertStringNotContainsString('autoplay', $html);
        self::assertStringContainsString('data-ee-playback hidden', $html);
        $element->VideoMode = VideoMode::MODAL;
        $element->PosterID = $this->asset(MediaType::IMAGE)->ID;
        $html = $element->forTemplate();
        self::assertStringContainsString('data-ee-dialog="ee-video-dialog-' . $element->ID . '"', $html);
        self::assertStringContainsString('preload="none" data-ee-src=', $html);
        self::assertStringNotContainsString('<source', $html);
    }

    /** Large inline images are constrained while the modal retains the original dimensions. */
    public function testImageScalingThreshold(): void
    {
        $element = $this->createThroughEndpoint(ImageElement::class);
        $source = imagecreatetruecolor(2000, 1000);
        ob_start();
        imagepng($source);
        $bytes = ob_get_clean();
        $image = Image::create();
        $image->setFromString($bytes, 'large.png');
        $image->write();
        $element->ImageID = $image->ID;
        $element->write();
        self::assertSame(1600, $element->getDisplayImage()->getWidth());
        self::assertSame(800, $element->getDisplayImage()->getHeight());
        self::assertSame(2000, $element->Image()->getWidth());
    }

    /** Common native playback formats pass the same validation used by uploads. */
    public function testCommonPlaybackFormats(): void
    {
        foreach ([
            'audio.mp3' => MediaType::AUDIO,
            'audio.m4a' => MediaType::AUDIO,
            'audio.ogg' => MediaType::AUDIO,
            'audio.wav' => MediaType::AUDIO,
            'video.mp4' => MediaType::VIDEO,
            'video.webm' => MediaType::VIDEO,
        ] as $name => $type) {
            $file = File::create();
            $file->setFromLocalFile(__DIR__ . '/fixtures/' . $name, $name);
            $file->write();
            self::assertTrue(MediaHelper::validAsset($file, $type), $name . ': ' . $file->getMimeType());
        }
    }

    /** Invoke the protected endpoint prerequisites using a real page and security token. */
    private function createThroughEndpoint(string $class): BaseElement
    {
        $page = EssentialsTestPage::create(['Title' => 'Essentials test']);
        $page->write();
        self::assertGreaterThan(0, $page->ElementalAreaID);
        $request = new HTTPRequest('POST', 'admin/elemental-area/api/create', [], [], json_encode([
            'elementClass' => $class,
            'elementalAreaID' => $page->ElementalAreaID,
        ]));
        $request->addHeader('X-Securityid', SecurityToken::inst()->getValue());
        $request->setSession(Controller::curr()->getRequest()->getSession());
        $controller = ElementalAreaController::create()->setRequest($request);
        $controller->pushCurrent();
        try {
            self::assertSame(204, $controller->apiCreate($request)->getStatusCode());
        } finally {
            $controller->popCurrent();
        }
        return $page->ElementalArea()->Elements()->first();
    }

    /** Create a complete image block on a test page. */
    private function validImage(): ImageElement
    {
        $element = $this->createThroughEndpoint(ImageElement::class);
        $element->ImageID = $this->asset(MediaType::IMAGE)->ID;
        $element->write();
        return $element;
    }

    /** Import original generated media into this test's temporary asset store. */
    private function asset(string $type): File
    {
        $filename = match ($type) {
            MediaType::IMAGE => 'image.png',
            MediaType::VIDEO => 'video.mp4',
            MediaType::AUDIO => 'audio.wav',
        };
        $file = $type === MediaType::IMAGE ? Image::create() : File::create();
        $file->setFromLocalFile(__DIR__ . '/fixtures/' . $filename, $filename);
        $file->write();
        return $file;
    }

    /** Assert a translated validation exception rather than any generic failure. */
    private function assertValidationFailure(callable $action): void
    {
        try {
            $action();
            self::fail('Expected a validation error.');
        } catch (ValidationException $exception) {
            self::assertFalse($exception->getResult()->isValid());
        }
    }
}

/**
 * Isolated page class for Elemental integration checks.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Tests
 */
class EssentialsTestPage extends SiteTree implements TestOnly
{
    /** @var string */
    private static string $table_name = 'ElementalEssentials_TestPage';
}
