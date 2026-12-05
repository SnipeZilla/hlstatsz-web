<?php
/*
HLstatsZ - Real-time player and clan rankings and statistics
Originally HLstatsX Community Edition by Nicholas Hastings (2008–20XX)
Based on ELstatsNEO by Malte Bayer, HLstatsX by Tobias Oetzel, and HLstats by Simon Garner

HLstats > HLstatsX > HLstatsX:CE > HLStatsZ
HLstatsZ continues a long lineage of open-source server stats tools for Half-Life and Source games.
This version is released under the GNU General Public License v2 or later.

For current support and updates:
   https://snipezilla.com
   https://github.com/SnipeZilla
   https://forums.alliedmods.net/forumdisplay.php?f=156
*/
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

/*
 * The changes of the plugin to the database, by number. Each is made once, in the order of the numbers, when an admin
 * switches the plugin on, and after a new release when an admin opens Admin > Plugins: a release that needs a change
 * adds a number, and never edits one that was released.
 * A change is a statement, a list of statements, or a function ($db, $plugin). One that fails is tried again the
 * next time, so write it to run twice without harm.
 */

return array(

    1 => array(
        "CREATE TABLE IF NOT EXISTS hlstats_Example (
            id tinyint unsigned NOT NULL,
            hits int unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "INSERT IGNORE INTO hlstats_Example (id, hits) VALUES (1, 0)",
    ),

);
