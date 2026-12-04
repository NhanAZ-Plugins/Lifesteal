<?php

declare(strict_types=1);

namespace Biswajit\Lifesteal;

use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;
use function max;
use function min;
use function preg_match;

final class EventListener implements Listener
{
	/** @var array<string, int> */
	private array $protectedPlayers = [];

	public function onPlayerJoin(PlayerJoinEvent $event): void
	{
		$player = $event->getPlayer();
		$playerName = $player->getName();
		$protectedSeconds = max(0, $this->readInteger(Main::getInstance()->getConfig()->get("Protected-Time", 60), 60));
		if ($protectedSeconds > 0) {
			$this->protectedPlayers[$playerName] = time() + $protectedSeconds;
			$player->sendMessage("You are protected for " . $protectedSeconds . " seconds.");
		}

		$playerData = Main::getInstance()->getPlayerData();
		if ($playerData->exists($playerName)) {
			$storedHealth = $playerData->getNested($playerName . ".Health");
			$storedMaxHealth = $playerData->getNested($playerName . ".MaxHealth");
			$maxHealth = max(1, $this->readInteger($storedMaxHealth, 20));
			$health = min($this->readFloat($storedHealth, (float) $maxHealth), (float) $maxHealth);
			$player->setMaxHealth($maxHealth);
			$player->setHealth(max(1.0, $health));
		} else {
			API::getInstance()->registerPlayer($player);
		}
	}

	public function onPlayerQuit(PlayerQuitEvent $event): void
	{
		$player = $event->getPlayer();
		unset($this->protectedPlayers[$player->getName()]);
		API::getInstance()->savePlayer($player);
	}

	public function onDamage(EntityDamageEvent $event): void
	{
		$entity = $event->getEntity();
		if (!$entity instanceof Player) {
			return;
		}

		$protectionEndTime = $this->protectedPlayers[$entity->getName()] ?? null;
		if ($protectionEndTime === null) {
			return;
		}

		if (time() < $protectionEndTime) {
			$event->cancel();
			return;
		}

		unset($this->protectedPlayers[$entity->getName()]);
	}

	/**
	 * @priority MONITOR
	 */
	public function onPlayerDeath(PlayerDeathEvent $event): void
	{
		$player = $event->getPlayer();
		$maxHealthAfterDeath = max(1, $player->getMaxHealth() - 2);
		API::getInstance()->savePlayer($player, $maxHealthAfterDeath, (float) $maxHealthAfterDeath);

		$cause = $player->getLastDamageCause();
		if ($cause instanceof EntityDamageByEntityEvent && $cause->getDamager() instanceof Player) {
			$player->getWorld()->dropItem($player->getPosition(), Main::getInstance()->getHeart());
		}

		$banThreshold = max(1, $this->readInteger(Main::getInstance()->getConfig()->get("ban-on-hearts", 1), 1));
		if ($maxHealthAfterDeath <= $banThreshold) {
			API::getInstance()->savePlayer($player, $maxHealthAfterDeath, (float) $maxHealthAfterDeath);
			if ($player->kick("You lost all your hearts.")) {
				$player->getServer()->getNameBans()->addBan($player->getName(), "Lost all hearts");
			}
		}
	}

	public function onItemUse(PlayerItemUseEvent $event): void
	{
		$player = $event->getPlayer();
		$heart = Main::getInstance()->getHeart();
		if (!$event->getItem()->equals($heart)) {
			return;
		}

		$maxHealthLimit = max(2, $this->readInteger(Main::getInstance()->getConfig()->get("max_health", 30), 30) * 2);
		$newMaxHealth = $player->getMaxHealth() + 2;
		if ($newMaxHealth > $maxHealthLimit) {
			$player->sendMessage("You have reached the maximum health limit.");
			return;
		}

		$event->cancel();
		$player->setMaxHealth($newMaxHealth);
		$player->getInventory()->removeItem($heart);
		API::getInstance()->savePlayer($player);
		$player->sendMessage("You gained one heart.");
	}

	private function readInteger(mixed $value, int $default): int
	{
		if (is_int($value)) {
			return $value;
		}
		if (is_float($value)) {
			return (int) $value;
		}
		if (is_string($value) && preg_match('/^-?[0-9]+$/D', $value) === 1) {
			return (int) $value;
		}

		return $default;
	}

	private function readFloat(mixed $value, float $default): float
	{
		if (is_int($value) || is_float($value)) {
			return (float) $value;
		}
		if (is_string($value) && is_numeric($value)) {
			return (float) $value;
		}

		return $default;
	}
}
