<?php
// Translated by evoc - webmaster of ImpressCMS
// $Id: version.php 2 2005-11-02 18:23:29Z skalpa $
//%%%%%%	Admin Module Name  Version 	%%%%%
define("_AM_DBUPDATED",_MD_AM_DBUPDATED);
define("_AM_VERSION_TITLE", 'Verifica la versione di ImpressCMS');
define("_AM_VERSION_NO_UPDATE", 'Stai utilizzando la pi&ugrave; recente versione di ImpressCMS!');
define("_AM_VERSION_UPDATE_NEEDED", 'C\'&egrave; una nuova versione di ImpressCMS! Il Progetto ImpressCMS raccomanda di aggiornare al pi&ugrave; presto con l\'ultimo rilascio disponibile.');
define("_AM_VERSION_MOREINFO", 'Clicca e segui il seguente link per avere pi&ugrave; informazioni dell\'ultima versione: ');

define("_AM_VERSION_CHECK_RSSDATA_EMPTY", 'Nessuna informazione disponibile per verificare l\'esistenza di una versione pi&ugrave; aggiornata.');
define("_AM_VERSION_CHANGELOG", 'Changelog');
define("_AM_VERSION_WARNING", 'Avviso');
define("_AM_VERSION_WARNING_NOT_A_FINAL", 'Sei pregato di notare che stai utilizzando una versione "Finale" di ImpressCMS e che l\'aggiornamento proposto non &egrave; invece una versione "Finale". Tutte le versioni che non hanno questa definizione non dovrebbero essere usate in un sito pubblicato. Se la tua installazione di ImpressCMS &egrave; al momento un sito in produzione, noi raccomandiamo di aspettare la versione finale. Maggiori informazioni possono essere trovate qui: <a href="http://wiki.impresscms.org/index.php?title=Final_release">qui</a>.');

define("_AM_VERSION_YOUR_VERSION", 'La tua versione di ImpressCMS:');
define("_AM_VERSION_LATEST_VERSION", 'Ultima versione di ImpressCMS:');
// Added in ImpressCMS 1.2
define("_AM_VERSION_OP_SYSTEM", 'Sistema operativo del server:');
define("_AM_VERSION_MYSQL_SYSTEM", 'Versione MYSQL:');
define("_AM_VERSION_PHP_SYSTEM", 'Versione PHP:');
define("_AM_VERSION_API_SYSTEM", 'Nome API:');
define("_AM_VERSION_SYSTEM_INFO", 'Clicca qui per vedere le caratteristiche del tuo ambiente server');
// Added in ImpressCMS 2.0.7
define('_AM_VERSION_UPGRADE_BUTTON', 'Aggiorna ora');
define('_AM_VERSION_UPGRADE_CONFIRM', 'Questa operazione sostituisce i file del core del sito. Hai fatto un backup dei file e del database?');
define('_AM_VERSION_UPGRADE_BACKUP', 'Fai prima un backup dei file e del database.');
define('_AM_VERSION_UPGRADE_NO_PACKAGE', 'Non esiste un pacchetto di aggiornamento automatico per la tua versione. Esegui l\'aggiornamento manualmente.');
define('_AM_VERSION_UPGRADE_SUCCESS', 'ImpressCMS &egrave; stato aggiornato:');
define('_AM_VERSION_UPGRADE_NEXT', 'Aggiorna ora il modulo Sistema per completare l\'aggiornamento. Questo svuota anche la cache del sito. Svuota poi la cache del browser.');
define('_AM_VERSION_UPGRADE_UPDATE_SYSTEM', 'Aggiorna il modulo Sistema');
define('_AM_VERSION_UPGRADE_PROTECTOR_UPDATED', 'Anche i file di Protector sono stati aggiornati.');
define('_AM_VERSION_UPGRADE_UPDATE_PROTECTOR', 'Aggiorna il modulo Protector');
define('_AM_VERSION_UPGRADE_PROTECTOR_SKIPPED', 'Protector NON &egrave; stato aggiornato. La nuova versione contiene un aggiornamento, ma il Protector di questo sito non &egrave; la versione che corrisponde alla tua versione precedente di ImpressCMS, oppure non &egrave; stato possibile verificarlo. Aggiornalo manualmente con il pacchetto completo: copia install/modules/protector/root/ nella cartella pubblica del sito e install/modules/protector/trust_path/ nel percorso sicuro (trust path).');
define('_AM_VERSION_UPGRADE_NOT_REMOVED', 'Questi file non sono pi&ugrave; utilizzati, ma non &egrave; stato possibile eliminarli. Eliminali manualmente:');
define('_AM_VERSION_UPGRADE_FAILED', 'L\'aggiornamento non &egrave; riuscito.');
define('_AM_VERSION_UPGRADE_COPIED', 'Questi file sono gi&agrave; stati sostituiti:');
define('_AM_VERSION_UPGRADE_ERR_TOKEN', 'Il token di sicurezza manca o &egrave; scaduto. Riprova.');
define('_AM_VERSION_UPGRADE_ERR_EXTENSION', 'Le estensioni PHP zip e curl sono necessarie per l\'aggiornamento.');
define('_AM_VERSION_UPGRADE_ERR_WORKPATH', 'Questa cartella o questo file nel percorso sicuro (trust path) non &egrave; scrivibile:');
define('_AM_VERSION_UPGRADE_ERR_DOWNLOAD', 'Non &egrave; stato possibile scaricare il pacchetto di aggiornamento:');
define('_AM_VERSION_UPGRADE_ERR_CHECKSUM', 'Il pacchetto scaricato &egrave; incompleto o danneggiato.');
define('_AM_VERSION_UPGRADE_ERR_ZIP', 'Non &egrave; stato possibile aprire o estrarre il pacchetto di aggiornamento.');
define('_AM_VERSION_UPGRADE_ERR_UNSAFE', 'Il pacchetto di aggiornamento contiene un percorso non sicuro:');
define('_AM_VERSION_UPGRADE_ERR_CONTENT', 'Il pacchetto di aggiornamento non contiene la versione prevista.');
define('_AM_VERSION_UPGRADE_ERR_WRITE', 'Non scrivibile:');
