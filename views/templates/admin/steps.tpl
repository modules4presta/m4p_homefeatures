{**
 * m4p_homefeatures
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
{assign var=kit_dir value="`$smarty.current_dir`/m4p-admin"}
<div class="m4p-hf-steps" data-m4p-hf-steps data-max="{$m4p_hf_steps.max|intval}" data-lang="{$m4p_page.lang_id|intval}"
  data-i18n-untitled="{$m4p_hf_steps.i18n.untitled|escape:'html':'UTF-8'}"
  data-i18n-step="{$m4p_hf_steps.i18n.step|escape:'html':'UTF-8'}"
  data-i18n-count="{$m4p_hf_steps.i18n.count|escape:'html':'UTF-8'}">
  <ol class="m4p-hf-steps__list">
    {foreach $m4p_hf_steps.slots as $slot}
      <li class="m4p-hf-steps__item" data-m4p-hf-step="{$slot.id|intval}"{if !$slot.used} hidden{/if}>
        <fieldset class="m4p-hf-steps__set"{if !$slot.used} disabled{/if} aria-labelledby="m4p-hf-step-{$slot.id|intval}-title">
          <div class="m4p-hf-steps__head">
            <button type="button" class="m4p-hf-steps__toggle" aria-expanded="false" aria-controls="m4p-hf-step-{$slot.id|intval}-body" data-m4p-hf-toggle>
              <svg class="m4p-icon m4p-hf-steps__chevron" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg>
              <span class="m4p-hf-steps__title" id="m4p-hf-step-{$slot.id|intval}-title" data-m4p-hf-step-title>{$slot.title|escape:'html':'UTF-8'}</span>
              <span class="m4p-hf-steps__summary" data-m4p-hf-summary>
                <span class="m4p-hf-steps__name{if $slot.name == ''} is-empty{/if}" data-m4p-hf-name>{if $slot.name != ''}{$slot.name|escape:'html':'UTF-8'}{else}{$m4p_hf_steps.i18n.untitled|escape:'html':'UTF-8'}{/if}</span>
                <span class="m4p-hf-steps__note{if $slot.signal} is-signal{/if}" data-m4p-hf-note{if $slot.note == ''} hidden{/if}>{$slot.note|escape:'html':'UTF-8'}</span>
              </span>
              <span class="m4p-hf-steps__changed" data-m4p-hf-changed hidden>{$m4p_hf_steps.i18n.changed|escape:'html':'UTF-8'}</span>
            </button>
            <div class="m4p-hf-steps__actions">
              <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-m4p-hf-move="up" aria-label="{$m4p_hf_steps.i18n.up|escape:'html':'UTF-8'}" title="{$m4p_hf_steps.i18n.up|escape:'html':'UTF-8'}"><svg class="m4p-icon m4p-hf-steps__up" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg></button>
              <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-m4p-hf-move="down" aria-label="{$m4p_hf_steps.i18n.down|escape:'html':'UTF-8'}" title="{$m4p_hf_steps.i18n.down|escape:'html':'UTF-8'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg></button>
              <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon m4p-btn--danger" data-m4p-hf-remove aria-label="{$m4p_hf_steps.i18n.remove|escape:'html':'UTF-8'}" title="{$m4p_hf_steps.i18n.remove|escape:'html':'UTF-8'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-x"/></svg></button>
            </div>
          </div>
          <div class="m4p-hf-steps__fields" id="m4p-hf-step-{$slot.id|intval}-body" data-m4p-hf-body hidden>
            {foreach $slot.fields as $field}
              {include file="`$kit_dir`/field.tpl" field=$field page=$m4p_page layout='fields'}
            {/foreach}
          </div>
        </fieldset>
      </li>
    {/foreach}
  </ol>
  <p class="m4p-hf-steps__empty" data-m4p-hf-empty{if $m4p_hf_steps.used} hidden{/if}>{$m4p_hf_steps.i18n.empty|escape:'html':'UTF-8'}</p>
  <div class="m4p-hf-steps__foot">
    <button type="button" class="m4p-btn" data-m4p-hf-add><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-plus"/></svg> {$m4p_hf_steps.i18n.add|escape:'html':'UTF-8'}</button>
    <span class="m4p-hf-steps__count" data-m4p-hf-count aria-live="polite"></span>
  </div>
  <div data-m4p-field hidden><input type="text" name="{$m4p_hf_steps.order_name|escape:'html':'UTF-8'}" value="{$m4p_hf_steps.order|escape:'html':'UTF-8'}" data-m4p-hf-order tabindex="-1" aria-hidden="true"></div>
</div>
