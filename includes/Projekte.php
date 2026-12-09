<?php
namespace RRZE\Cris;
defined('ABSPATH') || exit;

use RRZE\Cris\Tools;
use RRZE\Cris\Webservice;
use RRZE\Cris\Filter;
use RRZE\Cris\Formatter;
use RRZE\Cris\Publikationen;


class Projekte
{

    private array $options;
    public $output;
    public $cms;
    public $pathPersonenseiteUnivis;
    public $id;
    public $suchstring;
    public $univis;
    public $order;
    public $cris_project_link;
    public $page_lang;
    public $langdiv_open;
    public $langdiv_close;
    public $sc_lang;
    public $einheit;
    public \WP_Error|null $error = null;
    public ?\WP_Error $fetchError = null;

    public function __construct($einheit = '', $id = '', $page_lang = 'de', $sc_lang = 'de')
    {
        if (isset($_SERVER['PHP_SELF']) && strpos(sanitize_text_field(wp_unslash($_SERVER['PHP_SELF'])), "vkdaten/tools/")) {
            $this->cms = 'wbk';
            $this->options = CRIS::ladeConf();
            $this->pathPersonenseiteUnivis = $this->options['Pfad_Personenseite_Univis'] . '/';
        } else {
            $this->cms = 'wp';
            $this->options = (array) FAU_CRIS::get_options();
            $this->pathPersonenseiteUnivis = '/person/';
        }

        $this->id = $id ?: $this->options['cris_org_nr'];
        $this->suchstring = '';
        $this->univis = null;

        $this->order = $this->options['cris_project_order'];
        $this->cris_project_link = $this->options['cris_project_link'] ?? 'none';
        if ($this->cms == 'wbk' && $this->cris_project_link == 'person') {
            $this->univis = Tools::get_univis();
        }

        $this->page_lang = $page_lang;
        $this->sc_lang = $sc_lang;

        // Projekte was the one renderer without the wrapper, so a project list
        // asked for in the other language carried no lang attribute at all.
        $this->langdiv_open = '<div class="fau-cris cris">';
        $this->langdiv_close = '</div>';
        if ($sc_lang != $this->page_lang) {
            $this->langdiv_open = '<div class="fau-cris cris" lang="' . esc_attr($sc_lang) . '">';
        }
     
        if (in_array($einheit, array("person", "orga", "award", "awardnameid", "project", "field"))) {
            $this->einheit = $einheit;
        } else {
            $this->einheit = "orga";
        }

        if (!$this->id) {
            $this->error = new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder des Projektes an.', $this->sc_lang)
            );
        }
    }



   /**
     * Name : project_title_sorting
     *
     * Use: it will sort the project array according to title in from A to Z
     *
     * Returns: sort title 
     *
     *
     */
    public function project_title_filter($a, $b) {
            $a_cftitle_en=$this->normalizeTitle($a->attributes['cftitle_en']);
            $a_cftitle_de=$this->normalizeTitle($a->attributes['cftitle']);
             $b_cftitle_en=$this->normalizeTitle($b->attributes['cftitle_en']);
            $b_cftitle_de=$this->normalizeTitle($b->attributes['cftitle']);

      switch ($this->sc_lang) {
                case 'en':
                    $aTitle = ($a_cftitle_en != '') ? $a_cftitle_en : $a_cftitle_de;
                    $bTitle = ($b_cftitle_en != '') ?  $b_cftitle_en : $b_cftitle_de;
                    break;
                case 'de':
                default:
                    $aTitle = ($a_cftitle_de) ? $a_cftitle_de : $a_cftitle_en;
                    $bTitle = ($b_cftitle_de != '') ? $b_cftitle_de : $b_cftitle_en;
                    break;
            }

        return strcmp($aTitle,$bTitle);
    }


    function normalizeTitle($title) {
    $title = iconv('UTF-8', 'ASCII//TRANSLIT', $title); // Transliterate characters to ASCII
    $title = preg_replace('/[^A-Za-z0-9 ]/', '', $title); // Remove non-alphanumeric characters
    return strtolower($title); // Convert to lowercase to ensure case-insensitive comparison
}

    /**
     * Name : projListe
     *
     * Use: get all project list by organization id or person id
     *
     * Returns: Project list in html format
     *
     * Start::projListe
     */
    public function projListe($param = []): string
    {  
        
        $year = $param['year'] ?: '';
        $start = $param['start'] ?: '';
        $end = $param['end'] ?: '';
        $type = $param['type'] ?: '';
        $limit = $param['limit'] ?: '';
        $hide = $param['hide'] ?: [];
        $role = $param['role'] ?: 'all';
        $status = $param['status'] ?: '';
        $format = (isset($param['format']) && $param['format'] != '') ? $param['format'] : '';
        $field = $param['field'] ?? '';
        
        if(!empty($field)){   
            return $this->langdiv_open . $this->fieldProj($param['field'],$param) . $this->langdiv_close;
        }
        $projArray = $this->fetch_projects($year, $start, $end, $type, $role, $status);
        if (empty($projArray)) {
            return $this->langdiv_open . Tools::no_data_message($this->fetchError, 'Es wurden leider keine Projekte gefunden.', $this->sc_lang) . $this->langdiv_close;
        }
        
        // sortiere nach Erscheinungsdatum
        $order = "cfstartdate";
        $formatter = new Formatter(null, null, $order, SORT_DESC);
        $res = $formatter->execute($projArray);
        if ($limit != '') {
            $projList = array_slice($res[$order], 0, $limit);
        } else {
            $projList = $res[$order];
        }


        if (!empty($param['orderby']) && $param['orderby']==='title') {
            uasort($projList, [$this,'project_title_filter']);
         }

        if (in_array($param['orderby'] ?? '', ['acro_asc', 'acro_desc'], true)) {
            $projList = Tools::sort_projects_by_acronym($projList, $param['orderby']);
        }

        $output = '';
       

        if (shortcode_exists('collapsibles') && $format == 'accordion') {
            $output .= $this->make_accordion($projList,$hide=$param['hide']);
       }else{
            $output .= $this->make_list($projList, $hide);
        }
        
        

        

        return $this->langdiv_open . $output . $this->langdiv_close;
    }
    //  END::projListe


    /**
     * Name : projNachRolle
     *
     * Use: get all project list by role, leader or collaborator
     *
     * Returns: Project list in html format
     *
     * Start::projNachRolle
     */
    public function projNachRolle($param = array(), $content = ''): string
    {
        $year = (isset($param['year']) && $param['year'] != '') ? $param['year'] : '';
        $start = (isset($param['start']) && $param['start'] != '') ? $param['start'] : '';
        $end = (isset($param['end']) && $param['end'] != '') ? $param['end'] : '';
        $type = (isset($param['type']) && $param['type'] != '') ? $param['type'] : '';
        $hide = (isset($param['hide']) && !empty($param['hide'])) ? $param['hide'] : array();
        $role = (isset($param['role']) && $param['role'] != '') ? $param['role'] : 'all';
        $status = (isset($param['status']) && $param['status'] != '') ? $param['status'] : '';
        $format = (isset($param['format']) && $param['format'] != '') ? $param['format'] : '';

        $projArray = $this->fetch_projects($year, $start, $end, $type, $role, $status);

        if (!count($projArray)) {
            $output = Tools::no_data_message($this->fetchError, 'Es wurden leider keine Projekte gefunden.', $this->sc_lang);
            return $this->langdiv_open . $output . $this->langdiv_close;
        }
        foreach ($projArray as $id) {
            if (strpos($id->attributes['relpersidlead'], $this->id) !== false) {
                $id->attributes['role'] = 'leader';
            } elseif (strpos($id->attributes['relpersidcoll'], $this->id) !== false) {
                $id->attributes['role'] = 'member';
            }
        }
        // sortiere nach Rolle, innerhalb der Rolle nach Startdatum absteigend
        $formatter = new Formatter("role", SORT_ASC, "cfstartdate", SORT_DESC);
        $projList = $formatter->execute($projArray);

        $output = '';
        foreach ($projList as $array_role => $projects) {
            $title = Tools::getTitle('projectroles', $array_role, $this->sc_lang);
            $output .= '<h3>' . $title . '</h3>';
            if ($content == '') {
                $output .= $this->make_list($projects, $hide);
            } else {
                $output .= $this->make_custom_list($projects, $content);
            }
        }
        return $this->langdiv_open . $output . $this->langdiv_close;
    }
    //  End::projNachRolle


    /**
     * Name : projNachJahr
     *
     * Use: get all project list by year
     *
     * Returns: Project list in html format
     *
     * Start::projNachJahr
     */

    public function projNachJahr($param = array(), $content = ''): string
    {
        $year = (isset($param['year']) && $param['year'] != '') ? $param['year'] : '';
        $start = (isset($param['start']) && $param['start'] != '') ? $param['start'] : '';
        $end = (isset($param['end']) && $param['end'] != '') ? $param['end'] : '';
        $type = (isset($param['type']) && $param['type'] != '') ? $param['type'] : '';
        $hide = (isset($param['hide']) && !empty($param['hide'])) ? $param['hide'] : array();
        $role = (isset($param['role']) && $param['role'] != '') ? $param['role'] : 'all';
        $format = (isset($param['format']) && $param['format'] != '') ? $param['format'] : '';
        $status = (isset($param['status']) && $param['status'] != '') ? $param['status'] : '';

        $projArray = $this->fetch_projects($year, $start, $end, $type, $role, $status);

        if (!count($projArray)) {
            $output = Tools::no_data_message($this->fetchError, 'Es wurden leider keine Projekte gefunden.', $this->sc_lang);
            return $this->langdiv_open . $output . $this->langdiv_close;
        }
        
        // sortiere nach Erscheinungsjahr, innerhalb des Jahres nach Erstautor
        $formatter = new Formatter("startyear", SORT_DESC, "cftitle", SORT_ASC);
        $projList = $formatter->execute($projArray);

        $output = '';
        if (shortcode_exists('collapsibles') && $format == 'accordion') {
            $shortcode_data = '';
            if (empty($year) || strpos($year, ',') !== false) {
                $openfirst = ' load="open"';
                $expandall = ' expand-all-link="true"';
            } else {
                $openfirst = '';
                $expandall = '';
            }
            foreach ($projList as $array_year => $projects) {
                if (!empty($param['order2']) && $param['order2']==='title') {
                    uasort($projects, [$this,'project_title_filter']);
                }
                $shortcode_data .= do_shortcode('[collapse title="' . $array_year . '"' . $openfirst . ']' . $this->make_accordion($projects,$hide=$param['hide']) . '[/collapse]');
                $openfirst = '';
            }

            $output .= do_shortcode('[collapsibles ' . $expandall . ']' . $shortcode_data . '[/collapsibles]');
        } else {
            foreach ($projList as $array_year => $projects) {
                if (!empty($param['order2']) && $param['order2']==='title') {
                   uasort($projects, [$this,'project_title_filter']);
                }
                if (empty($year)) {
                    $output .= '<h3>' . $array_year . '</h3>';
                }
                if ($content == '') {
                    $output .= $this->make_list($projects, $hide);
                } else {
                    $output .= $this->make_custom_list($projects, $content);
                }
            }
        }
        return $this->langdiv_open . $output . $this->langdiv_close;
    }
    //  End::projNachJahr

    /**
     * Name : projNachTyp
     *
     * Use: get all project list by type
     *
     * Returns: Project list in html format
     *
     * Start::projNachTyp
     */
    public function projNachTyp($param = array(), $content = ''): string
    {
        $year = (isset($param['year']) && $param['year'] != '') ? $param['year'] : '';
        $start = (isset($param['start']) && $param['start'] != '') ? $param['start'] : '';
        $end = (isset($param['end']) && $param['end'] != '') ? $param['end'] : '';
        $type = (isset($param['type']) && $param['type'] != '') ? $param['type'] : '';
        $hide = (isset($param['hide']) && !empty($param['hide'])) ? $param['hide'] : array();
        $role = (isset($param['role']) && $param['role'] != '') ? $param['role'] : 'all';
        $format = (isset($param['format']) && $param['format'] != '') ? $param['format'] : '';
        $status = (isset($param['status']) && $param['status'] != '') ? $param['status'] : '';

        $projArray = $this->fetch_projects($year, $start, $end, $type, $role, $status);

        if (!count($projArray)) {
            $output = Tools::no_data_message($this->fetchError, 'Es wurden leider keine Projekte gefunden.', $this->sc_lang);
            return $this->langdiv_open . $output . $this->langdiv_close;
        }
        
        // Projekttypen sortieren
        $order = $this->order;
        if ($order[0] != '' && array_search($order[0], array_column(Dicts::$typeinfos['projects'], 'short'))) {
            foreach ($order as $key => $value) {
                $order[$key] = Tools::getType('projects', $value);
            }
        } else {
            $order = Tools::getOrder('projects');
        }

        // sortiere nach Typenliste, innerhalb des Jahres nach Jahr abwärts sortieren
        $formatter = new Formatter("project type", array_values($order), "cfstartdate", SORT_DESC);
        $projList = $formatter->execute($projArray);

        $output = '';
        if (shortcode_exists('collapsibles') && $format == 'accordion') {
            $shortcode_data = '';
            if (!empty($type) && strpos($type, ',') !== false) {
                $openfirst = ' load="open"';
                $expandall = ' expand-all-link="true"';
            } else {
                $openfirst = '';
                $expandall = '';
            }
            foreach ($projList as $array_type => $projects) {
                $title = Tools::getTitle('projects', $array_type, $this->sc_lang);
                if (!empty($param['order2']) && $param['order2']==='title') {
                    uasort($projects, [$this,'project_title_filter']);
                 }
                $shortcode_data .= do_shortcode('[collapse title="' . $title . '"' . $openfirst . ']' . $this->make_accordion($projects,$hide=$param['hide']) . '[/collapse]');
                $openfirst = '';
            }
            $output .= do_shortcode('[collapsibles ' . $expandall . ']' . $shortcode_data . '[/collapsibles]');
        } else {
            foreach ($projList as $array_type => $projects) {
                // Zwischenüberschrift (= Projecttyp), außer wenn nur ein Typ gefiltert wurde
                if (!empty($param['order2']) && $param['order2']==='title') {
                    uasort($projects, [$this,'project_title_filter']);
                 }
                if (empty($type)) {
                    $title = Tools::getTitle('projects', $array_type, $this->sc_lang);
                    $output .= "<h3>";
                    $output .= $title;
                    $output .= "</h3>";
                }
                if ($content == '') {
                    $output .= $this->make_list($projects, $hide, 0);
                } else {
                    $output .= $this->make_custom_list($projects, $content);
                }
            }
        }
        return $this->langdiv_open . $output . $this->langdiv_close;
    }
    //  End::projNachTyp


    /**
     * Name : singleProj
     *
     * Use: get single project by id
     *
     * Returns: single Project array in html format
     *
     * Start::singleProj
     */

    public function singleProj($param = array())
    {
       
        $ws = new CRIS_projects($this->sc_lang);
        try {
            $projArray = $ws->by_id($this->id);
        } catch (\Throwable $ex) {
            $this->fetchError = new \WP_Error(
                'cris-projects-fetch-failed',
                Tools::label('CRIS-Anfrage fehlgeschlagen.', $this->sc_lang)
            );
            $projArray = array();
        }

        if (!count($projArray)) {
            $output = Tools::no_data_message($this->fetchError, 'Es wurden leider keine Projekte gefunden.', $this->sc_lang);
            return $this->langdiv_open . $output . $this->langdiv_close;
        }
        $externalPartnerArray=$ws->by_proj_has_eorg($this->id);

        if (is_array($this->id)) {
            $output = $this->make_list($projArray, $hide=$param['hide']);
        } else {
            $output = $this->make_single($projArray, $param,$externalPartnerArray);
        }

        return $this->langdiv_open . $output . $this->langdiv_close;
    }
    //  End::singleProj


    /**
     * Name : customProj
     *
     * Use: format the customize Project attributes in html
     *
     * Returns: custom Project array in html format
     *
     * Start::customProj
     */

    public function customProj($content = '', $param = array())
    {
        $ws = new CRIS_projects($this->sc_lang);
        try {
            $projArray = $ws->by_id($this->id);
        } catch (\Throwable $ex) {
            $this->fetchError = new \WP_Error(
                'cris-projects-fetch-failed',
                Tools::label('CRIS-Anfrage fehlgeschlagen.', $this->sc_lang)
            );
            $projArray = array();
        }

        if (!count($projArray)) {
            $output = Tools::no_data_message($this->fetchError, 'Es wurden leider keine Projekte gefunden.', $this->sc_lang);
            return $this->langdiv_open . $output . $this->langdiv_close;
        }

        $output = $this->make_custom_single($projArray, $content, $param);
        return $this->langdiv_open . $output . $this->langdiv_close;
    }
    //End::customProj

    /**
     * Name : pubProj
     *
     * Use: get projects of a single publication by publication id
     *
     * Returns: Project array in html format
     *
     * Start::pubProj
     */
    public function pubProj($pub, $seed = false)
    {
        $ws = new CRIS_projects($this->sc_lang);
        if ($seed) {
            $ws->disable_cache();
        }
        try {
            $projArray = $ws->by_pub($pub);
        } catch (\Throwable $ex) {
            $projArray = array();
        }
        if (!count($projArray)) {
            return array('title' => '', 'link' => '');
        }

        // sortiere nach Erscheinungsdatum
        $firstItem = reset($projArray);
        if ($firstItem && isset($firstItem->attributes['relation right seq'])) {
            //if (array_key_exists('relation right seq', reset($projArray)->attributes)) {
            $sortby = 'relation right seq';
            $orderby = $sortby;
        } else {
            $sortby = null;
            $orderby = __('O.A.', 'fau-cris');
        }
        $formatter = new Formatter(null, null, $sortby, SORT_ASC);
        $res = $formatter->execute($projArray);
        $projList = $res[$orderby] ?? [];

        $hide = array();
        $output = $this->make_list($projList, $hide, 0, 1);

        return $output;
    }

    //  End:pubProj

    /* =========================================================================
     * Private Functions
      ======================================================================== */

    /*
     * Holt Daten vom Webservice je nach definierter Einheit.
     */


    /**
     * Name : fetch_projects
     *
     * Use: get all project by_orga_id or by_pers_id
     *
     * Returns: project array
     *
     * Start::fetch_projects
     */
    private function fetch_projects($year = '', $start = '', $end = '', $type = '', $role = 'all', $status = ''): array
    {
        $awardArray = [];

        $filter = Tools::project_filter($year, $start, $end, $type, $status, $this->sc_lang);
        if (!is_wp_error($filter)) {
            $ws = new CRIS_projects($this->sc_lang);
            if ($this->einheit == "orga") {
                $awardArray = $ws->by_orga_id($this->id, $filter);
            } elseif ($this->einheit == "person") {
                $awardArray = $ws->by_pers_id($this->id, $filter, $role);
            }
        }

        // Propagate fetch error for renderer message branching.
        if (is_wp_error($awardArray)) {
            $this->fetchError = $awardArray;
            $awardArray = [];
        } elseif (isset($ws) && $ws->lastError instanceof \WP_Error) {
            $this->fetchError = $ws->lastError;
        } else {
            $this->fetchError = null;
        }

        return $awardArray;
    }
    //End::fetch_projects


    /**
     * Name : make_custom_single
     *
     * Use: format the single customize Project attributes in html
     *
     * Returns: project array in html format
     *
     * Start::make_custom_single
     */

    private function make_custom_single($projects, $custom_text, $param = array()): string
    {
        $proj_details = array();
        $projlist = "<div class=\"cris-projects\">";

        foreach ($projects as $project) {
            $project = (array) $project;
            $leaders = array();
            $members = array();
            foreach ($project['attributes'] as $attribut => $v) {
                $project[$attribut] = $v;
            }
            unset($project['attributes']);

            $id = $project['ID'];
            $imgs = self::get_project_images($project['ID']);
            $proj_details = array();

            switch ($this->sc_lang) {
                case 'en':
                    $title = ($project['cftitle_en'] != '') ? $project['cftitle_en'] : $project['cftitle'];
                    break;
                case 'de':
                default:
                    $title = ($project['cftitle'] != '') ? $project['cftitle'] : $project['cftitle_en'];
                    break;
            }
            $descriptionField = self::project_description_field($project, $this->sc_lang);
            $description = ($descriptionField !== '') ? $project[$descriptionField] : '';
            $proj_details['#title#'] = htmlentities($title, ENT_QUOTES);
            $proj_details['#description#'] = strip_tags($description,Tools::$whitelist_tags);

            $proj_details['#type#'] = Tools::getName('projects', $project['project type'], $this->sc_lang);
            $proj_details['#parentprojecttitle#'] = ($this->sc_lang == 'en' && !empty($project['parentprojecttitle_en'])) ? $project['parentprojecttitle_en'] : $project['parentprojecttitle'];
            $leaderIDs = explode(",", $project['relpersidlead']);
            $collIDs = explode(",", $project['relpersidcoll']);
            $persons = $this->get_project_persons($id, $leaderIDs, $collIDs);
            $proj_details['#leaders#'] = array();
            foreach ($persons['leaders'] as $l_id => $l_names) {
                $leaders[] = Tools::get_person_link($l_id, $l_names['firstname'], $l_names['lastname'], $this->cris_project_link, $this->cms, $this->pathPersonenseiteUnivis, $this->univis);
            }
            $proj_details['#leaders#'] = implode(', ', $leaders);
            $proj_details['#members#'] = array();
            foreach ($persons['members'] as $m_id => $m_names) {
                $members[] = Tools::get_person_link($m_id, $m_names['firstname'], $m_names['lastname'], $this->cris_project_link, $this->cms, $this->pathPersonenseiteUnivis, $this->univis);
            }
            $proj_details['#members#'] = implode(', ', $members);
            $start = $project['cfstartdate'];
            $proj_details['#start#'] = date_i18n(get_option('date_format'), strtotime($start));
            $end = $project['cfenddate'];
            $proj_details['#end#'] = (!empty($end) ? date_i18n(get_option('date_format'), strtotime($end)) : '');
            $proj_details['#extend#'] = (!empty($project['extension date'])) ? date_i18n(get_option('date_format'), strtotime($project['extension date'])) : '';
            $funding = $this->get_project_funding($id);
            $proj_details['#funding#'] = implode(', ', $funding);
            $proj_details['#url#'] = $project['cfuri'];
            $proj_details['#acronym#'] = $project['cfacro'];
            $proj_details['#publications#'] = $this->get_project_publications($id, $param);
            $proj_details['#image1#'] = '';
            if (count($imgs)) {
                $i = 1;
                foreach ($imgs as $img) {
                    if (isset($img->attributes['png180']) && mb_strlen($img->attributes['png180']) > 30) {
                        $proj_details["#image$i#"] = "<div class=\"cris-image\">";
                        $proj_details["#image$i#"] .= "<p><img alt=\"" . $img->attributes['description'] . "\" src=\"data:image/PNG;base64," . $img->attributes['png180'] . "\" width=\"180\" height=\"180\"><br />"
                                . "<span class=\"wp-caption-text\">" . (($img->attributes['description'] != '') ? $img->attributes['description'] : "") . "</span></p>";
                        $proj_details["#image$i#"] .= "</div>";
                    }
                    $i++;
                }
            }
            $projlist .= strtr($custom_text, $proj_details);
        }
        $projlist .= "</div>";
        return $projlist;
    }
    //  End::make_custom_single

    /**
     * Name : make_custom_list
     *
     * Use: format the customize Project attributes in html
     *
     * Returns: project array in html format
     *
     * Start::make_custom_list
     */
    private function make_custom_list($projects, $custom_text, $param = array()): string
    {
        $projlist = "<ul class=\"cris-projects\">";

        foreach ($projects as $project) {
            $project = (array) $project;
            foreach ($project['attributes'] as $attribut => $v) {
                $project[$attribut] = $v;
            }
            unset($project['attributes']);

            $id = $project['ID'];
            $imgs = self::get_project_images($project['ID']);

            $proj_details = array();
            switch ($this->sc_lang) {
                case 'en':
                    $title = ($project['cftitle_en'] != '') ? $project['cftitle_en'] : $project['cftitle'];
                    $description = ($project['cfabstr_en'] != '') ? $project['cfabstr_en'] : $project['cfabstr'];
                    break;
                case 'de':
                default:
                    $title = ($project['cftitle'] != '') ? $project['cftitle'] : $project['cftitle_en'];
                    $description = ($project['cfabstr'] != '') ? $project['cfabstr'] : $project['cfabstr_en'];
                    break;
            }
            $proj_details['#title#'] = htmlentities($title, ENT_QUOTES);
            $proj_details['#description#'] = strip_tags($description,Tools::$whitelist_tags);
            $proj_details['#type#'] = Tools::getName('projects', $project['project type'], $this->sc_lang);
            $proj_details['#parentprojecttitle#'] = ($this->sc_lang == 'en' && !empty($project['parentprojecttitle_en'])) ? $project['parentprojecttitle_en'] : $project['parentprojecttitle'];
            $start = $project['cfstartdate'];
            $proj_details['#start#'] = date_i18n(get_option('date_format'), strtotime($start));
            $end = $project['cfenddate'];
            $proj_details['#end#'] = (!empty($end) ? date_i18n(get_option('date_format'), strtotime($end)) : '');
            $proj_details['#extend#'] = (!empty($project['extension date'])) ? date_i18n(get_option('date_format'), strtotime($project['extension date'])) : '';
            $funding = $this->get_project_funding($id);
            $proj_details['#funding#'] = implode(', ', $funding);
            $proj_details['#url#'] = $project['cfuri'];
            $proj_details['#acronym#'] = $project['cfacro'];
            $description = ($this->sc_lang == 'en' && !empty($project['cfabstr_en'])) ? $project['cfabstr_en'] : $project['cfabstr'];
            $proj_details['#image1#'] = '';
            if (count($imgs)) {
                $i = 1;
                foreach ($imgs as $img) {
                    $proj_details["#image$i#"] = "<div class=\"cris-image\">";
                    if (isset($img->attributes['png180']) && mb_strlen($img->attributes['png180']) > 30) {
                        $proj_details["#image$i#"] .= "<p><img alt=\"" . $img->attributes['description'] . "\" src=\"data:image/PNG;base64," . $img->attributes['png180'] . "\" width=\"180\" height=\"180\"><br />"
                                . "<span class=\"wp-caption-text\">" . (($img->attributes['description'] != '') ? $img->attributes['description'] : "") . "</span></p>";
                        $proj_details["#image$i#"] .= "</div>";
                    }
                    $i++;
                }
            }

            $projlist .= "<li>";
            $projlist .= strtr($custom_text, $proj_details);
            $projlist .= "</li>";
        }
        $projlist .= "</ul>";
        return $projlist;
    }

    //  End::make_custom_list

    /**
     * Name : make_single
     *
     * Use: format the single Project attributes in html
     *
     * Returns: project array in html format
     *
     * Start::make_single
     */
    private function make_single($projects, $param = array(),$externalPartnerArray=array()): string
    {
        $projlist = "<div class=\"cris-projects\">";

        

        foreach ($projects as $project) {
            $project = (array) $project;
            foreach ($project['attributes'] as $attribut => $v) {
                $project[$attribut] = $v;
            }
            unset($project['attributes']);

            $id = $project['ID'];
            switch ($this->sc_lang) {
                case 'en':
                    $title = ($project['cftitle_en'] != '') ? $project['cftitle_en'] : $project['cftitle'];
                    break;
                case 'de':
                default:
                    $title = ($project['cftitle'] != '') ? $project['cftitle'] : $project['cftitle_en'];
                    break;
            }
            $title = htmlentities($title, ENT_QUOTES);
            $descriptionField = self::project_description_field($project, $this->sc_lang);
            $description = ($descriptionField !== '') ? $project[$descriptionField] : '';
            $description = str_replace(["\n", "\t", "\r"], '', $description);
            $description = strip_tags($description,Tools::$whitelist_tags);
            $type = Tools::getName('projects', $project['project type'], $this->sc_lang);
            $imgs = self::get_project_images($project['ID']);
            $acronym = $project['cfacro'];

            if (count($imgs)) {
                $projlist .= "<div class=\"cris-image\">";
                foreach ($imgs as $img) {
                    if (isset($img->attributes['png180']) && mb_strlen($img->attributes['png180']) > 30) {
                        $projlist .= "<p><img alt=\"" . $img->attributes['description'] . "\" src=\"data:image/PNG;base64," . $img->attributes['png180'] . "\" width=\"180\" height=\"180\"><br />"
                                . "<span class=\"wp-caption-text\">" . (($img->attributes['description'] != '') ? $img->attributes['description'] : "") . "</span></p>";
                    }
                }
                $projlist .= "</div>";
            }

            if (!in_array('title', $param['hide'])) {
                $projlist .= "<h3>" . ((!empty($acronym) && !in_array('acrotitle', $param['hide'])) ? $acronym . ": " : "") . $title . "</h3>";
            }

            if (!empty($type)) {
                $projlist .= "<p class=\"project-type\">(" . $type . ")</p>";
            }

            if (!in_array('details', $param['hide'])) {
                $parentprojecttitle = ($this->sc_lang == 'en' && !empty($project['parentprojecttitle_en'])) ? $project['parentprojecttitle_en'] : $project['parentprojecttitle'];
                $leaderIDs = explode(",", $project['relpersidlead']);
                $collIDs = explode(",", $project['relpersidcoll']);
                $persons = $this->get_project_persons($id, $leaderIDs, $collIDs);
                $leaders = array();
                foreach ($persons['leaders'] as $l_id => $l_names) {
                    $leaders[] = Tools::get_person_link($l_id, $l_names['firstname'], $l_names['lastname'], $this->cris_project_link, $this->cms, $this->pathPersonenseiteUnivis, $this->univis);
                }
                $members = array();
                foreach ($persons['members'] as $m_id => $m_names) {
                    $members[] = Tools::get_person_link($m_id, $m_names['firstname'], $m_names['lastname'], $this->cris_project_link, $this->cms, $this->pathPersonenseiteUnivis, $this->univis);
                }
                $start = $project['cfstartdate'];
                $start = date_i18n(get_option('date_format'), strtotime($start));
                
                $end = (!empty($project['cfenddate'])) ? date_i18n(get_option('date_format'), strtotime($project['cfenddate'])) : '';
                $extend = (!empty($project['extension date'])) ? date_i18n(get_option('date_format'), strtotime($project['extension date'])) : '';
                
                $funding = $this->get_project_funding($id);
                $url = $project['cfuri'];

                $projlist .= "<p class=\"project-details\">";
                if (!empty($parentprojecttitle)) {
                    $projlist .= "<strong>" . Tools::label('Titel des Gesamtprojektes', $this->sc_lang) . ': </strong>' . $parentprojecttitle;
                }
                if (!empty($leaders) && !in_array('leaders', $param['hide'])) {
                    $projlist .= "<br /><strong>" . Tools::label('Projektleitung', $this->sc_lang) . ': </strong>';
                    $projlist .= implode(', ', $leaders);
                }
                if (!empty($members) && !in_array('members', $param['hide'])) {
                    $projlist .= "<br /><strong>" . Tools::label('Projektbeteiligte', $this->sc_lang) . ': </strong>';
                    $projlist .= implode(', ', $members);
                }
                if (!empty($start) && !in_array('start', $param['hide'])) {
                    $projlist .= "<br /><strong>" . Tools::label('Projektstart', $this->sc_lang) . ': </strong>' . $start;
                }
                if (!empty($end) && !in_array('end', $param['hide'])) {
                    $projlist .= "<br /><strong>" . Tools::label('Projektende', $this->sc_lang) . ': </strong>' . $end;
                }
                if (!empty($extend) && !in_array('extend', $param['hide'])) {
                    $projlist .= "<br /><strong>" . Tools::label('Laufzeitverlängerung bis', $this->sc_lang) . ': </strong>' . $extend;
                }
                if (!empty($acronym)  && !in_array('acro', $param['hide'])) {
                    $projlist .= "<br /><strong>" . Tools::label('Akronym', $this->sc_lang) . ": </strong>" . $acronym;
                }
                if (!empty($funding) && !in_array('funding', $param['hide'])) {
                    $projlist .= "<br /><strong>" . Tools::label('Mittelgeber', $this->sc_lang) . ': </strong>';
                    $projlist .= implode(', ', $funding);
                }
                if (!empty($url) && !in_array('url', $param['hide'])) {
                    $projlist .= "<br /><strong>" . Tools::label('URL', $this->sc_lang) . ": </strong><a href=\"" . $url . "\">" . $url . "</a>";
                }
                $projlist .= "</p>";
            }

            if (!in_array('abstract', $param['hide'])) {
                if ($description) {
                    $descriptionLabel = str_starts_with($descriptionField, 'kurzbeschreibung') ? 'Kurzbeschreibung' : 'Abstract';
                    $projlist .= "<h4>" . Tools::label($descriptionLabel, $this->sc_lang) . ": </h4>" . "<p class=\"project-description\">" . $description . '</p>';
                }
            }

             if (!in_array('externalpartners', $param['hide'])) {

                $externalPartneName=Tools::get_external_project_partner_name($externalPartnerArray);

                if (!empty($externalPartneName)) {
                    $projlist .= "<h3>" . Tools::label('Externe Partner', $this->sc_lang) . ": </h3>";
                    $projlist .= "<ul>";
                    foreach ($externalPartneName as $partnerName) {
                        $projlist .= "<li>";
                        $projlist .= $partnerName;
                        $projlist .= "</li>";
                    }
                    $projlist .= "</ul>";
                }
            } 

            if (!in_array('publications', $param['hide'])) {
                $publications = $this->get_project_publications($id, $param);
                if (!empty($publications) && $publications!='') {
                    if (!empty($publications) && trim(wp_strip_all_tags($publications)) !== '') {
                        $projlist  .= "<h4>" . Tools::label('Publikationen', $this->sc_lang) . ": </h4>" . $publications;

                    }
                }
            }
        }
        $projlist .= "</div>";
        return $projlist;
    }
    //  End::make_single

    /*
     * The attribute a project detail page takes its description from: the
     * Abstract, and only when CRIS holds no Abstract at all the
     * Kurzbeschreibung. Both fields are language specific, so each is read in
     * the language of the block first and in the other language second. The
     * attribute is returned rather than its value because the section is
     * labelled after the field it came from; an empty string means the project
     * carries neither.
     */
    public static function project_description_field(array $project, string $lang = 'de'): string
    {
        $suffixes = ($lang == 'en') ? array('_en', '') : array('', '_en');
        foreach (array('cfabstr', 'kurzbeschreibung') as $field) {
            foreach ($suffixes as $suffix) {
                if (trim((string) ($project[$field . $suffix] ?? '')) !== '') {
                    return $field . $suffix;
                }
            }
        }
        return '';
    }

    /**
     * Name : make_list
     *
     * Use: format all Projects attributes in html
     *
     * Returns: projects array in html format
     *
     * Start::make_list
     */
    private function make_list($projects, $hide = array(), $showtype = 1, $pubProj = 0): array|string
    {   
        global $post;
        $projlist = "<ul class=\"cris-projects\">";

        foreach ($projects as $project) {
            $project = (array) $project;
            foreach ($project['attributes'] as $attribut => $v) {
                $project[$attribut] = $v;
            }
            unset($project['attributes']);

            $id = $project['ID'];
            switch ($this->sc_lang) {
                case 'en':
                    $title = ($project['cftitle_en'] != '') ? $project['cftitle_en'] : $project['cftitle'];
                    $description = ($project['cfabstr_en'] != '') ? $project['cfabstr_en'] : $project['cfabstr'];
                    break;
                case 'de':
                default:
                    $title = ($project['cftitle'] != '') ? $project['cftitle'] : $project['cftitle_en'];
                    $description = ($project['cfabstr'] != '') ? $project['cfabstr'] : $project['cfabstr_en'];
                    break;
            }
            $title = htmlentities($title, ENT_QUOTES);
            $description = str_replace(["\n", "\t", "\r"], '', $description);
            $description = strip_tags($description,Tools::$whitelist_tags);
            $type = Tools::getName('projects', $project['project type'], $this->sc_lang);
            $acronym = $project['cfacro'];

            $projlist .= "<li>";
            $projlist .= "<h3 class=\"project-title\">" . ((!empty($acronym) && !in_array('acrotitle', $hide)) ? $acronym . ": " : "") . $title . "</h3>";

            if (!empty($type) && $showtype == 1) {
                $projlist .= "<br />(" . $type . ")";
            }

            if (!in_array('details', $hide)) {
                $parentprojecttitle = ($this->sc_lang == 'en' && !empty($project['parentprojecttitle_en'])) ? $project['parentprojecttitle_en'] : $project['parentprojecttitle'];
                $start = $project['cfstartdate'];
                if (!in_array('end', $hide)) {
                    $end = (!empty($project['extension date'])) ? $project['extension date'] : ((!empty($project['cfenddate'])) ? $project['cfenddate'] : '');
                } else {
                    $end = '';
                }
                $date = Tools::make_date($start, $end, $this->sc_lang);
                $funding = $this->get_project_funding($id);
                $url = $project['cfuri'];

                  $leaderIDs = explode(",", $project['relpersidlead']);
                  $leaderArray = $this->get_project_leaders($id, $leaderIDs);
                  $leaders = array();
                  foreach ($leaderArray as $l_id => $l_names) {
                  $leaders[] = Tools::get_person_link($l_id, $l_names['firstname'], $l_names['lastname'], $this->cris_project_link, $this->cms, $this->pathPersonenseiteUnivis, $this->univis);
                  }
                
                $projlist .= "<div class=\"project-details\">";
                if (!empty($parentprojecttitle)) {
                    $projlist .= "<strong>" . Tools::label('Titel des Gesamtprojektes', $this->sc_lang) . ': </strong>' . $parentprojecttitle . '<br />';
                }
                if (isset($leaders) && !empty($leaders)) {
                    $projlist .= "<strong>" . Tools::label('Projektleitung', $this->sc_lang) . ': </strong>';
                    $projlist .= implode(', ', $leaders) . '<br />';
                }
                if (!empty($date)) {
                    $projlist .= "<strong>" . Tools::label('Laufzeit', $this->sc_lang) . ': </strong>' . $date . '<br />';
                }
                if (!in_array('acro', $hide)) {
                if (!empty($acronym)) {
                    $projlist .= "<strong>" . Tools::label('Akronym', $this->sc_lang) . ": </strong>" . $acronym . '<br />';
                }
                }
                if (!empty($funding)) {
                    $projlist .= "<strong>" . Tools::label('Mittelgeber', $this->sc_lang) . ': </strong>';
                    $projlist .= implode(', ', $funding) . '<br />';
                }
                if (!empty($url)) {
                    $projlist .= "<strong>" . Tools::label('URL', $this->sc_lang) . ": </strong><a href=\"" . $url . "\">" . $url . "</a>";
                }
                $projlist .= "</div>";
            }

            if (!in_array('abstract', $hide) && !empty($description)) {
                $projlist .= "<div>"
                        . "<div class=\"abstract-title\"><a title=\"" . Tools::label('Abstract anzeigen', $this->sc_lang) . "\">" . Tools::label('Abstract', $this->sc_lang) . "</a> </div>"
                        . "<div class=\"abstract\">" . $description . '</div>'
                        . '</div>';
            }
            if (!in_array('link', $hide) && !empty($id)) {
                $link = Tools::get_item_url("projects", $title, $id, $post->ID, $this->sc_lang);
                $projlist .= "<div>" . " &#8594;<a href=\"" . $link . "\">" . Tools::label('Mehr Informationen', $this->sc_lang) . "</a> </div>";
            }
            $projlist .= "</li>";
            if ($pubProj == 1) {
                $titlesArray[] = $title;
                $linksArray[] = "<a href=\"" . $link . "\">" . $title . "</a>";
            }
        }
        $projlist .= "</ul>";

        if ($pubProj == 1) {
            $output['title'] = implode('<br />', $titlesArray);
            $output['link'] = implode('<br />', $linksArray);
            return $output;
        }

        return $projlist;
    }

    //  End::make_list

    /*
     * Render a project accordion for a caller outside this class, optionally
     * annotated with SDG tags. Keeps the accordion markup in one place instead
     * of duplicating it per consumer.
     *
     * $sdgTags is keyed by project ID; each entry is a list of
     * ['code' => ..., 'name' => ..., 'url' => ...].
     */
    public function projectAccordion($projects, $hide = array(), $sdgTags = array(), $hstart = 2): string
    {
        return $this->make_accordion($projects, $hide, 1, $sdgTags, $hstart);
    }

    private function make_accordion($projects, $hide = array(), $showtype = 1, $sdgTags = array(), $hstart = 2)
    {
        global $post;
        $lang_key = ($this->sc_lang == 'en') ? '_en' : '';
        $projlist = '[accordion hstart="' . absint($hstart) . '"]';
        foreach ($projects as $project) {
            $project = (array) $project;
            foreach ($project['attributes'] as $attribut => $v) {
                $project[$attribut] = $v;
            }
            unset($project['attributes']);

            $id = $project['ID'];
            $acronym = $project['cfacro'];
            switch ($this->sc_lang) {
                case 'en':
                    $title = ($project['cftitle_en'] != '') ? $project['cftitle_en'] : $project['cftitle'];
                    $description = ($project['cfabstr_en'] != '') ? $project['cfabstr_en'] : $project['cfabstr'];
                    break;
                case 'de':
                default:
                    $title = ($project['cftitle'] != '') ? $project['cftitle'] : $project['cftitle_en'];
                    $description = ($project['cfabstr'] != '') ? $project['cfabstr'] : $project['cfabstr_en'];
                    break;
            }
            $title_clean = preg_replace('/[\r\n]+/', ' ', $title);
            $title_shortcode = str_replace(
                                    ['[', ']', "'"],
                                    ['(', ')', '’'],
                                    $title_clean
                                );
            $description = str_replace(["\n", "\t", "\r"], '', $description);
            if (!empty($project['kurzbeschreibung' . $lang_key])) {
                $description = $project['kurzbeschreibung' . $lang_key];
            }
            // @codingStandardsIgnoreLine
            $description = strip_tags($description,Tools::$whitelist_tags);
            if (mb_strlen($description) > 500) {
                $description = wp_html_excerpt($description, 500, '…');
            }
            $description = str_replace(['[', ']'], ['&#91;', '&#93;'], $description);
            

            $type = Tools::getName('projects', $project['project type'], $this->sc_lang);


            $projlist .= "[accordion-item title='" .
                ((!empty($acronym) && !in_array('acrotitle', $hide)) ? $acronym . ": " : "")
                . $title_shortcode . "']";

            if (!empty($sdgTags[$id])) {
                $projlist .= $this->render_sdg_tags($sdgTags[$id]);
            }

            if (!in_array('date', $hide)) {            
            $start = $project['cfstartdate'];
            if (!in_array('end', $hide)) {
                $end = (!empty($project['extension date'])) ? $project['extension date'] : ((!empty($project['cfenddate'])) ? $project['cfenddate'] : '');
            } else {
                $end = '';
            }
            $date = Tools::make_date($start, $end, $this->sc_lang);
            if (!empty($date)) {
                $projlist .= "<strong>" . Tools::label('Laufzeit', $this->sc_lang) . ': </strong>' . $date . '<br />';
            }
            
            }
            if (!in_array('funding', $hide)) {
            $funding = $this->get_project_funding($id);
            if (!empty($funding)) {
                $projlist .= "<strong>" . Tools::label('Mittelgeber', $this->sc_lang) . ': </strong>';
                $projlist .= implode(', ', $funding) . '<br />';
            }
            }
            if (!in_array('acro', $hide)) {
            if (!empty($acronym)) {
                $projlist .= "<strong>" . Tools::label('Akronym', $this->sc_lang) . ": </strong>" . $acronym . '<br />';
            }
            }

            if (!in_array('leader', $hide) || !in_array('card', $hide)) {
                  $leaderIDs = explode(",", $project['relpersidlead']);
                  $leaderArray = $this->get_project_leaders($id, $leaderIDs);
                  $leaders = array();
                  $learde_kontakt_card = '';
                  foreach ($leaderArray as $l_id => $l_names) {
                  $leaders[] = Tools::get_person_link($l_id, $l_names['firstname'], $l_names['lastname'], $this->cris_project_link, $this->cms, $this->pathPersonenseiteUnivis, $this->univis);
                  $fcid = Tools::person_exists($this->cms, $l_names['firstname'], $l_names['lastname'],$this->univis);
                  if (!empty($fcid)) {
                    if (empty($learde_kontakt_card)) {
                        $learde_kontakt_card = '<div class="person-card">';
                    }
                    $shortcode = '[kontakt id="'.$fcid.'"  format="card" class="card-xsmall shrink-contact"]';
                    $learde_kontakt_card .= $shortcode;
                  }
                
                  }
                  if (!empty($learde_kontakt_card)) {
                    $learde_kontakt_card .= '</div>';
                }

                  if (!empty($leaders) && !in_array('leader', $hide)) {
                    $projlist .= "<strong>" . Tools::label('Projektleitung', $this->sc_lang) . ': </strong>';
                    $projlist .= implode(', ', $leaders) . '<br />';   
                }
                if (!empty($learde_kontakt_card) && !in_array('card', $hide)) {
                        $projlist .= $learde_kontakt_card. '<br />';
                    }
            }
            
            if (!in_array('abstract', $hide) && !empty($description)) {
                $projlist .= "<p class=\"abstract\">" . $description . '</p>';
            }
            if (!in_array('link', $hide) && !empty($id)) {
                $link = Tools::get_item_url("projects", $title, $id, $post->ID, $this->sc_lang);
                $projlist .= "<p>" . "&#8594; <a href=\"" . $link . "\">" . Tools::label('Mehr Informationen', $this->sc_lang) . "</a> </p>";
            }
            
            $projlist .= "[/accordion-item]";
        }
        $projlist .= "[/accordion]";
        return do_shortcode($projlist);
    }

    /*
     * SDG tags for a single project. Code and name form the visible label, as
     * in the heading of the sustainability component, and link to the goal's
     * page on the central FAU site. Several tags are separated by commas, which
     * keeps them apart once the names wrap across lines.
     */
    private function render_sdg_tags($tags): string
    {
        $items = array();
        foreach ($tags as $tag) {
            $code = isset($tag['code']) ? trim((string) $tag['code']) : '';
            if ($code === '') {
                continue;
            }
            $name = isset($tag['name']) ? trim((string) $tag['name']) : '';
            $url = isset($tag['url']) ? (string) $tag['url'] : '';

            $label = esc_html($code) . ($name !== '' ? ' &ndash; ' . esc_html($name) : '');
            $items[] = $url !== ''
                ? '<a class="cris-sdg-tag" href="' . esc_url($url) . '">' . $label . '</a>'
                : '<span class="cris-sdg-tag">' . $label . '</span>';
        }

        if (!count($items)) {
            return '';
        }

        return '<p class="cris-sdg-tags">' . implode(', ', $items) . '</p>';
    }

    function my_plugin_inline_css() {
        echo '<style>
        .person-card {
            justify-content: flex-start !important;
        }
        </style>';
    }
    public function fieldProj($field,$param=array(), $return = 'list', $seed = false)
    {

        $ws = new CRIS_projects($this->sc_lang);
        if ($seed) {
            $ws->disable_cache();
        }
        try {
            $projArray = $ws->by_field($field);
        } catch (\Throwable $ex) {
            $this->fetchError = new \WP_Error(
                'cris-projects-fetch-failed',
                Tools::label('CRIS-Anfrage fehlgeschlagen.', $this->sc_lang)
            );
            $projArray = array();
        }
        if (!count($projArray)) {
            return $return == 'array'
                ? array()
                : Tools::no_data_message($this->fetchError, 'Es wurden leider keine Projekte gefunden.', $this->sc_lang);
        }

        if ($return == 'array') {
            return $projArray;
        }

        // sortiere nach Erscheinungsdatum
        $firstItem = reset($projArray);
        if ($firstItem && isset($firstItem->attributes['relation right seq'])) {
            //if (array_key_exists('relation right seq', reset($projArray)->attributes)) {
            $sortby = 'relation right seq';
            $orderby = $sortby;
        } else {
            $sortby = null;
            $orderby = __('O.A.', 'fau-cris');
        }
        $formatter = new Formatter(null, null, $sortby, SORT_ASC);
        $res = $formatter->execute($projArray);
        $projList = $res[$orderby] ?? [];


        if ($param['projects_status'] !== '' || $param['projects_start'] !== ''){
            $projList=Tools::field_project_status_filter($projList,$param['projects_status'],$param['projects_start']);
        }

        if (in_array($param['projects_orderby'] ?? '', ['acro_asc', 'acro_desc'], true)) {
            $projList = Tools::sort_projects_by_acronym($projList, $param['projects_orderby']);
        }

        if ($this->cms == 'wp' && shortcode_exists('collapsibles')) {
            $output = $this->make_accordion($projList,$hide=$param['projects_hide']);
        } else {
            $output = $this->make_list($projList,$hide=$param['projects_hide']);
        }
        return $output;
    }

    public function fieldPersons($field,$param=array())
    {
        $ws = new CRIS_projects($this->sc_lang);
        try {
            $projArray = $ws->by_field($field);
        } catch (\Throwable $ex) {
            $this->fetchError = new \WP_Error(
                'cris-projects-fetch-failed',
                Tools::label('CRIS-Anfrage fehlgeschlagen.', $this->sc_lang)
            );
            $projArray = array();
        }
        if (!count($projArray)) {
            return Tools::no_data_message($this->fetchError, 'Es wurden leider keine Projekte gefunden.', $this->sc_lang);
        }

        if ($param['projects_status'] !== '' || $param['projects_start'] !== ''){
            $projArray=Tools::field_project_status_filter($projArray,$param['projects_status'],$param['projects_start']);
        }

        $persList = array();
        foreach ($projArray as $project) {
            $project = (array) $project;
            foreach ($project['attributes'] as $attribut => $v) {
                $project[$attribut] = $v;
            }
            unset($project['attributes']);
            $leaderIDs = explode(",", $project['relpersidlead']);
            $collIDs = explode(",", $project['relpersidcoll']);
            $persons[$project['ID']] = $this->get_project_persons($project['ID'], $leaderIDs, $collIDs);
            foreach ($persons as $project) {
                foreach ($project as $type => $person) {
                    foreach ($person as $id => $details) {
                        $persList[$id] = $details;
                    }
                }
            }
        }

        $seen = []; // External array to track seen names

         $persList = array_filter($persList, function($person) use (&$seen) {
         $name_key = $person['lastname'] . '_' . $person['firstname'];
            if (!in_array($name_key, $seen)) {
                $seen[] = $name_key; // Mark as seen
                return true; // Keep in the array
            }
            return false; // Remove from the array
                });   
        return $persList;
    }

    public function get_project_leaders($project, $leadIDs): array
    {
        $leaders = array();
        $leadersString = Dicts::$base_uri . "getrelated/Project/" . $project . "/proj_has_card";
        $leadersXml = Tools::XML2obj($leadersString);
        if (!is_wp_error($leadersXml) && !empty($leadersXml->infoObject)) {
            $i = 0;
            foreach ($leadersXml->infoObject as $person) {
                foreach ($person->attribute as $persAttribut) {
                    if ($persAttribut['name'] == 'lastName') {
                        $leaders[$i]['lastname'] = (string) $persAttribut->data;
                    }
                    if ($persAttribut['name'] == 'firstName') {
                        $leaders[$i]['firstname'] = (string) $persAttribut->data;
                    }
                }
                foreach ($person->relation as $persRel) {
                    foreach ($persRel->attribute as $persRelAttribute) {
                        if ($persRelAttribute['name'] == 'Right seq') {
                            $leaders[$i]['order'] = (string) $persRelAttribute->data;
                        }
                    }
                }
                $i++;
            }
        }
        usort($leaders, function ($a, $b) {
            return $a['order'] <=> $b['order'];
        });
        if (count($leadIDs) == count($leaders)) {
            $leaders = array_combine($leadIDs, $leaders);
        } else {
            $leaders = $leaders;
        }
        return $leaders;
    }

    public function get_project_members($project, $collIDs): array
    {
        $members = array();
        $membersString = Dicts::$base_uri . "getrelated/Project/" . $project . "/proj_has_col_card";
        $membersXml = Tools::XML2obj($membersString);
        if (!is_wp_error($membersXml) && !empty($membersXml->infoObject)) {
            $i = 0;
            foreach ($membersXml->infoObject as $person) {
                foreach ($person->attribute as $persAttribut) {
                    if ($persAttribut['name'] == 'lastName') {
                        $members[$i]['lastname'] = (string) $persAttribut->data;
                    }
                    if ($persAttribut['name'] == 'firstName') {
                        $members[$i]['firstname'] = (string) $persAttribut->data;
                    }
                }
                foreach ($person->relation as $persRel) {
                    foreach ($persRel->attribute as $persRelAttribute) {
                        if ($persRelAttribute['name'] == 'Right seq') {
                            $members[$i]['order'] = (string) $persRelAttribute->data;
                        }
                    }
                }
                $i++;
            }
            usort($members, function ($a, $b) {
                return $a['order'] <=> $b['order'];
            });
        }
        if (count($collIDs) == count($members)) {
            $members = array_combine($collIDs, $members);
        }
        return $members;
    }

    public function get_project_persons($project, $leadIDs, $collIDs): array
    {
        $persons = array();

        $persons['leaders'] = $this->get_project_leaders($project, $leadIDs);
        $persons['members'] = $this->get_project_members($project, $collIDs);

        return $persons;
    }

    private function get_project_funding($project): array
    {
        $funding = array();
        $fundingString = Dicts::$base_uri . "getrelated/Project/" . $project . "/proj_has_fund";
        $fundingXml = Tools::XML2obj($fundingString);
        if (!is_wp_error($fundingXml) && !empty($fundingXml->infoObject)) {
            foreach ($fundingXml->infoObject as $fund) {
                $_v = (string) $fund['id'];
                foreach ($fund->attribute as $fundAttribut) {
                    if ($fundAttribut['name'] == 'Name') {
                        $funding[$_v] = (string) $fundAttribut->data;
                    }
                }
            }
        }
        return $funding;
    }

    private function get_project_publications($project = null, $param = array()): string
    {

        $liste = new Publikationen('project', $project);
        $args = array();
        foreach ($param as $_k => $_v) {
            if (substr($_k, 0, 13) == 'publications_') {
                $args[substr($_k, 13)] = $_v;
            }
        }
        //      $args['sc_type'] = 'default';
        //      $args['quotation'] = $param['quotation'];
        //      $args['display_language'] = $param['display_language'];
        //        $args['showimage'] = $param['showimage'];
        //        $args['image_align'] = $param['image_align'];
        //        $args['image_position'] = $param['image_position'];
        $param['format'] = $param['publications_format'];
        $param['sc_type'] = 'default';
        if ($param['publications_orderby'] == 'year') {
            return $liste->pubNachJahr($param, $param['project'], '', false, $param['project']);
        }
        if ($param['publications_orderby'] == 'type') {
            return $liste->pubNachTyp($param, $param['project'], '', false, $param['project']);
        }
        return $liste->projectPub($param);
    }

    private function get_project_images($project): array
    {
        $images = array();
        $imgString = Dicts::$base_uri . "getrelated/project/" . $project . "/PROJ_has_PICT";
        $imgXml = Tools::XML2obj($imgString);

        if (!is_wp_error($imgXml) && isset($imgXml['size']) && $imgXml['size'] != 0) {
            foreach ($imgXml as $img) {
                $_i = new CRIS_project_image($img);
                $images[$_i->ID] = $_i;
            }
        }
        return $images;
    }
}

