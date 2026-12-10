# Working with Veeqo day to day

What the Veeqo connection does once it is set up, and what to do when something looks wrong.

This page assumes the integration is already configured. See [Installation](../installation.md) if it is not.

## How an order reaches Veeqo

An order goes to Veeqo once, as one Veeqo order. It is sent when a shipment on that order reaches the status set in **Auto-push to Veeqo at status**, or when you click **Push** under the Veeqo integration in the shipment page's sidebar.

Only the first push creates the order. Pressing the button again on that order sends its current split instead, so there is no way to create the same order twice by clicking twice.

The order arrives in Veeqo already marked as paid, so it lands ready to pick rather than waiting for payment.

The plugin sends only the line items a shipment can hold. It leaves out a line item that doesn't require shipping in Commerce, including a custom line item not marked shippable, and a line item whose product type or status is in the Shipments plugin's **Product types to ignore** or **Line item statuses to ignore**.

### Adding items after the order is in Veeqo

After you add a line item or raise a quantity on an order that's already in Veeqo, put the new units on a shipment. To keep a raised quantity in the same parcel, raise it on that shipment's page and save. For a new line item, click **Create shipments** on the order's Shipments tab and pick the parcel's shipment in **Shipment**, or **New shipment** for a separate parcel. Veeqo ships each shipment as its own parcel. The plugin adds the units to the Veeqo order and updates its parcels. Saving the shipment sends a quantity change. A new shipment is sent when it reaches **Auto-push to Veeqo at status**, or when you click **Push** under the Veeqo integration in the shipment page's sidebar.

The plugin doesn't add items to an order Veeqo has shipped or cancelled. The shipment shows "Veeqo has shipped this order." or "This order is cancelled in Veeqo." Create a new order in Veeqo for the added items.

If the added items won't ship through Veeqo, click **Ignore items** on the order's Shipments tab. The plugin leaves ignored units off the Veeqo order, so the push no longer fails with “Veeqo has shipped this order.” Units already on the Veeqo order stay there.

Craft's quantities decide what the Veeqo order holds. If you remove an item or lower a quantity in Veeqo but not in Craft, the plugin adds it back the next time a shipment on the order changes in Craft.

Once a shipment on the order has a status that locks orders, the Shipments plugin refuses changes to the order's line items.

## How tracking comes back

Veeqo decides how to ship the order. It may fill it from one warehouse in one parcel, or split it across warehouses, or ship part now and the rest when stock arrives. Each parcel Veeqo plans is called an allocation.

Craft shows one shipment per allocation. A scheduled job asks Veeqo what changed and updates the order's Shipments tab to match:

- A new parcel in Veeqo appears as a new shipment in Craft.
- A parcel Veeqo resized changes the quantities on its Craft shipment.
- A parcel Veeqo dropped removes its Craft shipment, unless that shipment has already shipped, in which case it stays as a record of what went out.
- Once a parcel ships, its Craft shipment turns **Shipped** and fills in the carrier, tracking number, and tracking link. The shipment page shows the parcel's ship time and its weight in ounces. It also shows the label cost when Veeqo bought the label, and the label file when Shipments has a document volume.

Nothing appears instantly. Updates arrive the next time the scheduled job runs, typically within ten to fifteen minutes.

### Changing the split from Craft

You can also change the split from Craft. Lower or raise a quantity on a shipment's page, create a shipment through **Create shipments** on the order's Shipments tab, or delete one. To move an item to another parcel, lower it on its shipment and create a new shipment for it. Veeqo's parcels update within a minute or so. A new shipment is sent when it reaches **Auto-push to Veeqo at status**, or with the next change on the order.

Whichever side changed the split last is the one that stands. A poll leaves your Craft edits alone until they have reached Veeqo, and once they have, later changes made in Veeqo come back to Craft as usual.

Shipments that have already shipped are not restructured from either side.

## Cancelling

Veeqo does not let anything cancel an order through its API, so Craft cannot cancel one for you. Instead, Craft posts a note on the Veeqo order asking a warehouse user to cancel it there.

