<?php

namespace RRZE\Cris;

defined('ABSPATH') || exit;

use RRZE\Cris\RemoteGet;
use RRZE\Cris\XML;
use RRZE\Cris\Dicts;

class Tools
{
    //This is an whitelist variable for strip_tags function

    public static string $whitelist_tags = '<div><br><a><sup><sub><p><ul><ol><li><h3><h1><h2><i><strong><em><style><u><font>';

    /*
     * Pages of the UN sustainable development goals on the central FAU
     * sustainability site, one per language, with the goal number filled in.
     */
    public const sdg_url_de = 'https://www.sustainability.fau.de/ziele/ziel-%d/';
    public const sdg_url_en = 'https://www.sustainability.fau.de/en/sdgs/sdg-%d/';
    public const sdg_count = 17;

    public static function getAcronym($acadTitle): string
    {
        $acronym = '';
        foreach (explode(' ', $acadTitle) as $actitle) {
            if (array_key_exists($actitle, Dicts::$acronyms) && Dicts::$acronyms[$actitle] != '') {
                $acronym .= " " . Dicts::$acronyms[$actitle];
            }
            $acronym = trim($acronym);
        }
        return $acronym;
    }

    public static function getOrder($object, $type = ''): array
    {
        if ($type == '' || !isset(Dicts::$typeinfos[$object][$type]['subtypes'])) {
            foreach (Dicts::$typeinfos[$object] as $k => $v) {
                $order[$v['order']] = $k;
            }
        } else {
            foreach (Dicts::$typeinfos[$object][$type]['subtypes'] as $k => $v) {
                $order[$v['order']] = $k;
            }
        }
        ksort($order);
        return $order;
    }

    public static function getOptionsOrder($object, $type = ''): array
    {
        $order_raw = self::getOrder($object, $type);
        if ($type == '') {
            foreach ($order_raw as $k => $v) {
                $order[] = Dicts::$typeinfos[$object][$v]['short'];
            }
        } else {
            foreach ($order_raw as $k => $v) {
                $order[] = Dicts::$typeinfos[$object][$type]['subtypes'][$v]['short'];
            }
        }
        return $order;
    }

    public static function getType($object, $short, $type = '')
    {
        if ($type == '') {
            foreach (Dicts::$typeinfos[$object] as $k => $v) {
                if ($v['short'] == $short) {
                    return $k;
                }
                if (array_key_exists('short_alt', $v) && $v['short_alt'] == $short) {
                    return $k;
                }
            }
        } else {
            foreach (Dicts::$typeinfos[$object][$type]['subtypes'] as $k => $v) {
                if ($v['short'] == $short) {
                    return $k;
                }
            }
        }
    }

    public static function getName($object, $type, $lang, $subtype = '')
    {
        $lang = strpos($lang, 'de') === 0 ? 'de' : 'en';
        if ($subtype == '') {
            if (array_key_exists($type, Dicts::$typeinfos[$object])) {
                return Dicts::$typeinfos[$object][$type][$lang]['name'];
            } else {
                return $type;
            }
        } else {
            if (array_key_exists($subtype, Dicts::$typeinfos[$object][$type]['subtypes'])) {
                return Dicts::$typeinfos[$object][$type]['subtypes'][$subtype][$lang]['name'];
            } else {
                return $subtype;
            }
        }
        return $type;
    }

    public static function getTitle($object, $name, $lang, $type = '')
    {
        $lang = strpos($lang, 'de') === 0 ? 'de' : 'en';
        if ($type == '') {
            if (isset(Dicts::$typeinfos[$object][$name][$lang]['title'])) {
                return Dicts::$typeinfos[$object][$name][$lang]['title'];
            }
        } else {
            if (isset(Dicts::$typeinfos[$object][$type]['subtypes'][$name][$lang]['title'])) {
                return Dicts::$typeinfos[$object][$type]['subtypes'][$name][$lang]['title'];
            }
        }
        return $name;
    }

    public static function getSubtypeAttribute($object, $type)
    {
        return Dicts::$typeinfos[$object][$type]['subtypeattribute'];
    }

    public static function getPageLanguage($postID): string
    {
        // An editor's own declaration of the content language comes first. The
        // FAU theme offers it for pages whose language deviates from the rest
        // of the site, so it is the most deliberate signal there is.
        $page_lang_meta = get_post_meta($postID, 'fauval_langcode', true);
        if ($page_lang_meta != '') {
            return ($page_lang_meta == 'de') ? 'de' : 'en';
        }

        // Then the locale rrze-multilang recorded on the post when the page was
        // translated. It describes the page rather than the request, so it
        // still holds where the locale resolves a German page to English.
        // Only the two languages the plugin has catalogues for count: anything
        // else, such as the 'zxx' rrze-multilang writes on menu items, is no
        // statement about the content and falls through to the locale.
        $single_locale = get_post_meta($postID, '_rrze_multilang_single_locale', true);
        if (is_string($single_locale)) {
            if (strpos($single_locale, 'de') === 0) {
                return 'de';
            }
            if (strpos($single_locale, 'en') === 0) {
                return 'en';
            }
        }

        // The locale of the request last: the FAU sites resolve it to English
        // on German pages, which is the whole reason the page's own signals
        // rank above it.
        return strpos(get_locale(), 'de') === 0 ? 'de' : 'en';
    }

    /*
     * Label of CRIS output in the language of the block. On its own, __() goes
     * by the WordPress locale, which the FAU sites resolve to English while the
     * page itself stays German, so a German block came out with English labels.
     * The source strings are German, which is why a German block needs no
     * catalogue at all and an English one is translated against en_US.
     *
     * The string is passed in as a variable and so stays invisible to gettext
     * extraction: new labels have to be entered in languages/fau-cris.pot and
     * the two .po files by hand.
     */
    public static function label(string $text, string $lang = 'de'): string
    {
        if ($lang != 'en') {
            return $text;
        }
        // en_US and not en_GB: switch_to_locale() refuses a locale whose
        // language pack is not installed, and only en_US is always accepted.
        // The plugin ships the same translations for both.
        $switched = switch_to_locale('en_US');
        $label = __($text, 'fau-cris');
        if ($switched) {
            restore_previous_locale();
        }
        return $label;
    }

