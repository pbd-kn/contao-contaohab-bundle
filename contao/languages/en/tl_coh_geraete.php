<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_coh_geraete']['pushRaspberryConfig'] = ['Transfer configuration to Raspberry', 'Transfers all devices, active sensors and RemotCfg settings to the Raspberry via HTTPS.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pushRaspberryConfigConfirm'] = 'Transfer devices, active sensors and RemotCfg settings to the Raspberry now?';
$GLOBALS['TL_LANG']['tl_coh_geraete']['pullRaspberryConfig'] = ['Fetch configuration from Raspberry', 'Imports devices, sensors and RemotCfg settings from the Raspberry into the local database.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pullRaspberryConfigConfirm'] = 'Fetch devices, sensors and RemotCfg settings from the Raspberry now? Local records with the same ID will be updated.';

$GLOBALS['TL_LANG']['tl_coh_geraete']['poll_legend'] = 'Polling interval and quiet hours';
$GLOBALS['TL_LANG']['tl_coh_geraete']['pollInterval'] = ['Polling interval in seconds', 'With PollScheduler, 0 uses the global pollTime interval (in minutes).'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pollQuietTime'] = ['Enable device-specific quiet hours', 'Without quiet hours, polling runs around the clock. Start and end must differ.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pollQuietFrom'] = ['Start of quiet hours', 'Enter HH:MM, e.g. 22:00.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['pollQuietTo'] = ['End of quiet hours', 'Enter HH:MM, e.g. 06:00.'];
$GLOBALS['TL_LANG']['tl_coh_geraete']['invalidPollTime'] = 'Enter a time between 00:00 and 23:59.';
