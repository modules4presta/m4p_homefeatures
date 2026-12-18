{**
 * m4p_homefeatures
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<section class="m4p-hf" aria-labelledby="m4p-hf-title">
  <div class="m4p-hf__head">
    <div>
      <h2 class="m4p-hf__title" id="m4p-hf-title">{$m4p_hf.title|escape:'html':'UTF-8'}</h2>
      {if $m4p_hf.text}<p class="m4p-hf__text">{$m4p_hf.text|escape:'html':'UTF-8'}</p>{/if}
    </div>
    {if $m4p_hf.cta_text}
      <a class="m4p-hf__cta btn btn-lg" href="{$m4p_hf.cta_url|escape:'html':'UTF-8'}">{$m4p_hf.cta_text|escape:'html':'UTF-8'}</a>
    {/if}
  </div>
  <ol class="m4p-hf__steps m4p-hf__steps--cols-{$m4p_hf.columns|intval}">
    {foreach from=$m4p_hf.steps item=step}
      <li class="m4p-hf__step">
        <b class="m4p-hf__step-title">{$step.title|escape:'html':'UTF-8'}</b>
        {if $step.text}<span class="m4p-hf__step-text">{$step.text|escape:'html':'UTF-8'}</span>{/if}
        {if $step.meta}<small class="m4p-hf__step-meta{if $step.signal} m4p-hf__step-meta--signal{/if}">{$step.meta|escape:'html':'UTF-8'}</small>{/if}
      </li>
    {/foreach}
  </ol>
</section>