    public static function XML2obj($url)
    {
        $content = RemoteGet::retrieveContent($url);
        return XML::element($content);
    }

    /**
     * Return the appropriate "no data" paragraph for a renderer's empty-result
     * branch: the friendly "CRIS unavailable" notice when a fetch error is
     * present, the entity-specific "nothing found" message otherwise. Both are
     * part of the CRIS output and so are written in the language of the block,
     * which is why $emptyMessage arrives as the untranslated German source
     * string and is put through label() here.
     */
    public static function no_data_message(?\WP_Error $fetchError, string $emptyMessage, string $lang = 'de'): string
    {
        if ($fetchError instanceof \WP_Error) {
            return '<p class="cris-error">'
                . esc_html(self::label(
                    'Die CRIS-Daten sind momentan nicht verfügbar. Bitte versuchen Sie es später erneut.',
                    $lang
                ))
                . '</p>';
        }
        return '<p>' . self::label($emptyMessage, $lang) . '</p>';
    }

    public static function sort_key(&$sort_array, $keys_array)
    {
        if (empty($sort_array) || !is_array($sort_array) || empty($keys_array)) {
            return;
        }
        if (!is_array($keys_array)) {
            $keys_array = explode(',', $keys_array);
        }
        if (!empty($keys_array)) {
            $keys_array = array_reverse($keys_array);
        }
        foreach ($keys_array as $n) {
            if (array_key_exists($n, $sort_array)) {
                $newarray = array($n => $sort_array[$n]); //copy the node before unsetting
                unset($sort_array[$n]); //remove the node
                $sort_array = $newarray + array_filter($sort_array); //combine copy with filtered array
            }
        }
        return $sort_array;
    }

    /*
     * Mehrdimensionales Array nach value sortieren
     * Quelle: http://php.net/manual/de/function.array-multisort.php#91638
     */

    public static function array_msort($array, $cols): array
    {
        $colarr = array();
        foreach ($cols as $col => $order) {
            $colarr[$col] = array();
            foreach ($array as $k => $row) {
                $colarr[$col]['_' . $k] = strtolower($row[$col]);
            }
        }

        // $eval = 'array_multisort(';
        // foreach ($cols as $col => $order) {
        //     $eval .= '$colarr[\'' . $col . '\'],' . $order . ',';
        // }
        // $eval = mb_substr($eval, 0, -1) . ');';
        // eval($eval);
        
         // Prepare arguments for array_multisort
            $args = [];
            foreach ($cols as $col => $order) {
                $args[] = $colarr[$col]; // Add column data
                $args[] = $order;        // Add sort order (e.g., SORT_ASC, SORT_DESC)
            }
            $args[] = &$array;          // Add the original array (by reference)

            // Perform the sort
            array_multisort(...$args);


        $ret = array();
        foreach ($colarr as $col => $arr) {
            foreach ($arr as $k => $v) {
                $k = mb_substr($k, 1);
                if (!isset($ret[$k])) {
                    $ret[$k] = $array[$k];
                }
                $ret[$k][$col] = $array[$k][$col];
            }
        }
        return $ret;
    }




// Function to sort by a specific key

public static function sortByKey(array &$array, string $key): void {
    usort($array, fn($a, $b) => $a->attributes[$key] <=> $b->attributes[$key]);
}




    /*
     * Array zur Definition des Filters für Publikationen
     */

    public static function publication_filter($year = '', $start = '', $end = '', $type = '', $subtype = '', $fau = '', $peerreviewed = '', $language = '', $curation = '', $sc_lang = 'de')
    {
        $filter = array();
        if ($year !== '' && $year !== null) {
            $filter['publyear__eq'] = $year;
        }
        if ($start !== '' && $start !== null) {
            $filter['publyear__ge'] = $start;
        }
        if ($end !== '' && $end !== null) {
            $filter['publyear__le'] = $end;
        }
        if ($type !== '' && $type !== null) {
            if (strpos($type, ',')) {
                $type = str_replace(' ', '', $type);
                $types = explode(',', $type);
                foreach ($types as $v) {
                    if (strpos($v, '-') === 0) {
                        $tmpType = substr($v, 1);
                        $pubTypExclude[] = self::getType('publications', $tmpType);
                    } else {
                        $pubTyp[] = self::getType('publications', $v);
                    }
                }
            } else {
                if (strpos($type, '-') === 0) {
                    $tmpType = substr($type, 1);
                    $pubTypExclude = (array)self::getType('publications', $tmpType);
                } else {
                    $pubTyp = (array)self::getType('publications', $type);
                }
            }
            if (empty($pubTyp) && empty($pubTypExclude)) {
                return new \WP_Error(
                    'cris-publication-type',
                    self::label('Falscher Parameter für Publikationstyp', $sc_lang)
                );
            }
            if (!empty($pubTyp)) {
                $filter['publication type__eq'] = $pubTyp;
            } elseif (!empty($pubTypExclude)) {
                $filter['publication type__not'] = $pubTypExclude;
            }
        }
        if ($subtype !== '' && $subtype !== null) {
            $subtype = str_replace(' ', '', $subtype);
            $subtypes = explode(',', $subtype);
            foreach ($subtypes as $v) {
                if (strpos($v, '-') === 0) {
                    $tmpSubType = substr($v, 1);
                    $pubSubTypExclude[] = self::getType('publications', $tmpSubType, $pubTyp[0]);
                } else {
                    $pubSubTyp[] = self::getType('publications', $v, $pubTyp[0]);
                }
            }
            if (empty($pubSubTyp) && empty($pubSubTypExclude)) {
                $output = '<p>' . self::label('Falscher Parameter für Publikationssubtyp', $sc_lang) . '</p>';
                return $output;
            }
            if (!empty($pubSubTyp)) {
                $filter['subtype__eq'] = $pubSubTyp;
            } elseif (!empty($pubSubTypExclude)) {
                $filter['subtype__not'] = $pubSubTypExclude;
            }
        }
        if ($fau !== '') {
            if ($fau == 1) {
                $filter['fau publikation__eq'] = 'yes';
            } elseif ($fau == 0) {
                $filter['fau publikation__eq'] = 'no';
            }
        }
        if ($peerreviewed !== '') {
            if ($peerreviewed == 1) {
                $filter['peerreviewed__eq'] = 'Yes';
            } elseif ($fau == 0) {
                $filter['peerreviewed__eq'] = 'No';
            }
        }
        if ($language !== '' && $language !== null) {
            $language = str_replace(' ', '', $language);
            $pubLanguages = explode(',', $language);
            $filter['language__eq'] = $pubLanguages;
        }
        if ($curation == 1) {
            $filter['relation curationsetting__eq'] = 'curation_accepted';
        }
        if (count($filter)) {
            return $filter;
        }
        return null;
    }

