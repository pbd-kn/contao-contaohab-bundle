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

/* enthaelt die beschrteibung und daten zu den eine Sensoren
 */
use Contao\DC_Table;
use Contao\DataContainer;
use PbdKn\ContaoBesslichschmuck\Resources\contao\dataContainer\tableList;
use Contao\Backend;
use Contao\System;
use Contao\Image;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Contao\CoreBundle\Exception\InvalidFieldValueException;



$strTable='tl_coh_geraete';
/**
 * Table tl_coh_sensors
 */
$GLOBALS['TL_DCA'][$strTable] = array(
    'config'      => array(
        'dataContainer'    => DC_Table::class,
        'enableVersioning' => true,
        'onload_callback' => array(
            array(PbdKn\ContaoContaohabBundle\EventListener\RaspberryConfigPushCallback::class, '__invoke'),
        ),
        'sql'              => array(
            'keys' => array(
                'id' => 'primary'
            )
        ),
    ),
    'list'        => array(
        'sorting'           => array(
            'mode'        => 2, 
            'fields'      => array('geraeteTitle'),
            'flag'        => DataContainer::SORT_ASC,
            'panelLayout' => 'filter;sort,search,limit'
        ),
        'label'             => array(
            'fields' => array('geraeteTitle','geraeteID','geraeteUrl'),
            'format' => '%s (GeräteId: %s URL: %s)',
        ),
        'global_operations' => array(
            'pullRaspberryConfig' => array(
                'label'      => &$GLOBALS['TL_LANG'][$strTable]['pullRaspberryConfig'],
                'href'       => 'key=pullRaspberryConfig',
                'class'      => 'header_sync',
                'attributes' => 'onclick="return confirm(\'' . ($GLOBALS['TL_LANG'][$strTable]['pullRaspberryConfigConfirm'] ?? '') . '\')"',
            ),
            'pushRaspberryConfig' => array(
                'label'      => &$GLOBALS['TL_LANG'][$strTable]['pushRaspberryConfig'],
                'href'       => 'key=pushRaspberryConfig',
                'class'      => 'header_sync',
                'attributes' => 'onclick="return confirm(\'' . ($GLOBALS['TL_LANG'][$strTable]['pushRaspberryConfigConfirm'] ?? '') . '\')"',
            ),
            'all' => array(
                'href'       => 'act=select',
                'class'      => 'header_edit_all',
                'attributes' => 'onclick="Backend.getScrollOffset()" accesskey="e"'
            )
        ),
        'operations'        => array(
            'edit'   => array(
                'label' => &$GLOBALS['TL_LANG'][$strTable]['edit'],
                'href'  => 'act=edit',
                'icon'  => 'edit.svg'
            ),
            'copy'   => array(
                'label' => &$GLOBALS['TL_LANG'][$strTable]['copy'],
                'href'  => 'act=copy',
                'icon'  => 'copy.svg'
            ),
            'delete' => array(
                'label' => &$GLOBALS['TL_LANG'][$strTable]['delete'],
                'href'       => 'act=delete',
                'icon'       => 'delete.svg',
                'attributes' => 'onclick="if(!confirm(\'' . ($GLOBALS['TL_LANG']['MSC']['deleteConfirm'] ?? null) . '\'))return false;Backend.getScrollOffset()"'
            ),
            'show'   => array(
                'label' => &$GLOBALS['TL_LANG'][$strTable]['show'],
                'href'       => 'act=show',
                'icon'       => 'show.svg',
                'attributes' => 'style="margin-right:3px"'
            ),
        )
    ),
    'palettes'    => array(
        '__selector__' => ['pollQuietTime'],
        'default'      => '{first_legend},geraeteID,geraeteTitle,geraeteUrl,geraeteDescription;{poll_legend},pollInterval,pollQuietTime'
    ),
    'subpalettes' => array(
        'pollQuietTime' => 'pollQuietFrom,pollQuietTo',
    ),
    'fields'      => array(
        'id'             => array(
            'sql' => "int(10) unsigned NOT NULL auto_increment"
        ),
        'tstamp'         => array(
            'sql' => "int(10) unsigned NOT NULL default '0'"
        ),
        'geraeteID'          => array(
            'label'     => &$GLOBALS['TL_LANG'][$strTable]['geraeteID'], 
            'inputType' => 'text',
            'exclude'   => true,
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'flag'      => DataContainer::SORT_INITIAL_LETTER_ASC,
            'eval'      => array('mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'),
            'sql'       => "varchar(255) NOT NULL default ''"
        ),
        'geraeteTitle'          => array(
            'label'     => &$GLOBALS['TL_LANG'][$strTable]['geraeteTitle'], 
            'inputType' => 'text',
            'exclude'   => true,
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'flag'      => DataContainer::SORT_INITIAL_LETTER_ASC,
            'eval'      => array('mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'),
            'sql'       => "varchar(255) NOT NULL default ''"
        ),
        'geraeteUrl'          => array(
            'label'     => &$GLOBALS['TL_LANG'][$strTable]['geraeteUrl'], 
            'inputType' => 'text',
            'exclude'   => true,
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'flag'      => DataContainer::SORT_INITIAL_LETTER_ASC,
            'eval'      => array('mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50','rgxp'      => 'custom',),
            'save_callback' => [
                [tl_coh_geraete::class, 'validateHostOrIp']
             ],
            'sql'       => "varchar(255) NOT NULL default ''"
        ),
        'geraeteDescription'          => array(
            'label'     => &$GLOBALS['TL_LANG'][$strTable]['geraeteDescription'],
            'inputType' => 'textarea',
            'exclude'   => true,
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'flag'      => DataContainer::SORT_INITIAL_LETTER_ASC,
            'eval'      => [
                             'mandatory' => false,
                              'rows'      => 4,
                              'cols'      => 40,
                              'tl_class'  => 'w50',
                               
                           ],
            'sql'       => "varchar(2048) NOT NULL default ''"
        ),
        'pollInterval' => [
            'label' => &$GLOBALS['TL_LANG'][$strTable]['pollInterval'],
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'maxlength' => 9, 'tl_class' => 'w50'],
            'sql' => "int(10) unsigned NOT NULL default '0'",
        ],
        'pollQuietTime' => [
            'label' => &$GLOBALS['TL_LANG'][$strTable]['pollQuietTime'],
            'inputType' => 'checkbox',
            'eval' => ['submitOnChange' => true, 'tl_class' => 'w50 m12'],
            'sql' => "char(1) NOT NULL default ''",
        ],
        'pollQuietFrom' => [
            'label' => &$GLOBALS['TL_LANG'][$strTable]['pollQuietFrom'],
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 5, 'tl_class' => 'clr w50'],
            'save_callback' => [[tl_coh_geraete::class, 'validatePollTime']],
            'sql' => "varchar(5) NOT NULL default ''",
        ],
        'pollQuietTo' => [
            'label' => &$GLOBALS['TL_LANG'][$strTable]['pollQuietTo'],
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 5, 'tl_class' => 'w50'],
            'save_callback' => [[tl_coh_geraete::class, 'validatePollTime']],
            'sql' => "varchar(5) NOT NULL default ''",
        ],
    )
);



