<?php
// fichier:  .../modules/system/templates/admin/system_adm_version.html
//version du module systéme du site
define("_AM_DBUPDATED","Base de donn&eacute;es mise &agrave; jour avec succ&egrave;s !");
define("_AM_VERSION_TITLE", 'contr&ocirc;le de la version de ImpressCMS');
define("_AM_VERSION_NO_UPDATE", 'Vous utilisez bien la derni&egrave;re version de ImpressCMS !');
define("_AM_VERSION_UPDATE_NEEDED", 'Il y a une nouvelle version de ImpressCMS ! ImpressCMS Project recommande fortement de toujours utiliser la derni&egrave;re version.');
define("_AM_VERSION_MOREINFO", 'Cliquez sur le lien suivant pour obtenir de plus amples renseignements sur la derni&egrave;re version: ');
define("_AM_VERSION_CHECK_RSSDATA_EMPTY", 'Aucune information est disponible pour v&eacute;rifier la mise &agrave; jour.');
define("_AM_VERSION_CHANGELOG", 'Changelog');
define("_AM_VERSION_WARNING", 'Avertissement');
define("_AM_VERSION_WARNING_NOT_A_FINAL", 'Toutes les versions autres que "Final" ne doivent pas &ecirc;tre utilis&eacute; sur le web. Si vous testez une version autre que final/stable en local, nous vous recommandons d\'attendre une version "Final" pour la mise en ligne. Plus d\'infos peut &ecirc;tre trouv&eacute;e: <a href="http://wiki.impresscms.org/index.php?title=Final_release">ici</a>.');
define("_AM_VERSION_YOUR_VERSION", 'Votre version de ImpressCMS est:');
define("_AM_VERSION_LATEST_VERSION", 'La derni&egrave;re version de ImpressCMS est:');
// Added in ImpressCMS 2.0.7
define('_AM_VERSION_UPGRADE_BUTTON', 'Mettre &agrave; jour maintenant');
define('_AM_VERSION_UPGRADE_CONFIRM', 'Cette op&eacute;ration remplace les fichiers du noyau de votre site. Avez-vous sauvegard&eacute; vos fichiers et votre base de donn&eacute;es ?');
define('_AM_VERSION_UPGRADE_BACKUP', 'Sauvegardez d\'abord vos fichiers et votre base de donn&eacute;es.');
define('_AM_VERSION_UPGRADE_NO_PACKAGE', 'Il n\'y a pas de paquet de mise &agrave; jour automatique pour votre version. Veuillez faire la mise &agrave; jour manuellement.');
define('_AM_VERSION_UPGRADE_SUCCESS', 'ImpressCMS a &eacute;t&eacute; mis &agrave; jour :');
define('_AM_VERSION_UPGRADE_NEXT', 'Mettez maintenant &agrave; jour le module Syst&egrave;me pour terminer. Cela vide aussi le cache du site. Videz ensuite le cache de votre navigateur.');
define('_AM_VERSION_UPGRADE_UPDATE_SYSTEM', 'Mettre &agrave; jour le module Syst&egrave;me');
define('_AM_VERSION_UPGRADE_PROTECTOR_UPDATED', 'Les fichiers de Protector ont aussi &eacute;t&eacute; mis &agrave; jour.');
define('_AM_VERSION_UPGRADE_UPDATE_PROTECTOR', 'Mettre &agrave; jour le module Protector');
define('_AM_VERSION_UPGRADE_PROTECTOR_SKIPPED', 'Protector n\'a PAS &eacute;t&eacute; mis &agrave; jour. La nouvelle version contient une mise &agrave; jour de Protector, mais celui de ce site n\'est pas la version qui correspond &agrave; votre version pr&eacute;c&eacute;dente d\'ImpressCMS, ou cela n\'a pas pu &ecirc;tre v&eacute;rifi&eacute;. Veuillez le mettre &agrave; jour manuellement avec le paquet complet : copiez install/modules/protector/root/ vers la racine web et install/modules/protector/trust_path/ vers le dossier de s&eacute;curit&eacute; (trust path).');
define('_AM_VERSION_UPGRADE_NOT_REMOVED', 'Ces fichiers ne sont plus utilis&eacute;s, mais n\'ont pas pu &ecirc;tre supprim&eacute;s. Veuillez les supprimer manuellement :');
define('_AM_VERSION_UPGRADE_FAILED', 'La mise &agrave; jour a &eacute;chou&eacute;.');
define('_AM_VERSION_UPGRADE_COPIED', 'Ces fichiers ont d&eacute;j&agrave; &eacute;t&eacute; remplac&eacute;s :');
define('_AM_VERSION_UPGRADE_ERR_TOKEN', 'Le jeton de s&eacute;curit&eacute; est absent ou expir&eacute;. Veuillez r&eacute;essayer.');
define('_AM_VERSION_UPGRADE_ERR_EXTENSION', 'Les extensions PHP zip et curl sont n&eacute;cessaires pour la mise &agrave; jour.');
define('_AM_VERSION_UPGRADE_ERR_WORKPATH', 'Ce dossier ou fichier du dossier de s&eacute;curit&eacute; (trust path) n\'est pas accessible en &eacute;criture :');
define('_AM_VERSION_UPGRADE_ERR_DOWNLOAD', 'Le paquet de mise &agrave; jour n\'a pas pu &ecirc;tre t&eacute;l&eacute;charg&eacute; :');
define('_AM_VERSION_UPGRADE_ERR_CHECKSUM', 'Le paquet t&eacute;l&eacute;charg&eacute; est incomplet ou endommag&eacute;.');
define('_AM_VERSION_UPGRADE_ERR_ZIP', 'Le paquet de mise &agrave; jour n\'a pas pu &ecirc;tre ouvert ou extrait.');
define('_AM_VERSION_UPGRADE_ERR_UNSAFE', 'Le paquet de mise &agrave; jour contient un chemin dangereux :');
define('_AM_VERSION_UPGRADE_ERR_CONTENT', 'Le paquet de mise &agrave; jour ne contient pas la version attendue.');
define('_AM_VERSION_UPGRADE_ERR_WRITE', 'Non accessible en &eacute;criture :');
?>