    /*
     * Array zur Definition des Filters für Awards
     */

    public static function award_filter($year = '', $start = '', $end = '', $type = '', $sc_lang = 'de'): array|string|null
    {
        $filter = array();
        if ($year !== '' && $year !== null) {
            $filter['year award__eq'] = $year;
        }
        if ($start !== '' && $start !== null) {
            $filter['year award__ge'] = $start;
        }
        if ($end !== '' && $end !== null) {
            $filter['year award__le'] = $end;
        }
        if ($type !== '' && $type !== null) {
            if (strpos($type, ',')) {
                $type = str_replace(' ', '', $type);
                $types = explode(',', $type);
                foreach ($types as $v) {
                    $awardTyp[] = self::getType('awards', $v);
                }
            } else {
                $awardTyp = (array) self::getType('awards', $type);
            }
            if (empty($awardTyp)) {
                $output = '<p>' . self::label('Falscher Parameter für Auszeichnungstyp', $sc_lang) . '</p>';
                return $output;
            }
            $filter['type of award__eq'] = $awardTyp;
        }
        if (count($filter)) {
            return $filter;
        }
        return null;
    }

    /*
     * Array zur Definition des Filters für Projekte
     */

    public static function project_filter($year = '', $start = '', $end = '', $type = '', $status = '', $sc_lang = 'de')
    {
        $filter = array();
        if ($year !== '' && $year !== null) {
            if ($year == 'current') {
                $filter['startyear__le'] = gmdate('Y');
                $filter['endyear__ge'] = gmdate('Y');
            } else {
                $filter['endyear__ge'] = $year;
                $filter['startyear__le'] = $year;
            }
        }
        if ($start !== '' && $start !== null) {
            $filter['startyear__ge'] = $start;
        }
        if ($end !== '' && $end !== null) {
            $filter['startyear__le'] = $end;
        }
        if ($type !== '' && $type !== null) {
            if (strpos($type, ',') !== false) {
                $types = explode(',', str_replace(' ', '', $type));
                foreach ($types as $v) {
                    $projTyp[] = self::getType('projects', $v);
                }
            } else {
                $projTyp = (array) self::getType('projects', $type);
            }
            if (empty($projTyp)) {
                return new \WP_Error(
                    'cris-project-type',
                    self::label('Falscher Parameter für Projekttyp', $sc_lang)
                );
            }
            $filter['project type__eq'] = $projTyp;
        }
        if ($status !== '' && $status !== null) {
            if (strpos($status, ',') !== false) {
                $arrStatus = explode(',', str_replace(' ', '', $status));
            } else {
                $arrStatus = (array) $status;
            }
            $today = gmdate('Y-m-d');
            $statusSet = ['completed', 'current', 'future'];
            if (array_intersect($arrStatus, $statusSet) == ['completed']) {
                $filter['virtualenddate__lt'] = $today;
            } elseif (array_intersect($arrStatus, $statusSet) == ['current']) {
                $filter['cfstartdate__le'] = $today;
                $filter['virtualenddate__ge'] = $today;
            } elseif (array_intersect($arrStatus, $statusSet) == ['future']) {
                $filter['cfstartdate__gt'] = $today;
            } elseif (array_intersect($arrStatus, $statusSet) == ['completed', 'current']) {
                $filter['cfstartdate__le'] = $today;
            } elseif (array_intersect($arrStatus, $statusSet) == ['current', 'future']) {
                $filter['virtualenddate__ge'] = $today;
            }
        }
        if (count($filter)) {
            return $filter;
        }
        return null;
    }

    /*
     * Array zur Definition des Filters für Patente
     */

    public static function patent_filter($year = '', $start = '', $end = '', $type = '', $sc_lang = 'de')
    {
        $filter = array();
        if ($year !== '' && $year !== null) {
            $filter['registryear__eq'] = $year;
        }
        if ($start !== '' && $start !== null) {
            $filter['registryear__ge'] = $start;
        }
        if ($end !== '' && $end !== null) {
            $filter['registryear__le'] = $end;
        }
        if ($type !== '' && $type !== null) {
            if (strpos($type, ',')) {
                $type = str_replace(' ', '', $type);
                $types = explode(',', $type);
                foreach ($types as $v) {
                    $patTyp[] = self::getType('patents', $v);
                }
            } else {
                $patTyp = (array) self::getType('patents', $type);
            }
            if (empty($patTyp)) {
                return self::label('Falscher Parameter für Patenttyp', $sc_lang);
            }
            $filter['patenttype__eq'] = $patTyp;
        }
        if (count($filter)) {
            return $filter;
        }
        return null;
    }

    /*
     * Array zur Definition des Filters für Aktivitäten
     */

