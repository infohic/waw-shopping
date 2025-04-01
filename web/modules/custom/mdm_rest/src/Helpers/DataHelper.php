<?php

namespace Drupal\mdm_rest\Helpers;

use Drupal\Core\Site\Settings;
use Drupal\views\Views;

class DataHelper
{

  public static function buildLinkDataForApiFromLink($link, $mapping)
  {
    $url_components = parse_url($link);
    $path = urldecode($url_components['path']);

    if (isset($url_components['query'])) {
      parse_str($url_components['query'], $params);
    } else {
      $params = [];
    }

    $pathSegments = explode('/', $path);
    foreach ($mapping as $keyword => $type) {
      if (isset($params[$keyword]) && $params[$keyword]) {
        $linkType = $type;
        $linkId = $params[$keyword];
        break;
      } elseif (in_array($keyword, $pathSegments)) {
        $linkType = $type;
        $linkId = preg_replace('/[^0-9]/', '', $path);
        break;
      }
    }

    return [
      'linkType' => $linkType ?? null,
      'linkId' => $linkId ?? null
    ];
  }


  public static function getProductsFromView($viewName, $viewDisplay): array
  {
    $view = Views::getView($viewName);
    $view->setOffset(0);
    $view->setItemsPerPage(0);
    $view->setDisplay($viewDisplay);
    $view->execute();
    $products = [];
    foreach ($view->result as $resultRow) {
      $products[] = $resultRow->_entity->id();
    }
    return $products;
  }

  public static function getVideoProviderFromVideoLink($videoLink)
  {
    if (!empty($videoLink)) {
      $providerMapping = [
        'youtube' => 'youtube',
        'vimeo' => 'vimeo',
      ];
      foreach ($providerMapping as $providerName => $keyword) {
        if (str_contains($videoLink, $keyword)) {
          $provider = $providerName;
          break;
        }
      }
      if (!isset($provider)) {
        $provider = empty($link) ? null : 'server';
      }
    }
    return $provider ?? null;
  }

  public static function findWordAfterFirstSpecificWord($specificWord, $arrayOfWords)
  {
    $specificWordIndex = array_search($specificWord, $arrayOfWords);
    if ($specificWordIndex !== false && isset($arrayOfWords[$specificWordIndex + 1])) {
      return urldecode($arrayOfWords[$specificWordIndex + 1]); //Found word
    }
    return null;
  }

  public static function getImageAbsoluteSrc($fieldImage)
  {
    $fileGenerator = \Drupal::service('file_url_generator');
    $imageEntity = $fieldImage->entity;
    if ($fieldImage->entity) {
      $host = Settings::get('host');
      $imageSrc = $fileGenerator->generateString($imageEntity->uri->value);
      $src = $host . $imageSrc;
    }

    return $src ?? null;
  }

  public static function getAbsoluteUriByFile($file)
  {
    $fileGenerator = \Drupal::service('file_url_generator');

    if ($file) {
      $file_uri = $file->getFileUri();
      $absoluteUri = $fileGenerator->generateAbsoluteString($file_uri);
    }

    return $absoluteUri ?? null;
  }

  public static function getAbsoluteUriByPublicUri($publicUri)
  {
    $fileGenerator = \Drupal::service('file_url_generator');

    $absoluteUri = $fileGenerator->generateAbsoluteString($publicUri);

    return $absoluteUri ?? null;
  }

  public static function extractKeyValues($array, $key)
  {
    $keyValueArr =  array_map(function ($item) use ($key) {
      return isset($item->{$key}) ? $item->{$key} : null;
    }, $array);

    return array_unique($keyValueArr);
  }

}
