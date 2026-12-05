=== WP RPG PRO ===
Contributors: BudComSol
Stable tag: 0.2.1
License: GPLv3 or later
License URI: https://gnu.org/licenses/gpl-3.0.txt

== Installation ==

Install the updated WP RPG base plugin from this repository first. Copy the
wp-rpg-pro directory into wp-content/plugins as a separate plugin and
activate WP RPG PRO in WordPress. Keep WP RPG active. No license key is required.

To upload through WordPress, zip the wp-rpg-pro directory, then use
Plugins > Add New > Upload Plugin. Do not zip the entire repository as PRO.
The companion does not activate itself or download any dependencies.

An absent, outdated or incompatible base plugin leaves PRO disabled and displays
an administrator notice. The base plugin and companion may be installed under
renamed directories. On multisite, activate both plugins for each relevant site
or activate both network-wide.

== Features ==

Game Mechanics changes are stored in the site's stephino_rpg_pro_config option.
English mechanics and per-language label overrides are stored separately.
Existing administrator permissions and AJAX nonce checks remain in effect.
Invalid object references are rejected before applying edits. Object deletion
remains disabled, including resets and theme switches that would remove objects.
New objects and edits to existing objects are allowed.

Themes can be duplicated, edited, imported, exported and activated through the
existing Themes panel. Portable configuration exports exclude sensitive fields.
Use non-default themes for portable JSON and your own media. Deactivating PRO
temporarily restores the free default theme; reactivation retains PRO settings.
Deleting only the companion preserves configuration and uploaded themes.
Uninstalling the base game removes its game data and PRO configuration.

Audio playback and video support are unlocked, but no commercial media is
included. Duplicate the default theme and supply media you have permission to
use in that theme's audio directory. Match the names requested by the game;
supported audio formats are .webm and .mp3. For event sprites, supply events.json
with Howler sprite entries and matching events audio. Leave audio muted until
your assets are installed. Never place custom assets in the plugin directory:
plugin updates replace it.

Configure PayPal client credentials, currency, sandbox mode and premium package
prices in Game Mechanics. The companion uses WordPress's HTTP API with PayPal's
v1 Payments endpoints, preserving the game's paymentId/PayerID return flow.
No bundled SDK or Composer installation is needed. Only completed sales with
matching invoice amounts and currencies award gems. Reward tables must use
InnoDB. Test a purchase using your own PayPal sandbox account before going live;
live merchant/API availability is controlled by PayPal.

== Development checks ==

Run the standalone PHP regression scripts in the repository's tests directory.
The pro-media-url.php script checks the PRO media URL when the companion root
constant is unavailable.
The pro-bootstrap.php script also accepts missing, outdated, newer-pro-required
and missing-backend-hooks to check dependency failures.