    public static function activity_filter($year = '', $start = '', $end = '', $type = '', $sc_lang = 'de')
    {
        $filter = array();
        if ($year !== '' && $year !== null) {
            $filter['year__eq'] = $year;
        }
        if ($start !== '' && $start !== null) {
            $filter['year__ge'] = $start;
        }
        if ($end !== '' && $end !== null) {
            $filter['year__le'] = $end;
        }
        if ($type !== '' && $type !== null) {
            if (strpos($type, ',')) {
                $type = str_replace(' ', '', $type);
                $types = explode(',', $type);
                foreach ($types as $v) {
                    $activityTyp[] = self::getType('activities', $v);
                }
            } else {
                $activityTyp = (array) self::getType('activities', $type);
            }
            if (empty($activityTyp)) {
                return new \WP_Error(
                    'invalid-activity-type',  // Unique error code
               self::label('Falscher Parameter für Aktivitätstyp', $sc_lang)  // Error message
           );
            }
            $filter['type of activity__eq'] = $activityTyp;
        }
        if (count($filter)) {
            return $filter;
        }
        return null;
    }

    /*
     * Array zur Definition des Filters für Forschungsbereiche
     */

    public static function field_filter($year = '', $start = ''): ?array
    {
        $filter = array();
        if ($year !== '' && $year !== null) {
            $filter['startyear__eq'] = $year;
        }
        if ($start !== '' && $start !== null) {
            $filter['startyear__ge'] = $start;
        }

        if (count($filter)) {
            return $filter;
        }
        return null;
    }

    /*
     * Array zur Definition des Filters für Equipment
     */

    public static function equipment_filter($manufacturer = '', $location = '', $constructionYear = '', $constructionYearStart = '', $constructionYearEnd = ''): ?array
    {
        $filter = array();
        if ($manufacturer !== '' && $manufacturer !== null) {
            $filter['hersteller__eq'] = $manufacturer;
        }
        if ($location !== '' && $location !== null) {
            if (strpos($location, ',')) {
                $location = str_replace(' ', '', $location);
                $locations = explode(',', $location);
            } else {
                $locations = (array) $location;
            }
            $filter['location__eq'] = $locations;
        }
        if ($constructionYear !== '' && $constructionYear !== null) {
            if (strpos($constructionYear, ',')) {
                $constructionYear = str_replace(' ', '', $constructionYear);
                $constructionYear = explode(',', $constructionYear);
            } else {
                $constructionYears = (array) $constructionYear;
            }
            $filter['baujahr__eq'] = $constructionYear;
        }
        if ($constructionYearStart !== '' && $constructionYearStart !== null) {
            $filter['baujahr__ge'] = $constructionYearStart;
        }
        if ($constructionYearEnd !== '' && $constructionYearEnd !== null) {
            $filter['baujahr__le'] = $constructionYearEnd;
        }

        if (count($filter)) {
            return $filter;
        }
        return null;
    }

    /*
     * Array zur Definition des Filters für Standardisierungen
     */

    public static function standardizations_filter($year = '', $start = '', $end = '', $type = '', $sc_lang = 'de'): array|string|null
    {
        $filter = array();
        if ($year !== '' && $year !== null) {
            $filter['year__eq'] = $year;
        }
        if ($start !== '' && $start !== null) {
            $filter['year__ge'] = $start;
        }
        if ($end !== '' && $end !== null) {
            $filter['year__le'] = $end;
        }
        if ($type !== '' && $type !== null) {
            if (strpos($type, ',')) {
                $type = str_replace(' ', '', $type);
                $types = explode(',', $type);
                foreach ($types as $v) {
                    $stanTyp[] = self::getType('standardizations', $v);
                }
            } else {
                $stanTyp = (array) self::getType('standardizations', $type);
            }
            if (empty($stanTyp)) {
                return '<p>' . self::label('Falscher Parameter für Standardisierungstyp', $sc_lang) . '</p>';
            }
            $filter['subtype__eq'] = $stanTyp;
        }

        if (count($filter)) {
            return $filter;
        }
        return null;
    }

    /*
     * Anbindung an UnivIS-/FAU-Person-Plugin
     */

    public static function get_univis(): array
    {
        $univis = [];
        $univisID = self::get_univis_id();

        // Ich liebe UnivIS: Welche Abfrage liefert mehr Ergebnisse (hängt davon ab, wie die
        // Mitarbeiter der Institution zugeordnet wurden...)?
        $url1 = "http://univis.uni-erlangen.de/prg?search=departments&number=" . $univisID . "&show=xml";
        $daten1 = self::XML2obj($url1);
        $url2 = "http://univis.uni-erlangen.de/prg?search=persons&department=" . $univisID . "&show=xml";
        $daten2 = self::XML2obj($url2);

        $num1 = !is_wp_error($daten1) && !empty($daten1->Person) ? count($daten1->Person) : 0;
        $num2 = !is_wp_error($daten2) && !empty($daten2->Person) ? count($daten2->Person) : 0;
        if (!$num1 && !$num2) {
            return $univis;
        }
        $daten = $num1 > $num2 ? $daten1 : $daten2;

        foreach ($daten->Person as $person) {
            $univis[] = array(
                'firstname' => (string) $person->firstname,
                'lastname' => (string) $person->lastname
            );
        }
        return $univis;
    }

    /*
     * $post_type selects which person custom post type is searched. It defaults
     * to the FAU Person post type, so existing callers are unaffected; the
     * FAUdir post type is passed in by get_person_card().
     */
    public static function person_exists($cms = '', $firstname = '', $lastname = '', $univis = array(), $nameorder = '', $post_type = 'person')
    {
        if ($cms == 'wp') {
            // WordPress
            if ($firstname == '' && $lastname == '') {
                return;
            }
            global $wpdb;
            if ($nameorder == 'lastname-firstname') {
                // @codingStandardsIgnoreLine
                $person = '%' . $wpdb->esc_like($lastname) . '%' . $wpdb->esc_like($firstname) . '%';
            } else {
                // @codingStandardsIgnoreLine
                $person = '%' . $wpdb->esc_like($firstname) . '%' . $wpdb->esc_like($lastname) . '%';
            }
            // @codingStandardsIgnoreLine
            $sql = "SELECT ID FROM $wpdb->posts WHERE post_title LIKE %s AND post_type = %s AND post_status = 'publish'";
            // @codingStandardsIgnoreLine
            $sql = $wpdb->prepare($sql, $person, $post_type);
            // @codingStandardsIgnoreLine
            $persons = $wpdb->get_results($sql);
            if (count($persons) == 1) {
                return $persons[0]->ID;
            } elseif (count($persons) >= 1) {
                // more than 1 match
                foreach ($persons as $person) {
                    if ((get_the_title($person->ID) == $firstname . ' ' . $lastname) || (get_the_title($person->ID) == $lastname . ', ' . $firstname)) {
                        return $person->ID;
                    }
                }
            }
        }
        if ($cms == 'wbk') {
            // Webbaukasten
            foreach ($univis as $_p) {
                if (strpos($_p['firstname'], $firstname) !== false && strpos($_p['lastname'], $lastname) !== false) {
                    return true;
                }
            }
        }
    }

