# Third-party notices

TayonSign is licensed under the AGPL-3.0 (see [LICENSE](LICENSE)). These bundled files keep their own licenses.

| Component | Version | License | Location |
|---|---|---|---|
| [Bootstrap](https://getbootstrap.com) | 4.4.1 | MIT | `public/assets/css`, `public/assets/js` |
| [jQuery](https://jquery.com) | 3.4.1 | MIT | `public/assets/js` |
| [Material Design Icons](https://pictogrammers.com/library/mdi/) | 7.4.47 | Apache-2.0 | `public/plugins/mdi` |
| [pdf.js](https://mozilla.github.io/pdf.js/) | 3.11 | Apache-2.0 | `public/plugins/pdfjs` |
| [Signature Pad](https://github.com/szimek/signature_pad) | 4.1.7 | MIT | `public/plugins/signature-pad` |
| [SweetAlert2](https://sweetalert2.github.io) | 9.5.3 | MIT | `public/plugins/sweet-alert2` |
| [ApexCharts](https://github.com/apexcharts/apexcharts.js) | 3.15.6 | MIT | `public/plugins/apexcharts` |
| Dancing Script, Great Vibes, Caveat | | SIL OFL 1.1 | `public/fonts/signature` |
| Homemade Apple | | Apache-2.0 | `public/fonts/signature` |

The Material Design Icons stylesheet was changed to load only the WOFF2 and WOFF fonts.

PHP packages are installed by Composer and listed with their licenses by `composer licenses`. Poppins and Roboto load from Google Fonts at runtime. [pyHanko](https://github.com/MatthiasValvekens/pyHanko) (MIT) is installed separately when PDF sealing is turned on.
