/**
 * m4p_homefeatures
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

/**
 * Steps editor: every slot is in the page from the start, unused ones hidden and disabled, so the kit's language
 * fields and change tracking work for each of them. The order field lists the slots in use, in their order;
 * Discard restores it and the list follows.
 */
(function () {
  'use strict';

  function all(selector, root) {
    return Array.prototype.slice.call(root.querySelectorAll(selector));
  }

  function format(template, values) {
    return Object.keys(values).reduce(function (result, name) {
      return result.split('%' + name + '%').join(String(values[name]));
    }, template || '');
  }

  function init(editor) {
    var list = editor.querySelector('.m4p-hf-steps__list');
    var order = editor.querySelector('[data-m4p-hf-order]');
    var add = editor.querySelector('[data-m4p-hf-add]');
    var count = editor.querySelector('[data-m4p-hf-count]');
    var empty = editor.querySelector('[data-m4p-hf-empty]');
    var max = parseInt(editor.getAttribute('data-max'), 10) || 0;
    var lang = editor.getAttribute('data-lang');

    function items() {
      return all(':scope > [data-m4p-hf-step]', list);
    }

    function used() {
      return items().filter(function (item) { return !item.hidden; });
    }

    function setUsed(item, on) {
      item.hidden = !on;
      item.querySelector('fieldset').disabled = !on;
    }

    function field(item, part) {
      var id = item.getAttribute('data-m4p-hf-step');
      return item.querySelector('[name="M4P_HF_STEP_' + id + '_' + part + '_' + lang + '"]')
        || item.querySelector('[name^="M4P_HF_STEP_' + id + '_' + part + '_"]');
    }

    function summarize(item) {
      var title = field(item, 'TITLE');
      var meta = field(item, 'META');
      var signal = item.querySelector('input[type="checkbox"][name$="_SIGNAL"]');
      var name = item.querySelector('[data-m4p-hf-name]');
      var note = item.querySelector('[data-m4p-hf-note]');
      var value = title ? title.value.trim() : '';
      name.textContent = value || editor.getAttribute('data-i18n-untitled');
      name.classList.toggle('is-empty', !value);
      note.textContent = meta ? meta.value.trim() : '';
      note.hidden = !note.textContent;
      note.classList.toggle('is-signal', !!(signal && signal.checked));
      item.querySelector('[data-m4p-hf-changed]').hidden = !item.querySelector('[data-m4p-hf-body] .is-changed');
    }

    function summarizeAll() {
      items().forEach(summarize);
    }

    function setOpen(item, open) {
      item.querySelector('[data-m4p-hf-toggle]').setAttribute('aria-expanded', String(open));
      item.querySelector('[data-m4p-hf-body]').hidden = !open;
      item.classList.toggle('is-open', open);
    }

    function render() {
      var steps = used();
      steps.forEach(function (item, index) {
        item.querySelector('[data-m4p-hf-step-title]').textContent = format(editor.getAttribute('data-i18n-step'), { number: index + 1 });
        item.querySelector('[data-m4p-hf-move="up"]').disabled = index === 0;
        item.querySelector('[data-m4p-hf-move="down"]').disabled = index === steps.length - 1;
      });
      add.disabled = steps.length >= max;
      count.textContent = format(editor.getAttribute('data-i18n-count'), { count: steps.length, total: max });
      empty.hidden = steps.length > 0;
    }

    function changed() {
      order.value = used().map(function (item) { return item.getAttribute('data-m4p-hf-step'); }).join(',');
      order.dispatchEvent(new Event('input', { bubbles: true }));
      render();
    }

    function applyOrder() {
      var ids = order.value === '' ? [] : order.value.split(',');
      items().forEach(function (item) { setUsed(item, false); });
      ids.forEach(function (id) {
        var item = list.querySelector(':scope > [data-m4p-hf-step="' + id + '"]');
        if (item) {
          list.appendChild(item);
          setUsed(item, true);
        }
      });
      items().forEach(function (item) {
        if (item.hidden) {
          list.appendChild(item);
        }
      });
      render();
    }

    function clear(item) {
      all('input, textarea', item).forEach(function (input) {
        if (input.type === 'hidden') {
          return;
        }
        if (input.type === 'checkbox') {
          input.checked = false;
        } else {
          input.value = '';
        }
        input.dispatchEvent(new Event('input', { bubbles: true }));
      });
    }

    add.addEventListener('click', function () {
      var item = items().filter(function (candidate) { return candidate.hidden; })[0];
      if (!item || used().length >= max) {
        return;
      }
      list.appendChild(item);
      setUsed(item, true);
      clear(item);
      changed();
      setOpen(item, true);
      var first = item.querySelector('input:not([type="hidden"]):not([hidden]), textarea:not([hidden])');
      if (first) {
        first.focus();
      }
    });

    list.addEventListener('click', function (event) {
      var toggle = event.target.closest('[data-m4p-hf-toggle]');
      if (toggle) {
        var step = toggle.closest('[data-m4p-hf-step]');
        setOpen(step, toggle.getAttribute('aria-expanded') !== 'true');
        return;
      }
      var button = event.target.closest('[data-m4p-hf-move], [data-m4p-hf-remove]');
      if (!button) {
        return;
      }
      var item = button.closest('[data-m4p-hf-step]');
      var steps = used();
      var index = steps.indexOf(item);
      if (button.hasAttribute('data-m4p-hf-remove')) {
        setUsed(item, false);
        list.appendChild(item);
        changed();
        var next = steps[index + 1] || steps[index - 1];
        (next ? next.querySelector('[data-m4p-hf-remove]') : add).focus();
        return;
      }
      var up = button.getAttribute('data-m4p-hf-move') === 'up';
      var other = steps[up ? index - 1 : index + 1];
      if (!other) {
        return;
      }
      list.insertBefore(item, up ? other : other.nextSibling);
      changed();
      var same = item.querySelector('[data-m4p-hf-move="' + (up ? 'up' : 'down') + '"]');
      (same.disabled ? item.querySelector('[data-m4p-hf-move="' + (up ? 'down' : 'up') + '"]') : same).focus();
    });

    // The kit marks changed fields in its own form listener, which runs after this one.
    function later(event) {
      var item = event.target.closest && event.target.closest('[data-m4p-hf-step]');
      window.setTimeout(function () { (item ? summarize : summarizeAll)(item); }, 0);
    }
    list.addEventListener('input', later);
    list.addEventListener('change', later);

    var root = editor.closest('.m4p-admin');
    var discard = root && root.querySelector('[data-m4p-discard]');
    if (discard) {
      discard.addEventListener('click', function () {
        applyOrder();
        window.setTimeout(summarizeAll, 0);
      });
    }
    render();
  }

  function boot() {
    all('[data-m4p-hf-steps]', document).forEach(init);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