A note is posted when you delete an order's last remaining shipment, delete an order, ignore an order, or change an order so that it no longer needs shipping. The note says which of those happened. Someone still has to act on it in Veeqo, so treat it as a message, not as a cancellation.

Deleting one shipment while others remain is a change to the split, not a cancellation, so it drops that parcel in Veeqo and posts no note.

An order that was never pushed has nothing in Veeqo to write to, so no note is posted.

## How products reach Veeqo

Saving a product in Craft queues a sync. One Craft product becomes one Veeqo product, and each of its variants becomes a variant there. Veeqo shows an item as the product name followed by the variant name, so a product called Wool Scarf with a Large variant reads "Wool Scarf Large".

When a variant's SKU already exists in Veeqo, the sync links to it rather than creating a duplicate. That keeps a single stock figure for a product you also sell elsewhere, and it means the Veeqo side is whatever was already there.

Adding a variant in Craft later adds it to the same Veeqo product. Editing a product's name, image or a variant's name updates Veeqo on the next save.

Saving a product whose type is in the Shipments plugin's **Product types to ignore** does not send it to Veeqo, and the bulk sync skips it.

### Products the sync leaves alone

Some Veeqo products were not built by this plugin. They hold items belonging to several different Craft products, or they are listed on a sales channel and carry the name that channel shows. Veeqo displays one name for everything inside such a product, so that name cannot be right for all of them.

The sync leaves those alone. It will not rename them, change their image, or add anything to them. It keeps the price and weight of the items already in there up to date, and nothing else. Names on those items stay as Veeqo has them.

The practical effect is that a product caught in a group keeps a Veeqo name that differs from its Craft name, and any sizes missing from the group stay missing. Sorting that out means regrouping in Veeqo, which is a decision about your Veeqo catalog rather than something the plugin can do.

## Stock

Veeqo owns stock. When the stock job runs, it copies Veeqo's available quantity onto matching Commerce variants, overwriting whatever Craft had. Variants that do not track inventory are never touched.

This is one way. Changing a stock number in Craft does not change it in Veeqo, and will be overwritten on the next run. Adjust stock in Veeqo.

You can turn this off with **Let Veeqo adjust Commerce inventory** under **Settings -> Plugins -> Shipments Veeqo**.

## When a push fails

A failed push leaves its reason on the shipment, in the sidebar under **Integrations**, below the push button. The common ones and what to do:

| What it says | What to do |
|---|---|
| No Veeqo channel ID is set on the integration | Add the channel ID under **Shipments -> Settings -> Integrations** |
| The Veeqo integration hasn't been saved yet | Open the integration and save it |
| This order has no email address | Add an email to the order; Veeqo requires one |
| This order has no line items to send | Check that at least one line item requires shipping and isn't excluded by the Shipments plugin's **Product types to ignore** or **Line item statuses to ignore** |
| An item couldn't be synced to Veeqo, check that its variant has a SKU | Give the product variant a SKU in Craft, then push again |
| Another push for this order is already running | No action. The push retries on its own |
| Veeqo has shipped this order, or This order is cancelled in Veeqo | Create a new order in Veeqo for the added items |
| A line item on the Veeqo order is missing its ID, product, quantity, or price | Add the items in Veeqo |

Anything else, including a message quoting a Veeqo error, is worth passing to a developer along with the order number.

Some failures retry on their own, up to five attempts. If Veeqo was busy or briefly unavailable, the job tries again shortly and the message clears when it succeeds.

## When nothing comes back from Veeqo

If an order shipped in Veeqo but Craft still shows it open, check in this order:

1. **Does Veeqo show the order as shipped?** Craft marks a shipment shipped when its parcel has a tracking number, or when Veeqo reports the whole order as shipped.
2. **Do the Craft shipments still show as open?** Craft only asks Veeqo about orders holding a shipment at **New**, **In progress**, or **On hold**. Once every shipment on an order reaches **Fulfilled**, **Shipped**, or **Cancelled**, that order stops being checked. Setting one of those statuses by hand has the same effect.
3. **Was it raised in Veeqo rather than Craft?** Craft only recognizes orders whose Veeqo number matches a Craft order reference.

If all three look right, ask a developer to check the plugin log.
