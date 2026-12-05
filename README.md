# 📈 HLstatsZ Web — Next-gen stats frontend for GoldSrc, Source and CS2

Player and clan rankings, awards and live servers, read from the database of the [HLstatsZ daemon](https://github.com/SnipeZilla/HLstatsZ).

Modern yet familiar: a clean, responsive, AJAX-first layout inspired by Steam Community that keeps the HLstats vibe.

<p align="center">
<img align="center" height="420" alt="HLstatsZ Web" src="https://github.com/user-attachments/assets/d3b2f2e3-4823-4382-8f96-39d856b6c326" />
</p>

## Features

- **Statistics**: True Rank, rankings (global, yesterday, weekends, last 7 days, last *MinActivity* days), players, clans, weapons, maps, actions, awards, ranks, ribbons and a world map (OpenStreetMap)
- **Player pages**: Steam profile, charts, hitboxes (superlogs), forum signature (phpBB, XenForo, Invision, Discord)
- **Community**: players sign in with Steam (no account or password to create) and edit their own profile. The site shows your Discord, TeamSpeak 3 and Mumble servers and your Steam group
- **Themes**: 8 to pick from (Default, Dark, Light, Dark OLED, Matrix, Dust2, Strike, Fortress), 5 seasonal ones that show on their own days (Halloween, Noel, Easter, Thanksgiving, Fireworks), and a simplified one for the in-game MOTD
- **Languages**: English, French, German, Spanish (Spain and Mexico), Portuguese (Brazil), Russian, Albanian
- **Admin panel**: Steam sign-in (no password to guess, share or steal), one-step installer, database updater, backup and repair tools, daemon control, RCON console, your own links in the top menu
- Plain CSS, JS and PHP, easy to customize

## What's new

- **Only HLstats.** SourceBans and the unnecessary options are gone, and the site is much lighter.
- **Your website.** Your own name and logos in place of HLstatsZ's.
- **Plugins.** A solid API to add what your community wants: a top players page, a card on the player page, a special badge… A plugin works with the daemon or on its own. See the [guide](plugins/hlstatsz/Readme.md).
- **Plugins ready to use**, bans among them: [HLstatsZ Plugins](https://github.com/SnipeZilla/hlstatsz-plugins).

## Requirements

- The [HLstatsZ daemon](https://github.com/SnipeZilla/HLstatsZ): this site shows what it records
- PHP 8.3+ with mysqli, gd (with FreeType), curl, mbstring, intl, sockets, bcmath and xml
- MySQL 8.0+ or MariaDB 10.2+
- IIS, Apache or nginx

## Installation

1. **Copy the files** to your web server, in a new folder if you had hlstatsz-web 2.x (the database stays the same). PHP must be able to write to `hlstatsimg/progress` and `cache/`.
2. **Edit `config.php`.** Every setting is explained there. Set these first:
   ```php
   define('DB_ADDR', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', 'yourpassword');
   define('DB_NAME', 'hlstats');
   define('SECRET_KEY', '');    // 64 random letters and digits
   define('STEAM_API', '');     // your Steam Web API key: https://steamcommunity.com/dev/apikey
   define('STEAM_ADMIN', '');   // your SteamID64, '76561197960287930', or a list: ['7656…', '7656…']
   ```
3. **Open the site.** The installer asks for the database password of `config.php`, then creates the database (if `DB_USER` is allowed to), its tables and your first admin, in one step. With the daemon's database, there is nothing to install.
4. **Sign in with Steam** at the top right and click **admin**. The first page checks PHP and the folders, and offers to update the database.

> [!IMPORTANT]
> Use your own `SECRET_KEY` and keep it private: it signs the Steam sign-in, so whoever knows it can sign in as any account, admins included. Make one with `php -r "echo bin2hex(random_bytes(32));"` or at [passwords-generator.org](https://passwords-generator.org/) (length 64, letters and numbers).

> [!NOTE]
> By hand, without the installer: `mysql -u root -p hlstats < sql/install.sql`, then *Admin › Tools › Updater*. The login is then **admin / 123456**: change the password right away in *Admin Users*, or turn on Steam sign-in, which switches that login off.

### Steam sign-in (recommended)
It is the safest way into the admin panel: the site keeps no admin password, Steam checks who signs in, and the username/password login is switched off.

Your SteamID64 is the number in the address of your Steam profile (`steamcommunity.com/profiles/7656…`), or look it up on [steamid.io](https://steamid.io). Set `STEAM_API` and `STEAM_ADMIN` before installing, and the installer creates no password login at all. Without them, the admin panel is at `hlstats.php?mode=admin`.

### Web server
`web.config` (IIS) and `.htaccess` (Apache, with `AllowOverride All`) keep the private files out of reach. On nginx, add this before your PHP `location`:
```nginx
location ~ /(cache|sql|updater)/ { deny all; }
location ~ /(config\.php|_error\.txt)$ { deny all; }
location ~ \.mmdb$ { deny all; }
```

## Upgrading from HLstatsX:CE

HLstatsZ uses the same database.

1. Back up the database.
2. Point `config.php` at it, open the admin panel and set **From update** to `78` then click **Force Update**.
3. Turn on [Steam sign-in](#steam-sign-in-recommended): the old admin passwords stop working.

Collation errors? *Admin › Tools › Reset DB Collations*. Garbled accents in names (`Ã©` instead of `é`)? *Admin › Tools › Repair Double-Encoded Text*.

## FAQ

**Where do PHP errors go?**  
Into `_error.txt`, next to `config.php`, once `DEBUG` is `true` there.

**How do seasonal themes work?**  
*Admin › HLstats Settings › Visual style settings › Seasonal theme*. **By date** shows each one on its own days (change them in *Seasonal theme days*). You can also show one now, or switch them **Off**. Visitors go back to their own theme with the switch in the footer.

**Where did the Forum URL go?**  
Into *Admin › HLstats Settings › Top Menu Links*, with your other links (up to 10). The updater puts it there for you.

**How do I add Google AdSense, Analytics or a site verification?**  
Paste the script or meta tag in *Admin › HLstats Settings › Code in &lt;head&gt;*. It goes into every page of the site, and updates keep it.

**I have my own header and footer. What do I need to keep?**  
These two lines at the end of the footer, as in `pages/footer.php`:
```php
require_once INCLUDE_PATH . '/live.php';
cacheCleanBeacon();
```
They are the smart cache: auto-refresh, high traffic (less DB hit) and once a day, or when needed, a visit starts the cleaning of `cache/`, `hlstatsimg/progress` and `hlstatsimg/avatars` in the background. No cron job is needed, and no visitor waits for it. Without these lines, the folders are never emptied.

## Lineage

```
HLstats (Simon Garner)
  └─ HLstatsX (Tobias Oetzel)
       └─ ELstatsNEO (Malte Bayer)
            └─ HLstatsX:CE (Nicholas Hastings)
                 └─ HLstatsZ (SnipeZilla) ← now you are stuck here
```

## Credits

Based on HLstatsX:CE 1.6.19  
Maintained and modernized by [SnipeZilla](https://github.com/SnipeZilla)  
Built with Chart.js, Leaflet and OpenStreetMap. This product includes GeoLite2 data created by MaxMind, available from https://www.maxmind.com.

Support: [snipezilla.com](https://snipezilla.com) · [AlliedModders forum](https://forums.alliedmods.net/forumdisplay.php?f=156)

Licensed under the GNU General Public License v2 or later.
