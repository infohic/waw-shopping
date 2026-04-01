<?php

namespace Drupal\iomi_api\Controller;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Site\Settings;
use Drupal\iomi_api\ApiHelper;
use Drupal\user\Entity\User;
use Drupal\profile\Entity\Profile;
use http\Client\Response;

/**
 * Controller for iomi_api routes.
 */
class ImportController extends ControllerBase
{

  protected $formBuilder;

  public function __construct(?FormBuilderInterface $formBuilder)
  {
    $this->formBuilder = $formBuilder;
    $this->iomi_appkey = Settings::get('iomi_appkey');
    $this->iomi_appsecret = Settings::get('iomi_appsecret');
    $this->iomi_namespace = Settings::get('iomi_namespace');
  }


  /**
   * Page callback for /admin/get-all-users.
   */
  public function changePassword()
  {
    // dd(__DIR__ . '\customer_2024-05-17_123855.csv');
    // fopen(, "a");

    $handle = fopen(__DIR__ . '\customer_2024-05-31_174431.csv', 'rb');
    // dd(fopen(__DIR__ . '\customer_2024-05-17_123855.csv','r'));
    // dd(str_getcsv($handle));

    $data = array();
    while (!feof($handle)) {
      $data[] = fgetcsv($handle, 0, ';');
    }

    fclose($handle);
    $database = \Drupal::database();
    $result = [];
// dd();
    $newdata = array_slice($data, 1, -1);
// $drupalUsers=User::loadMultiple();
// dd($drupalUsers->get);

    $address = [];
    $new = [];
    $usersId = [];
// $iter=0;
// $newadress=array_pop($address);
    foreach ($newdata as $user) {


      $user2 = user_load_by_mail($user[3]);
      $usersId[] = $user2->id();
      $address[] = explode("^", $user[5]);
      $query = $database->query("UPDATE users_field_data SET pass = :passUser WHERE name = :nameUser",

        [
          ':nameUser' => $user[0],
          ':passUser' => $user[6],
        ]);
    }

    return [
      '#type' => 'markup',
      '#markup' => $this->t('Passwords and orders adresses imported successfully.'),
    ];

  }

  public function importAddress()
  {

    $handle = fopen(__DIR__ . '\customer_2024-06-03_143853.csv', 'rb');


    $data = [];
    while (!feof($handle)) {
      $data[] = fgetcsv($handle, 0, ';');
    }

    fclose($handle);
    $database = \Drupal::database();
    $result = [];
// dd();
    $newdata = array_slice($data, 1, -1);
// $drupalUsers=User::loadMultiple();
// dd($drupalUsers->get);

    $address = [];
    $new = [];
    $usersId = [];
// $iter=0;
// $newadress=array_pop($address);
    foreach ($newdata as $user) {


      $user2 = user_load_by_mail($user[3]);
      $usersId[] = $user2->id();
      $address[] = explode("^", $user[5]);
    }
// dd($address);
    $iter = 0;
    foreach ($address as $addres) {
      // dd($addres);
      foreach ($addres as $adr) {


        if ($adr !== "") {
          $firstname = $newdata[$iter][1];
          $lastname = $newdata[$iter][2];
          $user = $usersId[$iter];

          $addre = explode("|", $adr);
          // dd( $addre[0]);
          $profile = Profile::create([
            'type' => 'customer',
            'uid' => $user,
            'field_agree_terms' => 1,
            'field_first_name' => $firstname,
            'field_last_name' => $lastname,
          ]);

          // $profile->setDefault(TRUE);
          $addresses = $profile->get('address');
          $addresses->setValue(array(
            'langcode' => 'und',
            'country_code' => $addre[0],
            'locality' => $addre[2],
            'postal_code' => $addre[5],
            'address_line1' => $addre[3],
            'address_line2' => $addre[4],
            'given_name' => $firstname,
            'family_name' => $lastname,
          ));
          $location = $profile->get('field_location');
          $location->setValue(array(
            'lat' => floatval($addre[6]),
            'lng' => floatval($addre[7]),

          ));
          $profile->save();


        }

      }
      $iter++;

    }
    return [
      '#type' => 'markup',
      '#markup' => $this->t('Passwords and orders adresses imported successfully.'),
    ];
  }

