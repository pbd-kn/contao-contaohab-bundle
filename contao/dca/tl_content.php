<?php

declare(strict_types=1);

/*
 * This file is part of ContaoHab.
 *
 * (c) Peter Broghammer 2025 <pb-contao@gmx.de>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/pbd-kn/contao-contaohab-bundle
 */

use PbdKn\ContaoContaohabBundle\Controller\ContentElement\CohHistoryChart;
use PbdKn\ContaoContaohabBundle\Controller\ContentElement\CohAktuellChart;
use PbdKn\ContaoContaohabBundle\Controller\ContentElement\CohBuderusKm271Chart;
use PbdKn\ContaoContaohabBundle\Service\SensorChatSettings;
use Contao\Controller;
use Contao\System;

$GLOBALS['TL_DCA']['tl_content']['palettes']['ce_coh_aktuell_ki'] =
    '{type_legend},type,headline;'.
    '{coh_ki_model_legend},coh_ki_model,coh_ki_service_tier,coh_ki_timeout,coh_ki_plan_tokens,coh_ki_summary_tokens,coh_ki_retries;'.
    '{coh_ki_chat_legend},coh_ki_question_length,coh_ki_turns,coh_ki_context_length,coh_ki_idle_minutes,coh_ki_approval_minutes,coh_ki_test_mode;'.
    '{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['fields']['coh_ki_model'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['coh_ki_model'],
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 128, 'tl_class' => 'w50'],
    'sql' => "varchar(128) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['coh_ki_service_tier'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['coh_ki_service_tier'],
    'exclude' => true,
    'inputType' => 'select',
    'options' => SensorChatSettings::SERVICE_TIERS,
    'reference' => &$GLOBALS['TL_LANG']['tl_content']['coh_ki_service_tiers'],
    'default' => 'auto',
    'eval' => ['tl_class' => 'w50'],
    'sql' => "varchar(16) NOT NULL default 'auto'",
];

foreach (SensorChatSettings::LIMITS as $field => [$default, $min, $max]) {
    $GLOBALS['TL_DCA']['tl_content']['fields'][$field] = [
        'label' => &$GLOBALS['TL_LANG']['tl_content'][$field],
        'exclude' => true,
        'inputType' => 'text',
        'default' => $default,
        'eval' => ['mandatory' => true, 'rgxp' => 'natural', 'minval' => $min, 'maxval' => $max, 'tl_class' => 'w50'],
        'sql' => "smallint(5) unsigned NOT NULL default '$default'",
    ];
}

