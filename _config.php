<?php

declare(strict_types=1);

use Clesson\ElementalEssentials\Constants\ElementFields;
use SilverStripe\Forms\HTMLEditor\HTMLEditorConfig;
use SilverStripe\TinyMCE\TinyMCEConfig;

/** Register a separate editor without modifying the shared CMS configuration. */
call_user_func(static function (): void {
    $config = clone HTMLEditorConfig::get('cms');
    if ($config instanceof TinyMCEConfig) {
        $config->removeButtons('ssmedia', 'ssembed');
        $config->disablePlugins('ssmedia', 'ssembed');
    }
    HTMLEditorConfig::set_config(ElementFields::EDITOR_CONFIG, $config);
});
