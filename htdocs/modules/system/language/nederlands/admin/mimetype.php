<?php

define('_CO_ICMS_MIMETYPES','Mime types');
define('_CO_ICMS_MIMETYPES_DSC', 'Hier is een overzicht van de beschikbare mime types die beschikbaar zijn in het systeem.');
define('_CO_ICMS_MIMETYPE', 'Mime type');
define('_CO_ICMS_MIMETYPE_CREATE', 'Mime type aanmaken');
define('_CO_ICMS_MIMETYPE_CREATE_INFO', 'Vul dit formulier in om een mime type toe te voegen.');
define('_CO_ICMS_MIMETYPE_DELETE_CONFIRM', 'Wilt u dit mime type verwijderen van het systeem ?');
define('_CO_ICMS_MIMETYPE_EDIT', 'Mime type aanpassen');
define('_CO_ICMS_MIMETYPE_EDIT_INFO', 'Vul dit formulier in om een mime type aan te passen.');
define('_CO_ICMS_MIMETYPE_INFO', 'Mime type informatie');
define('_CO_ICMS_MIMETYPE_NOT_FOUND', 'Het geselecteerde mime type is niet gevonden.');

define('_CO_ICMS_MIMETYPE_CREATED', 'Het mime type is succesvol aangemaakt.');
define('_CO_ICMS_MIMETYPE_MODIFIED', 'Het mime type is succesvol aangepast.');

define('_CO_ICMS_MIMETYPE_NAME', 'Applicatie type');
define('_CO_ICMS_MIMETYPE_NAME_DSC', "Applicatie type/naam<div style='padding-top: 8px;'><span style='font-weight: normal;'>Geef de aplicatie op die gekoppeld is aan deze extensie.</span></div>");
define('_CO_ICMS_MIMETYPE_EXTENSION', 'Bestandsextensie');
define('_CO_ICMS_MIMETYPE_EXTENSION_DSC', '');
define('_CO_ICMS_MIMETYPE_TYPES', "Mime types");
define("_CO_ICMS_MIMETYPE_TYPES_DSC", "Mimetypes<div style='padding-top: 8px;'><span style='font-weight: normal;'>Geef elk mimetype op dat bij de extensie hoort, gescheiden door een spatie. Het eerste is het hoofdtype. Voeg ook de types toe die de inhoudsdetectie voor geldige bestanden teruggeeft (bijvoorbeeld application/zip voor .docx).</span></div>");


define('_CO_ICMS_MIMETYPES_EXPLAIN_TITLE', 'Wat zijn mime types ?');
define("_CO_ICMS_MIMETYPES_EXPLAIN", "Elk ge&uuml;pload bestand wordt via zijn extensie in deze lijst herkend, en de inhoud moet overeenkomen met een van de mimetypes van die extensie. Wie welke types mag uploaden, stel je per module en per uploadcontext in, in het tabblad <em>Uploadrechten</em>.");