$GLOBALS['TL_DCA']['tl_content']['fields']['coh_ki_test_mode'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['coh_ki_test_mode'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => "char(1) NOT NULL default ''",
];

/**
 * Content elements Coh EKD Bilder
 */
/**
 * Content elements Coh EKD Bilder
 */


$GLOBALS['TL_DCA']['tl_content']['palettes']['canvas_ekd'] =
    '{type_legend},type,headline;' .
    '{image_legend},canvas_ekd_data;' .
    '{template_legend:hide},canvas_ekd_template;' .
    '{expert_legend:hide},cssID,space';

// Feld für das Template
$GLOBALS['TL_DCA']['tl_content']['fields']['canvas_ekd_template'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['canvas_ekd_template'],
    'exclude' => true,
    'inputType' => 'select',
    'options_callback' => function () {
        return \Contao\Controller::getTemplateGroup('ce_canvas_ekd');
    },
    'eval' => ['tl_class' => 'w50', 'includeBlankOption' => true],
    'sql' => "varchar(64) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['canvas_ekd_data'] = [
    'inputType' => 'multiColumnWizard',
    'eval' => [
        'tl_class' => 'clr',
        'columnOrder' => [  // <<< HIER Reihenfolge fixieren!
            'image', 'type', 'x', 'y', 'width', 'height',
            'rotation', 'opacity', 'color', 'background',
            'value', 'direction', 'label'
        ],
        'columnFields' => [

            // 1. Bild und Typ
            'image' => [
                'label' => ['Bild'],
                'inputType' => 'fileTree',
                'eval' => ['filesOnly' => true, 'fieldType' => 'radio', 'tl_class' => 'w50'],
            ],
            'type' => [
                'label' => ['Typ'],
                'inputType' => 'select',
                'options' => ['Solarzelle','HomeSolar','Akku','Einspeisung','Haus','Heizstab','Bar'],
                'eval' => ['chosen' => true, 'tl_class' => 'w25'],
            ],

            // 2. Position und Größe
            'x' => ['label' => ['X'], 'inputType' => 'text', 'eval' => ['rgxp' => 'digit', 'tl_class' => 'w15']],
            'y' => ['label' => ['Y'], 'inputType' => 'text', 'eval' => ['rgxp' => 'digit', 'tl_class' => 'w15']],
            'width' => ['label' => ['Breite'], 'inputType' => 'text', 'eval' => ['rgxp' => 'digit', 'tl_class' => 'w15']],
            'height' => ['label' => ['Höhe'], 'inputType' => 'text', 'eval' => ['rgxp' => 'digit', 'tl_class' => 'w15']],

            // 3. Stil & Dynamik
            'rotation' => ['label' => ['Rotation'], 'inputType' => 'text', 'eval' => ['rgxp' => 'numeric', 'tl_class' => 'w15']],
            'opacity' => ['label' => ['Deckkraft'], 'inputType' => 'text', 'eval' => ['rgxp' => 'numeric', 'tl_class' => 'w15']],
            'color' => ['label' => ['Farbe'], 'inputType' => 'text', 'eval' => ['tl_class' => 'w15']],
            'background' => ['label' => ['Hintergrund'], 'inputType' => 'text', 'eval' => ['tl_class' => 'w15']],
            'value' => ['label' => ['Füllstand'], 'inputType' => 'text', 'eval' => ['rgxp' => 'numeric', 'tl_class' => 'w15']],
            'direction' => [
                'label' => ['Richtung'],
                'inputType' => 'select',
                'options' => ['up' => 'oben', 'down' => 'unten', 'left' => 'links', 'right' => 'rechts'],
                'eval' => ['tl_class' => 'w15'],
            ],

            // 4. Text
            'label' => [
                'label' => ['Text'],
                'inputType' => 'textarea',
                'eval' => ['style' => 'height:40px', 'tl_class' => 'w50'],
            ],
        ]
    ],
    'sql' => "blob NULL"
];



/**
 * Content elements CohHistoryChart
 */
$GLOBALS['TL_DCA']['tl_content']['palettes'][CohHistoryChart::TYPE] = '{type_legend},type,headline,selectedSensors,coh_history_default_unit;{template_legend:hide},coh_history_template;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['fields']['coh_history_default_unit'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['coh_history_default_unit'],
    'exclude' => true,
    'inputType' => 'select',
    'options' => ['day', 'week', 'month', 'year'],
    'reference' => &$GLOBALS['TL_LANG']['tl_content']['coh_history_units'],
    'default' => 'day',
    'eval' => ['tl_class' => 'w50', 'mandatory' => true],
    'sql' => "varchar(5) NOT NULL default 'day'",
];

/**
 * Content elements CohAktuellChart
 */
$GLOBALS['TL_DCA']['tl_content']['palettes'][CohAktuellChart::TYPE] = '{type_legend},type,headline,selectedSensors,coh_modbus_write;{template_legend:hide},coh_aktuell_template;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['fields']['coh_modbus_write'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['coh_modbus_write'],
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['palettes'][CohBuderusKm271Chart::TYPE] = '{type_legend},type,headline,selectedSensors;{km271_legend:hide},coh_km271_write_preview;{template_legend:hide},customTpl;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['fields']['coh_km271_write_preview'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['coh_km271_write_preview'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'clr'],
    'sql' => "char(1) NOT NULL default ''",
];