    public static function person_id($cms = '', $firstname = '', $lastname = '',$nameorder = '')
    {
        if ($cms == 'wp') {
            global $wpdb;
            if ($nameorder == 'lastname-firstname') {
                // @codingStandardsIgnoreLine
                $person = '%' . $wpdb->esc_like($lastname) . '%' . $wpdb->esc_like($firstname) . '%';
            } else {
                // @codingStandardsIgnoreLine
                $person = '%' . $wpdb->esc_like($firstname) . '%' . $wpdb->esc_like($lastname) . '%';
            }
            // @codingStandardsIgnoreLine
            $sql = "SELECT ID FROM $wpdb->posts WHERE post_title LIKE %s AND post_type = 'person' AND post_status = 'publish'";
            // @codingStandardsIgnoreLine
            $sql = $wpdb->prepare($sql, $person);
            // @codingStandardsIgnoreLine
            $person_id = $wpdb->get_var($sql);
        }
        return $person_id;
    }

    public static function person_slug($cms = '', $firstname = '', $lastname = '', $nameorder = '')
    {
        if ($cms == 'wp') {
            // WordPress
            global $wpdb;
            if ($nameorder == 'lastname-firstname') {
                // @codingStandardsIgnoreLine
                $person = '%' . $wpdb->esc_like($lastname) . '%' . $wpdb->esc_like($firstname) . '%';
            } else {
                // @codingStandardsIgnoreLine
                $person = '%' . $wpdb->esc_like($firstname) . '%' . $wpdb->esc_like($lastname) . '%';
            }
            // @codingStandardsIgnoreLine
            $sql = "SELECT ID FROM $wpdb->posts WHERE post_title LIKE %s AND post_type = 'person' AND post_status = 'publish'";
            // @codingStandardsIgnoreLine
            $sql = $wpdb->prepare($sql, $person);
            // @codingStandardsIgnoreLine
            $persons = $wpdb->get_results($sql);
            if (count($persons) == 1) {
                $personObj = get_post($persons[0]->ID);
                $person_slug = $personObj->post_name;
            } elseif (count($persons) >= 1) {
                // more than 1 match
                foreach ($persons as $person) {
                    $personObj = get_post($person->ID);
                    if (($personObj->post_title == $firstname . ' ' . $lastname) || ($personObj->post_title == $lastname . ', ' . $firstname)) {
                        $person_slug = $personObj->post_name;
                    }
                }
            }
        } else {
            //Webbauksten
            $person_slug = strtolower($firstname) . "-" . strtolower($lastname) . ".shtml";
        }
        return $person_slug;
    }

    public static function get_univis_id()
    {
         if (isset($_SERVER['DOCUMENT_ROOT']) ) {   
        $fpath = sanitize_text_field(wp_unslash($_SERVER["DOCUMENT_ROOT"])) . '/vkdaten/tools/univis/univis.conf';
        $fpath_alternative = sanitize_text_field(wp_unslash($_SERVER["DOCUMENT_ROOT"])) . '/vkdaten/univis.conf';
        if (file_exists($fpath_alternative)) {
            $fpath = $fpath_alternative;
        }
        // @codingStandardsIgnoreLine
        $fh = fopen($fpath, 'r') or die('Cannot open file!');
        while (!feof($fh)) {
            $line = fgets($fh);
            $line = trim($line);
            if ((mb_substr($line, 0, 11) == 'UnivISOrgNr')) {
                $arr_opts = preg_split('/\t/', $line);
                $univisID = $arr_opts[1];
            }
        }
        // @codingStandardsIgnoreLine
        fclose($fh);
        return $univisID;
      }
    }

    /*
     * Person card for a CRIS person, resolved by name against the local person
     * pages. FAUdir is preferred, FAU Person is used while a person has not been
     * migrated yet, and a plain CRIS link is the last resort. Both plugins may
     * be active at the same time, so neither is assumed to be present.
     *
     * $fallback = 'none' drops that last resort and returns an empty string, so
     * a caller that lists the people without a person page separately can tell
     * them apart without resolving the name a second time.
     */
    public static function get_person_card($id, $firstname, $lastname, $cms, $nameorder = '', $faudir_format = 'compact', $faudir_hide = '', $fallback = 'link'): string
    {
        if ($cms == 'wp') {
            // The format is per source: FAU Person has no compact format, so
            // its nearest equivalent is used there. $faudir_hide drops single
            // fields from the FAUdir card; its field names are case sensitive,
            // e.g. "email,phone,jobTitle".
            $sources = array(
                'faudir' => array('post_type' => self::faudir_post_type(), 'format' => $faudir_format, 'hide' => $faudir_hide),
                'person' => array('post_type' => 'person', 'format' => 'card', 'hide' => ''),
            );

            foreach ($sources as $shortcode => $source) {
                if (!shortcode_exists($shortcode)) {
                    continue;
                }
                $pid = self::person_exists($cms, $firstname, $lastname, array(), $nameorder, $source['post_type']);
                if (!$pid) {
                    continue;
                }
                $attributes = ' id="' . intval($pid) . '" format="' . esc_attr($source['format']) . '"';
                if ($source['hide'] !== '') {
                    $attributes .= ' hide="' . esc_attr($source['hide']) . '"';
                }
                // A person page without usable directory data renders nothing.
                // The next source is tried in that case, so a half-migrated
                // entry cannot swallow the card.
                $card = do_shortcode('[' . $shortcode . $attributes . ']');
                if (trim($card) !== '') {
                    return $card;
                }
            }
        }

        if ($fallback === 'none') {
            return '';
        }

        return self::get_person_link($id, $firstname, $lastname, 'cris', $cms, '', array(), 0);
    }

