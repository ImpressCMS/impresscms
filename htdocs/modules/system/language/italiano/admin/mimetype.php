<?php

define('_CO_ICMS_MIMETYPES','Mime types');
define('_CO_ICMS_MIMETYPES_DSC', 'Questa &egrave; una lista di mime types disponibile nel sistema.');
define('_CO_ICMS_MIMETYPE', 'Mime type');
define('_CO_ICMS_MIMETYPE_CREATE', 'Crea un mime type');
define('_CO_ICMS_MIMETYPE_CREATE_INFO', 'Completa questo modulo per aggiungere un nuovo mime type.');
define('_CO_ICMS_MIMETYPE_DELETE_CONFIRM', 'Vuoi davvero cancellare questo mime type dal sistema?');
define('_CO_ICMS_MIMETYPE_EDIT', 'Modifica un mime type');
define('_CO_ICMS_MIMETYPE_EDIT_INFO', 'Utilizza questo modulo per modificare i dati relativi a questo mime type.');
define('_CO_ICMS_MIMETYPE_INFO', 'Dati mime type');
define('_CO_ICMS_MIMETYPE_NOT_FOUND', 'Il mime type selezionato non &egrave; stato trovato.');

define('_CO_ICMS_MIMETYPE_CREATED', 'Il mime type &egrave; stato creato con successo.');
define('_CO_ICMS_MIMETYPE_MODIFIED', 'Il mime type &egrave; stato modificato con successo.');

define('_CO_ICMS_MIMETYPE_NAME', 'Tipo applicativo');
define('_CO_ICMS_MIMETYPE_NAME_DSC', "Tipo applicativo/Nome<div style='padding-top: 8px;'><span style='font-weight: normal;'>Inserisci l'applicativo associato a questa estensione.</span></div>");
define('_CO_ICMS_MIMETYPE_EXTENSION', 'Estensione file');
define('_CO_ICMS_MIMETYPE_EXTENSION_DSC', '');
define('_CO_ICMS_MIMETYPE_TYPES', "Mimetypes");
define("_CO_ICMS_MIMETYPE_TYPES_DSC", "Mimetypes<div style='padding-top: 8px;'><span style='font-weight: normal;'>Inserisci ogni mimetype associato all'estensione, separati da uno spazio. Il primo &egrave; il tipo principale. Aggiungi anche i tipi che il rilevamento del contenuto restituisce per i file validi (per esempio application/zip per .docx).</span></div>");


define('_CO_ICMS_MIMETYPES_EXPLAIN_TITLE', 'Cosa sono i Mime Types ?');
define("_CO_ICMS_MIMETYPES_EXPLAIN", "Ogni file caricato viene identificato tramite la sua estensione in questo elenco, e il suo contenuto deve corrispondere a uno dei mimetype di quell'estensione. Chi pu&ograve; caricare quali tipi si imposta per modulo e per contesto di caricamento, nella scheda <em>Permessi di caricamento</em>.");

