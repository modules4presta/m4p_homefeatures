# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[semantic versioning](https://semver.org/).

## [2.3.0] - 2026-12-15

### Added

- Up to eight steps: steps are added, removed and moved up or down on the settings page; with no steps the panel is
  hidden. Five to eight steps show in two rows on a computer.
- The steps on the settings page are a folding list: each row shows the title and the note, and opens for editing.

### Changed

- New settings page: module header with state tiles, Content and Behaviour tabs, and a save bar that counts changed
  fields.

## [2.2.0] - 2026-12-10

### Added

- A fresh install fills in four steps of an order, shown in both views of the shop, in Polish and English; a shop
  that already has a heading keeps its texts.

## [2.1.0] - 2026-12-04

### Added
- The title, the text under the title, the button text, the button address and every step's title, description
  and note are set per language; the panel shows the values of the language the visitor browses in.
- `upgrade/upgrade-2.1.0.php` stores each saved text as the value of every shop language.

## [2.0.0] - 2026-11-19

### Added
- Home page "first order" panel: a title, a text, a sign-up button (the registration page when no address
  is set) and up to four numbered steps, each with a title, a description and a short note; one note can
  be highlighted. By default only guests see the panel.
- "Shop view": the panel shows in both views, only in the company view (B2B) or only in the consumer view (B2C),
  read from m4p_core; it works together with "Guests only". Without m4p_core the panel shows in both views.
- On phones the steps become a vertical timeline.
- Base layout in `views/css/front.css`; a theme restyles the `.m4p-hf__*` classes.
- English and Polish catalogues.
