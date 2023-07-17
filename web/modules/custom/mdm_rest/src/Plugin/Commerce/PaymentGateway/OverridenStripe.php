<?php

namespace Drupal\mdm_rest\Plugin\Commerce\PaymentGateway;

use Drupal\commerce_stripe\Plugin\Commerce\PaymentGateway\Stripe;
use Drupal\commerce_stripe\Plugin\Commerce\PaymentGateway\StripeInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides the Stripe payment gateway.
 *
 * @CommercePaymentGateway(
 *   id = "stripe",
 *   label = "Stripe",
 *   display_label = "Stripe",
 *   forms = {
 *     "add-payment-method" = "Drupal\commerce_stripe\PluginForm\Stripe\PaymentMethodAddForm",
 *   },
 *   payment_method_types = {"credit_card"},
 *   credit_card_types = {
 *     "amex", "dinersclub", "discover", "jcb", "maestro", "mastercard", "visa", "unionpay"
 *   },
 *   js_library = "commerce_stripe/form",
 *   requires_billing_information = FALSE,
 * )
 */
class OverridenStripe extends Stripe implements StripeInterface
{

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state)
  {
    $form = parent::buildConfigurationForm($form, $form_state);
    $file_generator = \Drupal::service('file_url_generator');
    $default_image_id = $this->configuration['payment_gateway_image'] ?? NULL;

    if($default_image_id) {
      $file = File::load(reset($default_image_id));
      if ($file) {
        $file_uri = $file->getFileUri();
        $image_src = $file_generator->generateAbsoluteString($file_uri);
        $form['payment_gateway_image_preview'] = [
          '#type' => 'item',
          '#markup' => "<img src='$image_src' alt='preview' width='150' height='150' />"
        ];
      }
    }

    $form['payment_gateway_image'] = [
      '#type' => 'managed_file',
      '#title' => t('Payment gateway image'),
      '#upload_location' => 'public://payment_gateways/',
      '#default_value' => $default_image_id,
      '#upload_validators' => [
        'file_validate_extensions' => ['gif png jpg jpeg webp svg']
      ],
      '#description' => t('Allowed extensions: jpg, jpeg, png, gif, webp, svg'),
      '#required' => FALSE,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state)
  {
    parent::submitConfigurationForm($form, $form_state);

    if (!$form_state->getErrors()) {
      $values = $form_state->getValue($form['#parents']);
      $this->configuration['payment_gateway_image'] = $values['payment_gateway_image'];
    }
  }

}
