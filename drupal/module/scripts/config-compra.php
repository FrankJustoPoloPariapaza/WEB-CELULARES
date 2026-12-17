<?php
use Drupal\commerce_payment\Entity\PaymentGateway;

$etm = \Drupal::entityTypeManager();
$flow = $etm->getStorage('commerce_checkout_flow')->load('default');
if (!$flow) throw new \RuntimeException('No se encontró el flujo de compra predeterminado.');
foreach (['alezak_demo_credit','alezak_demo_debit'] as $id) {
  $gateway = PaymentGateway::load($id);
  if (!$gateway || !$gateway->status()) throw new \RuntimeException('Falta configurar la pasarela: '.$id);
}
// Skip the login page. Keep the native Commerce checkout and payment process.
$config = $flow->get('configuration');
$config['panes']['login'] = array_replace($config['panes']['login'] ?? [], ['step'=>'_disabled', 'allow_guest_checkout'=>TRUE, 'allow_registration'=>FALSE]);
if (isset($config['panes']['completion_register'])) {
  $config['panes']['completion_register']['step'] = '_disabled';
}
$flow->set('configuration', $config)->save();
\Drupal::configFactory()->getEditable('user.settings')->set('register', 'admin_only')->save();

// Translate native cart views, including stored configuration labels (not
// covered by interface translation). Only exact known strings are changed.
$map = [
  'Shopping cart' => 'Carrito de compras', 'Cart' => 'Carrito', 'Product' => 'Producto',
  'Title' => 'Producto', 'Quantity' => 'Cantidad', 'Unit price' => 'Precio unitario',
  'Total price' => 'Importe', 'Total' => 'Total', 'Remove' => 'Eliminar',
  'Remove button' => 'Eliminar', 'Update cart' => 'Actualizar carrito',
  'Checkout' => 'Finalizar compra', 'Order total' => 'Total del pedido',
  'Your shopping cart is empty.' => 'Tu carrito está vacío.',
  'Your cart is empty.' => 'Tu carrito está vacío.',
];
$translate = function (array $data) use (&$translate, $map): array {
  foreach ($data as $key => $value) {
    if (is_array($value)) $data[$key] = $translate($value);
    elseif (is_string($value) && in_array($key, ['label','title','empty','content','text'], TRUE) && isset($map[$value])) $data[$key] = $map[$value];
  }
  return $data;
};
foreach (['views.view.commerce_cart_form','views.view.commerce_cart_block','views.view.commerce_checkout_order_summary'] as $name) {
  $view = \Drupal::configFactory()->getEditable($name);
  if (!$view->isNew()) {
    $data = $view->getRawData();
    $next = $translate($data);
    if ($next !== $data) $view->setData($next)->save();
  }
}
echo "Compra como invitado configurada. Registro público desactivado; usuarios y administrador conservados.\n";