class tl_coh_geraete
{
    public function validatePollTime(string $value): string
    {
        if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $value)) {
            throw new \InvalidArgumentException($GLOBALS['TL_LANG']['tl_coh_geraete']['invalidPollTime']);
        }

        return $value;
    }

public function validateHostOrIp(string $value): string
{
    $value = trim($value);

    // HTTP-/HTTPS-Geräteadressen im Backend erlauben.
    if (preg_match('~^https?://~i', $value) && filter_var($value, FILTER_VALIDATE_URL)) {
        $host = trim((string) parse_url($value, PHP_URL_HOST), '[]');
        if (filter_var($host, FILTER_VALIDATE_IP)
            || preg_match('/^([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}$/D', $host)) {
            return $value;
        }
    }

    if ($this->isMyPvApiAccess($value)) {
        return $value;
    }

    if (filter_var($value, FILTER_VALIDATE_IP)) {
        return $value;
    }

    // einfache Hostname-Prüfung (z.B. "my-host.local" oder "example.com")
    if (preg_match('/^([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}$/', $value)) {
        return $value;
    }

    throw new \InvalidArgumentException(
        'Bitte eine gültige IP-Adresse, einen Hostnamen, eine HTTP-/HTTPS-Adresse oder my-PV API-Zugang im Format serialnummer:APIKey eingeben.'
    );
}

private function isMyPvApiAccess(string $value): bool
{
    if (!str_contains($value, ':')) {
        return false;
    }

    [$serial, $apiKey] = array_map('trim', explode(':', $value, 2));

    if (!preg_match('/^[0-9]{8,20}$/', $serial)) {
        return false;
    }

    return strlen($apiKey) >= 20
        && preg_match('/^[A-Za-z0-9._-]+$/', $apiKey) === 1;
}

}
