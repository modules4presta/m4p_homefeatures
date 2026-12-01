<?php

/**
 * m4p_homefeatures
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

/**
 * Moves the settings of a 1.x installation to the current section layout and registers the stylesheet
 * hook; settings the section no longer uses are deleted.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_2_0_0($module): bool
{
    foreach (range(1, 4) as $i) {
        $title = (string) Configuration::get("M4P_HF_{$i}_TITLE");
        if ($title !== '' && !Configuration::get("M4P_HF_STEP_{$i}_TITLE")) {
            Configuration::updateValue("M4P_HF_STEP_{$i}_TITLE", $title);
            Configuration::updateValue("M4P_HF_STEP_{$i}_TEXT", (string) Configuration::get("M4P_HF_{$i}_SUB"));
        }
        foreach (['ICON', 'TITLE', 'SUB'] as $field) {
            Configuration::deleteByName("M4P_HF_{$i}_{$field}");
        }
    }
    Configuration::updateValue('M4P_HF_GUESTS_ONLY', 1);
    $module->registerHook('actionFrontControllerSetMedia');

    return true;
}