// Felder für Template-Auswahl definieren
$GLOBALS['TL_DCA']['tl_content']['fields']['coh_history_template'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['coh_history_template'],
    'exclude' => true,
    'inputType' => 'select',
    'options_callback' => static function () {
        // Alle Templates holen, die mit 'ce_coh_' beginnen
        $options = \Contao\Controller::getTemplateGroup('ce_coh_history_');

        // Das gewünschte Standard-Template
        $defaultTemplate = 'ce_coh_history_chart';

        // Prüfen, ob das Standard-Template bereits in der Liste ist
        if (!isset($options[$defaultTemplate])) {
            // Nicht vorhanden → an den Anfang setzen und '(Standard)' ergänzen
            $options = [$defaultTemplate => $defaultTemplate . ' (Standard)'] + $options;
        } else {
            // Vorhanden → nur '(Standard)' ergänzen
            $options[$defaultTemplate] .= ' (Standard)';
        }

        return $options;
    },
    'eval' => ['tl_class' => 'w50', 'includeBlankOption' => false],
    'sql' => "varchar(64) NOT NULL default ''",
];
$GLOBALS['TL_DCA']['tl_content']['fields']['coh_aktuell_template'] = [
    'label' => &$GLOBALS['TL_LANG']['tl_content']['coh_aktuell_template'],
    'exclude' => true,
    'inputType' => 'select',
    'options_callback' => static function () {
        // Alle Templates holen, die mit 'ce_coh_' beginnen
        $options = \Contao\Controller::getTemplateGroup('ce_coh_aktuell_');

        // Das gewünschte Standard-Template
        $defaultTemplate = 'ce_coh_aktuell_chart';

        // Prüfen, ob das Standard-Template bereits in der Liste ist
        if (!isset($options[$defaultTemplate])) {
            // Nicht vorhanden → an den Anfang setzen und '(Standard)' ergänzen
            $options = [$defaultTemplate => $defaultTemplate . ' (Standard)'] + $options;
        } else {
            // Vorhanden → nur '(Standard)' ergänzen
            $options[$defaultTemplate] .= ' (Standard)';
        }

        return $options;
    },
    'eval' => ['tl_class' => 'w50', 'includeBlankOption' => false],
    'sql' => "varchar(64) NOT NULL default ''",
];


$GLOBALS['TL_DCA']['tl_content']['fields']['selectedSensors'] = [
    'label' => ['Sensorvariablen', 'Sensoren anhaken und am Griff in die gewünschte Reihenfolge ziehen. Die Reihenfolge gilt für die Diagrammlegende und allgemeine Sensorlisten. Fest gestaltete Spezialansichten behalten ihre Anordnung.'],
    'inputType' => 'checkboxWizard',
    'eval' => [
        'multiple' => true,
        'tl_class' => 'clr',
    ],
    'options_callback' => static function (): array {
        $db = \Contao\System::getContainer()->get('database_connection');
        $rows = $db->fetchAllAssociative(
            "SELECT sensorID, sensorTitle, sensorSource
             FROM tl_coh_sensors
             WHERE sensorActive='1'
             ORDER BY sensorSource, sensorTitle, sensorID"
        );

        $options = [];
        foreach ($rows as $row) {
            $source = $row['sensorSource'] ?: 'Ohne Quelle';
            $title = $row['sensorTitle'] ?: $row['sensorID'];
            $options[$row['sensorID']] = sprintf('%s: %s - %s', $source, $title, $row['sensorID']);
        }

        return $options;
    },
    'sql' => "blob NULL"
];

/**
 * Content element SensorElement
 */

$GLOBALS['TL_DCA']['tl_content']['palettes']['coh_sensorelement'] =
    '{type_legend},type,headline;
     {sensor_legend},coh_selectedSensor,coh_template;
     {template_legend:hide},customTpl;
     {expert_legend:hide},cssID;
     {invisible_legend:hide},invisible,start,stop';

/*
-----------------------------------------
Sensor Auswahl
-----------------------------------------
*/

$GLOBALS['TL_DCA']['tl_content']['fields']['coh_selectedSensor'] = [
    'label' => ['Sensoren', 'Wählen Sie die Sensoren aus'],
    'inputType' => 'select',
    'eval' => [
        'multiple' => true,
        'chosen' => true,
        'tl_class' => 'clr w50'
    ],
    'options_callback' => function () {

        $db = \Contao\System::getContainer()->get('database_connection');

        $rows = $db->fetchAllAssociative(
            "SELECT sensorID, sensorTitle FROM tl_coh_sensors WHERE sensorActive='1' ORDER BY sensorTitle"
        );

        $options = [];

        foreach ($rows as $row) {

            $title = $row['sensorTitle'] ?: $row['sensorID'];

            $options[$row['sensorID']] =
                $title . ' (' . $row['sensorID'] . ')';
        }

        return $options;
    },
    'sql' => "blob NULL"
];


/*
-----------------------------------------
Template Auswahl
-----------------------------------------
*/

$GLOBALS['TL_DCA']['tl_content']['fields']['coh_template'] = [
    'label' => ['Template', 'Template für das Sensorelement'],
    'exclude' => true,
    'inputType' => 'select',
    'options_callback' => static function () {

        return \Contao\Controller::getTemplateGroup('ce_coh_');

    },
    'eval' => [
        'tl_class' => 'w50',
        'includeBlankOption' => true
    ],
    'sql' => "varchar(64) NOT NULL default ''"
];

