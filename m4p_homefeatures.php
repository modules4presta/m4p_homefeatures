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

require_once __DIR__ . '/classes/M4pHomefeaturesSeed.php';

class M4p_Homefeatures extends Module
{
    private const STEPS = 4;
    private const TEXT_FIELDS = ['TITLE', 'TEXT', 'CTA_TEXT', 'CTA_URL'];
    private const STEP_FIELDS = ['TITLE', 'TEXT', 'META'];
    private const VIEW_KEY = 'M4P_HF_VIEW';
    private const VIEW_BOTH = 'both';
    private const VIEWS = [self::VIEW_BOTH, 'b2b', 'b2c'];
    /** Module that tells the shop view (company or consumer); without it the panel shows in both views. */
    private const CORE_MODULE = 'm4p_core';

    public function __construct()
    {
        $this->name = 'm4p_homefeatures';
        $this->tab = 'front_office_features';
        $this->version = '2.2.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('First order steps', [], 'Modules.M4phomefeatures.Admin');
        $this->description = $this->trans('Home page panel with the steps from registration to the first delivery and a sign-up button.', [], 'Modules.M4phomefeatures.Admin');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook(['displayHome', 'actionFrontControllerSetMedia'])
            && Configuration::updateValue('M4P_HF_GUESTS_ONLY', 1)
            && M4pHomefeaturesSeed::run();
    }