class CRIS_projects extends Webservice
{
    /*
     * projects requests
     */

    public function by_orga_id($orgaID = null, &$filter = null): array|\WP_Error
    {
        if ($orgaID === null || $orgaID === "0") {
            return new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder des Projektes an.', $this->lang)
            );
        }

        if (!is_array($orgaID)) {
            $orgaID = array($orgaID);
        }

        $requests = array();
        foreach ($orgaID as $_o) {
            $requests[] = sprintf("getautorelated/Organisation/%d/ORGA_2_PROJ_1", $_o);
            $requests[] = sprintf("getrelated/Organisation/%d/PROJ_has_ORGA", $_o);
        }
        return $this->retrieve($requests, $filter);
    }

    public function by_pers_id($persID = null, &$filter = null, $role = 'all'): array|\WP_Error
    {
        if ($persID === null || $persID === "0") {
            return new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder des Projektes an.', $this->lang)
            );
        }

        if (!is_array($persID)) {
            $persID = array($persID);
        }

        $requests = array();
        foreach ($persID as $_p) {
            if ($role == 'leader') {
                $requests[] = sprintf('getautorelated/Person/%s/PERS_2_PROJ_1', $_p);
            } elseif ($role == 'member') {
                $requests[] = sprintf('getautorelated/Person/%s/PERS_2_PROJ_2', $_p);
            } else {
                $requests[] = sprintf('getautorelated/Person/%s/PERS_2_PROJ_1', $_p);
                $requests[] = sprintf('getautorelated/Person/%s/PERS_2_PROJ_2', $_p);
            }
        }
        return $this->retrieve($requests, $filter);
    }

    public function by_id($projID = null): array|\WP_Error
    {
        if ($projID === null || $projID === "0") {
            return new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder des Projektes an.', $this->lang)
            );
        }

        if (!is_array($projID)) {
            $projID = array($projID);
        }

        $requests = array();
        foreach ($projID as $_p) {
            $requests[] = sprintf('get/Project/%d', $_p);
        }
        return $this->retrieve($requests);
    }

    public function by_field($fieldID = null): array
    {
        if ($fieldID === null || $fieldID === "0") {
            return new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder des Projektes an.', $this->lang)
            );
        }
        if (!is_array($fieldID)) {
            $fieldID = array($fieldID);
        }

        $requests = array();
        foreach ($fieldID as $_f) {
            $requests[] = sprintf('getrelated/Forschungsbereich/%d/fobe_has_proj', $_f);
            $requests[] = sprintf('getrelated/Forschungsbereich/%d/fobe_fac_has_proj', $_f);
        }
        return $this->retrieve($requests);
    }

    public function by_pub($pubID = null): array
    {
        if ($pubID === null || $pubID === "0") {
            return new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder des Projektes an.', $this->lang)
            );
        }

        if (!is_array($pubID)) {
            $pubID = array($pubID);
        }

        $requests = array();
        foreach ($pubID as $_f) {
            $requests[] = sprintf('getrelated/Publication/%d/PROJ_has_PUBL', $_f);
        }
        return $this->retrieve($requests);
    }


    public function by_proj_has_eorg($projID = null){

         if ($projID === null || $projID === "0") {
            return new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder des Projektes an.', $this->lang)
            );
        }

        if (!is_array($projID)) {
            $projID = array($projID);
        }

        $requests = array();
        foreach ($projID as $_f) {
            $requests[] = sprintf('getrelated/Project/%d/proj_has_eorg', $_f);
        }
        return $this->retrieve($requests);

    }

    private function retrieve($reqs, &$filter = null): array
    {
        if ($filter !== null && !$filter instanceof Filter) {
            $filter = new Filter($filter);
        }

        $data = array();
        $hadFailure = false;
        foreach ($reqs as $_i) {
            $_data = $this->get($_i, $filter);
            if (is_wp_error($_data)) {
                $hadFailure = true;
                continue;
            }
            $data[] = $_data;
        }

        if (empty($data) && $hadFailure) {
            $this->lastError = $this->lastError ?: new \WP_Error(
                'cris-fetch-failed',
                Tools::label(
                    'Die CRIS-Daten sind momentan nicht verfügbar. Bitte versuchen Sie es später erneut.',
                    $this->lang
                )
            );
        } else {
            $this->lastError = null;
        }

        $projects = array();

        foreach ($data as $_d) {
            foreach ($_d as $project) {
                $a = new CRIS_project($project);
                if ($a->ID) {

                    // Check and handle 'cfstartdate'
                if (isset($a->attributes['cfstartdate']) && !is_null($a->attributes['cfstartdate'])) {
                    $a->attributes['startyear'] = mb_substr($a->attributes['cfstartdate'], 0, 4);
                } else {
                    $a->attributes['startyear'] = ''; // or any default value you prefer
                }

                    // Check and handle 'virtualenddate'
                if (isset($a->attributes['virtualenddate']) && !is_null($a->attributes['virtualenddate'])) {
                    $a->attributes['endyear'] = mb_substr($a->attributes['virtualenddate'], 0, 4);
                } else {
                    $a->attributes['endyear'] = ''; // or any default value you prefer
                }
                
                }
                if ($a->ID && ($filter === null || $filter->evaluate($a))) {
                    $projects[$a->ID] = $a;
                }
            }
        }

        return $projects;
    }
}

class CRIS_project extends CRIS_Entity
{
    /*
     * object for single award
     */

    public function __construct($data)
    {
        parent::__construct($data);
    }
}

class CRIS_project_image extends CRIS_Entity
{
    /*
     * object for single project image
     */

    public function __construct($data)
    {
        parent::__construct($data);

        foreach ($data->relation as $_r) {
            if ($_r['type'] != "PROJ_has_PICT") {
                continue;
            }
            foreach ($_r->attribute as $_a) {
                if ($_a['name'] == 'description') {
                    $this->attributes["description"] = (string) $_a->data;
                }
            }
        }
    }
}
