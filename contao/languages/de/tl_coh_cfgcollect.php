<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['title_legend'] = 'Raspberry-Konfiguration';
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['sensorID'] = ['Konfigurations-ID', 'Bitte lassen Sie die ID unverändert. Damit erkennt der Raspberry, zu welcher Einstellung der Wert gehört.'];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['cfgValue'] = ['Wert', 'Geben Sie den Wert für diese Einstellung ein.'];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['valueHelp'] = [
    'pollTime' => 'Geben Sie die Wartezeit in Minuten ein (mindestens 1). Bei 10 fragt der Raspberry Geräte ohne eigenes Intervall alle 10 Minuten ab.',
    'pollTimeHeizung' => 'Wie oft soll der Raspberry die Heizungsdaten per JSON abrufen? Geben Sie ganze Minuten von 1 bis 1440 ein. 10 bedeutet alle 10 Minuten.',
    'debug' => 'Mit 1 schreibt der Raspberry zusätzliche Details zur Fehlersuche ins Protokoll. Mit 0 schalten Sie diese Details aus.',
    'zieltempheizungsteuerung' => 'Geben Sie die gewünschte Temperatur in °C ein (über 0 bis 100). Verwenden Sie für Nachkommastellen einen Punkt, zum Beispiel 55.5.',
    'historyEnabled' => 'Mit 1 fasst der Raspberry einmal im Monat ältere Messwerte zusammen und löscht überzählige Einzelwerte. Mit 0 schalten Sie die Bereinigung aus.',
    'historyRawDays' => 'Geben Sie die Altersgrenze für 15-Minuten-Werte in Tagen ein. Bei 90 fasst der Raspberry Messwerte, die älter als 90 Tage sind, stundenweise zusammen.',
    'historyQuarterDays' => 'Geben Sie die Altersgrenze für Stundenwerte in Tagen ein. Bei 365 fasst der Raspberry Messwerte, die älter als 365 Tage sind, für jeweils 6 Stunden zusammen.',
    'historyHourlyDays' => 'Bis zu welchem Alter sollen die Stundenwerte erhalten bleiben? Geben Sie Tage ein. Bei 365 fasst der Raspberry ältere Messwerte für jeweils 6 Stunden zusammen.',
    'historySixHourYears' => 'Geben Sie die Altersgrenze in Jahren ein (1 bis 100). Bei 3 fasst der Raspberry die 6-Stunden-Werte, die älter als 3 Jahre sind, zu einem Wert pro Tag zusammen.',
];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['historyRange'] = 'Bitte eine ganze Zahl zwischen %d und %d eingeben.';

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['beschreibung'] = ['Beschreibung', 'Hier können Sie erklären, wofür der Wert steht. Der Text hat keinen Einfluss auf die Steuerung.'];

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

