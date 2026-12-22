<?php
/* Sprachdatei deutsch fuer dca tl_coh_graete */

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
 
 
 
/**
 * Operations
 */
$GLOBALS['TL_LANG']['tl_coh_geraete']['edit'] = "Datensatz mit ID: %s bearbeiten";
$GLOBALS['TL_LANG']['tl_coh_geraete']['copy'] = "Datensatz mit ID: %s kopieren";
$GLOBALS['TL_LANG']['tl_coh_geraete']['delete'] = "Datensatz mit ID: %s löschen";
$GLOBALS['TL_LANG']['tl_coh_geraete']['show'] = "Datensatz mit ID: %s ansehen";
$GLOBALS['TL_LANG']['tl_coh_geraete']['pushRaspberryConfig'] = ['Konfiguration zum Raspberry übertragen', 'Überträgt alle Geräte, aktiven Sensoren und RemotCfg-Einstellungen per HTTPS zum Raspberry.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pushRaspberryConfigConfirm'] = 'Geräte, aktive Sensoren und RemotCfg-Einstellungen jetzt zum Raspberry übertragen?';
$GLOBALS['TL_LANG']['tl_coh_geraete']['pullRaspberryConfig'] = ['Konfiguration vom Raspberry holen', 'Übernimmt Geräte, Sensoren und RemotCfg-Einstellungen vom Raspberry in die lokale Datenbank.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pullRaspberryConfigConfirm'] = 'Geräte, Sensoren und RemotCfg-Einstellungen jetzt vom Raspberry holen? Lokale Datensätze mit gleicher ID werden aktualisiert.';


/**
 * Fields
 */
$GLOBALS['TL_LANG']['tl_coh_geraete']['geraeteID']  = ['GeräteID','Eineutige Id des Geräts wird zur Auswahl des entsprechen Service (SensorService) verwendet'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['geraeteTitle']  = ['Gerätetitel','Anzeigename des Greäts '];
$GLOBALS['TL_LANG']['tl_coh_geraete']['geraeteUrl']  = ['Geräteurl','IP Adresse des Gerates aaa.bbb.ccc.ddd oder serialnumber:APIKey'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['geraeteDescription'] = ['Gerätebeschreibung','Ausführliche Beschreibung des Geräts'];



/**
 * References für selectboxen
 */

$GLOBALS['TL_LANG']['tl_coh_geraete']['poll_legend'] = 'Abfrageintervall und Ruhezeit';
$GLOBALS['TL_LANG']['tl_coh_geraete']['pollInterval'] = ['Abfrageintervall in Sekunden', 'Mit PollScheduler gilt bei 0 das globale Intervall pollTime (in Minuten).'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pollQuietTime'] = ['Individuelle Ruhezeit aktivieren', 'Ohne Ruhezeit sind Abfragen rund um die Uhr möglich. Beginn und Ende müssen verschieden sein.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pollQuietFrom'] = ['Beginn der Ruhezeit', 'Uhrzeit im Format HH:MM, z. B. 22:00.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pollQuietTo'] = ['Ende der Ruhezeit', 'Uhrzeit im Format HH:MM, z. B. 06:00.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['invalidPollTime'] = 'Bitte eine Uhrzeit zwischen 00:00 und 23:59 eingeben.';