    public function uninstall(): bool
    {
        foreach ($this->configKeys() as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /** @return string[] */
    private function configKeys(): array
    {
        $keys = ['M4P_HF_GUESTS_ONLY', self::VIEW_KEY];
        foreach (self::TEXT_FIELDS as $field) {
            $keys[] = 'M4P_HF_' . $field;
        }
        foreach (range(1, self::STEPS) as $i) {
            foreach (self::STEP_FIELDS as $field) {
                $keys[] = "M4P_HF_STEP_{$i}_{$field}";
            }
            $keys[] = "M4P_HF_STEP_{$i}_SIGNAL";
        }

        return $keys;
    }

    /** Keys with one value per language: the texts and the button address. */
    private function langKeys(): array
    {
        $keys = [];
        foreach (self::TEXT_FIELDS as $field) {
            $keys[] = 'M4P_HF_' . $field;
        }
        foreach (range(1, self::STEPS) as $i) {
            foreach (self::STEP_FIELDS as $field) {
                $keys[] = "M4P_HF_STEP_{$i}_{$field}";
            }
        }

        return $keys;
    }

    private function text(string $key): string
    {
        return trim((string) Configuration::get($key, (int) $this->context->language->id));
    }

    public function getContent(): string
    {
        $output = '';
        if (Tools::isSubmit('submitM4pHomefeatures')) {
            $langKeys = $this->langKeys();
            foreach ($this->configKeys() as $key) {
                if (in_array($key, $langKeys, true)) {
                    $values = [];
                    foreach (Language::getIDs(false) as $idLang) {
                        $values[(int) $idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
                    }
                    Configuration::updateValue($key, $values);
                    continue;
                }
                if ($key === self::VIEW_KEY) {
                    $view = (string) Tools::getValue($key);
                    Configuration::updateValue($key, in_array($view, self::VIEWS, true) ? $view : self::VIEW_BOTH);
                    continue;
                }
                $isFlag = substr($key, -7) === '_SIGNAL' || $key === 'M4P_HF_GUESTS_ONLY';
                Configuration::updateValue($key, $isFlag ? (int) Tools::getValue($key) : trim((string) Tools::getValue($key)));
            }
            $output .= $this->displayConfirmation($this->trans('Settings saved.', [], 'Modules.M4phomefeatures.Admin'));
        }

        return $output . $this->renderForm();
    }

    private function renderForm(): string
    {
        $switch = fn (string $name, string $label, string $desc = ''): array => [
            'type' => 'switch', 'name' => $name, 'label' => $label, 'desc' => $desc, 'is_bool' => true,
            'values' => [['id' => $name . '_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Modules.M4phomefeatures.Admin')], ['id' => $name . '_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.M4phomefeatures.Admin')]],
        ];

        $forms = [[
            'form' => [
                'legend' => ['title' => $this->trans('Heading and button', [], 'Modules.M4phomefeatures.Admin'), 'icon' => 'icon-cogs'],
                'input' => [
                    ['type' => 'text', 'name' => 'M4P_HF_TITLE', 'lang' => true, 'label' => $this->trans('Title', [], 'Modules.M4phomefeatures.Admin')],
                    ['type' => 'text', 'name' => 'M4P_HF_TEXT', 'lang' => true, 'label' => $this->trans('Text under the title', [], 'Modules.M4phomefeatures.Admin')],
                    ['type' => 'text', 'name' => 'M4P_HF_CTA_TEXT', 'lang' => true, 'label' => $this->trans('Button text', [], 'Modules.M4phomefeatures.Admin')],
                    ['type' => 'text', 'name' => 'M4P_HF_CTA_URL', 'lang' => true, 'label' => $this->trans('Button address', [], 'Modules.M4phomefeatures.Admin'), 'desc' => $this->trans('Empty: the registration page.', [], 'Modules.M4phomefeatures.Admin')],
                    $switch('M4P_HF_GUESTS_ONLY', $this->trans('Guests only', [], 'Modules.M4phomefeatures.Admin'), $this->trans('A signed-in customer does not see the panel.', [], 'Modules.M4phomefeatures.Admin')),
                    [
                        'type' => 'select', 'name' => self::VIEW_KEY, 'label' => $this->trans('Shop view', [], 'Modules.M4phomefeatures.Admin'),
                        'options' => ['query' => [
                            ['id' => self::VIEW_BOTH, 'name' => $this->trans('Both views', [], 'Modules.M4phomefeatures.Admin')],
                            ['id' => 'b2b', 'name' => $this->trans('Company view (B2B)', [], 'Modules.M4phomefeatures.Admin')],
                            ['id' => 'b2c', 'name' => $this->trans('Consumer view (B2C)', [], 'Modules.M4phomefeatures.Admin')],
                        ], 'id' => 'id', 'name' => 'name'],
                        'desc' => $this->trans('E.g. the steps of a company order only in the company view. Works together with "Guests only".', [], 'Modules.M4phomefeatures.Admin'),
                    ],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Modules.M4phomefeatures.Admin')],
            ],
        ]];
        foreach (range(1, self::STEPS) as $i) {
            $forms[] = ['form' => [
                'legend' => ['title' => $this->trans('Step %number%', ['%number%' => $i], 'Modules.M4phomefeatures.Admin'), 'icon' => 'icon-list-ol'],
                'input' => [
                    ['type' => 'text', 'name' => "M4P_HF_STEP_{$i}_TITLE", 'lang' => true, 'label' => $this->trans('Title', [], 'Modules.M4phomefeatures.Admin')],
                    ['type' => 'textarea', 'name' => "M4P_HF_STEP_{$i}_TEXT", 'lang' => true, 'label' => $this->trans('Description', [], 'Modules.M4phomefeatures.Admin')],
                    ['type' => 'text', 'name' => "M4P_HF_STEP_{$i}_META", 'lang' => true, 'label' => $this->trans('Note', [], 'Modules.M4phomefeatures.Admin'), 'desc' => $this->trans('Short: a time, an hour or a deadline, e.g. "by 2 pm".', [], 'Modules.M4phomefeatures.Admin')],
                    $switch("M4P_HF_STEP_{$i}_SIGNAL", $this->trans('Highlight the note', [], 'Modules.M4phomefeatures.Admin'), $this->trans('The note on a yellow background – for one step, e.g. the order cut-off.', [], 'Modules.M4phomefeatures.Admin')),
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Modules.M4phomefeatures.Admin')],
            ]];
        }

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->submit_action = 'submitM4pHomefeatures';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $langKeys = $this->langKeys();
        foreach ($this->configKeys() as $key) {
            if (!in_array($key, $langKeys, true)) {
                $helper->tpl_vars['fields_value'][$key] = Configuration::get($key);
                continue;
            }
            foreach (Language::getIDs(false) as $idLang) {
                $helper->tpl_vars['fields_value'][$key][(int) $idLang] = Configuration::get($key, (int) $idLang);
            }
        }
        $helper->tpl_vars['fields_value'][self::VIEW_KEY] = $this->view();

        return $helper->generateForm($forms);
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if (($this->context->controller->php_self ?? '') !== 'index') {
            return;
        }
        $base = 'modules/' . $this->name . '/views/';
        $this->context->controller->registerStylesheet('m4p-homefeatures', $base . 'css/front.css', [
            'media' => 'all', 'priority' => 150, 'version' => (string) filemtime(__DIR__ . '/views/css/front.css'),
        ]);
    }

    public function hookDisplayHome(): string
    {
        if (Configuration::get('M4P_HF_GUESTS_ONLY') && $this->context->customer->isLogged()) {
            return '';
        }
        if (!$this->shownInView()) {
            return '';
        }

        $steps = [];
        foreach (range(1, self::STEPS) as $i) {
            $title = $this->text("M4P_HF_STEP_{$i}_TITLE");
            if ($title === '') {
                continue;
            }
            $steps[] = [
                'title' => $title,
                'text' => $this->text("M4P_HF_STEP_{$i}_TEXT"),
                'meta' => $this->text("M4P_HF_STEP_{$i}_META"),
                'signal' => (bool) Configuration::get("M4P_HF_STEP_{$i}_SIGNAL"),
            ];
        }
        $title = $this->text('M4P_HF_TITLE');
        if ($title === '' || $steps === []) {
            return '';
        }

        $this->context->smarty->assign('m4p_hf', [
            'title' => $title,
            'text' => $this->text('M4P_HF_TEXT'),
            'cta_text' => $this->text('M4P_HF_CTA_TEXT'),
            'cta_url' => $this->text('M4P_HF_CTA_URL') ?: $this->context->link->getPageLink('registration'),
            'steps' => $steps,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/home.tpl');
    }

    /** The view the panel is set to: both, b2b or b2c; both when the setting was never saved. */
    private function view(): string
    {
        $view = (string) Configuration::get(self::VIEW_KEY);

        return in_array($view, self::VIEWS, true) ? $view : self::VIEW_BOTH;
    }

    /** Whether the panel belongs to the current shop view (m4p_core); without m4p_core it shows in both views. */
    private function shownInView(): bool
    {
        $view = $this->view();
        if (
            $view === self::VIEW_BOTH
            || !Module::isEnabled(self::CORE_MODULE) || !Module::getInstanceByName(self::CORE_MODULE) || !class_exists('M4pCoreShopMode')
        ) {
            return true;
        }

        return (M4pCoreShopMode::current($this->context) === M4pCoreShopMode::B2C ? 'b2c' : 'b2b') === $view;
    }
}
