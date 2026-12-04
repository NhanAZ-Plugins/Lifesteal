<?php

declare(strict_types=1);

namespace Biswajit\Lifesteal\item;

use pocketmine\item\Item;
use pocketmine\item\ItemIdentifier;

final class Heart extends Item
{
	public function __construct(ItemIdentifier $identifier)
	{
		parent::__construct($identifier, "Heart");
	}

	public function isFireProof(): bool
	{
		return true;
	}
}
