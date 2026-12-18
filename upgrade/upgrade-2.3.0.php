<?php

/**
 * m4p_homefeatures
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The number of steps becomes a setting (up to 8); a shop from an earlier version keeps its four steps.
 */
function upgrade_module_2_3_0($module): bool
{
    if (Configuration::hasKey('M4P_HF_STEPS')) {
        return true;
    }

    return Configuration::updateValue('M4P_HF_STEPS', 4);
}
