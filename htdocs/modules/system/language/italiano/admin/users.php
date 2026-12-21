<?php
// 08/2008 Updated and adapted for ImpressCMS by evoc - webmaster of www.impresscms.it
// Published by ImpressCMS Italian Official Support Site - www.impresscms.it
// Updated by evoc - webmaster of ImpressCMS
// Updated by Ianez - Xoops Italia Staff
// Original translation by Marco Ragogna (blueangel)
// $Id: users.php 1029 2007-09-09 03:49:25Z phppp $
//%%%%%%	Admin Module Name  Users 	%%%%%
define("_AM_DBUPDATED","Database aggiornato con successo!");

define("_AM_AYSYWTDU","Sei certo di voler eliminare l'utente %s?");
define("_AM_BYTHIS","Con questa operazione anche tutti i dati relativi all'utente verranno definitivamente cancellati.");
define("_AM_YES","S&igrave;");
define("_AM_NO","No");
define("_AM_YMCACF","Devi compilare tutti i campi obbligatori!");
define("_AM_CNRNU","Impossibile registrare il nuovo utente.");
define("_AM_EDEUSER","Modifica/Elimina Utenti");
define("_AM_NICKNAME","Nick");
define("_AM_MODIFYUSER","Modifica Utente");
define("_AM_DELUSER","Elimina Utente");
define("_AM_GO","Vai!");
define("_AM_ADDUSER","Aggiungi Utente");
define("_AM_NAME","Nome");
define("_AM_EMAIL","Indirizzo email");
define("_AM_OPTION","Opzioni");
define("_AM_AVATAR","Avatar");
define("_AM_THEME","Tema");
define("_AM_AOUTVTEAD","Consenti ad altri utenti di visualizzare questo indirizzo email?");
define("_AM_URL","Sito web");
define("_AM_ICQ","ICQ");
define("_AM_AIM","AIM");
define("_AM_YIM","YIM");
define("_AM_MSNM","MSNM");
define("_AM_LOCATION","Localit&agrave;");
define("_AM_OCCUPATION","Occupazione");
define("_AM_INTEREST","Interessi");
define("_AM_RANK","Livello");
define("_AM_NSRA","Nessun livello speciale assegnato");
define("_AM_NSRID","Nessun livello speciale nel database");
define("_AM_ACCESSLEV","Livello di accesso");
define("_AM_SIGNATURE","Firma");
define("_AM_PASSWORD","Password");
define("_AM_INDICATECOF","* campi obbligatori");
define("_AM_NOTACTIVE","Questo utente non &egrave; ancora stato attivato. Vuoi attivare l'account dell'utente?");
define("_AM_UPDATEUSER","Utente modificato");
define("_AM_USERINFO","Dati utente");
define("_AM_USERID","ID utente");
define("_AM_RETYPEPD","Re-inserisci la password");
define("_AM_CHANGEONLY","(solo per modificarla)");
define("_AM_USERPOST","Messaggi utente");
define("_AM_STORIES","Articoli");
define("_AM_COMMENTS","Commenti");
define("_AM_PTBBTSDIYT","Premi il pulsante che segue per sincronizzare i dati se pensi che il numero dei messaggi inviati dall'utente non corrispondano al valore presente nel database.<br />");
define("_AM_SYNCHRONIZE","Sincronizza");
define("_AM_USERDONEXIT","L'utente non esiste!");
define("_AM_STNPDNM","Spiacenti, le due password sono diverse. Torna indietro e riprova!");
define("_AM_CNGTCOM","Impossibile ottenere il numero totale dei commenti");
define("_AM_CNGTST","Impossibile ottenere il numero totale delle news");
define("_AM_CNUUSER","Impossibile aggiornare il profilo dell'utente");
define("_AM_CNGUSERID","Impossibile ottenere l'ID dell'utente");
define("_AM_LIST","Elenca");
define("_AM_NOUSERS", "Nessun utente selezionato");

define("_AM_CNRNU2","Impossibile aggiungere il nuovo utente al gruppo: %s.");

