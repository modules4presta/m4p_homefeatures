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
    private const MAX_STEPS = 8;
    private const STEPS_KEY = 'M4P_HF_STEPS';
    private const ORDER_FIELD = 'M4P_HF_STEP_ORDER';
    private const TEXT_FIELDS = ['TITLE', 'TEXT', 'CTA_TEXT', 'CTA_URL'];
    private const STEP_FIELDS = ['TITLE', 'TEXT', 'META'];
    private const VIEW_KEY = 'M4P_HF_VIEW';
    private const VIEW_BOTH = 'both';
    private const VIEWS = [self::VIEW_BOTH, 'b2b', 'b2c'];
    /** Module that tells the shop view (company or consumer); without it the panel shows in both views. */
    private const CORE_MODULE = 'm4p_core';
    private const PAGE_ID = 'm4p-homefeatures';
    private const SUBMIT = 'submitM4pHomefeatures';

    public function __construct()
    {
        $this->name = 'm4p_homefeatures';
        $this->tab = 'front_office_features';
        $this->version = '2.3.0';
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
        $keys = ['M4P_HF_GUESTS_ONLY', self::VIEW_KEY, self::STEPS_KEY];
        foreach (self::TEXT_FIELDS as $field) {
            $keys[] = 'M4P_HF_' . $field;
        }
        foreach (range(1, self::MAX_STEPS) as $i) {
            array_push($keys, ...$this->stepKeys($i));
        }

        return $keys;
    }

    /** @return string[] */
    private function stepKeys(int $position): array
    {
        $keys = [];
        foreach (self::STEP_FIELDS as $field) {
            $keys[] = "M4P_HF_STEP_{$position}_{$field}";
        }
        $keys[] = "M4P_HF_STEP_{$position}_SIGNAL";

        return $keys;
    }

    /** Number of steps added in the settings, with or without a title; four until the 2.3.0 upgrade has run. */
    private function stepCount(): int
    {
        if (!Configuration::hasKey(self::STEPS_KEY)) {
            return 4;
        }

        return max(0, min(self::MAX_STEPS, (int) Configuration::get(self::STEPS_KEY)));
    }

    private function text(string $key): string
    {
        return trim((string) Configuration::get($key, (int) $this->context->language->id));
    }

    public function getContent(): string
    {
        $alerts = [];
        if (Tools::isSubmit(self::SUBMIT)) {
            $this->saveSettings();
            Tools::redirectAdmin($this->adminUrl(['saved' => 1]));
        }
        if (Tools::getValue('saved')) {
            $alerts[] = ['type' => 'success', 'text' => $this->trans('Settings saved.', [], 'Modules.M4phomefeatures.Admin')];
        }

        $controller = $this->context->controller;
        $controller->addCSS($this->_path . 'views/css/m4p-admin.css?v=' . filemtime(__DIR__ . '/views/css/m4p-admin.css'), 'all');
        $controller->addCSS($this->_path . 'views/css/back.css?v=' . filemtime(__DIR__ . '/views/css/back.css'), 'all');
        $controller->addJS($this->_path . 'views/js/m4p-admin.js?v=' . filemtime(__DIR__ . '/views/js/m4p-admin.js'));
        $controller->addJS($this->_path . 'views/js/back.js?v=' . filemtime(__DIR__ . '/views/js/back.js'));
        $this->context->smarty->assign('m4p_page', $this->adminPage($alerts));

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/m4p-admin/page.tpl');
    }

    private function adminUrl(array $params = []): string
    {
        return $this->context->link->getAdminLink('AdminModules', true, [], array_merge(['configure' => $this->name], $params));
    }

    private function saveSettings(): void
    {
        foreach (self::TEXT_FIELDS as $field) {
            Configuration::updateValue('M4P_HF_' . $field, $this->postedLangValues('M4P_HF_' . $field));
        }
        $view = (string) Tools::getValue(self::VIEW_KEY);
        Configuration::updateValue(self::VIEW_KEY, in_array($view, self::VIEWS, true) ? $view : self::VIEW_BOTH);
        Configuration::updateValue('M4P_HF_GUESTS_ONLY', (int) (bool) Tools::getValue('M4P_HF_GUESTS_ONLY'));
        $this->saveSteps();
    }

    /**
     * The order field comes after every step in the form; without it (a cut-off post) the steps stay as they are.
     * The posted slots are saved as steps 1…n in the order of the field, the positions after n are cleared.
     */
    private function saveSteps(): void
    {
        if (!Tools::getIsset(self::ORDER_FIELD)) {
            return;
        }
        $slots = array_slice(array_values(array_unique(array_filter(
            array_map('intval', explode(',', (string) Tools::getValue(self::ORDER_FIELD))),
            static function (int $slot): bool {
                return $slot >= 1 && $slot <= self::MAX_STEPS;
            },
        ))), 0, self::MAX_STEPS);

        $steps = [];
        foreach ($slots as $slot) {
            $step = ['SIGNAL' => (int) (bool) Tools::getValue("M4P_HF_STEP_{$slot}_SIGNAL")];
            foreach (self::STEP_FIELDS as $field) {
                $step[$field] = $this->postedLangValues("M4P_HF_STEP_{$slot}_{$field}");
            }
            $steps[] = $step;
        }

        foreach (range(1, self::MAX_STEPS) as $position) {
            if (!isset($steps[$position - 1])) {
                foreach ($this->stepKeys($position) as $key) {
                    Configuration::deleteByName($key);
                }
                continue;
            }
            foreach ($steps[$position - 1] as $field => $value) {
                Configuration::updateValue("M4P_HF_STEP_{$position}_{$field}", $value);
            }
        }
        Configuration::updateValue(self::STEPS_KEY, count($steps));
    }

    /** @return array<int, string> */
    private function postedLangValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
        }

        return $values;
    }

    /** @return array<int, string> */
    private function langValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = (string) Configuration::get($key, (int) $idLang);
        }

        return $values;
    }

    private function adminPage(array $alerts): array
    {
        $languages = [];
        foreach (Language::getLanguages(false) as $language) {
            $languages[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }
        $enabled = Module::isEnabled($this->name);
        $repository = 'https://github.com/modules4presta/' . $this->name;

        $page = [
            'id' => self::PAGE_ID,
            'action' => $this->adminUrl(),
            'submit_name' => self::SUBMIT,
            'lang_id' => (int) $this->context->language->id,
            'languages' => $languages,
            'header' => [
                'logo' => $this->_path . 'views/img/brand/m4p-free.svg',
                'mark' => 'HF',
                'name' => $this->displayName,
                'purpose' => $this->trans('The steps from registration to the first delivery and a sign-up button on the home page.', [], 'Modules.M4phomefeatures.Admin'),
                'version' => $this->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4phomefeatures.Admin') : $this->trans('Disabled', [], 'Modules.M4phomefeatures.Admin'),
                'update' => $this->updateState(),
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4phomefeatures.Admin'), 'url' => $repository . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4phomefeatures.Admin'), 'url' => $repository . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4phomefeatures.Admin'), 'url' => $repository . '/issues'],
                ],
            ],
            'tiles' => $this->stateTiles(),
            'alerts' => $alerts,
            'tabs' => [],
            'i18n' => [
                'state' => $this->trans('Module state', [], 'Modules.M4phomefeatures.Admin'),
                'tasks' => $this->trans('Settings', [], 'Modules.M4phomefeatures.Admin'),
                'changed' => $this->trans('Changed fields: %count%', [], 'Modules.M4phomefeatures.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4phomefeatures.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4phomefeatures.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4phomefeatures.Admin'),
                'select_all' => $this->trans('Select all', [], 'Modules.M4phomefeatures.Admin'),
                'selected' => $this->trans('Selected %checked% of %total%', [], 'Modules.M4phomefeatures.Admin'),
                'field_language' => $this->trans('Field language', [], 'Modules.M4phomefeatures.Admin'),
                'filled' => $this->trans('Filled in', [], 'Modules.M4phomefeatures.Admin'),
                'empty' => $this->trans('Empty', [], 'Modules.M4phomefeatures.Admin'),
                'empty_languages' => $this->trans('Empty languages: %count%', [], 'Modules.M4phomefeatures.Admin'),
                'on' => $this->trans('Yes', [], 'Modules.M4phomefeatures.Admin'),
                'off' => $this->trans('No', [], 'Modules.M4phomefeatures.Admin'),
            ],
        ];
        $page['tabs'] = [
            ['id' => 'content', 'label' => $this->trans('Content', [], 'Modules.M4phomefeatures.Admin'), 'cards' => $this->contentCards($page)],
            ['id' => 'behaviour', 'label' => $this->trans('Behaviour', [], 'Modules.M4phomefeatures.Admin'), 'cards' => [[
                'title' => $this->trans('Who sees the panel', [], 'Modules.M4phomefeatures.Admin'),
                'layout' => 'rows',
                'fields' => [
                    [
                        'type' => 'switch', 'name' => 'M4P_HF_GUESTS_ONLY', 'value' => (int) Configuration::get('M4P_HF_GUESTS_ONLY'),
                        'label' => $this->trans('Guests only', [], 'Modules.M4phomefeatures.Admin'),
                        'help' => $this->trans('A signed-in customer does not see the panel.', [], 'Modules.M4phomefeatures.Admin'),
                    ],
                    [
                        'type' => 'select', 'name' => self::VIEW_KEY, 'value' => $this->view(), 'options' => $this->viewOptions(),
                        'label' => $this->trans('Shop view', [], 'Modules.M4phomefeatures.Admin'),
                        'help' => $this->trans('E.g. the steps of a company order only in the company view. Works together with "Guests only".', [], 'Modules.M4phomefeatures.Admin'),
                    ],
                ],
            ]]],
        ];

        return $page;
    }

    /** @return array<int, array<string, mixed>> */
    private function contentCards(array $page): array
    {
        $cards = [[
            'title' => $this->trans('Heading and button', [], 'Modules.M4phomefeatures.Admin'),
                        'fields' => [
                ['type' => 'ml_text', 'name' => 'M4P_HF_TITLE', 'value' => $this->langValues('M4P_HF_TITLE'), 'label' => $this->trans('Title', [], 'Modules.M4phomefeatures.Admin')],
                ['type' => 'ml_textarea', 'name' => 'M4P_HF_TEXT', 'value' => $this->langValues('M4P_HF_TEXT'), 'rows' => 2, 'label' => $this->trans('Text under the title', [], 'Modules.M4phomefeatures.Admin')],
                ['type' => 'ml_text', 'name' => 'M4P_HF_CTA_TEXT', 'value' => $this->langValues('M4P_HF_CTA_TEXT'), 'label' => $this->trans('Button text', [], 'Modules.M4phomefeatures.Admin')],
                [
                    'type' => 'ml_text', 'name' => 'M4P_HF_CTA_URL', 'value' => $this->langValues('M4P_HF_CTA_URL'),
                    'label' => $this->trans('Button address', [], 'Modules.M4phomefeatures.Admin'),
                    'help' => $this->trans('Empty: the registration page.', [], 'Modules.M4phomefeatures.Admin'),
                ],
            ],
        ]];
        $cards[] = [
            'title' => $this->trans('Steps', [], 'Modules.M4phomefeatures.Admin'),
            'desc' => $this->trans('Up to %max% steps, shown in this order. A step without a title is not shown.', ['%max%' => self::MAX_STEPS], 'Modules.M4phomefeatures.Admin'),
            'fields' => [['type' => 'html', 'html' => $this->stepsEditor($page)]],
        ];

        return $cards;
    }

    private function stepsEditor(array $page): string
    {
        $count = $this->stepCount();
        $idLang = (int) $page['lang_id'];
        $slots = [];
        foreach (range(1, self::MAX_STEPS) as $i) {
            $slots[] = [
                'id' => $i,
                'used' => $i <= $count,
                'title' => $this->trans('Step %number%', ['%number%' => $i], 'Modules.M4phomefeatures.Admin'),
                'name' => trim((string) Configuration::get("M4P_HF_STEP_{$i}_TITLE", $idLang)),
                'note' => trim((string) Configuration::get("M4P_HF_STEP_{$i}_META", $idLang)),
                'signal' => (bool) Configuration::get("M4P_HF_STEP_{$i}_SIGNAL"),
                'fields' => $this->stepFields($i),
            ];
        }
        $this->context->smarty->assign([
            'm4p_page' => $page,
            'm4p_hf_steps' => [
                'max' => self::MAX_STEPS,
                'used' => $count,
                'slots' => $slots,
                'order_name' => self::ORDER_FIELD,
                'order' => $count ? implode(',', range(1, $count)) : '',
                'i18n' => [
                    'step' => $this->trans('Step %number%', [], 'Modules.M4phomefeatures.Admin'),
                    'count' => $this->trans('Steps: %count% of %total%', [], 'Modules.M4phomefeatures.Admin'),
                    'up' => $this->trans('Move up', [], 'Modules.M4phomefeatures.Admin'),
                    'down' => $this->trans('Move down', [], 'Modules.M4phomefeatures.Admin'),
                    'remove' => $this->trans('Remove step', [], 'Modules.M4phomefeatures.Admin'),
                    'add' => $this->trans('Add step', [], 'Modules.M4phomefeatures.Admin'),
                    'empty' => $this->trans('No steps. The panel is not shown on the home page.', [], 'Modules.M4phomefeatures.Admin'),
                    'untitled' => $this->trans('No title – the step is not shown', [], 'Modules.M4phomefeatures.Admin'),
                    'changed' => $this->trans('Changed', [], 'Modules.M4phomefeatures.Admin'),
                ],
            ],
        ]);

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/steps.tpl');
    }

    /** @return array<int, array<string, mixed>> */
    private function stepFields(int $i): array
    {
        return [
            ['type' => 'ml_text', 'name' => "M4P_HF_STEP_{$i}_TITLE", 'value' => $this->langValues("M4P_HF_STEP_{$i}_TITLE"), 'label' => $this->trans('Title', [], 'Modules.M4phomefeatures.Admin')],
            ['type' => 'ml_textarea', 'name' => "M4P_HF_STEP_{$i}_TEXT", 'value' => $this->langValues("M4P_HF_STEP_{$i}_TEXT"), 'rows' => 2, 'label' => $this->trans('Description', [], 'Modules.M4phomefeatures.Admin')],
            [
                'type' => 'ml_text', 'name' => "M4P_HF_STEP_{$i}_META", 'value' => $this->langValues("M4P_HF_STEP_{$i}_META"),
                'label' => $this->trans('Note', [], 'Modules.M4phomefeatures.Admin'),
                'help' => $this->trans('Short: a time, an hour or a deadline, e.g. "by 2 pm".', [], 'Modules.M4phomefeatures.Admin'),
            ],
            [
                'type' => 'switch', 'name' => "M4P_HF_STEP_{$i}_SIGNAL", 'value' => (int) Configuration::get("M4P_HF_STEP_{$i}_SIGNAL"),
                'label' => $this->trans('Highlight the note', [], 'Modules.M4phomefeatures.Admin'),
                'help' => $this->trans('The note on a yellow background – for one step, e.g. the order cut-off.', [], 'Modules.M4phomefeatures.Admin'),
            ],
        ];
    }

    /** @return array<int, array{value: string, label: string}> */
    private function viewOptions(): array
    {
        return [
            ['value' => self::VIEW_BOTH, 'label' => $this->trans('Both views', [], 'Modules.M4phomefeatures.Admin')],
            ['value' => 'b2b', 'label' => $this->trans('Company view (B2B)', [], 'Modules.M4phomefeatures.Admin')],
            ['value' => 'b2c', 'label' => $this->trans('Consumer view (B2C)', [], 'Modules.M4phomefeatures.Admin')],
        ];
    }

    /**
     * Update line of the header from m4p_core's update check; null hides it when m4p_core is not there.
     *
     * @return array{type: string, label: string, url: string}|null
     */
    private function updateState(): ?array
    {
        if (!Module::isEnabled(self::CORE_MODULE)) {
            return null;
        }
        Module::getInstanceByName(self::CORE_MODULE);
        if (!class_exists('M4pCoreUpdates')) {
            return null;
        }
        foreach (M4pCoreUpdates::components() as $row) {
            if ($row['theme'] || $row['name'] !== $this->name) {
                continue;
            }
            if ($row['state'] === M4pCoreUpdates::STATE_UPDATE) {
                return ['type' => 'info', 'label' => $this->trans('Version %version% available', ['%version%' => $row['available']], 'Modules.M4phomefeatures.Admin'), 'url' => (string) $row['url']];
            }
            if ($row['state'] === M4pCoreUpdates::STATE_CURRENT) {
                return ['type' => 'success', 'label' => $this->trans('Up to date', [], 'Modules.M4phomefeatures.Admin'), 'url' => ''];
            }
        }

        return ['type' => 'neutral', 'label' => $this->trans('Updates: not checked', [], 'Modules.M4phomefeatures.Admin'), 'url' => ''];
    }

    /** @return array<int, array<string, mixed>> */
    private function stateTiles(): array
    {
        $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $total = $this->stepCount();
        $steps = $total === 0 ? 0 : count(array_filter(range(1, $total), static function (int $i) use ($idLang): bool {
            return trim((string) Configuration::get("M4P_HF_STEP_{$i}_TITLE", $idLang)) !== '';
        }));
        $shown = $steps > 0 && trim((string) Configuration::get('M4P_HF_TITLE', $idLang)) !== '';
        $views = array_column($this->viewOptions(), 'label', 'value');
        $info = $this->trans('Information', [], 'Modules.M4phomefeatures.Admin');

        return [
            [
                'label' => $this->trans('Panel on the home page', [], 'Modules.M4phomefeatures.Admin'),
                'value' => $shown ? $this->trans('Shown', [], 'Modules.M4phomefeatures.Admin') : $this->trans('Hidden', [], 'Modules.M4phomefeatures.Admin'),
                'state' => $shown ? 'ok' : 'warning',
                'state_label' => $shown ? $this->trans('Fine', [], 'Modules.M4phomefeatures.Admin') : $this->trans('The panel is not shown', [], 'Modules.M4phomefeatures.Admin'),
                'note' => $shown ? '' : $this->trans('Fill in the title and at least one step', [], 'Modules.M4phomefeatures.Admin'),
            ],
            [
                'label' => $this->trans('Steps', [], 'Modules.M4phomefeatures.Admin'), 'value' => $steps,
                'suffix' => $total ? $this->trans('of %total%', ['%total%' => $total], 'Modules.M4phomefeatures.Admin') : '',
                'state' => $steps > 0 ? 'ok' : 'empty', 'state_label' => $info,
            ],
            [
                'label' => $this->trans('Who sees it', [], 'Modules.M4phomefeatures.Admin'),
                'value' => Configuration::get('M4P_HF_GUESTS_ONLY') ? $this->trans('Guests', [], 'Modules.M4phomefeatures.Admin') : $this->trans('Everyone', [], 'Modules.M4phomefeatures.Admin'),
                'note' => $views[$this->view()],
                'state' => 'ok', 'state_label' => $info,
            ],
        ];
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
        $count = $this->stepCount();
        foreach ($count ? range(1, $count) : [] as $i) {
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
            'columns' => count($steps) <= 4 ? count($steps) : (int) ceil(count($steps) / 2),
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
