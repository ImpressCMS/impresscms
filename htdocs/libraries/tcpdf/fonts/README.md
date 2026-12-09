# Fonts for PDF files

TCPDF is installed with Composer (`tecnickcom/tcpdf`) and brings its own fonts.

To use another font for a language, convert it with TCPDF's `tools/tcpdf_addfont.php`
(in the `tecnickcom/tcpdf` package), put the generated files (`<name>.php`, `<name>.z`
and, if present, `<name>.ctg.z`) in this folder, and set `_PDF_LOCAL_FONT` to `<name>`
in `language/<language>/global.php`.

Fonts in this folder are kept when ImpressCMS is updated.
