<?php

namespace Drupal\maison_fixes\Commands;

use Drupal\language_country_negotiation\Service\CountryRepositoryInterface;
use Drush\Commands\DrushCommands;

class GenerateFeedsCommands extends DrushCommands {


  protected string $root;
  protected CountryRepositoryInterface $countryRepository;

  public function __construct(CountryRepositoryInterface $countryRepository) {
    parent::__construct();
    $this->root = DRUPAL_ROOT;
    $this->countryRepository = $countryRepository;
  }

  /**
   * Generate all feeds.
   *
   * @command generate-all-feeds
   * @aliases mf-generate-feeds
   */
  public function generateAllFeeds() {

    $drush = $this->root . '/../vendor/bin/drush';

    $countries = $this->countryRepository->getCountries();

    $country_codes = array_keys($countries);

    foreach ($country_codes as $country_code) {
      $this->io()->section("Generating feed for $country_code");

      exec("$drush cr");
      exec("$drush -l $country_code product-feed:generate sites/default/files/feeds/$country_code.xml");
      exec("$drush cr");
    }

    $this->io()->success('All feeds generated!');
  }
}
