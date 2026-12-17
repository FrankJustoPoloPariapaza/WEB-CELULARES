<?php

namespace Drupal\alezak_shop\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class ShopController extends ControllerBase {

  private function catalog(bool $withForms = FALSE): array {
    $storage = $this->entityTypeManager()->getStorage('commerce_product');
    $ids = $storage->getQuery()->accessCheck(TRUE)->condition('status', 1)->sort('product_id', 'ASC')->range(0, 100)->execute();
    $items = [];
    foreach ($storage->loadMultiple($ids) as $product) {
      $variation = $product->getDefaultVariation();
      if (!$variation || !$variation->get('status')->value || !$variation->getPrice()) {
        continue;
      }
      $price = $variation->getPrice();
      $brand = $product->hasField('field_phone_brand') ? (string) $product->get('field_phone_brand')->value : '';
      $specs = $product->hasField('field_phone_specs') ? (string) $product->get('field_phone_specs')->value : '';
      $image = '';
      if ($product->hasField('field_phone_image') && !$product->get('field_phone_image')->isEmpty()) {
        $file = $product->get('field_phone_image')->entity;
        if ($file) {
          $image = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        }
      }
      $item = [
        'name' => $product->label(), 'brand' => $brand, 'specs' => $specs,
        'number' => (float) $price->getNumber(), 'currency' => $price->getCurrencyCode(),
        'price' => ($price->getCurrencyCode() === 'PEN' ? 'S/ ' : $price->getCurrencyCode() . ' ') . number_format((float) $price->getNumber(), 2, '.', ','),
        'image' => $image, 'url' => $product->toUrl()->toString(),
      ];
      if ($withForms) {
        $item['id'] = $product->id();
        $item['buy_url'] = Url::fromRoute('alezak_shop.quick_buy', [], ['query'=>['producto'=>$product->id()]])->toString();
      }
      $items[] = $item;
    }
    return $items;
  }

  public function store(): array {
    $products = $this->catalog(TRUE);
    $brands = array_values(array_unique(array_filter(array_column($products, 'brand'))));
    sort($brands);
    return [
      '#theme' => 'alezak_catalog',
      '#products' => $products,
      '#brands' => $brands,
      '#quick_form' => \Drupal::formBuilder()->getForm(\Drupal\alezak_shop\Form\QuickBuyForm::class),
      '#cart_url' => Url::fromRoute('commerce_cart.page')->toString(),
      '#hero' => base_path() . \Drupal::service('extension.list.module')->getPath('alezak_shop') . '/assets/hero.png',
      '#cache' => ['max-age' => 0],
    ];
  }

  public function chat(Request $request): JsonResponse {
    if (!str_contains((string) $request->headers->get('Content-Type'), 'application/json')) {
      return new JsonResponse(['reply' => 'Formato no válido.'], 415);
    }
    if (strlen($request->getContent()) > 4096) {
      return new JsonResponse(['reply' => 'Mensaje demasiado largo.'], 413);
    }
    $data = json_decode($request->getContent(), TRUE);
    $message = is_array($data) && is_string($data['message'] ?? NULL) ? trim($data['message']) : '';
    if ($message === '' || mb_strlen($message) > 300) {
      return new JsonResponse(['reply' => 'Escribe una consulta de 1 a 300 caracteres.'], 400);
    }
    $flood = \Drupal::service('flood');
    if (!$flood->isAllowed('alezak_chat', 15, 60)) {
      return new JsonResponse(['reply' => 'Demasiadas consultas. Inténtalo en un minuto.'], 429);
    }
    $flood->register('alezak_chat', 60);
    // Solo se envía la pregunta y el catálogo público: no datos de pedidos, cuentas o pagos.
    $catalog = array_map(static function ($product) {
      unset($product['image']);
      return $product;
    }, $this->catalog());
    $url = getenv('N8N_WEBHOOK_URL') ?: 'http://n8n:5678/webhook/alezak-celulares-chat';
    try {
      $response = \Drupal::httpClient()->post($url, [
        'json' => ['message' => $message, 'catalog' => $catalog],
        'timeout' => 8, 'connect_timeout' => 3,
      ]);
      $result = json_decode((string) $response->getBody(), TRUE);
      if (!is_array($result) || !is_string($result['reply'] ?? NULL)) {
        throw new \RuntimeException('Webhook sin respuesta válida');
      }
      return new JsonResponse(['reply' => mb_substr($result['reply'], 0, 3500)]);
    }
    catch (\Throwable $e) {
      \Drupal::logger('alezak_shop')->warning('Servicio chatbot no disponible.');
      return new JsonResponse(['reply' => 'El asistente no está disponible por ahora. Puedes seguir viendo el catálogo y comprar desde la tienda.'], 503);
    }
  }
}