// upload contexts and permissions (2.1)
define("_CO_ICMS_MIMETYPE_CATEGORY", "Categorie");
define("_CO_ICMS_MIMETYPE_CATEGORY_DSC", "Groepeert de mimetypes in de rechtenmatrix.");
define("_CO_ICMS_MIMETYPE_CAT_IMAGES", "Afbeeldingen");
define("_CO_ICMS_MIMETYPE_CAT_DOCUMENTS", "Documenten");
define("_CO_ICMS_MIMETYPE_CAT_ARCHIVES", "Archieven");
define("_CO_ICMS_MIMETYPE_CAT_AUDIO", "Audio");
define("_CO_ICMS_MIMETYPE_CAT_VIDEO", "Video");
define("_CO_ICMS_MIMETYPE_CAT_TEXT", "Tekst en data");
define("_CO_ICMS_MIMETYPE_CAT_OTHER", "Andere");
define("_CO_ICMS_MIMETYPE_ERR_NOEXTENSION", "De bestandsextensie is verplicht.");
define("_CO_ICMS_MIMETYPE_ERR_NOTYPES", "Geef minstens &eacute;&eacute;n mimetype op.");
define("_CO_ICMS_MIMETYPE_ERR_DUPLICATE", "Een ander mimetype gebruikt de extensie %s al.");
define("_CO_ICMS_MIMETYPE_TAB_REGISTRY", "Mimetypes");
define("_CO_ICMS_MIMETYPE_TAB_CONTEXTS", "Uploadcontexts");
define("_CO_ICMS_MIMETYPE_TAB_PERMISSIONS", "Uploadrechten");
define("_CO_ICMS_MIMETYPE_PERMS_DSC", "Kies een module en een uploadcontext, en vink aan welke groepen er welke bestandstypes mogen uploaden. Webmasters hebben geen automatische rechten: ze hebben rechten nodig zoals elke andere groep.");
define("_CO_ICMS_MIMETYPE_PERMS_SELECT", "Kies een module en een uploadcontext.");
define("_CO_ICMS_MIMETYPE_PERMS_ALL", "alle");
define("_CO_ICMS_MIMETYPE_PERMS_SAVED", "De uploadrechten zijn opgeslagen.");
define("_CO_ICMS_MIMETYPE_PERMS_INVALID", "Deze uploadcontext bestaat niet.");
define("_CO_ICMS_MIMETYPE_PERMS_NOWEBMASTER", "De groep webmasters heeft in deze context geen uploadrechten: webmasters kunnen hier geen bestanden uploaden.");
define("_CO_ICMS_UPLOADCONTEXTS", "Uploadcontexts");
define("_CO_ICMS_UPLOADCONTEXTS_DSC", "Uploadcontexts zijn de plaatsen binnen een module waar bestanden ge&uuml;pload kunnen worden. Elke context heeft zijn eigen rechten.");
define("_CO_ICMS_UPLOADCONTEXT_HELP", "Modules declareren hun uploadcontexts; die worden aangemaakt wanneer de module ge&iuml;nstalleerd of bijgewerkt wordt. Elke module heeft ook een context <em>default</em>, die gebruikt wordt voor uploads zonder context. Je kan zelf extra contexts voor een module aanmaken, maar zo'n context werkt pas wanneer code met die naam uploadt: een module, thema of eigen code moet erom vragen, bijvoorbeeld doordat je in de voorkeuren een context kan kiezen. Een context die de module niet meer declareert, blijft bestaan met zijn rechten en wordt gemarkeerd als <em>verweesd</em>; verwijder hem wanneer je hem niet meer nodig hebt.");
define("_CO_ICMS_UPLOADCONTEXT_MODULE", "Module");
define("_CO_ICMS_UPLOADCONTEXT_MODULE_DSC", "De module waartoe de uploads behoren.");
define("_CO_ICMS_UPLOADCONTEXT_NAME", "Context");
define("_CO_ICMS_UPLOADCONTEXT_NAME_DSC", "Naam die de code gebruikt: kleine letters, cijfers en underscores, maximaal 40 tekens.");
define("_CO_ICMS_UPLOADCONTEXT_TITLE", "Titel");
define("_CO_ICMS_UPLOADCONTEXT_TITLE_DSC", "Naam die webmasters te zien krijgen.");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE", "Herkomst");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE_MODULE", "Gedeclareerd door de module");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE_ADMIN", "Aangemaakt door een webmaster");
define("_CO_ICMS_UPLOADCONTEXT_ORPHANED", "verweesd");
define("_CO_ICMS_UPLOADCONTEXT_ORPHANED_DSC", "De module declareert deze context niet meer. De rechten blijven bewaard; je kan hem verwijderen.");
define("_CO_ICMS_UPLOADCONTEXT_ACTIONS", "Acties");
define("_CO_ICMS_UPLOADCONTEXT_PERMISSIONS", "Rechten");
define("_CO_ICMS_UPLOADCONTEXT_CREATE", "Uploadcontext aanmaken");
define("_CO_ICMS_UPLOADCONTEXT_CREATE_INFO", "Vul dit formulier in om een uploadcontext voor een module aan te maken.");
define("_CO_ICMS_UPLOADCONTEXT_EDIT", "Uploadcontext bewerken");
define("_CO_ICMS_UPLOADCONTEXT_EDIT_INFO", "Gebruik dit formulier om deze uploadcontext te bewerken.");
define("_CO_ICMS_UPLOADCONTEXT_CREATED", "De uploadcontext is aangemaakt.");
define("_CO_ICMS_UPLOADCONTEXT_MODIFIED", "De uploadcontext is gewijzigd.");
define("_CO_ICMS_UPLOADCONTEXT_DELETE_CONFIRM", "Wil je de uploadcontext %s en zijn rechten echt verwijderen?");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NAME", "Ongeldige contextnaam: %s. Gebruik kleine letters, cijfers en underscores, maximaal 40 tekens.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_MODULE", "Kies een module.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_EXISTS", "De module heeft al een uploadcontext met de naam %s.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NOTDELETABLE", "Enkel contexts die een webmaster aanmaakte en verweesde contexts kunnen verwijderd worden, en nooit de context default.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NOTEDITABLE", "Contexts die een module declareert, kunnen hier niet bewerkt worden.");
define("_CO_ICMS_UPLOADCONTEXT_DEFAULT", "Standaard");
define("_CO_ICMS_UPLOADCONTEXT_AVATARS", "Avatars");
define("_CO_ICMS_UPLOADCONTEXT_IMAGES", "Afbeeldingenbeheer");
define("_CO_ICMS_UPLOADCONTEXT_SMILIES", "Smilies");
define("_CO_ICMS_UPLOADCONTEXT_TPLSETS", "Templatesets");
?>
