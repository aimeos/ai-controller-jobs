# Fonts for TCPDF 7+

TCPDF 7 and later don't ship font files and require projects to generate them
at install time. These pre-converted fonts are used for the order PDFs if
TCPDF >= 7 is installed and `K_PATH_FONTS` isn't defined by the application.

* helvetica, helveticab, helveticai, helveticabi: PDF core font metrics from
  https://github.com/tecnickcom/tc-font-core14-afms (see LICENSE-core14)
* dejavusans, dejavusansb, dejavusansi, dejavusansbi: DejaVu Sans 2.37
  (see LICENSE-dejavu)

The files have been converted using `\Com\Tecnick\Pdf\Font\Import` from
tecnickcom/tc-lib-pdf-font 4.13. To add more fonts, convert them the same way
and use the font name in the PDF templates:

```php
new \Com\Tecnick\Pdf\Font\Import( '/path/to/Font.ttf', '/path/to/fonts/' );
```
