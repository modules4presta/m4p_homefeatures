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
 * The texts and the button address keep one value per language: each stored value becomes the value of every language.
 */
function upgrade_module_2_1_0($module): bool
{
    $names = ['"M4P_HF_TITLE"', '"M4P_HF_TEXT"', '"M4P_HF_CTA_TEXT"', '"M4P_HF_CTA_URL"'];
    foreach (range(1, 4) as $i) {
        foreach (['TITLE', 'TEXT', 'META'] as $field) {
            $names[] = "\"M4P_HF_STEP_{$i}_{$field}\"";
        }
    }

    $db = Db::getInstance();
    $rows = $db->executeS(
        'SELECT c.`id_configuration`, c.`value` FROM `' . _DB_PREFIX_ . 'configuration` c'
        . ' WHERE c.`name` IN (' . implode(',', $names) . ')'
        . ' AND NOT EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'configuration_lang` cl WHERE cl.`id_configuration` = c.`id_configuration`)',
    );

    foreach ($rows ?: [] as $row) {
        foreach (Language::getIDs(false) as $idLang) {
            $db->insert('configuration_lang', [
                'id_configuration' => (int) $row['id_configuration'],
                'id_lang' => (int) $idLang,
                'value' => pSQL((string) $row['value'], true),
                'date_upd' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    return true;
}
