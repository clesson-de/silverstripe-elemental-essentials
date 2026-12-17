<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Extensions;

use Clesson\ElementalEssentials\Elements\TextMediaElement;
use Clesson\ElementalEssentials\Helpers\JsonLdHelper;
use Clesson\JsonLd\Models\JsonLdContext;
use SilverStripe\Core\Extension;

/**
 * Adds an ImageObject, VideoObject or AudioObject node for the medium of the text/media element.
 *
 * The text itself is part of the page and gets no node. Only registered if
 * clesson-de/silverstripe-json-ld is installed.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Extensions
 * @extends Extension<TextMediaElement>
 */
class TextMediaElementJsonLdExtension extends Extension
{
    /**
     * Adds the node of the selected medium.
     *
     * @param array<int, mixed> $nodes
     * @param JsonLdContext $context
     * @return void
     */
    protected function updateJsonLd(array &$nodes, JsonLdContext $context): void
    {
        $element = $this->getOwner();
        $id = $context->nodeId(JsonLdHelper::ID_PREFIX . $element->ID);
        $name = (string) $element->Title;
        $description = (string) $element->AltText;
        $node = match (true) {
            $element->getIsImage() => JsonLdHelper::imageNode($element->Image(), $id, $name, $description),
            $element->getIsVideo() => JsonLdHelper::videoNode($element->Video(), null, $id, $name, $description),
            $element->getIsAudio() => JsonLdHelper::audioNode($element->Audio(), $id, $name, $description),
            default => [],
        };
        $nodes[] = $node;
    }
}
