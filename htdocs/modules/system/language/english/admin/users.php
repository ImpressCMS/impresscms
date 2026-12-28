<?php
// $Id: users.php 11034 2011-02-19 20:12:41Z skenow $
//%%%%%%	Admin Module Name  Users 	%%%%%
if (!defined('_AM_DBUPDATED')) {define("_AM_DBUPDATED","Database Updated Successfully!");}

define("_AM_AYSYWTDU","Are you sure you want to delete user %s?");
define("_AM_BYTHIS","By doing this all the info for this user will be removed permanently.");
define("_AM_YES","Yes");
define("_AM_NO","No");
define("_AM_YMCACF","You must complete all required fields");
define("_AM_CNRNU","Could not register new user.");
define("_AM_EDEUSER","Edit/Delete Users");
define("_AM_NICKNAME","Displayname");
define("_AM_MODIFYUSER","Modify User");
define("_AM_DELUSER","Delete User");
define("_AM_GO","Go!");
define("_AM_ADDUSER","Add User");
define("_AM_NAME","Name");
define("_AM_EMAIL","Email");
define("_AM_OPTION","Option");
define("_AM_AVATAR","Avatar");
define("_AM_THEME","Theme");
define("_AM_AOUTVTEAD","Allow other users to view this email address");
define("_AM_URL","URL");
define("_AM_ICQ","ICQ");
define("_AM_AIM","AIM");
define("_AM_YIM","YIM");
define("_AM_MSNM","MSNM");
define("_AM_LOCATION","Location");
define("_AM_OCCUPATION","Occupation");
define("_AM_INTEREST","Interest");
define("_AM_RANK","Rank");
define("_AM_NSRA","No Special Rank Assigned");
define("_AM_NSRID","No Special Ranks in Database");
define("_AM_ACCESSLEV","Access Level");
define("_AM_SIGNATURE","Signature");
define("_AM_PASSWORD","Password");
define("_AM_INDICATECOF","* indicates required fields");
define("_AM_NOTACTIVE","This user has not been activated. Do you wish to activate this user?");
define("_AM_UPDATEUSER","Update User");
define("_AM_USERINFO","User Info");
define("_AM_USERID","User ID");
define("_AM_RETYPEPD","Retype Password");
define("_AM_CHANGEONLY","(for changes only)");
define("_AM_USERPOST","User Posts");
define("_AM_STORIES","Stories");
define("_AM_COMMENTS","Comments");
define("_AM_PTBBTSDIYT","Push the button below to synchronize data if you think the above user posts info does not seem to indicate the actual status");
define("_AM_SYNCHRONIZE","Synchronize");
define("_AM_USERDONEXIT","User doesn't exist!");
define("_AM_STNPDNM","Sorry, the new passwords do not match. Click back and try again");
define("_AM_CNGTCOM","Could not get total comments");
define("_AM_CNGTST","Could not get total stories");
define("_AM_CNUUSER","Could not update user");
define("_AM_CNGUSERID","Could not get user IDS");
define("_AM_LIST","List");
define("_AM_NOUSERS", "No users selected");

define("_AM_CNRNU2","The new user could not be added to groups: %s.");

define('_AM_BADPWD','Bad Password, Password can not contain username.');

######################## Added in 1.2 ###################################
define("_AM_LOGINNAME","Loginname");
define("_AM_REMOVED_USERS","Removed Users");
define("_AM_ADMIN_CAN_NOT_BE_DELETEED","Admin user cannot be deleted");
define("_AM_USERS_DELETEED","deleted");
define("_AM_COULD_NOT_DELETE","Could not delete");
define("_AM_A_USER_WITH_THIS_EMAIL_ADDRESS","A user with this email address");
define("_AM_ALREADY_EXISTS","already exists");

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