define('_AM_BADPWD','Password scadente. La password non pu&ograve; contenere il nome utente.');
######################## Added in 1.2 ###################################
define("_AM_LOGINNAME","Nome Login");
define("_AM_REMOVED_USERS","Utenti rimossi");
define("_AM_ADMIN_CAN_NOT_BE_DELETEED","L'utente amministrativo non pu&ograve; essere rimosso");
define("_AM_USERS_DELETEED","eliminato");
define("_AM_COULD_NOT_DELETE","non &egrave; possibile eliminare");
define("_AM_A_USER_WITH_THIS_EMAIL_ADDRESS","Un utente con questo indirizzo email");
define("_AM_ALREADY_EXISTS","esiste gia");

######################## Added in 2.1 ###################################
// one Users entry replaces Find Users and Mail Users
define("_AM_USERS_STATUS", "Status");
define("_AM_USERS_STATUS_ACTIVE", "Active");
define("_AM_USERS_STATUS_INACTIVE", "Not activated");
define("_AM_USERS_STATUS_REMOVED", "Removed");
define("_AM_USERS_REGDATE", "Joined");
define("_AM_USERS_LASTLOGIN", "Last login");
define("_AM_USERS_POSTS", "Posts");
define("_AM_USERS_CREATED", "The user has been created.");
define("_AM_USERS_MODIFIED", "The user has been updated.");
define("_AM_USERS_BACK_TO_LIST", "Back to the users list");
define("_AM_USERS_ALREADY_REMOVED", "User %s has already been removed.");
define("_AM_USERS_REACTIVATE", "Reactivate");
define("_AM_USERS_REACTIVATE_CONFIRM", "Do you want to activate user %s?");
define("_AM_USERS_INACTIVE_NOTICE", "This user has not been activated yet.");
define("_AM_USERS_REMOVED_NOTICE", "This user has been removed. After reactivating, set a new password so the user can log in again.");
define("_AM_USERS_FILTER", "Filter users");
define("_AM_USERS_FILTER_ON", "filter applied");
define("_AM_USERS_FILTER_APPLY", "Apply filter");
define("_AM_USERS_FILTER_RESET", "Reset filter");
define("_AM_USERS_FILTER_APPLIED", "The filter has been applied.");
define("_AM_USERS_FILTER_CLEARED", "The filter has been reset.");
define("_AM_USERS_LASTLOGMORE", "Last login is more than X days ago");
define("_AM_USERS_LASTLOGLESS", "Last login is less than X days ago");
define("_AM_USERS_REGMORE", "Joined more than X days ago");
define("_AM_USERS_REGLESS", "Joined less than X days ago");
define("_AM_USERS_POSTSMORE", "Number of posts is greater than");
define("_AM_USERS_POSTSLESS", "Number of posts is less than");
define("_AM_USERS_MAIL_SELECTED", "Send a message to the selected users");
define("_AM_USERS_MAIL_FILTERED_BUTTON", "Send a message to all users matching the filter");
define("_AM_USERS_MAIL_FILTERED", "All %s users matching the current filter");
define("_AM_USERS_MAIL_INCLUDE_NOMAIL", "Also send to users who do not accept mail from the site");
define("_AM_USERS_MAIL_TITLE", "Send Message to Users");
define("_AM_USERS_MAIL_TO", "Send to:");
define("_AM_USERS_MAIL_FROMNAME", "From Name (email only)");
define("_AM_USERS_MAIL_FROMEMAIL", "From Email (email only)");
define("_AM_USERS_MAIL_SUBJECT", "Subject");
define("_AM_USERS_MAIL_BODY", "Body");
define("_AM_USERS_MAIL_TAGS", "Useful Tags:");
define("_AM_USERS_MAIL_TAGS1", "{X_UID} will print user id");
define("_AM_USERS_MAIL_TAGS2", "{X_UNAME} will print user name");
define("_AM_USERS_MAIL_TAGS3", "{X_UEMAIL} will print user email");
define("_AM_USERS_MAIL_TAGS4", "{X_UACTLINK} will print user activation link");
define("_AM_USERS_MAIL_SENDTO", "Send as");
define("_AM_USERS_PM", "Private Message");
define("_AM_USERS_MAIL_SENT", "Sent Users");
define("_AM_USERS_MAIL_SENTNUM", "%s - %s (total: %s users)");
define("_AM_USERS_MAIL_NEXT", "Next");
define("_AM_USERS_MAIL_NOMATCH", "No user matched");
define("_AM_USERS_MAIL_DONE", "Sending message completed.");
