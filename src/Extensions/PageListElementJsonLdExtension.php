<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Extensions;

use Clesson\ElementalEssentials\Elements\PageListElement;
use Clesson\ElementalEssentials\Helpers\JsonLdHelper;
use Clesson\JsonLd\Models\JsonLdContext;
use SilverStripe\Core\Extension;

/**
 * Adds an ItemList node with the listed pages of the page list element.
 *
 * Only registered if clesson-de/silverstripe-json-ld is installed.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Extensions
 * @extends Extension<PageListElement>
 */
class PageListElementJsonLdExtension extends Extension
{
    /**
     * Adds the item list node.
     *
     * @param array<int, mixed> $nodes
     * @param JsonLdContext $context
     * @return void
     */
    protected function updateJsonLd(array &$nodes, JsonLdContext $context): void
    {
        $element = $this->getOwner();
        $nodes[] = JsonLdHelper::itemListNode(
            $element->getItems(),
            $context->nodeId(JsonLdHelper::ID_PREFIX . $element->ID),
            (string) $element->Title
        );
    }
}
