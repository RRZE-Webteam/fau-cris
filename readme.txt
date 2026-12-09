=== FAU CRIS ===
Contributors: rrze-webteam
Tags: research, cris, fau, publications, projects
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 3.29.34
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Displays research data from the FAU research portal CRIS on WordPress pages.

== Description ==

Embeds data from the research information system CRIS of
Friedrich-Alexander-Universität Erlangen-Nürnberg into WordPress pages through
the `[cris]` shortcode.

The following record types are supported:

* Publications
* Awards
* Patents
* Research activities
* Research projects
* Research areas
* Research infrastructure
* Standardization work
* UN Sustainable Development Goals
* Persons

Each record type can be listed for an organisation or a person, grouped by year,
type or role, rendered as a list or an accordion, and restricted with the `hide`
attribute. Single records can be addressed by their CRIS id.

Detailed documentation is available at
https://www.wordpress.rrze.fau.de/plugins/fau-und-rrze-plugins/fau-cris/

== Installation ==

1. Upload the plugin to the `/wp-content/plugins/` directory, or install it
   through the WordPress plugin screen.
2. Activate the plugin through the Plugins screen.
3. Enter the CRIS organisation number under Settings > CRIS.
4. Add a shortcode such as `[cris show=publications]` to a page.

== Frequently Asked Questions ==

= Which PHP modules are required? =

php-curl and php-intl.

= Where do the data come from? =

From the public CRIS webservice at cris.fau.de. Responses are cached as
transients, so repeated page views do not query the webservice again.

== Changelog ==

= 3.29.37 =
* The project detail page `[cris show=projects project=...]` falls back to the
  "Kurzbeschreibung" of a project when CRIS holds no Abstract for it, so that
  projects described only in that field are no longer shown without any
  description. An Abstract still takes precedence when both are filled
* The heading of that section names the field the text came from, so a
  Kurzbeschreibung is no longer presented as an Abstract. The German heading
  reads "Kurzbeschreibung", the English one "Short description"

= 3.29.36 =
* The headings of `[cris show=person]` and `[cris show=sdg]` now nest
  correctly: "Projekte" and "Beteiligte Forschende" are sections of their own
  at the level `hstart` sets, and the accordion panels below them sit one level
  further down, where they used to be rendered as `h2` regardless of the
  surrounding headings
* A sentence introduces the accordion of both blocks, so that a heading is no
  longer followed straight by the next heading

= 3.29.35 =
* `[cris show=sdg]` takes a `format` attribute for the people of a goal:
  `format=card` shows everybody as a card, `format=list` shows everybody as a
  plain list entry, and `format=mixed` groups the cards first and lists the
  people without a person page below them
* `format=mixed` is the default, so the cards and the plain names no longer
  alternate in one grid

= 3.29.34 =
* A block with no `display_language` now takes the language of the page from
  the locale rrze-multilang recorded on the post, before falling back to the
  locale of the request; a translated German page whose locale resolves to
  English used to render English labels although the post was tagged de_DE
* The language declared in the FAU theme's own page field keeps precedence
  over both, so pages that set it are unaffected

= 3.29.33 =
* The error messages the CRIS webservice classes produce are printed on the
  page by the blocks, so they now follow the language of the block like every
  other label; previously a German block showed them in English on sites whose
  locale resolves to English, and an English block showed them in German
* The "wrong parameter" messages for a bad publication, subtype, award,
  project, patent, activity or standardisation type follow the block too
* The "data is currently unavailable" notice was written in English in the
  source, so a German block could never show it in German; it now uses the
  same German wording as the empty-result notice and its existing translation
* Added the three English translations these messages were missing and fixed
  a stray double space in the research field CRIS ID message

= 3.29.32 =
* All 141 remaining labels of the project, publication, activity,
  equipment, standardisation, research area, patent, organisation and
  award blocks follow the language of the block instead of the language
  the surrounding site happens to resolve to
* Added the twelve missing English translations of the standardisation
  labels and the two the British catalogue was still missing, so both
  English catalogues are now complete
* A research field with no projects, or an unreachable CRIS, made
  `projListe()` return null against its declared string return type,
  which was a fatal error on the page; it now reports the empty result
  like every other list
* Project output carries the `lang` attribute of its block, which it was
  the only block type never to set
* Fetch failures in the single and custom project views were swallowed
  silently and rendered nothing at all; they report now
