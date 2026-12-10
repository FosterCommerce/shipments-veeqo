# Allocation reconciliation

How Craft shipments and Veeqo allocations stay matched. The push sends the whole Commerce order to Veeqo as one Veeqo order. Each poll compares the order's Craft shipments with its Veeqo allocations. When Veeqo splits an order into several allocations, Craft holds one shipment per allocation, each with its own tracking.

## Model

- One Commerce order maps to one Veeqo order, pushed once.
- One Craft shipment maps to one Veeqo allocation: one parcel with its own line items and tracking.
- Units staff ignored on the order's Shipments tab (`TrackedOrders::ignoredQtysFor`) stay off the Veeqo order (`ShippedLineItems::targetQty`).

## Who changed the split last

`shipmentsveeqo_order_pushes` holds two counters per order:

- `craftSplitVersion` rises when staff change the order's shipments in Craft: items changed, a shipment created, deleted or restored.
- `syncedSplitVersion` records the `craftSplitVersion` a push read before it sent Craft's split to Veeqo.

A poll copies Veeqo's split into Craft only while the two are equal, meaning Veeqo has every Craft change. While `craftSplitVersion` is higher, the poll applies tracking only and leaves the split for the queued push. The poll's own writes don't raise `craftSplitVersion`.

## Identity and references

- Each Craft shipment stores `alloc:{allocationId}` as its Veeqo reference (`helpers/VeeqoReference`).
- The Veeqo order links to the Craft order through its `number` (`orderIdPrefix . order.reference`). The poll parses the number back to the Craft order reference.
- Push dedup reads `shipmentsveeqo_order_pushes`. The row is written before the create, and its unique `(orderId, integrationId)` index rejects a second push.
- Cancellation finds the Veeqo order by `GET /orders?query={number}` (`VeeqoApi::getOrderIdByNumber`).

## Reverse line item map

A Veeqo `allocation.line_items[]` entry resolves to a Craft line item in two ways:

- Purchasable items: `sellable.id` -> `SellableMappings::findByVeeqoSellableId` -> `purchasableId` -> the order's line item.
- By SKU: the sellable's `sku_code` matches the Craft line item's SKU. A custom line item without a SKU is pushed as `custom-{lineItemId}` (`ProductSync::CUSTOM_SKU_PREFIX`), so its id is recoverable.

## Poll

The poll set comes from Craft: the `veeqoOrderId`s in `shipmentsveeqo_order_pushes` whose order still has a shipment at `new`, `in_progress` or `on_hold`. Those ids are fetched in chunks of 100 through `order_ids[]`, which also returns cancelled orders.

An allocation is shipped when it carries a `shipment.tracking_number`, whatever the order's rollup status says, since the rollup sits at the least-progressed allocation.

## Reconcile, per Veeqo order

1. Resolve the Craft order from the Veeqo order `number`. Skip a number that doesn't resolve.
2. A cancelled Veeqo order cancels the order's open shipments.
3. Skip an order with zero allocations, since a momentary empty read would orphan every shipment.
4. Take the order lock (`Shipments::withOrderLock`). If a staff edit holds it past 10 seconds, skip the order until the next poll.
5. Skip the order if `syncedSplitVersion` changed after the poll fetched it, since a push ran in between.
6. For each allocation, build `[lineItemId => qty]` through the reverse map, then:
   - Matched shipment: `saveLineItems` to match.
   - Shipment with no allocation reference yet: resize it to this allocation and tag it.
   - Otherwise: `createFromAllocations`, then tag it `alloc:{id}`.
7. Apply tracking per allocation and mark the shipment Shipped. Record the parcel with `Deliveries::recordReported`: ship time, weight in ounces, label cost and label file.
8. Trash a shipment whose allocation is gone, only while it's still `New`. A progressed orphan stays and is logged.

## Invariants

- Re-running against an unchanged allocation set changes no data.
- One Veeqo allocation maps to one Craft shipment, keyed by allocation id.
- Veeqo ignores line item edits on an existing allocation, so a changed allocation is deleted and recreated. Allocation ids hold only while contents stay the same.

## Shipments APIs used

- `Shipments::createFromAllocations(Order, list<array<int,int>>)`
- `Shipments::saveLineItems(Shipment, array<int,int>)`
- `Shipments::applyUpdate(...)`
- `Shipments::findByOrderId(int)`
- `Shipments::withOrderLock(int, callable)`
- `Deliveries::recordReported(Shipment, Integration, DeliveryResult)`
- `TrackedOrders::ignoredQtysFor(int)`
- `IntegrationReferences::{setIntegrationReference, findByIntegrationReference, getReferencesForShipmentId}`
