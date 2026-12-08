# wp-RPG

<p align="center">
    <a href="https://www.youtube.com/watch?v=KABh8CwpSM4">
        <img src="ui/img/readme-banner-wp-rpg.png"/>
    </a>
</p>

Host a stunning browser-based multiplayer RPG (Role-Playing Game) for the first time ever on WordPress.

## Description

wp-RPG is a browser-based multi-player strategy role-playing game.

The main goal is to expand your empire and complete research activities in order to uncover the history of your species.

You can form cities, attack and spy on other players and robots, send resources between cities, complete research activities and use premium modifiers to boost your gameplay.

Create your own platformer mini-games and play games created by others to earn rewards.

### Desktop version

We strongly believe in the right to be forgotten so when you're done testing the game just click on the "Delete Account" button from the game settings.

A free Desktop Client is available on [Steam](https://store.steampowered.com/app/909060) and [GitHub](https://github.com/markjivko/rpg-Client-Desktop).

### Artificial Intelligence

You can play this game by yourself or against robots or other players.

Robots can perform the following tasks:

 * Create buildings according to the Building Advisor
 * Assign workers to buildings
 * Randomly upgrade existing buildings
 * Perform research activities
 
Robots can also perform military activities:

 * Queue military units and ships
 * Estimate the best time for attack
 * Systematically attack other players

### Internationalization
Each player is free to choose their own language. 
System messages are translated just-in-time, meaning users can switch their language at any time and the inbox gets translated as well.
Game language settings are separate from your WordPress language options.

### WordPress Multi-site Read
You can enable RPG on your entire network and run different games on each sub-site, similar to the concept of "realms". 

### Platformer
Design your own platformer mini-levels and play games created by others to earn gems!

### Progressive Web Application
The game can be played on any mobile device in landscape mode and on the desktop.
It functions as a progressive web application, handling offline mode and file requests in a way that mimics truly native applications.

### Optimized CPU Usage
All game resource and queue changes, convoy updates and robot actions are computed on-demand with time-lapse procedures that are optimized for speed and memory usage.
Database interactions are optimized with minimal and fast select queries and multi-insert and multi-update queries in order provide a seamless real-time experience for all players.
Optional performance optimizations are available in the Game Mechanics.

### Optimized Bandwidth
Using progressive web apps, game assets are automatically stored in the browser **cache storage** via service workers.
This results in 2ms fetch times and no requests made to your server, minimizing band width and drastically improving player experience.
Image sprites are used to reduce the number of requests to your server further and all PNG files have been compressed with pngquant.

### Game Masters
You can promote players to the rank of game master, allowing them to moderate platformer games, access the Admin Console and more.
Game admins (WordPress site super-admins) cannot be demoted and implicitly have game master abilities.

### Command Line Interface
As a game master, you have complete control over your game.
Just press **Alt+Ctrl+C** to toggle the console and type **help** to list all available commands.
You can add resources to players, change building levels, fast-forward the game and more.

### Dashboard
Get a birds-eye view of your game community in the Game Dashboard.
You can also send announcements to your players; MarkDown syntax is enabled.

### Microtransactions (PRO)
You can enable microtransactions using PayPal and start monetizing your game.

### Installing the companion
Install the updated base plugin, then install the separate [wp-RPG PRO companion plugin](https://github.com/BudComSol/wp-RPG-PRO-plugin) and activate **wp-RPG PRO**. Keep both plugins active. The companion persists Game Mechanics settings and translations, enables themes and media support, and supplies the PayPal HTTP integration. See the companion repository's `readme.txt` for installation, data-retention and payment setup details.

### Audio Experience (PRO)
The companion unlocks audio playback but does not bundle commercial audio. Supply your own licensed `.mp3` and `.webm` assets in a custom game theme to control game music and ambiance.

### Game Mechanics (PRO)
The Game Mechanics is a comprehensive options panel that allows you to customize every aspect of the game from game labels - with internationalization support - to game objects.
Every option and feature is documented in English only.
Configuration object removal is temporarily disabled, including when resetting settings or activating a theme, to protect existing game data.

### Themes (PRO)
You can modify the design of your game to your heart's content directly from your browser.
Themes are meant to be portable, i.e. you can export your game design and game mechanics changes as your very own themes
in the form of Zip archives. 
All themes are licensed under Creative Commons Attribution Share-Alike 4.0

### Frequently Asked Questions

#### Why does Plugin Check expect the `wp-rpg-master` text domain?
Plugin Check derives the expected text domain from the installed plugin folder name. GitHub source downloads may extract into `wp-rpg-master`; rename that folder to `wp-rpg` before uploading it to `wp-content/plugins/`. The plugin header, translation calls, and bundled language catalogs use `wp-rpg`.

#### How do I upgrade from the old plugin folder?
Back up the database and `wp-content/uploads/stephino-rpg/`, then deactivate the existing plugin without deleting it through WordPress (deleting runs the data-removing uninstaller). Replace the old plugin directory with this release in `wp-content/plugins/wp-rpg/` and activate **wp-RPG** again; never activate both copies. On multisite, reactivate it for the same sites or network as before. Existing database tables, options, and uploaded themes and sentries keep their legacy storage names. Old admin links, `[stephino-rpg]` shortcodes, Gutenberg blocks, and REST endpoints remain compatible. Internal PHP classes and companion integration names are unchanged.

#### Why does the loading spinner never disappear?
Check whether the game's JavaScript and CSS requests return 404. Asset URLs are resolved from the installed plugin directory, so renaming that directory is supported. If requests still fail after updating the plugin and reloading, include the failing request URL when reporting the issue.

#### How to get started?
Just follow the short tutorial and the advice of the **Upgrade Advisor**.
The Codex is also available to learn more about how the game works (**Settings** > **Codex**).
You can also click on the question mark (?) symbols to learn more.

#### How do I embed this?
You can use either the **[wp-rpg]** shortcode or the **wp-RPG** Gutenberg block anywhere you want. Existing **[stephino-rpg]** shortcodes continue to work.
Unauthenticated players will be greeted with a login page.
