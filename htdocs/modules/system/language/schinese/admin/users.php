<?php
// $Id: blauer-fisch $
//%%%%%%	Admin Module Name  Users 	%%%%%
if (!defined('_AM_DBUPDATED')) {define("_AM_DBUPDATED","数据库已更新!");}

define("_AM_AYSYWTDU","真的要删除用户 %s 吗?");
define("_AM_BYTHIS","这样的话，所有关于此用户的信息将会被永久移除.");
define("_AM_YES","是");
define("_AM_NO","否");
define("_AM_YMCACF","必须完成所有选项");
define("_AM_CNRNU","不能注册新用户");
define("_AM_EDEUSER","编辑/删除用户");
define("_AM_NICKNAME","不显示用户名");
define("_AM_MODIFYUSER","修改用户");
define("_AM_DELUSER","删除用户");
define("_AM_GO","Go!");
define("_AM_ADDUSER","添加用户");
define("_AM_NAME","用户名");
define("_AM_EMAIL","电子邮箱");
define("_AM_OPTION","选项");
define("_AM_AVATAR","头像");
define("_AM_THEME","主题");
define("_AM_AOUTVTEAD","允许其他用户看到此电子邮箱地址");
define("_AM_URL","URL");
define("_AM_ICQ","ICQ");
define("_AM_AIM","AIM");
define("_AM_YIM","YIM");
define("_AM_MSNM","MSNM");
define("_AM_LOCATION","来自");
define("_AM_OCCUPATION","现在");
define("_AM_INTEREST","兴趣");
define("_AM_RANK","等级");
define("_AM_NSRA","没有特别的等级");
define("_AM_NSRID","在数据库中没有特别的等级");
define("_AM_ACCESSLEV","访问级别");
define("_AM_SIGNATURE","签名");
define("_AM_PASSWORD","密码");
define("_AM_INDICATECOF","* 表示必填");
define("_AM_NOTACTIVE","此用户未被激活，你想要激活吗?");
define("_AM_UPDATEUSER","更新用户");
define("_AM_USERINFO","用户信息");
define("_AM_USERID","用户ID");
define("_AM_RETYPEPD","重新输入密码");
define("_AM_CHANGEONLY","(仅更改)");
define("_AM_USERPOST","用户的帖子");
define("_AM_STORIES","历史");
define("_AM_COMMENTS","留言");
define("_AM_PTBBTSDIYT","点击下面的按钮，同步数据，如果你觉得上述用户的帖子信息未显示其真正的状态");
define("_AM_SYNCHRONIZE","同步");
define("_AM_USERDONEXIT","用户不存在!");
define("_AM_STNPDNM","抱歉，密码不匹配，请检查后再输入");
define("_AM_CNGTCOM","不能获取全部的留言");
define("_AM_CNGTST","不能获取全部的历史");
define("_AM_CNUUSER","不能更新用户");
define("_AM_CNGUSERID","不能获取用户ID");
define("_AM_LIST","列表");
define("_AM_NOUSERS", "没有选择用户");

define("_AM_CNRNU2","新用户不能被添加至组: %s.");

define('_AM_BADPWD','不能使用此类密码, 密码中不应包含用户名.');

######################## Added in 1.2 ###################################
define("_AM_LOGINNAME","登录名");
define("_AM_REMOVED_USERS","已移除的用户");
define("_AM_ADMIN_CAN_NOT_BE_DELETEED","管理员用户不能被删除");
define("_AM_USERS_DELETEED","已删除");
define("_AM_COULD_NOT_DELETE","不能被删除");
define("_AM_A_USER_WITH_THIS_EMAIL_ADDRESS","使用此邮箱地址的用户");
define("_AM_ALREADY_EXISTS","邮箱已存在");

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
