Module for webtrees genealogy software. An Enhanced Family Book Chart 
=====================================================================

[![Latest Release](https://img.shields.io/github/release/elysch/webtrees-mitalteli-chart-family-book.svg)][1]
[![webtrees major version](https://img.shields.io/badge/webtrees-v2.0.x-green)][2]
[![webtrees major version](https://img.shields.io/badge/webtrees-v2.1.x-green)][2]
[![webtrees major version](https://img.shields.io/badge/webtrees-v2.2.x-green)][2]
![Downloads](https://img.shields.io/github/downloads/elysch/webtrees-mitalteli-chart-family-book/total.svg)
[![image](https://img.shields.io/github/downloads/elysch/webtrees-mitalteli-chart-family-book/latest/total)][1]

[![paypal](https://www.paypalobjects.com/en_US/i/btn/btn_donateCC_LG.gif)](https://www.paypal.com/donate/?business=EU37HN97QD9EU&no_recurring=0&currency_code=MXN)

Description
------------
This module adds a chart of an individual’s ancestors and descendants, as a family book (enhanced with marriages, images, and more).

* You can select number of Generations and number of Descendant Generations
* You can format the places in any one of these options (Thanks to [Neriderc/GVExport chart](https://github.com/Neriderc/GVExport)):
   * Full place,
   * City only,
   * City and country,
   * City and 2 letter country code,
   * City and 3 letter country code 
* You can show spouses   or not.
* You can show marriages or not.
* You can show divorces  or not.
* You can show extra images or not. These are shown to the right and correspond to the first image of each one of the following facts: Birth, Death, Burial.
* When a person has more than one marriage, the children of each marriage are shown next to their own couple.
* The two people of every couple (also the couples of the ancestors) are always drawn together, with the marriage and divorce data between them. 
* The vertical lines are extended to reach the ancestors, wherever they are. 
* The generations on the left are centered with the parents.

If the individual, marriage, or divorce has images, the report displays the first one inside its corresponding rectangle on the left side.

While the chart is being built, and while it is being printed or downloaded, an animated family tree is shown.

Settings
--------
In the administration page of the modules, click the configuration icon of this module (administrators also get a settings icon next to the title of the chart). The settings page has:

* **Charts menu**: *Disable the webtrees built-in "Family book" chart*. It does exactly what unchecking that module in the modules list does (it changes the status of the module `family_book_chart`), so the chart of webtrees disappears from the *Charts* menus and this chart takes its place. It is ticked by default: the first time the module runs it disables the chart of webtrees, once. After that only the administrator decides, with this option or with the check box of the modules list, and the two always agree. Untick it to show the chart of webtrees and this one at the same time. To leave the chart of webtrees alone even the first time, set `DISABLE_CORE_FAMILY_BOOK_BY_DEFAULT` to `false` in the module.
* **Debug level**: show the "Debug level" option in the chart form (unticked by default, so it is hidden).
* **Default values of the chart options**: generations, descendant generations, places format, spouses, marriages, divorces, extra images and debug level, used when the chart is opened from a menu or a link. Every value is checked when it is saved; anything invalid is replaced by its default.
* A link to the list of self-tests.

Self-tests
----------
The link "Show the list of self-tests" of the settings page opens the self-tests of the chart layout. They draw the chart with the real templates of the module for 22 edge cases (several marriages, couples without marriage data, an unknown spouse, many children, four generations of ancestors, boxes of different heights, ...) and measure the result in your browser: couples together, lines that meet their brackets, unbroken vertical lines, centering and overlaps. You can run all the tests, or any one of them, and open a preview of the drawing of each case. They do not use or change the data of any family tree. Only administrators can open that page.

Installation & upgrading
------------------------
Unpack the zip file and place the mitalteli-chart-family-book folder in the modules_v4 folder of webtrees. Upload the newly added folder to your server. It is activated by default and will work immediately. No additional configuration is required.

*NOTE 1: To generate a pdf you can use print function and select "Save as PDF", then specify a scale percentage in "more options". With Chrome and Edge browsers on Windows OS, 47% has worked fine for me when showing 5 generations horizontaly and setting landscape US Letter page.*

*NOTE 2: The directory name must have a maximum length of 30 characters.*

Translation
-----------
This module contains a few translatable textstrings. Copy the file es.php in the resources/lang folder and replace the Spanish text with the translation into your own language. Use the official two-letter language code as file name. Look in the webtrees folder resources/lang to find the correct code.

It would be great if you could share to the community the translated file by [creating a new issue on GitHub][3].

Bugs & feature requests
-------------------------
This is a simple module and provided as is. However, if you experience any bugs you can [create a new issue on GitHub][3]. 

 [1]: https://github.com/elysch/webtrees-mitalteli-chart-family-book/releases/latest
 [2]: https://webtrees.github.io/download
 [3]: https://github.com/elysch/webtrees-mitalteli-chart-family-book/issues?state=open
