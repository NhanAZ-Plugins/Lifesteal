# Lifesteal

Lifesteal adds a heart-based health system to Axolotl-PM. A player who is killed by another player drops a heart. Players can consume hearts to increase their maximum health or withdraw hearts into their inventory.

## Requirements

- Axolotl-PM with plugin API `5.0.0` or newer.
- PHP `8.4` or newer.
- [Customies](https://github.com/AxolotlBucketLabs/Customies).
- [DevTools](https://github.com/AxolotlBucketLabs/DevTools) for folder loading and PHAR builds.
- [ResourcePackManager](https://github.com/AxolotlBucketLabs/ResourcePackManager) `2.1.0` as a DevTools virion.

The plugin targets Axolotl-PM. Upstream PocketMine-MP compatibility is not claimed.

## Installation

For development, place `Lifesteal/` in the server's `plugins/` directory and place the `ResourcePackManager` source in `virions/ResourcePackManager/`. Install `Customies.phar` and `DevTools.phar` in `plugins/`, then restart the server.

For a standalone artifact, run `/devtools doctor Lifesteal` and `/devtools build Lifesteal`. Test the generated `build/Lifesteal.phar` on a clean Axolotl-PM server with `Customies.phar` installed.

The GitHub Actions workflow checks out the pinned `ResourcePackManager`, Customies, and Axolotl-PM sources, runs PHPStan at level `max` on PHP `8.4`, builds a PHAR with DevTools `v4`, and uploads the validated artifact.

## Features

- A Customies data-driven item named `lifesteal:heart`.
- A matching resource pack registered through ResourcePackManager.
- A configurable heart crafting recipe.
- Temporary protection after joining the server.
- Player health persistence in `playerdata.yml`.
- Elimination by name ban after the configured heart threshold is reached.

## Configuration

The default configuration is stored in `resources/config.yml`.

| Key | Description |
| --- | --- |
| `ban-on-hearts` | Minimum health value at which a player is eliminated. |
| `register-recipes` | Registers the heart crafting recipe when `true`. |
| `Protected-Time` | Join protection duration in seconds. Set to `0` to disable it. |
| `max_health` | Maximum health in hearts. |
| `RecipeItem1` | The `VanillaItems` factory name for the recipe center item. |
| `RecipeItem2` | The `VanillaItems` factory name for the recipe side items. |
| `RecipeItem3` | The `VanillaItems` factory name for the recipe corner items. |

Recipe item names must be uppercase `VanillaItems` factory names such as `HEART_OF_THE_SEA`, `PRISMARINE_SHARD`, and `GOLD_INGOT`.

## Commands and permissions

| Command | Permission | Description |
| --- | --- | --- |
| `/withdrawal <amount>` | `Lifesteal.cmd.withdrawal` | Converts maximum health into heart items. |

The permission is available to all players by default.

## Development

The repository contains `devtools.yml`, which declares `ResourcePackManager` `^2.1.0` for local folder loading and standalone PHAR builds. Keep the virion source under `virions/ResourcePackManager/` when building locally.

```sh
/devtools status
/devtools doctor Lifesteal
/devtools build Lifesteal
```

The resource pack source is kept under `resources/Lifesteal/` so ResourcePackManager can validate, compile, register, and unregister it during the plugin lifecycle.