    /*
     * Name of a CRIS person for a plain list: linked to their local person page
     * where the site has one, to their CRIS profile otherwise. The sources are
     * asked in the same order as in get_person_card(), which renders the same
     * people as cards. Every entry carries the same markup, so a list does not
     * mix linked and unlinked names of different shapes.
     */
    public static function get_person_list_link($id, $firstname, $lastname, $cms, $nameorder = ''): string
    {
        if ($cms == 'wp') {
            $sources = array(
                'faudir' => self::faudir_post_type(),
                'person' => 'person',
            );

            foreach ($sources as $shortcode => $post_type) {
                if (!shortcode_exists($shortcode)) {
                    continue;
                }
                $pid = self::person_exists($cms, $firstname, $lastname, array(), $nameorder, $post_type);
                if (!$pid) {
                    continue;
                }
                $permalink = get_permalink($pid);
                if ($permalink) {
                    return '<a href="' . esc_url($permalink) . '">' . esc_html(self::person_name($firstname, $lastname, $nameorder)) . '</a>';
                }
            }
        }

        return self::get_person_cris_link($id, $firstname, $lastname, $nameorder);
    }

    /*
     * Name of a CRIS person linked to their public CRIS profile, without asking
     * the site for a person page. Callers that have already established there is
     * none, while resolving a card, use this directly rather than searching the
     * same name a second time.
     */
    public static function get_person_cris_link($id, $firstname, $lastname, $nameorder = ''): string
    {
        $name = self::person_name($firstname, $lastname, $nameorder);

        // Without a CRIS ID there is nothing to link to and the name is all the
        // entry can show.
        if (is_numeric($id) && strlen($id) > 2) {
            return '<a href="' . esc_url(FAU_CRIS::cris_publicweb . 'persons/' . $id) . '" class="extern">' . esc_html($name) . '</a>';
        }

        return esc_html($name);
    }

    private static function person_name($firstname, $lastname, $nameorder = ''): string
    {
        return $nameorder == 'lastname-firstname' ? $lastname . ', ' . $firstname : $firstname . ' ' . $lastname;
    }

    /*
     * Post type holding the FAUdir person pages. FAUdir makes this configurable,
     * so its own setting is asked first and the packaged default is the fallback.
     */
    private static function faudir_post_type(): string
    {
        if (class_exists('\RRZE\FAUdir\Config')) {
            try {
                $post_type = (new \RRZE\FAUdir\Config())->get('person_post_type');
                if (is_string($post_type) && $post_type !== '') {
                    return $post_type;
                }
            } catch (\Throwable $e) {
                // Fall through to the packaged default below.
            }
        }

        return 'custom_person';
    }

    public static function get_person_link($id, $firstname, $lastname, $target, $cms, $path, $univis, $inv = 0, $shortfirst = 0, $nameorder = ''): string
    {
        $person = '';
        switch ($target) {
            case 'cris':
                if (is_numeric($id) && strlen($id) > 2) {
                    $link_pre = "<a href=\"" . FAU_CRIS::cris_publicweb . "persons/" . $id . "\" class=\"extern\">";
                    $link_post = "</a>";
                } else {
                    $link_pre = '';
                    $link_post = '';
                }
                break;
            case 'person':
                if (self::person_exists($cms, $firstname, $lastname, $univis, $nameorder)) {
                    $link_pre = "<a href=\"" . $path . self::person_slug($cms, $firstname, $lastname, $nameorder) . "\">";
                    $link_post = "</a>";
                } else {
                    $link_pre = '';
                    $link_post = '';
                }
                break;
            default:
                $link_pre = '';
                $link_post = '';
        }
        if ($id == 0 && $target == 'cris') {
            $link_pre = '';
            $link_post = '';
        }
        if ($shortfirst == 1) {
            if (strpos($firstname, ' ') !== false) {
                $firstnames = explode(' ', $firstname);
            } elseif (strpos($firstname, '-') !== false) {
                $firstnames = explode('-', $firstname);
            } else {
                $firstnames[] = $firstname;
            }
            foreach ($firstnames as $_fn) {
                $fn_shorts[] = mb_substr($_fn, 0, 1);
            }
            $firstname = implode('', $fn_shorts) . '.';
        }
        $name = $inv == 0 ? $firstname . " " . $lastname : $lastname . " " . $firstname;
        $person = "<span class=\"author\" itemprop=\"author\">" . $link_pre . $name . $link_post . "</span>";
        return $person;
    }

    /*
     * Date or date range of a CRIS item. The prefix of an open-ended range
     * belongs to the CRIS output and therefore follows the language of the
     * block, like the names from Dicts next to it, rather than the WordPress
     * locale: the surrounding site may well resolve that locale to another
     * language than the one the block was asked to display.
     */
    public static function make_date($start, $end, $lang = 'de'): string
    {
        // Both the order of the parts and the month names come from the block,
        // not from the site: the site-wide date format can only describe one
        // language, which left a German block reading "Oktober 1, 2025".
        $format = $lang == 'en' ? 'j F Y' : 'j. F Y';
        // en_US for the same reason as in label(): switch_to_locale() only ever
        // accepts the English locale WordPress ships with.
        $switched = switch_to_locale($lang == 'en' ? 'en_US' : 'de_DE');
        $date = '';
        if ($start != '') {
            $start = date_i18n($format, strtotime($start));
        }
        if ($end != '') {
            $end = date_i18n($format, strtotime($end));
        }
        if ($switched) {
            restore_previous_locale();
        }
        if ($start != '' && $end != '') {
            $date = $start . " - " . $end;
        } elseif ($start != '' && $end == '') {
            $date = ($lang == 'en' ? 'since' : 'seit') . " " . $start;
        } elseif ($start == '' && $end != '') {
            $date = ($lang == 'en' ? 'till' : 'bis') . " " . $end;
        }
        return $date;
    }

