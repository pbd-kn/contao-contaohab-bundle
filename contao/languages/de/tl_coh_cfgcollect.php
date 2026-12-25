<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['sensorID'] = ['Konfigurations-ID', 'Für die JSON-Heizung pollTimeHeizung verwenden.'];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['cfgValue'] = ['Wert', 'pollTimeHeizung in Minuten (1–1440). Historie: 0 = aus, 1 = an. Altersgrenzen aufsteigend in Tagen, letzte Grenze in Jahren.'];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['historyRange'] = 'Bitte eine ganze Zahl zwischen %d und %d eingeben.';

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['beschreibung'] = ['Beschreibung', 'Freie Beschreibung des Parameters; die Steuerung verwendet cfgID.'];

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['pullRaspberryConfig'] = [
    'Konfiguration vom Raspberry holen',
    'Übernimmt Geräte, Sensoren und RemotCfg-Einstellungen per HTTPS vom Raspberry.',
];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['pullRaspberryConfigConfirm'] = 'Geräte, Sensoren und RemotCfg-Einstellungen jetzt vom Raspberry holen? Lokale Datensätze mit gleicher ID werden aktualisiert.';
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['pushRaspberryConfig'] = [
    'Konfiguration zum Raspberry übertragen',
    'Überträgt Geräte, aktive Sensoren und RemotCfg-Einstellungen per HTTPS zum Raspberry.',
];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['pushRaspberryConfigConfirm'] = 'Geräte, aktive Sensoren und RemotCfg-Einstellungen jetzt zum Raspberry übertragen? Die Raspberry-Konfiguration wird aktualisiert.';

