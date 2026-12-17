<?php

namespace Drupal\alezak_shop\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Read-only sales summary; access is restricted by the route.
 */
class SalesController extends ControllerBase {

  private function priceText($price): string {
    if (!$price) return '—';
    return ($price->getCurrencyCode() === 'PEN' ? 'S/ ' : $price->getCurrencyCode() . ' ') . number_format((float) $price->getNumber(), 2, '.', ',');
  }

  public function dashboard(): array {
    $storage = $this->entityTypeManager()->getStorage('commerce_order');
    $registered = $storage->getQuery()->accessCheck(TRUE)->condition('state', ['draft','canceled'], 'NOT IN')->count()->execute();
    $drafts = $storage->getQuery()->accessCheck(TRUE)->condition('state', 'draft')->count()->execute();
    $cancelled = $storage->getQuery()->accessCheck(TRUE)->condition('state', 'canceled')->count()->execute();
    $ids = $storage->getQuery()->accessCheck(TRUE)->condition('state', 'draft', '<>')->sort('order_id', 'DESC')->range(0, 30)->execute();
    $rows = [];
    $labels = ['draft'=>'Borrador','completed'=>'Completado','canceled'=>'Cancelado','fulfillment'=>'Por atender','validation'=>'Por validar','pending'=>'Pendiente'];
    foreach ($storage->loadMultiple($ids) as $order) {
      $state = $order->getState()->getId();
      $total = $order->getTotalPrice();
      $paid = method_exists($order, 'getTotalPaid') ? $order->getTotalPaid() : NULL;
      $title = $order->getOrderNumber() ?: '#' . $order->id();
      $gateway = $order->hasField('payment_gateway') && !$order->get('payment_gateway')->isEmpty() ? $order->get('payment_gateway')->entity : NULL;
      $isDemo = $gateway && str_starts_with($gateway->id(), 'alezak_demo_');
      $method = $gateway ? $gateway->label() : 'No seleccionado';
      $demo = $order->getData('alezak_demo_purchase', []);
      $delivery = ['pickup' => 'Recojo por coordinar', 'delivery' => 'Envío por coordinar'][$demo['delivery'] ?? ''] ?? '—';
      $rows[] = [
        ['data' => Link::fromTextAndUrl($title, $order->toUrl('canonical'))->toRenderable()],
        $labels[$state] ?? $state,
        $this->priceText($total),
        $this->priceText($paid) . ($isDemo ? ' (simulación)' : ''),
        $method,
        $delivery,
        trim(($demo['first_name'] ?? '').' '.($demo['last_name'] ?? '')) ?: '—',
        \Drupal::service('date.formatter')->format((int) $order->get('created')->value, 'short'),
      ];
    }
    $cards = [];
    foreach (['Pedidos registrados' => $registered, 'Carritos en borrador' => $drafts, 'Pedidos cancelados' => $cancelled] as $label => $value) {
      $cards[] = [
        '#type' => 'container', '#attributes' => ['class'=>['az-sales-card']],
        'label' => ['#type'=>'container', '#attributes'=>['class'=>['az-sales-label']], 'text'=>['#plain_text'=>$label]],
        'value' => ['#type'=>'container', '#attributes'=>['class'=>['az-sales-value']], 'text'=>['#plain_text'=>(string) $value]],
      ];
    }
    $build = [
      '#type' => 'container', '#attributes' => ['class'=>['az-sales-dashboard']],
      '#attached' => ['library'=>['alezak_shop/sales']],
      '#cache' => ['max-age'=>0],
      'overview' => ['#type'=>'container', '#attributes'=>['class'=>['az-sales-overview']], 'cards'=>$cards],
      'links' => ['#type'=>'container', '#attributes'=>['class'=>['az-sales-links']],
        'orders'=>['#type'=>'link','#title'=>'Administrar pedidos','#url'=>Url::fromUserInput('/admin/commerce/orders')],
        'products'=>['#type'=>'link','#title'=>'Administrar productos','#url'=>Url::fromUserInput('/admin/commerce/products')],
        'payments'=>['#type'=>'link','#title'=>'Configurar pagos','#url'=>Url::fromUserInput('/admin/commerce/config/payment-gateways')],
        'store'=>['#type'=>'link','#title'=>'Ver tienda','#url'=>Url::fromRoute('alezak_shop.store')],
      ],
      'caption'=>['#markup'=>'<h2>Pedidos recientes</h2><p>Últimos 30 pedidos fuera del carrito. El importe del pedido no equivale a dinero cobrado. Las operaciones marcadas como simulación no son ingresos bancarios.</p>'],
      'orders'=>['#type'=>'table','#header'=>['Pedido','Estado','Importe','Total pagado','Método de pago','Entrega','Cliente (prueba)','Fecha de creación'],'#rows'=>$rows,'#empty'=>'Todavía no hay pedidos registrados.'],
    ];
    return $build;
  }
}