  public function importOrder()
  {
    // dd(1);
    // Check if file exists
    if (($handle = fopen(__DIR__ . '\order_2024-06-04_164437.csv', 'rb')) !== FALSE) {
      // Get the header row
      $header = fgetcsv($handle, 1000, ';');

      while (($data = fgetcsv($handle, 1000, ';')) !== FALSE) {
        // Combine the header row with the data
        $order_data = array_combine($header, $data);
        // dd($order_data);

        // Create order
        $this->createOrder($order_data);
      }
      fclose($handle);
    } else {
      return new Response('Unable to open file.');
    }

    return [
      '#type' => 'markup',
      '#markup' => $this->t('Orders imported successfully.'),
    ];

  }

  function getCurrencyCode($amount)
  {
    // Mapping of currency symbols to currency codes
    $cleanedTotal = preg_replace('/[\n\r\x{A0}]/u', '', $amount);

    // Define a map of currency symbols to currency codes
    $currencySymbols = [
      '$' => 'USD',
      '€' => 'EUR',
      '£' => 'GBP',
      '¥' => 'JPY',
      'LBP' => 'LBP',
      // Add more currency symbols and codes as needed
    ];

    // Use regular expressions to split the string into currency and value
    if (preg_match('/^([^\d\s]+)\s*([\d,\.]+)$/', $cleanedTotal, $matches)) {
      $currency = trim($matches[1]);
      $value = str_replace(',', '', $matches[2]); // Remove commas from the value

      // Map the currency symbol to a currency code if necessary
      $currencyCode = isset($currencySymbols[$currency]) ? $currencySymbols[$currency] : $currency;

      return [
        'currency_code' => $currencyCode,
        'value' => $value,
      ];
    }
// return $amount;
  }

  public function format_to_decimal($value)
  {
    return number_format((float)$value, 6, '.', '');
  }

  protected function createOrder($order_data)
  {
    $user = user_load_by_mail($order_data['Email']);

    // dd($products);
    if (!$user) {
      $user = User::create([
        'name' => $order_data['Customer'],
        'mail' => $order_data['Email'],
        'status' => 1,
      ]);
      $user->save();
    }

    // Get currency code and amount
    $splitAmount = $this->getCurrencyCode($order_data['Total']);
    if (!$splitAmount) {
      $splitAmount['value'] = 0;
      $splitAmount['currency_code'] = " ";
    }

    $products[] = explode("+", $order_data['Products']);
    // dd($order_data['Products']);
    foreach ($products as $product) {
      foreach ($product as $pr) {

        if ($pr !== "") {


          if (empty($product_variation_ids)) {
            // Product variation not found.
            return FALSE;
          }

// Load the product variation entity.

          // dd($pr);
          $prd = explode("|", $pr);
          $product_variation_id = \Drupal::entityQuery('commerce_product_variation')
            ->accessCheck(FALSE)
            ->condition('sku', $prd[1])
            ->accessCheck(FALSE)
            ->range(0, 1);
          $variation = ProductVariation::load(array_values($product_variation_id)[0]);
          $order_item = OrderItem::create([
            'type' => 'awesome_order_item_type',
            'purchased_entity' => $variation,
            'quantity' => $prd[2],
            // Omit these lines to preserve original product price.
            'unit_price' => new Price($prd[1], $splitAmount['currency_code']),
            'overridden_unit_price' => TRUE,
          ]);
          // $order_item->set('field_sku', $prd[0]);
          $order_item->save();

        }
      }
    }
    $formatted_value = number_format((float)$splitAmount['value'], 6, '.', '');

    // Create the order
    $order = Order::create([
      'type' => 'default',
      'state' => $order_data['Status'],
      'uid' => $user->id(),
      'order_number' => $order_data['ID'],
      'mail' => $user->getEmail(),
      'order_item' => [$order_item],
      'placed' => strtotime($order_data['Date']),
      'overridden_unit_price' => TRUE,
    ]);// Output the order ID
    ;
    $order->recalculateTotalPrice();
    $order->save();
    $database = \Drupal::database();
    $query = $database->update('commerce_order')
      ->fields([
        'total_price__number' => $formatted_value,
        'total_price__currency_code' => $splitAmount['currency_code'],
      ])
      ->condition('order_id', $order->id());

    // Execute the query
    $affected_rows = $query->execute();
    // dd($affected_rows);
    // Check if the query was successful
    if ($affected_rows) {
      \Drupal::messenger()->addMessage(t('The order total price was updated successfully.'));
    } else {
      \Drupal::messenger()->addMessage(t('Failed to update the order total price.'), 'error');
    }

  }
}
