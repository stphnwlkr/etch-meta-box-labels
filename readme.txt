=== Etch Meta Box Labels ===
Contributors: stphnwlkr
Tags: etch, meta box, dynamic data, custom fields
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Expose Meta Box select labels and saved values at their original Etch dynamic data paths.

== Description ==

Etch Meta Box Labels exposes .label and .value for Select and Select Advanced fields, including multiselects and nested groups. Meta Box retains its saved keys. Select fields in Etch now return structured data. Use .value in existing scalar comparisons and .label for display.

Requires Etch and Meta Box. Enable Meta Box Group for nested or cloneable field groups. See README.md for template bindings, the Custom unit example, and migration steps.

== Installation ==

1. Download the release ZIP from GitHub.
2. In WordPress, go to Plugins > Add New Plugin > Upload Plugin.
3. Upload the ZIP and activate Etch Meta Box Labels.
4. Preview templates that use Meta Box Select fields and confirm their bindings use .label or .value.

== External service ==

WordPress checks the public GitHub-hosted update.json manifest for new plugin versions and downloads the matching GitHub release ZIP when an update is applied. The check sends a request to a fixed public URL and sends no recipe or field data. GitHub may log standard connection information. See https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement and https://docs.github.com/en/site-policy/github-terms/github-terms-of-service.

== Changelog ==

= 1.0.1 =
* Reuses select option labels and object-specific field settings during a request.
* Avoids rewriting unchanged data and protects against re-entrant formatting of the same object.
* Preserves existing label and value pairs on repeated formatting passes.

= 1.0.0 =
* Exposes labels and values in Etch's original Meta Box data path.
* Adds WordPress admin updates from tagged GitHub release ZIPs.
* Requires WordPress 7.0 and PHP 8.3. Tested up to WordPress 7.2.
