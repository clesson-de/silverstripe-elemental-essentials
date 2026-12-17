<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Extensions;

use Clesson\ElementalEssentials\Elements\VideoElement;
use Clesson\ElementalEssentials\Helpers\JsonLdHelper;
use Clesson\JsonLd\Models\JsonLdContext;
use SilverStripe\Core\Extension;

/**
 * Adds a VideoObject node for the video element. Decorative videos are not content and get no node.
 *
 * Only registered if clesson-de/silverstripe-json-ld is installed.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Extensions
 * @extends Extension<VideoElement>
 */
class VideoElementJsonLdExtension extends Extension
{
    /**
     * Adds the video node.
     *
     * @param array<int, mixed> $nodes
     * @param JsonLdContext $context
     * @return void
     */
    protected function updateJsonLd(array &$nodes, JsonLdContext $context): void
    {
        $element = $this->getOwner();
        if ($element->getIsDecorative()) {
            return;
        }
        $nodes[] = JsonLdHelper::videoNode(
            $element->Video(),
            $element->Poster(),
            $context->nodeId(JsonLdHelper::ID_PREFIX . $element->ID),
            (string) $element->Title,
            (string) $element->AltText
        );
    }
}
