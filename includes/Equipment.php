<?php
namespace RRZE\Cris;
defined('ABSPATH') || exit;

use RRZE\Cris\Tools;
use RRZE\Cris\Webservice;
use RRZE\Cris\Filter;
use RRZE\Cris\Formatter;
use RRZE\Cris\Publikationen;

class Equipment
{
    private array $options;
    public $output;
    public $pathPersonenseiteUnivis;
    public $orgNr;
    public $suchstring;
    public $univis;
    public $cris_equipment_link;
    public $id;
    public $einheit;
    public $page_lang;
    public $langdiv_open;
    public $sc_lang;
    public $langdiv_close;
    public \WP_Error|null $error = null;
    public ?\WP_Error $fetchError = null;


    public function __construct($einheit = '', $id = '', $page_lang = 'de', $sc_lang = 'de')
    {
        $this->options = (array) FAU_CRIS::get_options();
        $this->pathPersonenseiteUnivis = '/person/';
        $this->orgNr = $this->options['cris_org_nr'];
        $this->suchstring = '';
        $this->univis = null;

        //$this->order = $this->options['cris_equipment_order'];
        $this->cris_equipment_link = $this->options['cris_equipment_link'] ?? 'none';
        if ((!$this->orgNr || $this->orgNr == 0) && $id == '') {
            $this->error = new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder Forschungsaktivität an.', $sc_lang)
            );
        }
        if (in_array($einheit, array("person", "orga", "equipment"))) {
            $this->id = $id;
            $this->einheit = $einheit;
        } else {
            // keine Einheit angegeben -> OrgNr aus Einstellungen verwenden
            $this->id = $this->orgNr;
            $this->einheit = "orga";
        }
        $this->page_lang = $page_lang;
        $this->sc_lang = $sc_lang;
        $this->langdiv_open = '<div class="fau-cris cris">';
        $this->langdiv_close = '</div>';
        if ($sc_lang != $this->page_lang) {
            $this->langdiv_open = '<div class="fau-cris cris" lang="' . esc_attr($sc_lang) . '">';
        }
        //var_dump($this->sc_lang);
        //var_dump($this->page_lang);
    }

	/**
	 * Name : singleEquipment
	 *
	 * Use: make single equipmment array
	 *
	 * Returns: single equipment array
	 *
	 */

    public function singleEquipment($hide = array(), $quotation = '')
    {
        $ws = new CRIS_equipments($this->sc_lang);

        try {
            $equiArray = $ws->by_id($this->id);
        } catch (\Throwable $ex) {
            $this->fetchError = new \WP_Error(
                'cris-equipment-fetch-failed',
                Tools::label('CRIS-Anfrage fehlgeschlagen.', $this->sc_lang)
            );
            $equiArray = array();
        }

        if (!count($equiArray)) {
            $output = Tools::no_data_message($this->fetchError, 'Es wurde leider kein Equipment gefunden.', $this->sc_lang);
            return $output;
        }

        $output = $this->make_single($equiArray, $hide, $quotation, 'alignright', 'div');

        return $this->langdiv_open . $output . $this->langdiv_close;
    }

	/**
	 * Name : customEquipment
	 *
	 * Use: make single equipmment array
	 *
	 * Returns: custom Equipment array
	 *
	 */
    public function customEquipment($content = '', $param = array())
    {
        if ($param['entity'] == 'equipment') {
            $ws = new CRIS_equipments($this->sc_lang);
            //var_dump($ws);
            try {
                $equiArray = $ws->by_id($this->id);
            } catch (\Throwable $ex) {
                $this->fetchError = new \WP_Error(
                    'cris-equipment-fetch-failed',
                    Tools::label('CRIS-Anfrage fehlgeschlagen.', $this->sc_lang)
                );
                $equiArray = array();
            }
        } else {
            $constructionYearStart = (isset($param['constructionyearstart']) && $param['constructionyearstart'] != '') ? $param['constructionyearstart'] : '';
            $constructionYearEnd   = (isset($param['constructionyearend']) && $param['constructionyearend'] != '') ? $param['constructionyearend'] : '';
            $constructionYear      = (isset($param['constructionyear']) && $param['constructionyear'] != '') ? $param['constructionyear'] : '';
            //$limit = (isset($param['limit']) && $param['limit'] != '') ? $param['limit'] : '';
            $manufacturer = (isset($param['manufacturer']) && $param['manufacturer'] != '') ? $param['manufacturer'] : '';
            $location     = (isset($param['location']) && $param['location'] != '') ? $param['location'] : '';
            $hide         = (isset($param['hide']) && !empty($param['hide'])) ? $param['hide'] : array();

            $equiArray = $this->fetch_equipments($manufacturer, $location, $constructionYear, $constructionYearStart, $constructionYearEnd);
        }

        if (!count($equiArray)) {
            $output = Tools::no_data_message($this->fetchError, 'Es wurden leider kein Equipment gefunden.', $this->sc_lang);
            return $output;
        }

        // sortiere nach Erscheinungsdatum
        $order = "cfname";
        $formatter = new Formatter(null, null, $order, SORT_ASC);
        $res = $formatter->execute($equiArray);
        $equiList = $res[$order];

        $output =  $this->make_custom($equiList, $content, $param);

        return $this->langdiv_open . $output . $this->langdiv_close;
    }


	/**
	 * Name : equiListe
	 *
	 * Use: make quipmment list
	 *
	 * Returns: Equipment list
	 *
	 */
    public function equiListe($param = array()): string
    {
        $constructionYearStart = (isset($param['constructionyearstart']) && $param['constructionyearstart'] != '') ? $param['constructionyearstart'] : '';
        $constructionYearEnd = (isset($param['constructionyearend']) && $param['constructionyearend'] != '') ? $param['constructionyearend'] : '';
        $constructionYear = (isset($param['constructionyear']) && $param['constructionyear'] != '') ? $param['constructionyear'] : '';
        //$limit = (isset($param['limit']) && $param['limit'] != '') ? $param['limit'] : '';
        $manufacturer = (isset($param['manufacturer']) && $param['manufacturer'] != '') ? $param['manufacturer'] : '';
        $location = (isset($param['location']) && $param['location'] != '') ? $param['location'] : '';
        $hide = (isset($param['hide']) && !empty($param['hide'])) ? $param['hide'] : array();
        $field = $param['field'] ?? '';
         if(!empty($field)){   
            return $this->field_equipments($param['field'],$param);  
        }   

        $equiArray = $this->fetch_equipments($manufacturer, $location, $constructionYear, $constructionYearStart, $constructionYearEnd);

        if (!count($equiArray)) {
            $output = Tools::no_data_message($this->fetchError, 'Es wurden leider kein Equipment gefunden.', $this->sc_lang);
            return $output;
        }

        // sortiere nach Erscheinungsdatum
        $order = "cfname";
        $formatter = new Formatter(null, null, $order, SORT_ASC);
        $res = $formatter->execute($equiArray);
        $equiList = $res[$order];

        $format = (isset($param['format']) && $param['format'] != '') ? $param['format'] : '';
        $display = $param['display'] ?? 'list';
        $accordion_color = $param['accordion_color'] ?? '';
        $accordion_title = $param['accordion_title'] ?? '';
        
        // If format is accordion and shortcode exists, use accordion display
        if (shortcode_exists('collapsibles') && $format == 'accordion') {
            $display = 'accordion';
        }
        
        $output =  $this->make_list($equiList, $hide, $display, $accordion_color, $accordion_title);

        return $this->langdiv_open . $output . $this->langdiv_close;
    }

    public function equiNachTyp($parameter)
    {
    }

    public function equiNachJahr($parameter)
    {
    }

	/**
	 * Name : make_list
	 *
	 * Use: format the equiment attributes in html
	 *
	 * Returns: html formatted equipment list
	 *
	 */
    private function make_list($equipments, $hide = array(), $display = 'list', $accordion_color = '', $accordion_title = ''): string
    {
        if ($display === 'accordion') {
            return $this->make_accordion_list($equipments, $hide, $accordion_color, $accordion_title);
        }

        // Determine wrapper and item tags based on display mode
        if ($display === 'no-list') {
            $wrapper_open = '<div class="cris-equipments">';
            $wrapper_close = '</div>';
            $item_open = '<div class="cris-equipment">';
            $item_close = '</div>';
        } else {
            $wrapper_open = '<ul class="cris-equipment">';
            $wrapper_close = '</ul>';
            $item_open = '<li>';
            $item_close = '</li>';
        }

        $equilist = $wrapper_open;
        foreach ($equipments as $equipment) {
            $equipment = (array) $equipment;
            foreach ($equipment['attributes'] as $attribut => $v) {
                $equipment[$attribut] = $v;
            }
            unset($equipment['attributes']);

            switch ($this->sc_lang) {
                case 'en':
                    $name = ($equipment['cfname_en'] != '') ? $equipment['cfname_en'] : $equipment['cfname'];
                    break;
                case 'de':
                default:
                    $name = ($equipment['cfname'] != '') ? $equipment['cfname'] : $equipment['cfname_en'];
                    break;
            }
            $name = htmlentities($name, ENT_QUOTES);

            $manufacturer = null;
            $model = null;
            $constructionYear = null;
            $location = null;
            if ($equipment['hersteller'] != '' && !in_array('manufacturer', $hide)) {
                $manufacturer = $equipment['hersteller'];
            }
            if ($equipment['modell'] != '' && !in_array('model', $hide)) {
                $model = $equipment['modell'];
            }
            if ($equipment['baujahr'] != '' && !in_array('constructionYear', $hide)) {
                $constructionYear = $equipment['baujahr'];
            }
            if ($equipment['standort'] != '' && !in_array('location', $hide)) {
                $location = $equipment['standort'];
            }
            //var_dump($manufacturer);
            $equilist .= $item_open;
            if ($display === 'no-list') {
                $equilist .= "<strong>" . $name . "</strong>";
            } else {
                $equilist .= "<span class=\"equipment-name\">" . $name . "</span>";
            }
            if ($manufacturer) {
                $equilist .= '<br />' . $manufacturer;
            }
            if ($model) {
                if ($manufacturer) {
                    $equilist .= ': ';
                } else {
                    $equilist .= '<br />';
                }
                $equilist .= $model;
            }
            if ($constructionYear) {
                $equilist .= ' (' . Tools::label('Bj.', $this->sc_lang) . ' ' . $constructionYear . ')';
            }
            if ($location) {
                $equilist .= '<br />' . Tools::label('Standort', $this->sc_lang) . ': ' . $location;
            }
            $equilist .= $item_close;
            if ($display === 'no-list') {
                $equilist .= '<br />';
            }
        }
        $equilist .= $wrapper_close;

        return $equilist;
    }

	/**
	 * Name : make_single
	 *
	 * Use: format the single equiment attributes in html
	 *
	 * Returns: html formatted single equipment list
	 *
	 */
    private function make_single($equipments, $hide = array(), $quotation = '', $image_align = 'alignright', $display = 'div', $accordion_color = '', $accordion_title = ''): string
    {
        if ($display === 'accordion') {
            return $this->make_accordion_single($equipments, $hide, $accordion_color, $accordion_title);
        }

        // Determine wrapper based on display mode
        if ($display === 'no-list') {
            $wrapper_open = '<div class="cris-equipments">';
            $wrapper_close = '</div>';
            $item_open = '<div class="cris-equipment">';
            $item_close = '</div>';
        } else {
            $wrapper_open = '';
            $wrapper_close = '';
            $item_open = '<div class="cris-equipment">';
            $item_close = '</div>';
        }

        $equilist = $wrapper_open . $item_open;
        foreach ($equipments as $equipment) {
            $equipment = (array) $equipment;
            foreach ($equipment['attributes'] as $attribut => $v) {
                $equipment[$attribut] = $v;
            }
            unset($equipment['attributes']);

            $id = $equipment['ID'];
            switch ($this->sc_lang) {
                case 'en':
                    $name = ($equipment['cfname_en'] != '') ? $equipment['cfname_en'] : $equipment['cfname'];
                    $description = ($equipment['description_en'] != '') ? $equipment['description_en'] : $equipment['description'];
                    break;
                case 'de':
                default:
                    $name = ($equipment['cfname'] != '') ? $equipment['cfname'] : $equipment['cfname_en'];
                    $description = ($equipment['description'] != '') ? $equipment['description'] : $equipment['description_en'];
                    break;
            }
            $name = htmlentities($name, ENT_QUOTES);
            $description = str_replace(["\n", "\t", "\r"], '', $description);
            $description = strip_tags($description, Tools::$whitelist_tags);
            $manufacturer  = $equipment['hersteller'];
            $model = $equipment['modell'];
            $constructionYear = $equipment['baujahr'];
            $location = $equipment['standort'];
            $url = $equipment['url'];
            $year = $equipment['year'];

            if (!in_array('name', (array)$hide)) {
                $equilist .= "<h3>" . $name . "</h3>";
            }

            if (!in_array('image', (array)$hide)) {
                $imgs = self::get_equipment_images($id);
                if (count($imgs)) {
                    $equilist .= "<div class=\"cris-image wp-caption " . $image_align  . "\">";
                    foreach ($imgs as $img) {
                        $img_description = ($img['desc'] != '' ? "<p class=\"wp-caption-text\">" . $img['desc'] . "</p>" : '');
                        if (isset($img['png180']) && mb_strlen($img['png180']) > 30) {
                            $equilist .= "<img alt=\"" . $img_description . "\" src=\"" . $img['png180'] . "\" width=\"\" height=\"\">" . $img_description;
                        }
                    }
                    $equilist .= "</div>";
                }
            }

            if ($description && !in_array('description', (array)$hide)) {
                $equilist .= "<div class=\"equipment-description\">" . $description . '</div>';
            }
            if (!in_array('details', $hide)) {
                $equilist .= "<div class=\"equipment-details\">";
                if (!in_array('manufacturer', (array)$hide) && !empty($manufacturer)) {
                    $equilist .= "<strong>" . Tools::label('Hersteller', $this->sc_lang) . ': </strong>' . $manufacturer;
                }
                if (!in_array('model', (array)$hide) && !empty($model)) {
                    $equilist .= "<br /><strong>" . Tools::label('Modell', $this->sc_lang) . ': </strong>' . $model;
                }
                if (!in_array('constructionYear', (array)$hide) && !empty($constructionYear)) {
                    $equilist .= "<br /><strong>" . Tools::label('Baujahr', $this->sc_lang) . ': </strong>' . $constructionYear;
                }
                if (!in_array('location', (array)$hide) && !empty($location)) {
                    $equilist .= "<br /><strong>" . Tools::label('Standort', $this->sc_lang) . ': </strong>' . $location;
                }
                if (!in_array('url', (array)$hide) && !empty($url)) {
                    $equilist .= "<br /><strong>" . Tools::label('URL', $this->sc_lang) . ': </strong>' . $url;
                }
                if (!in_array('year', (array)$hide) && !empty($year)) {
                    $equilist .= "<br /><strong>" . Tools::label('Jahr', $this->sc_lang) . ': </strong>' . $year;
                }
                if (!in_array('funding', $hide)) {
                    $funding = $this->get_equipment_funding($id);
                    if ($funding) {
                        $equilist .=  "<br /><strong>" . Tools::label('Mittelgeber', $this->sc_lang) . ": </strong>" . implode(', ', $funding);
                    }
                }
                $equilist .= "</div>";
            }
            if (!in_array('fields', $hide)) {
                $fields = $this->get_equipment_fields($id);
                if ($fields) {
                    $equilist .= "<h4>" . Tools::label('Einsatz in Forschungsbereichen', $this->sc_lang) . ': </h4>';
                    $equilist .= "<ul>";
                    foreach ($fields as $_k => $field) {
                        switch ($this->sc_lang) {
                            case 'en':
                                if (!empty($field['cfname_en'])) {
                                    $equilist .= sprintf('<li><a href="https://cris.fau.de/researchAreas/%s?lang=en_GB">%s</a></li>', $_k, $field['cfname_en']);
                                } else {
                                    $equilist .= sprintf('<li><a href="https://cris.fau.de/researchAreas/%s?lang=en_GB">%s</a></li>', $_k, $field['cfname']);
                                }
                                break;
                            case 'de':
                            default:
                                if (!empty($field['cfname'])) {
                                    $equilist .= sprintf('<li><a href="https://cris.fau.de/researchAreas/%s">%s</a></li>', $_k, $field['cfname']);
                                } else {
                                    $equilist .= sprintf('<li><a href="https://cris.fau.de/researchAreas/%s">%s</a></li>', $_k, $field['cfname_en']);
                                }
                                break;
                        }
                    }
                    $equilist .= "</ul>";
                }
            }

            if (!in_array('projects', $hide)) {
                $projects = $this->get_equipment_projects($id);
                if ($projects) {
                    $equilist .= "<h4>" . Tools::label('Einsatz in Forschungsprojekten', $this->sc_lang) . ': </h4>';
                    $equilist .= "<ul>";
                    foreach ($projects as $_k => $project) {
                        switch ($this->sc_lang) {
                            case 'en':
                                if (!empty($project['cfTitle_en'])) {
                                    $equilist .= sprintf('<li><a href="https://cris.fau.de/projects/%s?lang=en_GB">%s</a></li>', $_k, $project['cfTitle_en']);
                                } else {
                                    $equilist .= sprintf('<li><a href="https://cris.fau.de/projects/%s?lang=en_GB">%s</a></li>', $_k, $project['cfTitle']);
                                }
                                break;
                            case 'de':
                            default:
                                if (!empty($project['cfTitle'])) {
                                    $equilist .= sprintf('<li><a href="https://cris.fau.de/projects/%s">%s</a></li>', $_k, $project['cfTitle']);
                                } else {
                                    $equilist .= sprintf('<li><a href="https://cris.fau.de/projects/%s">%s</a></li>', $_k, $project['cfTitle_en']);
                                }
                                break;
                        }
                    }
                    $equilist .= "</ul>";
                }
            }

            if (!in_array('publications', $hide)) {
                $publications = $this->get_equipment_publications($id, $quotation);
                if ($publications) {
                    $equilist .= "<h4>" . Tools::label('Zugehörige Publikationen', $this->sc_lang) . ': </h4>' . $publications;
                }
            }
        }

        $equilist .= $item_close . $wrapper_close;
        return $equilist;
    }

	/**
	 * Name : make_accordion_list
	 *
	 * Use: format equipment as accordion list
	 *
	 * Returns: accordion shortcode for equipment list
	 *
	 */
    private function make_accordion_list($equipments, $hide = array(), $accordion_color = '', $accordion_title = ''): string
    {
        $output = '[collapsibles expand-all-link="true"]';
        foreach ($equipments as $equipment) {
            $equipment = (array) $equipment;
            foreach ($equipment['attributes'] as $attribut => $v) {
                $equipment[$attribut] = $v;
            }
            unset($equipment['attributes']);

            switch ($this->sc_lang) {
                case 'en':
                    $name = ($equipment['cfname_en'] != '') ? $equipment['cfname_en'] : $equipment['cfname'];
                    break;
                case 'de':
                default:
                    $name = ($equipment['cfname'] != '') ? $equipment['cfname'] : $equipment['cfname_en'];
                    break;
            }
            $name = htmlentities($name, ENT_QUOTES);

            $manufacturer = null;
            $model = null;
            $constructionYear = null;
            $location = null;
            if ($equipment['hersteller'] != '' && !in_array('manufacturer', $hide)) {
                $manufacturer = $equipment['hersteller'];
            }
            if ($equipment['modell'] != '' && !in_array('model', $hide)) {
                $model = $equipment['modell'];
            }
            if ($equipment['baujahr'] != '' && !in_array('constructionYear', $hide)) {
                $constructionYear = $equipment['baujahr'];
            }
            if ($equipment['standort'] != '' && !in_array('location', $hide)) {
                $location = $equipment['standort'];
            }

            $output .= sprintf('[collapse title="%1s" color="%2s" name="%3s"]', $name, $accordion_color, sanitize_title($name));
            $output .= "<strong>" . $name . "</strong><br />";
            if ($manufacturer) {
                $output .= $manufacturer;
            }
            if ($model) {
                if ($manufacturer) {
                    $output .= ': ';
                } else {
                    $output .= '<br />';
                }
                $output .= $model;
            }
            if ($constructionYear) {
                $output .= ' (' . Tools::label('Bj.', $this->sc_lang) . ' ' . $constructionYear . ')';
            }
            if ($location) {
                $output .= '<br />' . Tools::label('Standort', $this->sc_lang) . ': ' . $location;
            }
            $output .= '[/collapse]';
        }
        $output .= '[/collapsibles]';

        return do_shortcode($output);
    }

	/**
	 * Name : make_accordion_single
	 *
	 * Use: format single equipment as accordion
	 *
	 * Returns: accordion shortcode for single equipment
	 *
	 */
    private function make_accordion_single($equipments, $hide = array(), $accordion_color = '', $accordion_title = ''): string
    {
        $output = '[collapsibles expand-all-link="true"]';
        foreach ($equipments as $equipment) {
            $equipment = (array) $equipment;
            foreach ($equipment['attributes'] as $attribut => $v) {
                $equipment[$attribut] = $v;
            }
            unset($equipment['attributes']);

            $id = $equipment['ID'];
            switch ($this->sc_lang) {
                case 'en':
                    $name = ($equipment['cfname_en'] != '') ? $equipment['cfname_en'] : $equipment['cfname'];
                    $description = ($equipment['description_en'] != '') ? $equipment['description_en'] : $equipment['description'];
                    break;
                case 'de':
                default:
                    $name = ($equipment['cfname'] != '') ? $equipment['cfname'] : $equipment['cfname_en'];
                    $description = ($equipment['description'] != '') ? $equipment['description'] : $equipment['description_en'];
                    break;
            }
            $name = htmlentities($name, ENT_QUOTES);
            $description = str_replace(["\n", "\t", "\r"], '', $description);
            $description = strip_tags($description, Tools::$whitelist_tags);
            $manufacturer  = $equipment['hersteller'];
            $model = $equipment['modell'];
            $constructionYear = $equipment['baujahr'];
            $location = $equipment['standort'];
            $url = $equipment['url'];
            $year = $equipment['year'];

            $output .= sprintf('[collapse title="%1s" color="%2s" name="%3s"]', $name, $accordion_color, sanitize_title($name));

            if (!in_array('name', (array)$hide)) {
                $output .= "<h3>" . $name . "</h3>";
            }

            if (!in_array('image', (array)$hide)) {
                $imgs = self::get_equipment_images($id);
                if (count($imgs)) {
                    $output .= "<div class=\"cris-image wp-caption\">";
                    foreach ($imgs as $img) {
                        $img_description = ($img['desc'] != '' ? "<p class=\"wp-caption-text\">" . $img['desc'] . "</p>" : '');
                        if (isset($img['png180']) && mb_strlen($img['png180']) > 30) {
                            $output .= "<img alt=\"" . htmlentities($img_description, ENT_QUOTES) . "\" src=\"" . $img['png180'] . "\" width=\"\" height=\"\">" . $img_description;
                        }
                    }
                    $output .= "</div>";
                }
            }

            if ($description && !in_array('description', (array)$hide)) {
                $output .= "<div class=\"equipment-description\">" . $description . '</div>';
            }
            if (!in_array('details', $hide)) {
                $output .= "<div class=\"equipment-details\">";
                if (!in_array('manufacturer', (array)$hide) && !empty($manufacturer)) {
                    $output .= "<strong>" . Tools::label('Hersteller', $this->sc_lang) . ': </strong>' . $manufacturer;
                }
                if (!in_array('model', (array)$hide) && !empty($model)) {
                    $output .= "<br /><strong>" . Tools::label('Modell', $this->sc_lang) . ': </strong>' . $model;
                }
                if (!in_array('constructionYear', (array)$hide) && !empty($constructionYear)) {
                    $output .= "<br /><strong>" . Tools::label('Baujahr', $this->sc_lang) . ': </strong>' . $constructionYear;
                }
                if (!in_array('location', (array)$hide) && !empty($location)) {
                    $output .= "<br /><strong>" . Tools::label('Standort', $this->sc_lang) . ': </strong>' . $location;
                }
                if (!in_array('url', (array)$hide) && !empty($url)) {
                    $output .= "<br /><strong>" . Tools::label('URL', $this->sc_lang) . ': </strong>' . $url;
                }
                if (!in_array('year', (array)$hide) && !empty($year)) {
                    $output .= "<br /><strong>" . Tools::label('Jahr', $this->sc_lang) . ': </strong>' . $year;
                }
                if (!in_array('funding', $hide)) {
                    $funding = $this->get_equipment_funding($id);
                    if ($funding) {
                        $output .=  "<br /><strong>" . Tools::label('Mittelgeber', $this->sc_lang) . ": </strong>" . implode(', ', $funding);
                    }
                }
                $output .= "</div>";
            }
            $output .= '[/collapse]';
        }
        $output .= '[/collapsibles]';

        return do_shortcode($output);
    }

	/**
	 * Name : make_custom
	 *
	 * Use: format the custom equipment attributes in html
	 *
	 * Returns: html formatted custom equipment list
	 *
	 */
    private function make_custom($equipments, $custom_text = '', $param = array())
    {

        switch ($param['display']) {
            case 'accordion':
                $tag_open = '[collapsibles expand-all-link="true"]';
                $tag_close = '[/collapsibles]';
                $item_open = '[collapse title="%1s" color="%2s" name="%3s"]';
                $item_close = '[/collapse]';
                break;
            case 'no-list':
                $tag_open = '<div class="cris-equipments">';
                $tag_close = '</div>';
                $item_open = '<div class="cris-equipment">';
                $item_close = '</div>';
                break;
            case 'list':
            default:
                $tag_open = '<ul class="cris-equipments">';
                $tag_close = '</ul>';
                $item_open = '<li>';
                $item_close = '</li>';
        }

        $equipmentlist = $tag_open;

        foreach ($equipments as $equipment) {
            $equipment = (array) $equipment;
            foreach ($equipment['attributes'] as $attribut => $v) {
                $equipment[$attribut] = $v;
            }
            unset($equipment['attributes']);

            $id = $equipment['ID'];
            switch ($this->sc_lang) {
                case 'en':
                    $name = ($equipment['cfname_en'] != '') ? $equipment['cfname_en'] : $equipment['cfname'];
                    $description = ($equipment['description_en'] != '') ? $equipment['description_en'] : $equipment['description'];
                    break;
                case 'de':
                default:
                    $name = ($equipment['cfname'] != '') ? $equipment['cfname'] : $equipment['cfname_en'];
                    $description = ($equipment['description'] != '') ? $equipment['description'] : $equipment['description_en'];
                    break;
            }
            $description = str_replace(["\n", "\t", "\r"], '', $description);
            $equipment_details['#name#'] =  htmlentities($name, ENT_QUOTES);
            $equipment_details['#description#'] = "<div class=\"equipment-description\">" . strip_tags($description, Tools::$whitelist_tags) . "</div>";
            $equipment_details['#manufacturer#']  = $equipment['hersteller'];
            $equipment_details['#model#'] = $equipment['modell'];
            $equipment_details['#constructionYear#'] = $equipment['baujahr'];
            $equipment_details['#location#'] = $equipment['standort'];
            $equipment_details['#url#'] = $equipment['url'];
            $equipment_details['#year#'] = $equipment['year'];

            if (strpos($custom_text, '#image') !== false) {
                $imgs = self::get_equipment_images($id);

                $equipment_details['#image1#'] = '';
                if (count($imgs)) {
                    $i = 1;
                    foreach ($imgs as $img) {
                        if (isset($img['png180']) && mb_strlen($img['png180']) > 30) {
                            $img_description = ($img['desc'] != '' ? "<p class=\"wp-caption-text\">" . $img['desc'] . "</p>" : '');
                            $equipment_details['#image' . $i . '#'] = "<div class='cris-image wp-caption " . $param['image_align'] . "'><img alt=\"" . $equipment_details['#name#'] . "\" src=\"" . $img['png180'] . "\"><p class=\"wp-caption-text\">" . $img_description . "</p>";
                            $equipment_details['#image' . $i . '#'] .= "</div>";
                        }
                        $i++;
                    }
                }
                $equipment_details['#image#'] = $equipment_details['#image1#'];
            }

            if (strpos($custom_text, '#funding#') !== false) {
                $equipment_details['#funding#'] = '-/-';
                $funding = $this->get_equipment_funding($id);
                if ($funding) {
                    $equipment_details['#funding#'] = implode(', ', $funding);
                }
            }

            if (strpos($custom_text, '#fields#') !== false) {
                $equipment_details['#fields#'] = '-/-';
                $fields = $this->get_equipment_fields($id);
                if ($fields) {
                    $equipment_details['#fields#'] = "<ul>";
                    foreach ($fields as $_k => $field) {
                        switch ($this->sc_lang) {
                            case 'en':
                                if (!empty($field['cfname_en'])) {
                                    $equipment_details['#fields#'] .= sprintf('<li><a href="https://cris.fau.de/researchAreas/%s?lang=en_GB">%s</a></li>', $_k, $field['cfname_en']);
                                } else {
                                    $equipment_details['#fields#'] .= sprintf('<li><a href="https://cris.fau.de/researchAreas/%s?lang=en_GB">%s</a></li>', $_k, $field['cfname']);
                                }
                                break;
                            case 'de':
                            default:
                                if (!empty($field['cfname'])) {
                                    $equipment_details['#fields#'] .= sprintf('<li><a href="https://cris.fau.de/researchAreas/%s">%s</a></li>', $_k, $field['cfname']);
                                } else {
                                    $equipment_details['#fields#'] .= sprintf('<li><a href="https://cris.fau.de/researchAreas/%s">%s</a></li>', $_k, $field['cfname_en']);
                                }
                                break;
                        }
                    }
                    $equipment_details['#fields#'] .= "</ul>";
                }
            }

            if (strpos($custom_text, '#projects#') !== false) {
                $equipment_details['#projects#'] = '-/-';
                $projects = $this->get_equipment_projects($id);
                if ($projects) {
                    $equipment_details['#projects#'] = "<ul>";
                    foreach ($projects as $_k => $project) {
                        switch ($this->sc_lang) {
                            case 'en':
                                if (!empty($project['cfTitle_en'])) {
                                    $equipment_details['#projects#'] .= sprintf('<li><a href="https://cris.fau.de/projects/%s?lang=en_GB">%s</a></li>', $_k, $project['cfTitle_en']);
                                } else {
                                    $equipment_details['#projects#'] .= sprintf('<li><a href="https://cris.fau.de/projects/%s?lang=en_GB">%s</a></li>', $_k, $project['cfTitle']);
                                }
                                break;
                            case 'de':
                            default:
                                if (!empty($project['cfTitle'])) {
                                    $equipment_details['#projects#'] .= sprintf('<li><a href="https://cris.fau.de/projects/%s">%s</a></li>', $_k, $project['cfTitle']);
                                } else {
                                    $equipment_details['#projects#'] .= sprintf('<li><a href="https://cris.fau.de/projects/%s">%s</a></li>', $_k, $project['cfTitle_en']);
                                }
                                break;
                        }
                    }
                    $equipment_details['#projects#'] .= "</ul>";
                }
            }

            if (strpos($custom_text, '#publications#') !== false) {
                $equipment_details['#publications#'] = '-/-';
                $publications = $this->get_equipment_publications($id, $param['quotation']);
                if ($publications) {
                    $equipment_details['#publications#'] = $publications;
                }
            }

            if ($param['display'] == 'accordion') {
                $item_open_mod = sprintf($item_open, $param['accordion_title'], $param['accordion_color'], sanitize_title($equipment_details['#name#']));
            } else {
                $item_open_mod = $item_open;
            }

            $equipmentlist .= strtr($item_open_mod . $custom_text . $item_close, $equipment_details);
        }

        $equipmentlist .= $tag_close;

        return do_shortcode($equipmentlist);
    }

	/**
	 * Name : get_equipment_images
	 *
	 * Use: fetch the equipment images
	 *
	 * Returns: list of eqipment images
	 *
	 */
    private function get_equipment_images($equipment): array
    {
        $images = array();
        $imgString = Dicts::$base_uri . "getrelated/equipment/" . $equipment . "/equi_has_pict";
        $imgXml = Tools::XML2obj($imgString);
        $i = 1;
        if (!is_wp_error($imgXml) && !empty($imgXml->infoObject)) {
            foreach ($imgXml->infoObject as $img) {
                foreach ($img->attribute as $imgAttribut) {
                    if ($imgAttribut['name'] == 'png180') {
                        $images[$i]['png180'] = (!empty($imgAttribut->data)) ? 'data:image/PNG;base64,' . $imgAttribut->data
                            : '';
                    }
                }
                foreach ($img->relation->attribute as $imgRelAttribut) {
                    $images[$i]['desc'] = '';
                    if ($imgRelAttribut['name'] == 'description') {
                        $images[$i]['desc'] = (!empty($imgRelAttribut->data)) ? (string) $imgRelAttribut->data : '';
                    }
                }
                $i++;
            }
        }
        return $images;
    }



    private function get_equipment_publications($equipment = null, $quotation = ''): ?string
    {
        $liste = new Publikationen('equipment', $equipment);
        return $liste->equiPub($equipment, $quotation);
    }

    private function get_equipment_funding($equipment = null): array
    {
        $funding = array();
        $fundingString = Dicts::$base_uri . "getrelated/equipment/" . $equipment . "/EQUI_has_FUND";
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

    private function get_equipment_fields($equipment): array
    {
        $fields = array();
        $fieldsString = Dicts::$base_uri . "getrelated/equipment/" . $equipment . "/FOBE_has_EQUI";
        $fieldsXml = Tools::XML2obj($fieldsString);
        if (!is_wp_error($fieldsXml) && !empty($fieldsXml->infoObject)) {
            foreach ($fieldsXml->infoObject as $field) {
                $_v = (string) $field['id'];
                foreach ($field->attribute as $fieldAttribut) {
                    if ($fieldAttribut['language'] == '1') {
                        $fields[$_v][ $fieldAttribut['name'] . '_en'] = (string) $fieldAttribut->data;
                    } else {
                        $fields[$_v][(string) $fieldAttribut['name']] = (string) $fieldAttribut->data;
                    }
                }
            }
        }
        return $fields;
    }

      public function field_equipments($field, $param = array(), $return = 'list', $seed = false)
    {
        $ws = new CRIS_equipments($this->sc_lang);
        if ($seed) {
            $ws->disable_cache();
        }

        try {
            $EquiArray = $ws->by_field($field);
        } catch (\Throwable $ex) {
            return new \WP_Error(
                'cris-standardizations-error',
                Tools::label('Es gab ein Problem beim Abrufen der Standardisierungen.', $this->sc_lang),
                array('exception' => $ex->getMessage())
            );
        }

        if (!count($EquiArray)) {
            return;
        }

        if ($return === 'array') {
            return $EquiArray;
        }

        // sortiere nach Erscheinungsdatum
        $firstItem = reset($EquiArray);
        if ($firstItem && isset($firstItem->attributes['relation right seq'])) {
            $sortby = 'relation right seq';
            $orderby = $sortby;
        } else {
            $sortby = null;
            $orderby = __('O.A.', 'fau-cris');
        }

        $formatter = new Formatter(null, null, $sortby, SORT_ASC);
        $res = $formatter->execute($EquiArray);
        $equiList = $res[$orderby] ?? [];

        $format = (isset($param['format']) && $param['format'] != '') ? $param['format'] : '';
        $hide = $param['hide'] ?? array();
        $display = $param['display'] ?? 'list';
        $accordion_color = $param['accordion_color'] ?? '';
        $accordion_title = $param['accordion_title'] ?? '';
        
        // If format is accordion and shortcode exists, use accordion display
        if (shortcode_exists('collapsibles') && $format == 'accordion') {
            $display = 'accordion';
        }
        
        return $this->make_list($equiList, $hide, $display, $accordion_color, $accordion_title);
    }

    private function get_equipment_projects($equipment): array
    {
        $projects = array();
        $projectsString = Dicts::$base_uri . "getrelated/equipment/" . $equipment . "/EQUI_has_PROJ";
        $projectsXml = Tools::XML2obj($projectsString);
        if (!is_wp_error($projectsXml) && !empty($projectsXml->infoObject)) {
            foreach ($projectsXml->infoObject as $project) {
                $_v = (string) $project['id'];
                foreach ($project->attribute as $projectAttribut) {
                    if ($projectAttribut['language'] == '1') {
                        $projects[$_v][ $projectAttribut['name'] . '_en'] = (string) $projectAttribut->data;
                    } else {
                        $projects[$_v][(string) $projectAttribut['name']] = (string) $projectAttribut->data;
                    }
                }
            }
        }
        return $projects;
    }

    /*
     * Holt Daten vom Webservice je nach definierter Einheit.
     */

    private function fetch_equipments($manufacturer = '', $location = '', $constructionYear = '', $constructionYearStart = '', $constructionYearEnd = ''): array
    {

        $filter = Tools::equipment_filter($manufacturer, $location, $constructionYear, $constructionYearStart, $constructionYearEnd);

        $ws = new CRIS_equipments($this->sc_lang);
        $equiArray = array();

        try {
            if ($this->einheit === "orga") {
                $equiArray = $ws->by_orga_id($this->id, $filter);
            }
        } catch (\Throwable $ex) {
            $equiArray = array();
        }

        // Propagate fetch error for renderer message branching.
        if (is_wp_error($equiArray)) {
            $this->fetchError = $equiArray;
            $equiArray = [];
        } elseif ($ws->lastError instanceof \WP_Error) {
            $this->fetchError = $ws->lastError;
        } else {
            $this->fetchError = null;
        }

        return $equiArray;
    }
}

