# WAW Build Box for Drupal 11 + Drupal Commerce

## What this now does
- pulls real Commerce product variations for boxes and gift items
- maps selected box and items into Commerce order items
- adds the build directly to the active cart
- redirects into Commerce checkout
- supports age confirmation for restricted items
- stores personalization and delivery metadata on order and order item fields

## Required Commerce setup
### Product variation bundles
- `gift_box`
- `gift_item`

### Recommended variation fields
- `field_gift_category`
- `field_box_icon`
- `field_short_description`
- `field_age_restricted`
- optional `attribute_box_size`

### Recommended order fields
- `field_recipient_name`
- `field_sender_name`
- `field_delivery_date`
- `field_delivery_time_slot`
- `field_build_box_payload`

### Recommended order item fields
- `field_gift_message`
- `field_voice_message`
- `field_surprise_mode`

## Admin flow
1. Enable module.
2. Go to `/admin/config/waw/build-box`.
3. Select the Commerce store.
4. Select box variations and gift item variations.
5. Save.
6. Visit `/build-your-box`.

## Deployment
Copy the `waw_build_box` folder into:
`/web/modules/custom/waw_build_box`

Then run:
- `drush en waw_build_box -y`
- `drush cr`

## Next production upgrades
- convert delivery fee into a Commerce adjustment
- add stock validation before cart insert
- add delivery profile and address capture
- add media/image rendering for real product cards
- add supplier routing and fulfillment orchestration
