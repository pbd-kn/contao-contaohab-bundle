<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['sensorID'] = ['Configuration ID', 'Use pollTimeHeizung for JSON heating.'];
$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['cfgValue'] = ['Value', 'Set pollTimeHeizung in whole minutes (1–1440).'];

$GLOBALS['TL_LANG']['tl_coh_cfgcollect']['beschreibung'] = ['Description', 'Free description of the parameter; control uses cfgID.'];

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

