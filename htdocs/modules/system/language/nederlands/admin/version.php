<?php
// $Id: version.php 10326 2010-07-11 18:54:25Z malanciault $
//%%%%%%	Admin Module Name  Version 	%%%%%
if (!defined('_AM_DBUPDATED')) {define('_AM_DBUPDATED', 'Database succesvol bijgewerkt!');
}
define('_AM_VERSION_TITLE', 'ImpressCMS Versie Controle');
define('_AM_VERSION_NO_UPDATE', 'U maakt gebruik van de meest recente versie van ImpressCMS !');
define('_AM_VERSION_UPDATE_NEEDED', 'Er is een nieuwe versie van ImpressCMS ! Het ImpressCMS Project adviseert ten zeerste om altijd de meest recente versie te gebruiken.');
define('_AM_VERSION_MOREINFO', 'Klik op de volgende link om meer informatie te krijgen over de meest recente uitgave: ');
define('_AM_VERSION_CHECK_RSSDATA_EMPTY', 'Er was geen informatie beschikbaar om te controleren op een meer recente uitgave.');
define('_AM_VERSION_CHANGELOG', 'Changelog');
define('_AM_VERSION_WARNING', 'Waarschuwing');
define('_AM_VERSION_WARNING_NOT_A_FINAL', 'Let er op dat u op dit moment gebruik maakt van een "Final" versie van ImpressCMS en dat de voorgestelde bijgewerkte uitgave niet een "Final" uitgave betreft. Alle uitgaven anders dan een "Final" dienen niet te worden gebruikt in een productie omgeving. Wanneer uw installatie functioneert in een operationele omgeving, raden wij u aan te wachten met het bijwerken tot een final uitgave.');

define("_AM_VERSION_YOUR_VERSION", 'Uw ImpressCMS Versie:');
define('_AM_VERSION_LATEST_VERSION', 'Meest recente ImpressCMS Versie:');
// Added in ImpressCMS 1.2
define('_AM_VERSION_OP_SYSTEM', 'Server\'s Operating Systeem:');
define('_AM_VERSION_MYSQL_SYSTEM', 'Uw MYSQL versie:');
define('_AM_VERSION_PHP_SYSTEM', 'Uw PHP versie:');
define('_AM_VERSION_API_SYSTEM', 'Uw API naam:');
define('_AM_VERSION_SYSTEM_INFO', 'Klik hier om uw systeem informatie te bekijken');
// Added in ImpressCMS 2.0.7
define('_AM_VERSION_UPGRADE_BUTTON', 'Nu upgraden');
define('_AM_VERSION_UPGRADE_CONFIRM', 'Dit vervangt de core-bestanden van uw site. Hebt u een back-up gemaakt van uw bestanden en database?');
define('_AM_VERSION_UPGRADE_BACKUP', 'Maak eerst een back-up van uw bestanden en database.');
define('_AM_VERSION_UPGRADE_NO_PACKAGE', 'Er is geen automatisch upgradepakket voor uw versie. Voer de upgrade handmatig uit.');
define('_AM_VERSION_UPGRADE_SUCCESS', 'ImpressCMS is bijgewerkt:');
define('_AM_VERSION_UPGRADE_NEXT', 'Werk nu de systeemmodule bij om de upgrade te voltooien. Dit maakt ook de cache van de site leeg. Maak daarna de cache van uw browser leeg.');
define('_AM_VERSION_UPGRADE_UPDATE_SYSTEM', 'Systeemmodule bijwerken');
define('_AM_VERSION_UPGRADE_PROTECTOR_UPDATED', 'Ook de bestanden van Protector zijn bijgewerkt.');
define('_AM_VERSION_UPGRADE_UPDATE_PROTECTOR', 'Protector-module bijwerken');
define('_AM_VERSION_UPGRADE_PROTECTOR_SKIPPED', 'Protector is NIET bijgewerkt. De nieuwe release bevat er een update voor, maar de Protector op deze site is niet de versie die bij uw vorige ImpressCMS-versie hoort, of dat kon niet worden gecontroleerd. Werk Protector handmatig bij met het volledige pakket: kopieer install/modules/protector/root/ naar uw webroot en install/modules/protector/trust_path/ naar uw trust path.');
define('_AM_VERSION_UPGRADE_NOT_REMOVED', 'Deze bestanden worden niet meer gebruikt, maar konden niet worden verwijderd. Verwijder ze handmatig:');
define('_AM_VERSION_UPGRADE_FAILED', 'De upgrade is mislukt.');
define('_AM_VERSION_UPGRADE_COPIED', 'Deze bestanden zijn al vervangen:');
define('_AM_VERSION_UPGRADE_ERR_TOKEN', 'Het beveiligingstoken ontbreekt of is verlopen. Probeer het opnieuw.');
define('_AM_VERSION_UPGRADE_ERR_EXTENSION', 'De PHP-extensies zip en curl zijn vereist voor de upgrade.');
define('_AM_VERSION_UPGRADE_ERR_WORKPATH', 'Deze map of dit bestand in het trust path is niet schrijfbaar:');
define('_AM_VERSION_UPGRADE_ERR_DOWNLOAD', 'Het upgradepakket kon niet worden gedownload:');
define('_AM_VERSION_UPGRADE_ERR_CHECKSUM', 'Het gedownloade pakket is onvolledig of beschadigd.');
define('_AM_VERSION_UPGRADE_ERR_ZIP', 'Het upgradepakket kon niet worden geopend of uitgepakt.');
define('_AM_VERSION_UPGRADE_ERR_UNSAFE', 'Het upgradepakket bevat een onveilig pad:');
define('_AM_VERSION_UPGRADE_ERR_CONTENT', 'Het upgradepakket bevat niet de verwachte versie.');
define('_AM_VERSION_UPGRADE_ERR_WRITE', 'Niet schrijfbaar:');
?>