// upload contexts and permissions (2.1)
define("_CO_ICMS_MIMETYPE_CATEGORY", "Categoria");
define("_CO_ICMS_MIMETYPE_CATEGORY_DSC", "Raggruppa i mimetype nella matrice dei permessi.");
define("_CO_ICMS_MIMETYPE_CAT_IMAGES", "Immagini");
define("_CO_ICMS_MIMETYPE_CAT_DOCUMENTS", "Documenti");
define("_CO_ICMS_MIMETYPE_CAT_ARCHIVES", "Archivi");
define("_CO_ICMS_MIMETYPE_CAT_AUDIO", "Audio");
define("_CO_ICMS_MIMETYPE_CAT_VIDEO", "Video");
define("_CO_ICMS_MIMETYPE_CAT_TEXT", "Testo e dati");
define("_CO_ICMS_MIMETYPE_CAT_OTHER", "Altro");
define("_CO_ICMS_MIMETYPE_ERR_NOEXTENSION", "L'estensione del file &egrave; obbligatoria.");
define("_CO_ICMS_MIMETYPE_ERR_NOTYPES", "Inserisci almeno un mimetype.");
define("_CO_ICMS_MIMETYPE_ERR_DUPLICATE", "Un altro mimetype usa gi&agrave; l'estensione %s.");
define("_CO_ICMS_MIMETYPE_TAB_REGISTRY", "Mimetype");
define("_CO_ICMS_MIMETYPE_TAB_CONTEXTS", "Contesti di caricamento");
define("_CO_ICMS_MIMETYPE_TAB_PERMISSIONS", "Permessi di caricamento");
define("_CO_ICMS_MIMETYPE_PERMS_DSC", "Scegli un modulo e un contesto di caricamento, poi seleziona quali gruppi possono caricare quali tipi di file. I webmaster non hanno diritti automatici: hanno bisogno dei permessi come qualsiasi altro gruppo.");
define("_CO_ICMS_MIMETYPE_PERMS_SELECT", "Seleziona un modulo e un contesto di caricamento.");
define("_CO_ICMS_MIMETYPE_PERMS_ALL", "tutti");
define("_CO_ICMS_MIMETYPE_PERMS_SAVED", "I permessi di caricamento sono stati salvati.");
define("_CO_ICMS_MIMETYPE_PERMS_INVALID", "Questo contesto di caricamento non esiste.");
define("_CO_ICMS_MIMETYPE_PERMS_NOWEBMASTER", "Il gruppo webmaster non ha permessi di caricamento in questo contesto: i webmaster non possono caricare file qui.");
define("_CO_ICMS_UPLOADCONTEXTS", "Contesti di caricamento");
define("_CO_ICMS_UPLOADCONTEXTS_DSC", "I contesti di caricamento sono i punti di un modulo in cui si possono caricare file. Ogni contesto ha i propri permessi.");
define("_CO_ICMS_UPLOADCONTEXT_HELP", "I moduli dichiarano i propri contesti di caricamento, che vengono creati quando il modulo viene installato o aggiornato. Ogni modulo ha anche un contesto <em>default</em>, usato per i caricamenti senza contesto. Puoi creare contesti aggiuntivi per un modulo, ma un tale contesto ha effetto solo quando il codice carica con quel nome: un modulo, un tema o codice personalizzato deve richiederlo, per esempio permettendoti di scegliere un contesto nelle sue preferenze. Un contesto che il modulo non dichiara pi&ugrave; viene conservato con i suoi permessi e segnato come <em>orfano</em>; eliminalo quando non serve pi&ugrave;.");
define("_CO_ICMS_UPLOADCONTEXT_MODULE", "Modulo");
define("_CO_ICMS_UPLOADCONTEXT_MODULE_DSC", "Il modulo a cui appartengono i caricamenti.");
define("_CO_ICMS_UPLOADCONTEXT_NAME", "Contesto");
define("_CO_ICMS_UPLOADCONTEXT_NAME_DSC", "Nome usato dal codice: lettere minuscole, cifre e trattini bassi, al massimo 40 caratteri.");
define("_CO_ICMS_UPLOADCONTEXT_TITLE", "Titolo");
define("_CO_ICMS_UPLOADCONTEXT_TITLE_DSC", "Nome mostrato ai webmaster.");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE", "Origine");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE_MODULE", "Dichiarato dal modulo");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE_ADMIN", "Creato da un webmaster");
define("_CO_ICMS_UPLOADCONTEXT_ORPHANED", "orfano");
define("_CO_ICMS_UPLOADCONTEXT_ORPHANED_DSC", "Il modulo non dichiara pi&ugrave; questo contesto. I suoi permessi sono conservati; puoi eliminarlo.");
define("_CO_ICMS_UPLOADCONTEXT_ACTIONS", "Azioni");
define("_CO_ICMS_UPLOADCONTEXT_PERMISSIONS", "Permessi");
define("_CO_ICMS_UPLOADCONTEXT_CREATE", "Crea un contesto di caricamento");
define("_CO_ICMS_UPLOADCONTEXT_CREATE_INFO", "Compila questo modulo per creare un contesto di caricamento per un modulo.");
define("_CO_ICMS_UPLOADCONTEXT_EDIT", "Modifica un contesto di caricamento");
define("_CO_ICMS_UPLOADCONTEXT_EDIT_INFO", "Usa questo modulo per modificare questo contesto di caricamento.");
define("_CO_ICMS_UPLOADCONTEXT_CREATED", "Il contesto di caricamento &egrave; stato creato.");
define("_CO_ICMS_UPLOADCONTEXT_MODIFIED", "Il contesto di caricamento &egrave; stato modificato.");
define("_CO_ICMS_UPLOADCONTEXT_DELETE_CONFIRM", "Vuoi davvero eliminare il contesto di caricamento %s e i suoi permessi?");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NAME", "Nome di contesto non valido: %s. Usa lettere minuscole, cifre e trattini bassi, al massimo 40 caratteri.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_MODULE", "Seleziona un modulo.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_EXISTS", "Il modulo ha gi&agrave; un contesto di caricamento chiamato %s.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NOTDELETABLE", "Si possono eliminare solo i contesti creati da un webmaster e i contesti orfani, e mai il contesto default.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NOTEDITABLE", "I contesti dichiarati da un modulo non si possono modificare qui.");
define("_CO_ICMS_UPLOADCONTEXT_DEFAULT", "Predefinito");
define("_CO_ICMS_UPLOADCONTEXT_AVATARS", "Avatar");
define("_CO_ICMS_UPLOADCONTEXT_IMAGES", "Gestore immagini");
define("_CO_ICMS_UPLOADCONTEXT_SMILIES", "Faccine");
define("_CO_ICMS_UPLOADCONTEXT_TPLSETS", "Set di template");
