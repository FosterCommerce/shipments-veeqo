<?php

declare(strict_types=1);

namespace fostercommerce\shipments\veeqo\migrations;

use craft\db\Migration;
use fostercommerce\shipments\veeqo\db\Table;

/**
 * Adds the counters the poll compares to tell whether Craft's split has changes Veeqo hasn't received.
 */
class m261210_140830_add_split_versions_to_order_pushes extends Migration
{
	public function safeUp(): bool
	{
		$this->addColumn(Table::ORDER_PUSHES, 'craftSplitVersion', (string) $this->integer()->notNull()->defaultValue(0)->after('dateAllocationsSynced'));
		$this->addColumn(Table::ORDER_PUSHES, 'syncedSplitVersion', (string) $this->integer()->notNull()->defaultValue(0)->after('craftSplitVersion'));

		return true;
	}

	public function safeDown(): bool
	{
		echo "m261210_140830_add_split_versions_to_order_pushes cannot be reverted.\n";
		return false;
	}
}
