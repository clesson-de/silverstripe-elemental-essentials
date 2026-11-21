<?php

declare(strict_types=1);

namespace Clesson\ElementalEssentials\Traits;

use Clesson\ElementalEssentials\Constants\ElementFields;
use SilverStripe\Core\Validation\ValidationException;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\ORM\DataObject;

/**
 * Common element lifecycle without registering an extra selectable element.
 *
 * @package Clesson\ElementalEssentials
 * @subpackage Traits
 */
trait EssentialElement
{
    /** Preserve Elemental's page-aware view permissions and extension hooks. */
    public function canView($member = null): bool
    {
        return (bool) parent::canView($member);
    }

    /** Preserve Elemental's page-aware edit permissions and extension hooks. */
    public function canEdit($member = null): bool
    {
        return (bool) parent::canEdit($member);
    }

    /** Preserve Elemental's page-aware delete permissions and extension hooks. */
    public function canDelete($member = null): bool
    {
        return (bool) parent::canDelete($member);
    }

    /** Preserve Elemental's CMS creation permissions and context signature. */
    public function canCreate($member = null, $context = []): bool
    {
        return (bool) parent::canCreate($member, $context);
    }

    /** Add translated field labels without replacing inherited Elemental labels. */
    public function fieldLabels($includerelations = true): array
    {
        return array_merge(parent::fieldLabels($includerelations), ElementFields::options(), [
            'ID' => _t('Clesson\ElementalEssentials\Common.ID', 'ID'),
            'Created' => _t('Clesson\ElementalEssentials\Common.CREATED', 'Created'),
            'LastEdited' => _t('Clesson\ElementalEssentials\Common.LAST_EDITED', 'Last edited'),
        ]);
    }

    /** Permit Elemental's initial empty insertion, but validate every later save. */
    public function validate(): ValidationResult
    {
        $result = parent::validate();
        $this->validateContent($result, $this->isInDB() || !$this->isEmptyContent());
        return $result;
    }

    /** Reject incomplete content even when publication bypasses ordinary save validation. */
    public function onBeforePublish(?DataObject $original = null): void
    {
        $result = parent::validate();
        $this->validateContent($result, true);
        if (!$result->isValid()) {
            throw new ValidationException($result);
        }
    }
}