class CRIS_equipments extends Webservice
{
    /*
     * actients/grants requests
     */

    public function by_orga_id($orgaID = null, &$filter = null) 
    {
        if ($orgaID === null || $orgaID === "0") {
            return new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder Forschungsaktivität an.', $this->lang)
            );
        }

        if (!is_array($orgaID)) {
            $orgaID = array($orgaID);
        }

        $requests = array();
        foreach ($orgaID as $_o) {
            $requests[] = sprintf("getrelated/Organisation/%d/equi_has_orga", $_o);
        }
        return $this->retrieve($requests, $filter);
    }

    public function by_id($awarID = null): array|\WP_Error
    {
        if ($awarID === null || $awarID === "0") {
	        return new \WP_Error(
		        'cris-orgid-error',
		        Tools::label('Bitte geben Sie die CRIS-ID der Organisation, Person oder Forschungsaktivität an.', $this->lang)
	        );
        }

        if (!is_array($awarID)) {
            $awarID = array($awarID);
        }

        $requests = array();
        foreach ($awarID as $_p) {
            $requests[] = sprintf('get/equipment/%d', $_p);
        }
        return $this->retrieve($requests);
    }

    public function by_field($fieldID = null)
    {
        if ($fieldID === null || $fieldID === "0") {
            return new \WP_Error(
                'cris-orgid-error',
                Tools::label('Bitte geben Sie die FIELD-ID des Forschungsbereichs an.', $this->lang)
            );
        }
        if (!is_array($fieldID)) {
            $fieldID = array($fieldID);
        }

        $requests = array();
        foreach ($fieldID as $_f) {
            $requests[] = sprintf('getrelated/Forschungsbereich/%d/fobe_has_equi', $_f);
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

        $equipments = array();

        foreach ($data as $_d) {
            foreach ($_d as $equipment) {
                $a = new CRIS_equipment($equipment);
                if ($a->ID) {
                    if (!empty($a->attributes['date'])) {
                        $a->attributes['year'] = mb_substr($a->attributes['date'], 0, 4);
                        $a->attributes['sortdate'] = $a->attributes['date'];
                    } elseif (!empty($a->attributes['start date'])) {
                        $a->attributes['year'] = mb_substr($a->attributes['start date'], 0, 4);
                        $a->attributes['sortdate'] = $a->attributes['start date'];
                    } elseif (!empty($a->attributes['mandate start'])) {
                        $a->attributes['year'] = mb_substr($a->attributes['mandate start'], 0, 4);
                        $a->attributes['sortdate'] = $a->attributes['mandate start'];
                    }
                    if (!empty($a->attributes['sortdate'])) {
                        $a->attributes['year'] = mb_substr($a->attributes['sortdate'], 0, 4);
                    } else {
                        $a->attributes['year'] = '';
                    }
                }

                if ($a->ID && ($filter === null || $filter->evaluate($a))) {
                    $equipments[$a->ID] = $a;
                }
            }
        }

        return $equipments;
    }
}

class CRIS_equipment extends CRIS_Entity
{
    /*
     * object for single equipment
     */

    public function __construct($data)
    {
        parent::__construct($data);
    }
}

class CRIS_equipment_image extends CRIS_Entity
{
    /*
     * object for single equipment image
     */

    public function __construct($data)
    {
        parent::__construct($data);

        foreach ($data->relation as $_r) {
            if ($_r['type'] != "EQUI_has_PICT") {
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
