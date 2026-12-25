<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['title_legend'] = 'Raspberry configuration';
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['sensorID'] = ['Configuration ID', 'Keep this ID unchanged. It tells the Raspberry which setting the value belongs to.'];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['cfgValue'] = ['Value', 'Enter the value for this setting.'];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['valueHelp'] = [
    'pollTime' => 'Enter at least 1 minute. With 10, the Raspberry checks devices without their own interval every 10 minutes.',
    'pollTimeHeizung' => 'How often should the Raspberry fetch heating data via JSON? Enter 1 to 1440 whole minutes. For example, 10 means every 10 minutes.',
    'debug' => 'Enter 1 to log extra details for troubleshooting. Enter 0 to turn off these details.',
    'zieltempheizungsteuerung' => 'Enter the target temperature in °C (above 0 and up to 100). Use a decimal point, for example 55.5.',
    'historyEnabled' => 'Enter 1 to group older readings once a month and delete redundant individual readings. Enter 0 to turn off cleanup.',
    'historyRawDays' => 'How many days should all individual readings be kept? With 30, the Raspberry initially groups older readings into 15-minute intervals.',
    'historyQuarterDays' => 'Enter the age limit in days for 15-minute readings. With 90, the Raspberry groups readings older than 90 days by hour.',
    'historyHourlyDays' => 'Enter the age limit in days for hourly readings. With 365, the Raspberry groups readings older than 365 days into six-hour intervals.',
    'historySixHourYears' => 'Enter the age limit in years (1 to 100). With 3, the Raspberry combines six-hour readings older than 3 years into one value per day.',
];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['historyRange'] = 'Enter a whole number between %d and %d.';

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['beschreibung'] = ['Description', 'Describe what the value means here. This text does not affect how the Raspberry works.'];

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['pullRaspberryConfig'] = [
    'Fetch configuration from Raspberry',
    'Imports devices, sensors and RemotCfg settings from the Raspberry via HTTPS.',
];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['pullRaspberryConfigConfirm'] = 'Fetch devices, sensors and RemotCfg settings from the Raspberry now? Local records with the same ID will be updated.';
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['pushRaspberryConfig'] = [
    'Transfer configuration to Raspberry',
    'Transfers devices, active sensors and RemotCfg settings to the Raspberry via HTTPS.',
];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['pushRaspberryConfigConfirm'] = 'Transfer devices, active sensors and RemotCfg settings to the Raspberry now? The Raspberry configuration will be updated.';

