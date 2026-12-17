<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Extensions;

use Clesson\ElementalEssentials\Elements\ImageElement;
use Clesson\ElementalEssentials\Helpers\JsonLdHelper;
use Clesson\JsonLd\Models\JsonLdContext;
use SilverStripe\Core\Extension;

/**
 * Adds an ImageObject node for the image element.
 *
 * Only registered if clesson-de/silverstripe-json-ld is installed.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Extensions
 * @extends Extension<ImageElement>
 */
class ImageElementJsonLdExtension extends Extension
{
    /**
     * Adds the image node.
     *
     * @param array<int, mixed> $nodes
     * @param JsonLdContext $context
     * @return void
     */
    protected function updateJsonLd(array &$nodes, JsonLdContext $context): void
    {
        $element = $this->getOwner();
        $nodes[] = JsonLdHelper::imageNode(
            $element->Image(),
            $context->nodeId(JsonLdHelper::ID_PREFIX . $element->ID),
            (string) $element->Title,
            (string) $element->AltText
        );
    }
}