    /*
     * Link to a CRIS item: a local page carrying its title where the site has
     * one, otherwise its permalink on cris.fau.de. Both the title searched for
     * and $lang describe the displayed content, so callers pass the language of
     * the block rather than the language of the surrounding page.
     */
    public static function get_item_url($item, $title, $cris_id, $page_id = '', $lang = 'de')
    {
        // First search in subpages
        $pages = get_pages(array('child_of' => $page_id, 'post_status' => 'publish'));
        foreach ($pages as $page) {
            if ($page->post_title == $title && !empty($page->guid)) {
                return get_permalink($page->ID);
            }
        }
        // No subpage -> search all pages
        $page = get_posts(['post_type' => 'page', 'pagename' => sanitize_title($title)]);
        if ($page && !empty($page[0]->ID)) {
            return get_permalink($page[0]->ID);
        } else {
            return FAU_CRIS::cris_publicweb . $item . "/" . $cris_id . ($lang == 'de' ? '?lang=de_DE' : '?lang=en_GB');
        }
    }

    /*
     * Central FAU page of a UN sustainable development goal, derived from its
     * CRIS code ("SDG 3"). The goals are numbered 1 to 17 and anything outside
     * that range has no page, so an unusable code yields no link rather than
     * one that 404s; the callers render the code as plain text then.
     */
    public static function get_sdg_url($code, $lang = 'de'): string
    {
        if (!preg_match('/(\d{1,2})/', (string) $code, $matches)) {
            return '';
        }

        $number = (int) $matches[1];
        if ($number < 1 || $number > self::sdg_count) {
            return '';
        }

        return $lang == 'en'
            ? sprintf(self::sdg_url_en, $number)
            : sprintf(self::sdg_url_de, $number);
    }

    public static function numeric_xml_encode($text, $double_encode = true): string
    {
        /*
         * Deliver numerically encoded XML representation of special characters.
         * E.g. use &#8211; instead of &ndash;
         *
         * Adopted from user-contributed notes of
         * http://php.net/manual/de/function.htmlentities.php
         *
         * @param string $text Input text
         * @param bool $double_encode flag for double encoding (defaults to true)
         *
         * @return string $encoded Encoded text representation
         */

        if (!$double_encode) {
            $text = html_entity_decode(stripslashes($text), ENT_QUOTES, 'UTF-8');
        }

        $html_specials = array('&', '<', '>', '"');

        // array of chars (multibyte aware)
        $mbchars = preg_split('/(?<!^)(?!$)/u', $text);

        $encoded = '';
        foreach ($mbchars as $char) {
            if (in_array($char, $html_specials)) {
                $encoded .= htmlentities($char);
                continue;
            }
            $o = ord($char);
            if ((mb_strlen($char) > 1) || /* multi-byte [unicode] */
                ($o < 32 || $o > 126) || /* <- control / latin weird os -> */
                ($o > 33 && $o < 40) ||/* quotes + ambersand */
                ($o > 59 && $o < 63) /* html */
            ) {
                // convert to numeric entity
                $char = mb_encode_numericentity(
                    $char,
                    array(0x0, 0xffff, 0, 0xffff),
                    'UTF-8'
                );
            }
            $encoded .= $char;
        }
        return $encoded;
    }


    /**
     * Name : fieldProjectStatusFilter
     *
     * Use: it will filter the project status by taking project array, eg:current,future..
     *
     * Returns: $filteredProjects
     *
     *
     */
    public static function field_project_status_filter($projects = array(), $projects_status = '', $projects_start = '')
    {

        // Filter conditions
        $filteredProjects = [];
        $statusFilteredProjects = [];
        // @codingStandardsIgnoreLine
        $today = date('Y-m-d');
        $statusSet = ['completed', 'current', 'future'];

         // Condition 1: Filter by status only if start is null

         if ($projects_status !== '' && $projects_status !== null && ($projects_start === '' || $projects_start === null)) {
            if (strpos($projects_status, ',') !== false) {
                $arrStatus = explode(',', str_replace(' ', '', $projects_status));
            } else {
                $arrStatus = (array) $projects_status;
            }
            foreach ($projects as $project) {
                foreach ($arrStatus as $selectedStatus) {
                    if (in_array($selectedStatus, $statusSet)) {
                        switch ($selectedStatus) {
                            case 'completed':
                                if (isset($project->attributes['virtualenddate']) && $project->attributes['virtualenddate'] < $today) {
                                    $filteredProjects[] = $project;
                                }
                                break;

                            case 'current':
                                if (
                                    isset($project->attributes['cfstartdate']) &&
                                    isset($project->attributes['virtualenddate']) &&
                                    $project->attributes['cfstartdate'] <= $today &&
                                    $project->attributes['virtualenddate'] >= $today
                                ) {
                                    $filteredProjects[] = $project;
                                }
                                break;

                            case 'future':
                                if (isset($project->attributes['cfstartdate']) && $project->attributes['cfstartdate'] > $today) {
                                    $filteredProjects[] = $project;
                                }
                                break;
                            case 'completed,current':
                                if (
                                    isset($project->attributes['cfstartdate']) &&
                                    $project->attributes['cfstartdate'] <= $today
                                ) {
                                    $filteredProjects[] = $project;
                                }
                                break;
                            case 'current,future':
                                if (
                                    isset($project->attributes['virtualenddate']) &&
                                    $project->attributes['virtualenddate'] >= $today
                                ) {
                                    $filteredProjects[] = $project;
                                }
                                break;
                        }
                    }
                }
            }
         }


    // Condition 2: Filter by start year only if status is null
    if ($projects_start !== '' && $projects_start !== null && ($projects_status === '' || $projects_status === null)) {
        foreach ($projects as $project) {
            if (isset($project->attributes['startyear']) && $project->attributes['startyear'] >= $projects_start) {
                $filteredProjects[] = $project;
            }
        }
    }

    // Condition 3: Filter by both if both are not null
    if ($projects_status !== '' && $projects_status !== null && $projects_start !== '' && $projects_start !== null) {
        if (strpos($projects_status, ',') !== false) {
            $arrStatus = explode(',', str_replace(' ', '', $projects_status));
        } else {
            $arrStatus = (array) $projects_status;
        }

        foreach ($projects as $project) {
                foreach ($arrStatus as $selectedStatus) {
                    if (in_array($selectedStatus, $statusSet)) {
                        switch ($selectedStatus) {
                            case 'completed':
                                if (isset($project->attributes['virtualenddate']) && $project->attributes['virtualenddate'] < $today) {
                                    $statusFilteredProjects[] = $project;
                                }
                                break;

                            case 'current':
                                if (
                                    isset($project->attributes['cfstartdate']) &&
                                    isset($project->attributes['virtualenddate']) &&
                                    $project->attributes['cfstartdate'] <= $today &&
                                    $project->attributes['virtualenddate'] >= $today
                                ) {
                                    $statusFilteredProjects[] = $project;
                                }
                                break;

                            case 'future':
                                if (isset($project->attributes['cfstartdate']) && $project->attributes['cfstartdate'] > $today) {
                                    $statusFilteredProjects[] = $project;
                                }
                                break;
                            case 'completed,current':
                                if (
                                    isset($project->attributes['cfstartdate']) &&
                                    $project->attributes['cfstartdate'] <= $today
                                ) {
                                    $statusFilteredProjects[] = $project;
                                }
                                break;
                            case 'current,future':
                                if (
                                    isset($project->attributes['virtualenddate']) &&
                                    $project->attributes['virtualenddate'] >= $today
                                ) {
                                    $statusFilteredProjects[] = $project;
                                }
                                break;
                        }
                    }
                }
            }
        
            

        // Further filter these status-filtered projects by start year
        $filteredProjects = array_filter($statusFilteredProjects, function ($project) use ($projects_start) {
            return isset($project->attributes['startyear']) && $project->attributes['startyear'] >= $projects_start;
        });

      
     
    }
    

                // Sort the array by the 'startyear' key

                Tools::sortByKey($filteredProjects, 'startyear');

    return $filteredProjects;
    }

