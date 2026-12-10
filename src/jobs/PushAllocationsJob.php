<?php

declare(strict_types=1);

namespace fostercommerce\shipments\veeqo\jobs;

use Craft;
use craft\commerce\elements\Order;
use craft\queue\BaseJob;
use fostercommerce\shipments\errors\IntegrationException;
use fostercommerce\shipments\errors\PermanentIntegrationException;
use fostercommerce\shipments\veeqo\Plugin;
use fostercommerce\shipments\veeqo\providers\VeeqoProvider;
use RuntimeException;
use yii\queue\RetryableJobInterface;

/**
 * Pushes one Craft order's shipment split onto its Veeqo order's allocations.
 */
class PushAllocationsJob extends BaseJob implements RetryableJobInterface
{
	public ?int $orderId = null;

	public function getTtr(): int
	{
		return 300;
	}

	/**
	 * Retries a temporary failure, such as the provider being busy or another push for the order running.
	 */
	public function canRetry($attempt, $error): bool
	{
		return $attempt < 5 && $error instanceof IntegrationException;
	}

	public function execute($queue): void
	{
		if ($this->orderId === null) {
			return;
		}

		$provider = Plugin::instance()->getVeeqoProvider();
		if (! $provider instanceof VeeqoProvider) {
			return;
		}

		$order = Order::find()->id($this->orderId)->one();
		if (! $order instanceof Order) {
			Craft::warning("PushAllocationsJob: order {$this->orderId} not found.", Plugin::HANDLE);
			return;
		}

		try {
			Plugin::instance()->getAllocationSync()->pushAllocations($order, $provider);
		} catch (PermanentIntegrationException $permanentIntegrationException) {
			// A plain exception fails the job outright; an IntegrationException would be retried.
			throw new RuntimeException($permanentIntegrationException->getMessage(), 0, $permanentIntegrationException);
		}
	}

	protected function defaultDescription(): ?string
	{
		return Craft::t(Plugin::HANDLE, 'queue.pushingAllocations', [
			'id' => (string) ($this->orderId ?? '?'),
		]);
	}
}
