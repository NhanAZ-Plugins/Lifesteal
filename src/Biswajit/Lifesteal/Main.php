<?php

declare(strict_types=1);

namespace Biswajit\Lifesteal;

use AxolotlBucketLabs\Customies\Customies;
use AxolotlBucketLabs\Customies\Item\CreativeInventoryInfo;
use AxolotlBucketLabs\Customies\Item\ItemComponents;
use AxolotlBucketLabs\Customies\Item\ItemDefinition;
use AxolotlBucketLabs\Customies\Registry\ItemRegistry;
use AxolotlBucketLabs\ResourcePackManager\ResourcePackManager;
use Biswajit\Lifesteal\item\Heart;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\crafting\ExactRecipeIngredient;
use pocketmine\crafting\ShapedRecipe;
use pocketmine\inventory\CreativeCategory;
use pocketmine\item\Item;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginBase;
use pocketmine\plugin\PluginException;
use pocketmine\utils\Config;
use function filter_var;
use function method_exists;
use function min;
use function preg_match;
use function sprintf;
use const FILTER_VALIDATE_INT;
use ReflectionMethod;

final class Main extends PluginBase
{
	public const HEART_IDENTIFIER = "lifesteal:heart";

	private static ?self $instance = null;

	private ?Config $playerData = null;

	private ItemRegistry $items;

	public static function getInstance(): self
	{
		return self::$instance ?? throw new PluginException("Lifesteal is not enabled");
	}

	protected function onEnable(): void
	{
		self::$instance = $this;
		$this->saveDefaultConfig();
		$this->playerData = new Config($this->getDataFolder() . "playerdata.yml", Config::YAML);

		$customies = $this->getServer()->getPluginManager()->getPlugin("Customies");
		if (!$customies instanceof Customies) {
			throw new PluginException("Lifesteal requires the Customies plugin");
		}

		$this->items = $customies->getItems();
		$this->registerHeart();

		if (!ResourcePackManager::compileAndRegister($this)) {
			throw new DisablePluginException("Lifesteal could not register its resource pack");
		}

		API::getInstance()->init($this);
		$this->getServer()->getPluginManager()->registerEvents(new EventListener(), $this);

		if ((bool) $this->getConfig()->get("register-recipes", true)) {
			$this->registerRecipes();
		}
	}

	protected function onDisable(): void
	{
		ResourcePackManager::unregister($this);
		$this->playerData?->save();
		self::$instance = null;
	}

	public function getPlayerData(): Config
	{
		return $this->playerData ?? throw new PluginException("Lifesteal storage is not ready");
	}

	public function getHeart(int $amount = 1): Item
	{
		return $this->items->get(self::HEART_IDENTIFIER, $amount);
	}

	private function registerHeart(): void
	{
		$this->items->register(new ItemDefinition(
			identifier: self::HEART_IDENTIFIER,
			factory: static fn(int $typeId): Heart => new Heart(new ItemIdentifier($typeId)),
			components: ItemComponents::create()
				->icon("heart")
				->fireResistant(),
			creativeInfo: new CreativeInventoryInfo(category: CreativeCategory::ITEMS),
		));
	}

	private function registerRecipes(): void
	{
		$this->getServer()->getCraftingManager()->registerShapedRecipe(new ShapedRecipe(
			[
				"CBC",
				"BAB",
				"CBC",
			],
			[
				"A" => new ExactRecipeIngredient($this->getConfiguredVanillaItem("RecipeItem1")),
				"B" => new ExactRecipeIngredient($this->getConfiguredVanillaItem("RecipeItem2")),
				"C" => new ExactRecipeIngredient($this->getConfiguredVanillaItem("RecipeItem3")),
			],
			[$this->getHeart()],
		));
	}

	private function getConfiguredVanillaItem(string $configKey): Item
	{
		$itemName = $this->getConfig()->get($configKey);
		if (!is_string($itemName) || preg_match('/^[A-Z][A-Z0-9_]*$/D', $itemName) !== 1 || !method_exists(VanillaItems::class, $itemName)) {
			throw new PluginException(sprintf("Invalid vanilla item configured for %s", $configKey));
		}

		$method = new ReflectionMethod(VanillaItems::class, $itemName);
		if (!$method->isStatic() || $method->getNumberOfRequiredParameters() !== 0) {
			throw new PluginException(sprintf("VanillaItems::%s() is not a zero-argument static factory", $itemName));
		}

		$item = $method->invoke(null);
		if (!$item instanceof Item) {
			throw new PluginException(sprintf("VanillaItems::%s() did not return an item", $itemName));
		}

		return $item;
	}

	public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool
	{
		if ($command->getName() !== "withdrawal") {
			return false;
		}

		if (!$sender instanceof Player) {
			$sender->sendMessage("This command can only be used in-game.");
			return true;
		}

		$amount = $this->parsePositiveInteger($args[0] ?? null);
		if ($amount === null) {
			$sender->sendMessage("Usage: /withdrawal <amount>");
			return true;
		}

		$healthCost = $amount * 2;
		if ($healthCost > $sender->getMaxHealth() - 2) {
			$sender->sendMessage("You must keep at least one heart.");
			return true;
		}

		$heart = $this->getHeart($amount);
		if (!$sender->getInventory()->canAddItem($heart)) {
			$sender->sendMessage("Your inventory is full. Please empty a slot first.");
			return true;
		}

		$newMaxHealth = $sender->getMaxHealth() - $healthCost;
		$sender->setMaxHealth($newMaxHealth);
		$sender->setHealth(min($sender->getHealth(), (float) $newMaxHealth));
		$sender->getInventory()->addItem($heart);
		API::getInstance()->savePlayer($sender);
		$sender->sendMessage(sprintf("You withdrew %d heart%s.", $amount, $amount === 1 ? "" : "s"));

		return true;
	}

	private function parsePositiveInteger(mixed $value): ?int
	{
		if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
			return null;
		}

		$amount = filter_var($value, FILTER_VALIDATE_INT);
		return is_int($amount) ? $amount : null;
	}
}
