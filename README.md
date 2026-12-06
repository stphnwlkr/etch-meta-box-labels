# Etch Meta Box Labels

Version 1.0.0 gives Meta Box Select and Select Advanced fields a label-and-value return format in Etch. A unit configured as `tbsp: Tablespoon` still saves `tbsp` in WordPress. Etch receives `label` as `Tablespoon` and `value` as `tbsp` at the original field path.

## Assumptions

- WordPress has Etch and Meta Box active. Enable Meta Box Group for nested and cloneable groups. The integration was tested with Meta Box AIO and Etch 1.9.2 on an isolated Rita's Kitchen copy. Requires WordPress 7.0 and PHP 8.3. Tested up to WordPress 7.2. Follow any higher requirements of the installed plugins.
- Meta Box owns the field IDs, choice keys, and display labels. Add or rename labels in Meta Box. Keep the choice keys stable when changing their labels.
- Etch must already expose the field under `metabox`. The integration formats that data in place and uses the original group and row structure.

## Installation

1. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**. Select the ZIP, install it, and activate the plugin.
2. For an upgrade, choose **Replace current with uploaded**. Confirm that the expected version is active in the Plugins list.
3. Preview a page with saved selections. Verify a standard label, a blank selection, and any custom override before publishing template changes.

### Updates from GitHub

Install 1.0.0 once using the release ZIP. Future stable releases appear in **Plugins → Installed Plugins** through the normal WordPress update check. WordPress reads the public `update.json` manifest from GitHub and downloads the matching release asset when an administrator applies an update or WordPress auto-updates are enabled. No GitHub account or token is needed. [GitHub Privacy Statement](https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement)

For maintainers, build the ZIP with the `etch-meta-box-labels/` directory at its root. Publish it as `etch-meta-box-labels.zip` under a numeric release tag such as `1.0.1`. After verifying the asset, update `update.json` on `main` with the matching version, download URL, and compatibility requirements.

### Upgrade from 0.3.x or earlier

- Change loops bound to `this.metabox_select.ingredient_sections`, `this.metabox_choices.ingredient_sections`, or `this.metabox_labels.ingredient_sections` to `this.metabox.ingredient_sections`. Version 0.4.0 uses the original `metabox` tree.
- Existing `.label` and `.value` expressions inside a renamed loop still work. For a label-only binding from `metabox_labels`, add `.label` to the Select field path.
- Review any existing Etch expression that reads a Meta Box select as a scalar. Use `.value` for comparisons, classes, and filter keys. Use `.label` for display. Apply the plugin and template changes together on production.
- If a site-specific resolver already changes the select values Etch receives, retire it when you switch to this integration. The new resolver needs the saved keys to look up their current labels.

## How to use

### Standalone selects

| Etch expression | Example result |
| --- | --- |
| `{this.metabox.unit.label}` | `Tablespoon` |
| `{this.metabox.unit.value}` | `tbsp` |

Use the same suffixes on an existing `this.metabox`, `term.metabox`, `user.metabox`, or `options.metabox` field path. For a settings page, use the option name or a page ID alias that Etch exposes and Meta Box registers.

### Nested selects and Custom unit

Rita's Kitchen uses an outer loop over `this.metabox.ingredient_sections` named `group` and an inner loop over `group.items` named `row`. The row exposes `qty`, `custom_unit`, and `ingredient_name` alongside `unit_of_measure.label` and `unit_of_measure.value`. No index lookup is needed.

Place this logic inside the ingredient loop.

```text
{row.qty}
{#if row.custom_unit}
  {row.custom_unit}
{/if}
{#if !row.custom_unit && row.unit_of_measure.value != ""}
  {row.unit_of_measure.label}
{/if}
{row.ingredient_name}
```

For example, when the saved unit is `cup` and Custom unit is `Box`, the template prints `Box`. When both are blank, the template leaves the unit portion empty.

### Multiselects

On a field named `alternate_units`, `.label` and `.value` are arrays in selection order. Use `.join()` for text output or pass either array to a loop.

```text
{row.alternate_units.label.join(", ")}
{row.alternate_units.value.join(", ")}
```

## Limitations

- The return format applies to all **Select** and **Select Advanced** fields exposed by Etch. It includes nested groups and clones. Fields of other types retain their native format.
- The plugin changes Etch's output shape for supported fields. Other WordPress consumers still read the saved Meta Box values. There is no per-field switch in this version.
- Labels come from the current registered choices. Unknown keys fall back to the saved key. Empty values and empty arrays stay empty. Choices provided by a dynamic source need to be present in Meta Box's registered options to resolve.
- Unit labels use the spelling and singular or plural form selected by the editor. Custom unit priority belongs to the template.
- Treat labels and keys as text. Use Etch text elements for display, and apply context-appropriate escaping if you use the values in custom HTML, URLs, or scripts.
- A cached public page may show a previous label after the choice changes. If the editor preview is current, check the site's cache before editing the field again.
