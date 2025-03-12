<?php

namespace Drupal\mdm_rest\Helpers;

use Drupal\Core\Database\Database;
use Drupal\profile\Entity\Profile;
use Drupal\user\Entity\User;

class UserHelper
{
    public static function findProfilesByShipping($shipment)
    {
        $user = User::load(\Drupal::currentUser()->id());

        // Check if the user has customer profiles before proceeding
        if (!$user || !$user->hasField('customer_profiles') || $user->get('customer_profiles')->isEmpty()) {
            return null;
        }

        $addressesProfileIds = explode(', ', $user->customer_profiles->getString());

        // Ensure $shipment exists and has a shipping profile
        if (!$shipment || !$shipment->getShippingProfile()) {
            \Drupal::logger('mdm_rest')->error('Shipment or shipping profile is missing.');
            return null;
        }

        $shippingProfile = $shipment->getShippingProfile();

        // Ensure shipping profile has the address field
        if (!$shippingProfile->hasField('address') || $shippingProfile->get('address')->isEmpty()) {
            \Drupal::logger('mdm_rest')->error('Shipping profile does not have a valid address.');
            return null;
        }

        $shippingAddress = $shippingProfile->get('address')->getValue()[0] ?? null;
        $phoneNumber = $shippingProfile->get('field_phone')->value ?? null;

        if (!$shippingAddress) {
            \Drupal::logger('mdm_rest')->error('Shipping address is null.');
            return null;
        }

        $connection = Database::getConnection();
        $query = $connection->select('profile_revision__address', 'pra')
            ->fields('pra', ['entity_id'])
            ->condition('pra.address_locality', $shippingAddress['locality'])
            ->condition('pra.address_address_line1', $shippingAddress['address_line1'])
            ->condition('pra.address_address_line2', $shippingAddress['address_line2'])
            ->condition('pra.address_given_name', $shippingAddress['given_name'])
            ->condition('pra.address_family_name', $shippingAddress['family_name'])
            ->condition('pra.entity_id', $addressesProfileIds, 'IN');

        // Only apply the postal code condition if it's not null
        if (!empty($shippingAddress['postal_code'])) {
            $query->condition('pra.address_postal_code', $shippingAddress['postal_code']);
        }

        $results = $query->execute()->fetchAll();

        if (empty($results)) {
            \Drupal::logger('mdm_rest')->warning('No matching profiles found for shipping address.');
            return null;
        }

        $profiles = [];

        foreach ($results as $result) {
            $profiles[] = Profile::load($result->entity_id);
        }

        return $profiles;
    }

    public static function getDataLogin(User $user): array
    {
        $csrfToken = \Drupal::csrfToken()->get('rest');
        $logoutRoute = \Drupal::service('router.route_provider')->getRouteByName('user.logout.http');
        $logoutPath = ltrim($logoutRoute->getPath(), '/');
        $logoutToken = \Drupal::csrfToken()->get($logoutPath);

        return [
            'current_user' => [
                'uid' => $user->id(),
                'name' => $user->getAccountName()
            ],
            'csrf_token' => $csrfToken,
            'logout_token' => $logoutToken,
        ];
    }
}
