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
 * The starting texts of a fresh install: four steps of an order, shown in both views of the shop.
 * A shop that already has a heading keeps every text it has.
 */
class M4pHomefeaturesSeed
{
    /** Texts per language: Polish for a Polish language, English for every other one. */
    private const TEXTS = [
        'pl' => [
            'M4P_HF_TITLE' => 'Zamówienie krok po kroku',
            'M4P_HF_TEXT' => 'Konto zakłada się raz, a każdy etap zamówienia widać na koncie.',
            'M4P_HF_STEP_1_TITLE' => 'Wybierz produkty',
            'M4P_HF_STEP_1_TEXT' => 'Ilość ustawisz na liście produktów albo na karcie produktu.',
            'M4P_HF_STEP_1_META' => 'katalog',
            'M4P_HF_STEP_2_TITLE' => 'Zamów na jednej stronie',
            'M4P_HF_STEP_2_TEXT' => 'Adres, dostawa i płatność są na jednej stronie kasy.',
            'M4P_HF_STEP_2_META' => 'jedna strona',
            'M4P_HF_STEP_3_TITLE' => 'Odbierz fakturę',
            'M4P_HF_STEP_3_TEXT' => 'Firma dostaje fakturę VAT do każdego zamówienia.',
            'M4P_HF_STEP_3_META' => 'faktura VAT',
            'M4P_HF_STEP_4_TITLE' => 'Śledź zamówienie',
            'M4P_HF_STEP_4_TEXT' => 'Status i numer przesyłki znajdziesz na swoim koncie.',
            'M4P_HF_STEP_4_META' => 'na koncie',
        ],
        'en' => [
            'M4P_HF_TITLE' => 'An order step by step',
            'M4P_HF_TEXT' => 'You create the account once, and every stage of an order shows in it.',
            'M4P_HF_STEP_1_TITLE' => 'Choose the products',
            'M4P_HF_STEP_1_TEXT' => 'Set the quantity on the product list or on the product page.',
            'M4P_HF_STEP_1_META' => 'catalogue',
            'M4P_HF_STEP_2_TITLE' => 'Order on one page',
            'M4P_HF_STEP_2_TEXT' => 'Address, delivery and payment are on one checkout page.',
            'M4P_HF_STEP_2_META' => 'one page',
            'M4P_HF_STEP_3_TITLE' => 'Get the invoice',
            'M4P_HF_STEP_3_TEXT' => 'A business gets a VAT invoice for every order.',
            'M4P_HF_STEP_3_META' => 'VAT invoice',
            'M4P_HF_STEP_4_TITLE' => 'Follow the order',
            'M4P_HF_STEP_4_TEXT' => 'The status and the tracking number are in your account.',
            'M4P_HF_STEP_4_META' => 'in your account',
        ],
    ];

    /** @return bool false when a setting could not be saved */
    public static function run(): bool
    {
        if (trim((string) Configuration::get('M4P_HF_TITLE', (int) Configuration::get('PS_LANG_DEFAULT'))) !== '') {
            return true;
        }

        $languages = Language::getLanguages(false);
        foreach (array_keys(self::TEXTS['en']) as $key) {
            $values = [];
            foreach ($languages as $language) {
                $values[(int) $language['id_lang']] = self::TEXTS[$language['iso_code'] === 'pl' ? 'pl' : 'en'][$key];
            }
            if (!Configuration::updateValue($key, $values)) {
                return false;
            }
        }

        return Configuration::updateValue('M4P_HF_VIEW', 'both')
            && Configuration::updateValue('M4P_HF_STEPS', 4)
            && Configuration::updateValue('M4P_HF_STEP_3_SIGNAL', 1);
    }
}