* The synchronisation builds its renderers in the language of the site
  rather than always in German, and its check for a failed project
  renderer tested the wrong value and so never fired
* Activity lists and single activities were wrapped in their language
  container twice, which put a nested duplicate div around the output
* An unreachable CRIS no longer renders nothing at all in any block: the
  fourteen places that swallowed the error report it, and the single
  research area, single publication and equipment publication views
  report an empty result instead of returning silently
* Equipment reported an empty result in its own words, so it skipped the
  notice for an unreachable CRIS; it uses the shared message now
* Every block writes the same language container, with the plugin slug as
  a CSS class and the language escaped

= 3.29.31 =
* The empty-result paragraph of every CRIS block follows the language of
  the block: both the "nothing found" message and the notice that stands
  in for it when CRIS cannot be reached, which until now was written in
  the language of the surrounding site
* The standardisation list reported an empty result in its own words,
  without the notice for an unreachable CRIS and with a grammar mistake
  in the German; it uses the shared message now
* Added the missing English translation of the standardisation
  "nothing found" message

= 3.29.30 =
* The headings of the contributing researchers in a sustainability goal
  and of the projects on a person page follow the language of the CRIS
  block, so a German block no longer reads "Participating Researchers"
  or "Projects" on sites whose locale resolves to English
* The German heading of the contributing researchers now reads
  "Beteiligte Forschende"
* The error messages, the "nothing found" message and the read-more
  labels of the sustainability goal and person blocks follow the
  language of the block as well
* Added the missing English translations for the two "please provide the
  CRIS ID" errors and for the failed-request message
* English CRIS output switches to en_US rather than en_GB, because
  WordPress refuses to switch to a locale whose language pack is not
  installed; an English block on a German site therefore came out in
  German, and so did the month names of its dates
* The activation warnings for an outdated PHP or WordPress version were
  never translated at all, because their catalogue entries still carried
  the old unnumbered placeholders; the English WordPress warning also
  left out the installed version
* The "CRIS data is currently unavailable" notice was never translated
  either: the catalogue entry was still missing the word "CRIS-" that the
  message has carried for some time

= 3.29.29 =
* The "seit" and "bis" prefixes of an open-ended date range now follow the
  language of the CRIS block instead of the WordPress locale, so a German
  block no longer says "since" on sites whose locale resolves to English
* Project lists honour display_language again: the attribute was passed to a
  constructor that did not accept it, so project titles, abstracts, umbrella
  project titles and types always followed the page language
* Awards, organisation descriptions, person pages and sustainability goals
  pick their CRIS fields by the language of the block as well, instead of
  labelling a block "en" while rendering German text
* Links to cris.fau.de carry the language of the block rather than the
  language of the surrounding page
* Dates in CRIS output are written in the language of the block, so a German
  block reads "1. Oktober 2025" instead of taking the month name from the
  WordPress locale and the order of the parts from the site-wide date format
* Restored the line break between an activity's date and its function, URL or
  additional information, which ran together as "seit 1. Oktober 2025Funktion:"

= 3.29.28 =
* Fixed the project sync passing its arguments to the wrong parameters, which
  silently disabled the cache bypass it asks for

= 3.29.27 =
* Corrected the declared PHP and WordPress minimums, which were years out of
  date and below what the code actually needs

= 3.29.26 =
* Project lists can be ordered by acronym: orderby=acro_asc and
  orderby=acro_desc for show=projects, projects_orderby=acro_asc and
  projects_orderby=acro_desc for show=fields

= 3.29.25 =
* Removed three sort helpers that were unreachable since 2016 and would
  fatal on PHP 8 because of an unqualified callback in a namespaced file
* Dropped a ReflectionProperty::setAccessible() call deprecated in PHP 8.5

= 3.29.24 =
* Plugin Check: added this readme, a translators comment, and documented
  suppressions for the shared RRZE logging hook
* Removed two unreferenced developer scratch scripts

= 3.29.23 =
* Hid contact details and job title on the SDG contributor cards

= 3.29.22 =
* Loaded the FAUdir stylesheet on pages that render CRIS person cards

= 3.29.19 =
* SDG tags link to the central FAU sustainability pages

= 3.29.18 =
* Showed the person UNSDGDescription statement in the person view

= 3.29.14 =
* Added the UN Sustainable Development Goals component

Earlier entries: https://github.com/RRZE-Webteam/fau-cris/releases
