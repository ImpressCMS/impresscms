# Adding dynamic block area/position system - TheRpLima - 2007-10-21
#
# Dumping data for table `block_positions`
#
INSERT INTO `block_positions` VALUES (1,'canvas_left','_AM_SBLEFT',NULL,1,'L')
, (2,'canvas_right','_AM_SBRIGHT',NULL,1,'L')
, (3,'page_topleft','_AM_CBLEFT',NULL,1,'C')
, (4,'page_topcenter','_AM_CBCENTER',NULL,1,'C')
, (5,'page_topright','_AM_CBRIGHT',NULL,1,'C')
, (6,'page_bottomleft','_AM_CBBOTTOMLEFT',NULL,1,'C')
, (7,'page_bottomcenter','_AM_CBBOTTOM',NULL,1,'C')
, (8,'page_bottomright','_AM_CBBOTTOMRIGHT',NULL,1,'C')
, (9,'canvas_left_admin','_AM_SBLEFT_ADMIN',NULL,1,'L')
, (10,'canvas_right_admin','_AM_SBRIGHT_ADMIN',NULL,1,'L')
, (11,'page_topleft_admin','_AM_CBLEFT_ADMIN',NULL,1,'C')
, (12,'page_topcenter_admin','_AM_CBCENTER_ADMIN',NULL,1,'C')
, (13,'page_topright_admin','_AM_CBRIGHT_ADMIN',NULL,1,'C')
, (14,'page_bottomleft_admin','_AM_CBBOTTOMLEFT_ADMIN',NULL,1,'C')
, (15,'page_bottomcenter_admin','_AM_CBBOTTOM_ADMIN',NULL,1,'C')
, (16,'page_bottomright_admin','_AM_CBBOTTOMRIGHT_ADMIN',NULL,1,'C');

#
# Dumping data for table `comments`
#


#
# Dumping data for table `configcategory`
#

INSERT INTO configcategory VALUES (1, '_MD_AM_GENERAL', 0)
, (2, '_MD_AM_USERSETTINGS', 0)
, (3, '_MD_AM_METAFOOTER', 0)
, (4, '_MD_AM_CENSOR', 0)
, (5, '_MD_AM_SEARCH', 0)
, (6, '_MD_AM_MAILER', 0)
, (7, '_MD_AM_AUTHENTICATION', 0)
, (8, '_MD_AM_MULTILANGUAGE', 0)
, (10, '_MD_AM_PERSON', 0)
, (11, '_MD_AM_CAPTCHA', 0)
, (12, '_MD_AM_PLUGINS', 0)
, (13, '_MD_AM_AUTOTASKS', 0)
, (14, '_MD_AM_PURIFIER', 0);

#
# Dumping data for table `image`
#


#
# Dumping data for table `imagebody`
#


#
# Dumping data for table `imagecategory`
#


#
# Dumping data for table `imgset`
#

INSERT INTO imgset VALUES (1, 'default', 0);

#
# Dumping data for table `imgset_tplset_link`
#

INSERT INTO imgset_tplset_link VALUES (1, 'default');

#
# Dumping data for table `online`
#


#
# Dumping data for table `priv_msgs`
#


#
# Dumping data for table `session`
#


#
# Dumping data for table `system_mimetype`
#