    /**
     * Name : sort_projects_by_acronym
     *
     * Use: it will sort the project array by its CRIS acronym (cfacro),
     * A to Z for 'acro_asc' and Z to A for 'acro_desc'. Digits inside the
     * acronym are compared as numbers, so SFB2 comes before SFB10. Projects
     * without an acronym are always moved to the end of the list, in both
     * directions, so the named ones stay where the sort is useful; among
     * themselves they keep the order they arrived in.
     *
     * Returns: $projects in the requested order, keys preserved
     *
     */
    public static function sort_projects_by_acronym($projects = array(), $direction = 'acro_asc')
    {
        $descending = ($direction === 'acro_desc');

        uasort($projects, function ($a, $b) use ($descending) {
            $aAcronym = trim((string) ($a->attributes['cfacro'] ?? ''));
            $bAcronym = trim((string) ($b->attributes['cfacro'] ?? ''));

            if ($aAcronym === '' || $bAcronym === '') {
                return ($aAcronym === '' ? 1 : 0) <=> ($bAcronym === '' ? 1 : 0);
            }

            $comparison = strnatcasecmp($aAcronym, $bAcronym);

            return $descending ? -$comparison : $comparison;
        });

        return $projects;
    }

    public static function filter_publication_bypersonid_postion($pubArray, $persIdArray, $authorPositionArray)
    {
        // Filter publications
        $filteredPublications = array_filter($pubArray, function ($publication) use ($persIdArray, $authorPositionArray) {
            // Check if relpersid is set and is a string
            if (isset($publication->attributes['relpersid']) && is_string($publication->attributes['relpersid'])) {
                // Split the relpersid string into an array
                $relpersidArray = explode(',', $publication->attributes['relpersid']);

                // Check for each persId and position combination
                foreach ($persIdArray as $persId) {
                    foreach ($authorPositionArray as $position) {
                        // Convert -1 to the last position
                        $positionToCheck = ($position == -1) ? count($relpersidArray) : $position;

                        // Check if the persId exists at the specified position in relpersid
                        if ($positionToCheck > 0 && isset($relpersidArray[$positionToCheck - 1]) && $relpersidArray[$positionToCheck - 1] == $persId) {
                            return true; // Include the publication if the condition is met
                        }
                    }
                }
            }

            return false; // Exclude the publication if no condition is met
        });

        return $filteredPublications;
    }

/**
     * Name : get_first_available_link
     *
     * Use: it will get the first available link for publication title 
     *
     * Returns: link according to priority 
     *
     *
     */
    public static function get_first_available_link($cris_pub_title_link_order, $pubDetails, $title, $id, $postID, $lang) {
        foreach ($cris_pub_title_link_order as $linkPriority) {
            switch ($linkPriority) {
                case 'internal link':
                case 'cris':
                    
                    $link = Tools::get_item_url("publications", $title, $id, $postID, $lang);
                    if (!empty($link)) return $link;
                    break;

                case 'url':
                    if (!empty($pubDetails['URI'])) {
                        return $pubDetails['URI'];
                    }
                    break;
    
                case 'open access link':
                    if (!empty($pubDetails['OAlink'])) {
                        return $pubDetails['OAlink'];
                    }
                    break;
    
                case 'doi':
                    if (!empty($pubDetails['doi_link'])) {
                        return $pubDetails['doi_link'];
                    }
                    break;
            }
        }
        return Tools::get_item_url("publications", $title, $id, $postID, $lang);
    }

/**
     * Name : get_external_project_partner_name
     *
     * Use: it will get all the external partner name for a project
     *
     * Returns: array of externalPartneName
     *
     *
     */
        public static function get_external_project_partner_name($externalPartnerArray=array())
        {

          $externalPartneName=array(); 
          foreach ($externalPartnerArray as $partner) {
            $partner = (array) $partner;
            foreach ($partner['attributes'] as $attribut => $v) {
                $partner[$attribut] = $v;
            }
            unset($partner['attributes']);
            $externalPartneName[]=$partner["name"];
            
            }  

        return $externalPartneName;
        }








}
