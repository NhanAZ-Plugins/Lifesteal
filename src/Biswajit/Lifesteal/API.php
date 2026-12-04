<?php

declare(strict_types=1);

namespace Biswajit\Lifesteal;

use pocketmine\player\Player;
use pocketmine\utils\SingletonTrait;
use function max;
use function min;

final class API
{
	use SingletonTrait;

	private Main $source;

	public function init(Main $source): void
	{
		$this->source = $source;
	}

	public function registerPlayer(Player $player): void
	{
		$maxHealth = 20;
		$this->source->getPlayerData()->setNested($player->getName() . ".Health", $maxHealth);
		$this->source->getPlayerData()->setNested($player->getName() . ".MaxHealth", $maxHealth);
		$this->source->getPlayerData()->save();
	}

	public function savePlayer(Player $player, ?int $maxHealth = null, ?float $health = null): void
	{
		$maxHealth ??= $player->getMaxHealth();
		$maxHealth = max(1, $maxHealth);
		$health ??= $player->getHealth();
		$health = min(max(1.0, $health), (float) $maxHealth);

		$playerKey = $player->getName();
		$this->source->getPlayerData()->setNested($playerKey . ".Health", $health);
		$this->source->getPlayerData()->setNested($playerKey . ".MaxHealth", $maxHealth);
		$this->source->getPlayerData()->save();
	}

	public function getSource(): Main
	{
		return $this->source;
	}
}