INSERT INTO `system_mimetype` (`mimetypeid`, `extension`, `types`, `name`, `category`) VALUES
(1, 'bin', 'application/octet-stream', 'Binary File/Linux Executable', 'other'),
(2, 'dms', 'application/octet-stream', 'Amiga DISKMASHER Compressed Archive', 'archives'),
(3, 'class', 'application/octet-stream', 'Java Bytecode', 'other'),
(4, 'so', 'application/octet-stream', 'UNIX Shared Library Function', 'other'),
(5, 'dll', 'application/octet-stream', 'Dynamic Link Library', 'other'),
(6, 'hqx', 'application/binhex application/mac-binhex application/mac-binhex40', 'Macintosh BinHex 4 Compressed Archive', 'archives'),
(7, 'cpt', 'application/mac-compactpro application/compact_pro', 'Compact Pro Archive', 'archives'),
(8, 'lha', 'application/lha application/x-lha application/octet-stream application/x-compress application/x-compressed application/maclha', 'Compressed Archive File', 'archives'),
(9, 'lzh', 'application/lzh application/x-lzh application/x-lha application/x-compress application/x-compressed application/x-lzh-archive zz-application/zz-winassoc-lzh application/maclha application/octet-stream', 'Compressed Archive File', 'archives'),
(10, 'sh', 'application/x-shar', 'UNIX shar Archive File', 'archives'),
(11, 'shar', 'application/x-shar', 'UNIX shar Archive File', 'archives'),
(12, 'tar', 'application/tar application/x-tar applicaton/x-gtar multipart/x-tar application/x-compress application/x-compressed application/x-ustar', 'Tape Archive File', 'archives'),
(13, 'gtar', 'application/x-gtar', 'GNU tar Compressed File Archive', 'archives'),
(14, 'ustar', 'application/x-ustar multipart/x-ustar', 'POSIX tar Compressed Archive', 'archives'),
(15, 'zip', 'application/zip application/x-zip application/x-zip-compressed application/octet-stream application/x-compress application/x-compressed multipart/x-zip', 'Compressed Archive File', 'archives'),
(16, 'exe', 'application/exe application/x-exe application/dos-exe application/x-winexe application/msdos-windows application/x-msdos-program', 'Executable File', 'other'),
(17, 'wmz', 'application/x-ms-wmz', 'Windows Media Compressed Skin File', 'other'),
(18, 'wmd', 'application/x-ms-wmd', 'Windows Media Download File', 'other'),
(19, 'doc', 'application/msword application/doc appl/text application/vnd.msword application/vnd.ms-word application/winword application/word application/x-msw6 application/x-msword application/CDFV2 application/x-ole-storage', 'Word Document', 'documents'),
(20, 'pdf', 'application/pdf application/acrobat application/x-pdf applications/vnd.pdf text/pdf', 'Acrobat Portable Document Format', 'documents'),
(21, 'eps', 'application/eps application/postscript application/x-eps image/eps image/x-eps', 'Encapsulated PostScript', 'images'),
(22, 'ps', 'application/postscript application/ps application/x-postscript application/x-ps text/postscript', 'PostScript', 'documents'),
(23, 'smi', 'application/smil', 'SMIL Multimedia', 'other'),
(24, 'smil', 'application/smil', 'Synchronized Multimedia Integration Language', 'other'),
(25, 'wmlc', 'application/vnd.wap.wmlc', 'Compiled WML Document', 'other'),
(26, 'wmlsc', 'application/vnd.wap.wmlscriptc', 'Compiled WML Script', 'other'),
(27, 'vcd', 'application/x-cdlink', 'Virtual CD-ROM CD Image File', 'other'),
(28, 'pgn', 'application/formstore', 'Picatinny Arsenal Electronic Formstore Form in TIFF Format', 'other'),
(29, 'cpio', 'application/x-cpio', 'UNIX CPIO Archive', 'archives'),
(30, 'csh', 'application/x-csh', 'Csh Script', 'other'),
(31, 'dcr', 'application/x-director', 'Shockwave Movie', 'other'),
(32, 'dir', 'application/x-director', 'Macromedia Director Movie', 'other'),
(33, 'dxr', 'application/x-director application/vnd.dxr', 'Macromedia Director Protected Movie File', 'other'),
(34, 'dvi', 'application/x-dvi', 'TeX Device Independent Document', 'documents'),
(35, 'spl', 'application/x-futuresplash', 'Macromedia FutureSplash File', 'other'),
(36, 'hdf', 'application/x-hdf', 'Hierarchical Data Format File', 'other'),
(37, 'js', 'application/x-javascript text/javascript application/javascript text/plain', 'JavaScript Source Code', 'text'),
(38, 'skp', 'application/x-koan application/vnd-koan koan/x-skm application/vnd.koan', 'SSEYO Koan Play File', 'audio'),
(39, 'skd', 'application/x-koan application/vnd-koan koan/x-skm application/vnd.koan', 'SSEYO Koan Design File', 'audio'),
(40, 'skt', 'application/x-koan application/vnd-koan koan/x-skm application/vnd.koan', 'SSEYO Koan Template File', 'audio'),
(41, 'skm', 'application/x-koan application/vnd-koan koan/x-skm application/vnd.koan', 'SSEYO Koan Mix File', 'audio'),
(42, 'latex', 'application/x-latex text/x-latex', 'LaTeX Source Document', 'text'),
(43, 'nc', 'application/x-netcdf text/x-cdf', 'Unidata netCDF Graphics', 'other'),
(44, 'cdf', 'application/cdf application/x-cdf application/netcdf application/x-netcdf text/cdf text/x-cdf', 'Channel Definition Format', 'other'),
(45, 'swf', 'application/x-shockwave-flash application/x-shockwave-flash2-preview application/futuresplash image/vnd.rn-realflash', 'Macromedia Flash Format File', 'other'),
(46, 'sit', 'application/stuffit application/x-stuffit application/x-sit', 'StuffIt Compressed Archive File', 'archives'),
(47, 'tcl', 'application/x-tcl', 'TCL/TK Language Script', 'other'),
(48, 'tex', 'application/x-tex', 'LaTeX Source', 'text'),
(49, 'texinfo', 'application/x-texinfo', 'TeX', 'text'),
(50, 'texi', 'application/x-texinfo', 'TeX', 'text'),
(51, 't', 'application/x-troff', 'TAR Tape Archive Without Compression', 'other'),
(52, 'tr', 'application/x-troff', 'Unix Tape Archive = TAR without compression (tar)', 'other'),
(53, 'src', 'application/x-wais-source', 'Sourcecode', 'text'),
(54, 'xhtml', 'application/xhtml+xml', 'Extensible HyperText Markup Language File', 'text'),
(55, 'xht', 'application/xhtml+xml', 'Extensible HyperText Markup Language File', 'text'),
(56, 'au', 'audio/basic audio/x-basic audio/au audio/x-au audio/x-pn-au audio/rmf audio/x-rmf audio/x-ulaw audio/vnd.qcelp audio/x-gsm audio/snd', 'ULaw/AU Audio File', 'audio'),
(57, 'xm', 'audio/xm audio/x-xm audio/module-xm audio/mod audio/x-mod', 'Fast Tracker 2 Extended Module', 'audio'),
(58, 'snd', 'audio/basic', 'Macintosh Sound Resource', 'audio'),
(59, 'mid', 'audio/mid audio/m audio/midi audio/x-midi application/x-midi audio/soundtrack', 'Musical Instrument Digital Interface MIDI-sequention Sound', 'audio'),
(60, 'midi', 'audio/mid audio/m audio/midi audio/x-midi application/x-midi', 'Musical Instrument Digital Interface MIDI-sequention Sound', 'audio'),
(61, 'kar', 'audio/midi audio/x-midi audio/mid x-music/x-midi', 'Karaoke MIDI File', 'audio'),
(62, 'mpga', 'audio/mpeg audio/mp3 audio/mgp audio/m-mpeg audio/x-mp3 audio/x-mpeg audio/x-mpg video/mpeg', 'Mpeg-1 Layer3 Audio Stream', 'audio'),
(63, 'mp2', 'video/mpeg audio/mpeg', 'MPEG Audio Stream, Layer II', 'audio'),
(64, 'mp3', 'audio/mpeg audio/x-mpeg audio/mp3 audio/x-mp3 audio/mpeg3 audio/x-mpeg3 audio/mpg audio/x-mpg audio/x-mpegaudio', 'MPEG Audio Stream, Layer III', 'audio'),
(65, 'aif', 'audio/aiff audio/x-aiff sound/aiff audio/rmf audio/x-rmf audio/x-pn-aiff audio/x-gsm audio/x-midi audio/vnd.qcelp', 'Audio Interchange File', 'audio'),
(66, 'aiff', 'audio/aiff audio/x-aiff sound/aiff audio/rmf audio/x-rmf audio/x-pn-aiff audio/x-gsm audio/mid audio/x-midi audio/vnd.qcelp', 'Audio Interchange File', 'audio'),
(67, 'aifc', 'audio/aiff audio/x-aiff audio/x-aifc sound/aiff audio/rmf audio/x-rmf audio/x-pn-aiff audio/x-gsm audio/x-midi audio/mid audio/vnd.qcelp', 'Audio Interchange File', 'audio'),
(68, 'm3u', 'audio/x-mpegurl audio/mpeg-url application/x-winamp-playlist audio/scpls audio/x-scpls', 'MP3 Playlist File', 'audio'),
(69, 'ram', 'audio/x-pn-realaudio audio/vnd.rn-realaudio audio/x-pm-realaudio-plugin audio/x-pn-realvideo audio/x-realaudio video/x-pn-realvideo text/plain', 'RealMedia Metafile', 'audio'),
(70, 'rm', 'application/vnd.rn-realmedia audio/vnd.rn-realaudio audio/x-pn-realaudio audio/x-realaudio audio/x-pm-realaudio-plugin', 'RealMedia Streaming Media', 'video'),
(71, 'rpm', 'audio/x-pn-realaudio audio/x-pn-realaudio-plugin audio/x-pnrealaudio-plugin video/x-pn-realvideo-plugin audio/x-mpegurl application/octet-stream', 'RealMedia Player Plug-in', 'audio'),
(72, 'ra', 'audio/vnd.rn-realaudio audio/x-pn-realaudio audio/x-realaudio audio/x-pm-realaudio-plugin video/x-pn-realvideo', 'RealMedia Streaming Media', 'audio'),
(73, 'wav', 'audio/wav audio/x-wav audio/wave audio/x-pn-wav', 'Waveform Audio', 'audio'),
(74, 'wax', 'audio/x-ms-wax', 'Windows Media Audio Redirector', 'audio'),
(75, 'wma', 'audio/x-ms-wma video/x-ms-asf', 'Windows Media Audio File', 'audio'),
(76, 'bmp', 'image/bmp image/x-bmp image/x-bitmap image/x-xbitmap image/x-win-bitmap image/x-windows-bmp image/ms-bmp image/x-ms-bmp application/bmp application/x-bmp application/x-win-bitmap application/preview', 'Windows OS/2 Bitmap Graphics', 'images'),
(77, 'gif', 'image/gif image/x-xbitmap image/gi_', 'Graphic Interchange Format', 'images'),
(78, 'ief', 'image/ief', 'Image File - Bitmap graphics', 'images'),
(79, 'jpeg', 'image/jpeg image/jpg image/jpe_ image/pjpeg image/vnd.swiftview-jpeg', 'JPEG/JIFF Image', 'images'),
(80, 'jpg', 'image/jpeg image/jpg image/jp_ application/jpg application/x-jpg image/pjpeg image/pipeg image/vnd.swiftview-jpeg image/x-xbitmap', 'JPEG/JIFF Image', 'images'),
(81, 'jpe', 'image/jpeg', 'JPEG/JIFF Image', 'images'),
(82, 'png', 'image/png application/png application/x-png', 'Portable (Public) Network Graphic', 'images'),
(83, 'tiff', 'image/tiff', 'Tagged Image Format File', 'images'),
(84, 'tif', 'image/tif image/x-tif image/tiff image/x-tiff application/tif application/x-tif application/tiff application/x-tiff', 'Tagged Image Format File', 'images'),
(85, 'ico', 'image/ico image/x-icon application/ico application/x-ico application/x-win-bitmap image/x-win-bitmap application/octet-stream image/vnd.microsoft.icon', 'Windows Icon', 'images'),
(86, 'wbmp', 'image/vnd.wap.wbmp', 'Wireless Bitmap File Format', 'images'),
(87, 'ras', 'application/ras application/x-ras image/ras', 'Sun Raster Graphic', 'images'),
(88, 'pnm', 'image/x-portable-anymap', 'PBM Portable Any Map Graphic Bitmap', 'images'),
(89, 'pbm', 'image/portable bitmap image/x-portable-bitmap image/pbm image/x-pbm', 'UNIX Portable Bitmap Graphic', 'images'),
(90, 'pgm', 'image/x-portable-graymap image/x-pgm', 'Portable Graymap Graphic', 'images'),
(91, 'ppm', 'image/x-portable-pixmap application/ppm application/x-ppm image/x-p image/x-ppm', 'PBM Portable Pixelmap Graphic', 'images'),
(92, 'rgb', 'image/rgb image/x-rgb', 'Silicon Graphics RGB Bitmap', 'images'),
(93, 'xbm', 'image/x-xpixmap image/x-xbitmap image/xpm image/x-xpm', 'X Bitmap Graphic', 'images'),
(94, 'xpm', 'image/x-xpixmap', 'BMC Software Patrol UNIX Icon File', 'images'),
(95, 'xwd', 'image/x-xwindowdump image/xwd image/x-xwd application/xwd application/x-xwd', 'X Windows Dump', 'images'),
(96, 'igs', 'model/iges application/iges application/x-iges application/igs application/x-igs drawing/x-igs image/x-igs', 'Initial Graphics Exchange Specification Format', 'other'),
(97, 'css', 'application/css-stylesheet text/css text/plain', 'Hypertext Cascading Style Sheet', 'other'),
(98, 'html', 'text/html text/plain', 'Hypertext Markup Language', 'text'),
(99, 'htm', 'text/html text/plain', 'Hypertext Markup Language', 'text'),
(100, 'txt', 'text/plain application/txt browser/internal', 'Text File', 'text'),
(101, 'rtf', 'application/rtf application/x-rtf text/rtf text/richtext application/msword application/doc application/x-soffice text/plain', 'Rich Text Format File', 'documents'),
(102, 'wml', 'text/vnd.wap.wml text/wml', 'Website META Language File', 'text'),
(103, 'wmls', 'text/vnd.wap.wmlscript', 'WML Script', 'text'),
(104, 'etx', 'text/x-setext', 'SetText Structure Enhanced Text', 'text'),
(105, 'xml', 'text/xml application/xml application/x-xml', 'Extensible Markup Language File', 'text'),
(106, 'xsl', 'text/xml application/xml', 'XML Stylesheet', 'text'),
(107, 'php', 'text/php application/x-httpd-php application/php magnus-internal/shellcgi application/x-php', 'PHP Script', 'other'),
(108, 'php3', 'text/php3 application/x-httpd-php', 'PHP Script', 'other'),
(109, 'mpeg', 'video/mpeg', 'MPEG Movie', 'video'),
(110, 'mpg', 'video/mpeg video/mpg video/x-mpg video/mpeg2 application/x-pn-mpg video/x-mpeg video/x-mpeg2a audio/mpeg audio/x-mpeg image/mpg', 'MPEG 1 System Stream', 'video'),
(111, 'mpe', 'video/mpeg', 'MPEG Movie Clip', 'video'),
(112, 'qt', 'video/quicktime audio/aiff audio/x-wav video/flc', 'QuickTime Movie', 'video'),
(113, 'mov', 'video/quicktime video/x-quicktime image/mov audio/aiff audio/x-midi audio/x-wav video/avi', 'QuickTime Video Clip', 'video'),
(114, 'avi', 'video/avi video/msvideo video/x-msvideo image/avi video/xmpg2 application/x-troff-msvideo audio/aiff audio/avi', 'Audio Video Interleave File', 'video'),
(115, 'movie', 'video/sgi-movie video/x-sgi-movie', 'QuickTime Movie', 'video'),
(116, 'asf', 'audio/asf application/asx video/x-ms-asf-plugin application/x-mplayer2 video/x-ms-asf application/vnd.ms-asf video/x-ms-asf-plugin video/x-ms-wm video/x-ms-wmx', 'Advanced Streaming Format', 'video'),
(117, 'asx', 'video/asx application/asx video/x-ms-asf-plugin application/x-mplayer2 video/x-ms-asf application/vnd.ms-asf video/x-ms-asf-plugin video/x-ms-wm video/x-ms-wmx video/x-la-asf', 'Advanced Stream Redirector File', 'video'),
(118, 'wmv', 'video/x-ms-wmv video/x-ms-asf', 'Windows Media File', 'video'),
(119, 'wvx', 'video/x-ms-wvx', 'Windows Media Redirector', 'video'),
(120, 'wm', 'video/x-ms-wm', 'Windows Media A/V File', 'video'),
(121, 'wmx', 'video/x-ms-wmx', 'Windows Media Player A/V Shortcut', 'video'),
(122, 'ice', 'x-conference-xcooltalk', 'Cooltalk Audio', 'other'),
(123, 'rar', 'application/octet-stream application/x-rar application/vnd.rar application/x-rar-compressed', 'WinRAR Compressed Archive', 'archives'),
(124, 'dot', 'application/msword application/CDFV2 application/x-ole-storage', 'Word Document Template', 'documents'),
(125, 'ai', 'application/postscript application/pdf', 'Adobe Illustrator Document', 'images'),
(126, 'xls', 'application/vnd.ms-excel application/msexcel application/CDFV2 application/x-ole-storage', 'Excel Spreadsheet', 'documents'),
(127, 'xla', 'application/vnd.ms-excel application/CDFV2 application/x-ole-storage', 'Excel Add-in', 'documents'),
(128, 'xlt', 'application/vnd.ms-excel application/CDFV2 application/x-ole-storage', 'Excel Template', 'documents'),
(129, 'ppt', 'application/vnd.ms-powerpoint application/mspowerpoint application/CDFV2 application/x-ole-storage', 'PowerPoint Presentation', 'documents'),
(130, 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document application/zip', 'Word Document (Office Open XML)', 'documents'),
(131, 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet application/zip', 'Excel Spreadsheet (Office Open XML)', 'documents'),
(132, 'pptx', 'application/vnd.openxmlformats-officedocument.presentationml.presentation application/zip', 'PowerPoint Presentation (Office Open XML)', 'documents'),
(133, 'odt', 'application/vnd.oasis.opendocument.text application/zip', 'OpenDocument Text', 'documents'),
(134, 'ods', 'application/vnd.oasis.opendocument.spreadsheet application/zip', 'OpenDocument Spreadsheet', 'documents'),
(135, 'odp', 'application/vnd.oasis.opendocument.presentation application/zip', 'OpenDocument Presentation', 'documents'),
(136, 'csv', 'text/csv text/plain application/csv text/x-csv', 'Comma Separated Values', 'text'),
(137, 'tsv', 'text/tab-separated-values text/plain', 'Tab Separated Values', 'text'),
(138, 'json', 'application/json text/plain', 'JSON Data', 'text'),
(139, 'asc', 'text/plain application/pgp-signature', 'ASCII Text', 'text'),
(140, 'ics', 'text/calendar text/plain', 'iCalendar File', 'text'),
(141, 'ifb', 'text/calendar text/plain', 'iCalendar Free/Busy File', 'text'),
(142, 'sgml', 'text/x-sgml text/plain', 'SGML Document', 'text'),
(143, 'sgm', 'text/x-sgml text/plain', 'SGML Document', 'text'),
(144, 'dtd', 'application/xml-dtd text/plain', 'XML Document Type Definition', 'text'),
(145, 'ent', 'application/xml-external-parsed-entity text/plain', 'XML External Entity', 'text'),
(146, 'mod', 'application/xml-dtd audio/x-mod', 'XML DTD Module', 'other'),
(147, 'wbxml', 'application/vnd.wap.wbxml', 'WAP Binary XML', 'other'),
(148, 'gz', 'application/gzip application/x-gzip', 'Gzip Compressed File', 'archives'),
(149, 'tgz', 'application/gzip application/x-gzip application/x-compressed-tar', 'Gzip Compressed Tar Archive', 'archives'),
(150, '7z', 'application/x-7z-compressed', '7-Zip Compressed Archive', 'archives'),
(151, 'mp1', 'audio/mpeg', 'MPEG Audio Stream, Layer I', 'audio'),
(152, 'ogg', 'audio/ogg application/ogg video/ogg', 'Ogg Media', 'audio'),
(153, 'm4a', 'audio/mp4 audio/x-m4a video/mp4', 'MPEG-4 Audio', 'audio'),
(154, 'mp4', 'video/mp4 application/mp4', 'MPEG-4 Video', 'video'),
(155, 'webm', 'video/webm audio/webm', 'WebM Video', 'video'),
(156, 'webp', 'image/webp', 'WebP Image', 'images'),
(157, 'svg', 'image/svg+xml image/svg text/xml application/xml', 'Scalable Vector Graphics', 'images');

INSERT INTO `group_permission` (`gperm_id`, `gperm_groupid`, `gperm_itemid`, `gperm_modid`, `gperm_name`) VALUES
(NULL, 2, 19, 1, 'mime:default'),
(NULL, 1, 19, 1, 'mime:default'),
(NULL, 2, 20, 1, 'mime:default'),
(NULL, 1, 20, 1, 'mime:default'),
(NULL, 2, 76, 1, 'mime:default'),
(NULL, 1, 76, 1, 'mime:default'),
(NULL, 2, 77, 1, 'mime:default'),
(NULL, 1, 77, 1, 'mime:default'),
(NULL, 2, 79, 1, 'mime:default'),
(NULL, 1, 79, 1, 'mime:default'),
(NULL, 2, 80, 1, 'mime:default'),
(NULL, 1, 80, 1, 'mime:default'),
(NULL, 2, 81, 1, 'mime:default'),
(NULL, 1, 81, 1, 'mime:default'),
(NULL, 2, 82, 1, 'mime:default'),
(NULL, 1, 82, 1, 'mime:default'),
(NULL, 2, 83, 1, 'mime:default'),
(NULL, 1, 83, 1, 'mime:default'),
(NULL, 2, 84, 1, 'mime:default'),
(NULL, 1, 84, 1, 'mime:default'),
(NULL, 2, 100, 1, 'mime:default'),
(NULL, 1, 100, 1, 'mime:default'),
(NULL, 2, 101, 1, 'mime:default'),
(NULL, 1, 101, 1, 'mime:default'),
(NULL, 2, 77, 1, 'mime:avatars'),
(NULL, 1, 77, 1, 'mime:avatars'),
(NULL, 2, 79, 1, 'mime:avatars'),
(NULL, 1, 79, 1, 'mime:avatars'),
(NULL, 2, 80, 1, 'mime:avatars'),
(NULL, 1, 80, 1, 'mime:avatars'),
(NULL, 2, 81, 1, 'mime:avatars'),
(NULL, 1, 81, 1, 'mime:avatars'),
(NULL, 2, 82, 1, 'mime:avatars'),
(NULL, 1, 82, 1, 'mime:avatars'),
(NULL, 2, 76, 1, 'mime:images'),
(NULL, 1, 76, 1, 'mime:images'),
(NULL, 2, 77, 1, 'mime:images'),
(NULL, 1, 77, 1, 'mime:images'),
(NULL, 2, 79, 1, 'mime:images'),
(NULL, 1, 79, 1, 'mime:images'),
(NULL, 2, 80, 1, 'mime:images'),
(NULL, 1, 80, 1, 'mime:images'),
(NULL, 2, 81, 1, 'mime:images'),
(NULL, 1, 81, 1, 'mime:images'),
(NULL, 2, 82, 1, 'mime:images'),
(NULL, 1, 82, 1, 'mime:images'),
(NULL, 2, 77, 1, 'mime:smilies'),
(NULL, 1, 77, 1, 'mime:smilies'),
(NULL, 2, 79, 1, 'mime:smilies'),
(NULL, 1, 79, 1, 'mime:smilies'),
(NULL, 2, 80, 1, 'mime:smilies'),
(NULL, 1, 80, 1, 'mime:smilies'),
(NULL, 2, 81, 1, 'mime:smilies'),
(NULL, 1, 81, 1, 'mime:smilies'),
(NULL, 2, 82, 1, 'mime:smilies'),
(NULL, 1, 82, 1, 'mime:smilies'),
(NULL, 2, 12, 1, 'mime:tplsets'),
(NULL, 1, 12, 1, 'mime:tplsets'),
(NULL, 2, 98, 1, 'mime:tplsets'),
(NULL, 1, 98, 1, 'mime:tplsets'),
(NULL, 2, 99, 1, 'mime:tplsets'),
(NULL, 1, 99, 1, 'mime:tplsets'),
(NULL, 2, 148, 1, 'mime:tplsets'),
(NULL, 1, 148, 1, 'mime:tplsets'),
(NULL, 2, 149, 1, 'mime:tplsets'),
(NULL, 1, 149, 1, 'mime:tplsets');

#
# Dumping data for table `system_uploadcontext`
#

INSERT INTO `system_uploadcontext` (`contextid`, `mid`, `name`, `title`, `source`, `orphaned`) VALUES
(1, 1, 'default', '_CO_ICMS_UPLOADCONTEXT_DEFAULT', 'module', 0),
(2, 1, 'avatars', '_CO_ICMS_UPLOADCONTEXT_AVATARS', 'module', 0),
(3, 1, 'images', '_CO_ICMS_UPLOADCONTEXT_IMAGES', 'module', 0),
(4, 1, 'smilies', '_CO_ICMS_UPLOADCONTEXT_SMILIES', 'module', 0),
(5, 1, 'tplsets', '_CO_ICMS_UPLOADCONTEXT_TPLSETS', 'module', 0);

