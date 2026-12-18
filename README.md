# First Order Steps for PrestaShop 8 & 9

**A home page panel that walks a new business customer from registration to the first delivery, with a sign-up button at hand.**

> **Meta description (155 chars):** PrestaShop home page panel with up to eight numbered steps from registration to the first order and a sign-up button. Free, MIT.

---

## Why the first order matters for your store

A business buyer who visits a wholesale shop for the first time wants to know what it takes to
order: whether an account is needed, how long the approval takes, when the goods arrive. Without
that answer the buyer postpones the decision or asks by phone.

A short list of steps on the home page answers it before the question is asked and leads straight
to the registration form.

- **Clear path** – up to eight numbered steps from sign-up to delivery
- **One button** – the registration page, or any other address
- **Out of the way for customers** – by default only guests see the panel

## What the module does

The module adds a panel to `displayHome`: a title, a text, a sign-up button and up to eight steps,
each with a title, a description and a short note such as a time or a deadline.

### Key features

- **Steps** – a title, a description and a short note each; one note can be highlighted
- **Button** – leads to the registration page unless another address is set
- **Languages** – the title, texts, button and steps are entered separately for each shop language
- **Guests only** – on by default; a signed-in customer does not see the panel
- **Shop view** – both views, only the company view (B2B) or only the consumer view (B2C) from m4p_core; without m4p_core the panel shows in both views
- **Phones** – the steps become a vertical timeline
- **Base layout** – `views/css/front.css`, loaded on the home page only

### Empty steps, uninstalling

A step without a title is skipped; with no steps the panel is hidden. Uninstalling the
module deletes all its settings.

## Compatibility

| | |
|---|---|
| PrestaShop | 8.0 – 9.x |
| PHP | 7.4+ |
| Requirements | none; m4p_core is optional and only adds the shop view setting |
| Multistore | Settings are saved in the shop context of the back office |
| Themes | Works with any theme – a template and a base layout ship in the module; style the `.m4p-hf__*` classes to match the theme |

The module performs no core overrides and adds no database tables; its settings are rows in
`configuration` named `M4P_HF_*`.

## Installation

1. Upload and install the module from **Modules → Module Manager**.
2. Open **Configure**, fill in the title and the steps.
3. In **Design → Positions → displayHome** place the module where the panel belongs.

## Configuration options

The page opens with the module state: whether the panel shows on the home page, how many steps have a title and who
sees it. **Content** holds the heading, the button and the steps, **Behaviour** who sees the panel; one
**Save changes** bar saves both tabs.

| Setting | Description |
|---|---|
| **Title, text under the title** | The heading of the panel, one value per language. |
| **Button text, button address** | One value per language. Empty address: the registration page. |
| **Guests only** | On by default. |
| **Shop view** | Both views by default; B2B or B2C shows the panel only in that view. |
| **Steps** | Up to eight steps, added, removed and moved up or down. Each has a title, description and note per language, and whether the note is highlighted. A step without a title is skipped. |

## Frequently asked questions

**Can signed-in customers see the panel?**
Yes, when **Guests only** is off. By default it is on, because a customer with an account has already passed the first steps.

**Can the button lead somewhere other than registration?**
Yes. Set **Button address**; left empty, it leads to the registration page.

**Can I undo the installation?**
Yes. Uninstalling deletes all module settings.

---

**Keywords:** PrestaShop B2B onboarding, how to order, first order steps, registration call to action, PrestaShop home page module

## License

MIT – see [LICENSE](LICENSE). Free to use commercially, fork and modify; keep the copyright notice.

## Contributing

Bug reports and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md). For security
issues, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

---

Built by [Nice Code](https://nice-code.com/pl/produkty/sklep-b2b-prestashop) – we build and maintain PrestaShop stores.

© Nice Code sp. z o.o. (Modules4Presta) – released under the MIT license.
