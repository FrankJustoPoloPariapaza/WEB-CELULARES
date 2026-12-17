<?php
use Drupal\block\Entity\Block;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_store\Entity\Store;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\user\Entity\Role;

$etm = \Drupal::entityTypeManager();
\Drupal::configFactory()->getEditable('system.site')->set('name', 'ALEZAK Celulares')->set('page.front', '/tienda')->save();
\Drupal::configFactory()->getEditable('system.date')->set('timezone.default', 'America/Lima')->set('country.default', 'PE')->save();
\Drupal::configFactory()->getEditable('system.theme')->set('default', 'alezak')->save();
\Drupal::configFactory()->getEditable('user.settings')->set('register', 'visitors')->set('verify_mail', FALSE)->save();

if (!$etm->getStorage('commerce_currency')->load('PEN')) {
  \Drupal::service('commerce_price.currency_importer')->import('PEN');
}

$existing_store = $etm->getStorage('commerce_store')->loadByProperties(['name' => 'ALEZAK Celulares']);
$store = reset($existing_store);
if (!$store) {
  $store = Store::create([
    'type' => 'online', 'name' => 'ALEZAK Celulares',
    'mail' => getenv('ADMIN_EMAIL') ?: 'admin@example.invalid', 'default_currency' => 'PEN',
    'timezone' => 'America/Lima',
    'address' => ['country_code' => 'PE', 'address_line1' => 'Tienda en línea', 'locality' => 'Lima'],
    'billing_countries' => ['PE'],
    'is_default' => TRUE,
  ]);
  $store->save();
}

$fields = [
  'field_phone_brand' => ['type' => 'string', 'label' => 'Marca', 'widget' => 'string_textfield', 'formatter' => 'string'],
  'field_phone_specs' => ['type' => 'string_long', 'label' => 'Características', 'widget' => 'string_textarea', 'formatter' => 'basic_string'],
  'field_phone_image' => ['type' => 'image', 'label' => 'Imagen ilustrativa', 'widget' => 'image_image', 'formatter' => 'image'],
];
$form = EntityFormDisplay::load('commerce_product.default.default') ?: EntityFormDisplay::create(['targetEntityType' => 'commerce_product', 'bundle' => 'default', 'mode' => 'default', 'status' => TRUE]);
$view = EntityViewDisplay::load('commerce_product.default.default') ?: EntityViewDisplay::create(['targetEntityType' => 'commerce_product', 'bundle' => 'default', 'mode' => 'default', 'status' => TRUE]);
foreach ($fields as $name => $f) {
  if (!FieldStorageConfig::loadByName('commerce_product', $name)) {
    FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'commerce_product', 'type' => $f['type']])->save();
  }
  if (!FieldConfig::loadByName('commerce_product', 'default', $name)) {
    FieldConfig::create(['field_name' => $name, 'entity_type' => 'commerce_product', 'bundle' => 'default', 'label' => $f['label'], 'required' => FALSE])->save();
  }
  $form->setComponent($name, ['type' => $f['widget'], 'weight' => 12]);
  $component = ['type' => $f['formatter'], 'label' => $name === 'field_phone_image' ? 'hidden' : 'above', 'weight' => $name === 'field_phone_image' ? -5 : 2];
  if ($name === 'field_phone_image') {
    $component['settings'] = ['image_style' => '', 'image_link' => ''];
  }
  $view->setComponent($name, $component);
}
$form->save();
$view->setComponent('variations', ['type' => 'commerce_add_to_cart', 'label' => 'hidden', 'weight' => 5])->save();

$products = [
  ['AZ-001', 'Samsung', 'Samsung Galaxy A16', '128 GB · 4 GB RAM', '649.00', 'a16.png'],
  ['AZ-002', 'Xiaomi', 'Redmi Note 14', '256 GB · 8 GB RAM', '999.00', 'redmi.png'],
  ['AZ-003', 'Motorola', 'Moto G55', '256 GB · 8 GB RAM', '899.00', 'moto.png'],
  ['AZ-004', 'HONOR', 'HONOR X7c', '256 GB · 8 GB RAM', '799.00', 'honor.png'],
  ['AZ-005', 'Samsung', 'Samsung Galaxy A56 5G', '256 GB · 8 GB RAM', '1599.00', 'a56.png'],
  ['AZ-006', 'Apple', 'iPhone 15', '128 GB', '2599.00', 'iphone.png'],
  ['AZ-007', 'Xiaomi', 'POCO X7 Pro', '256 GB · 8 GB RAM', '1499.00', 'poco.png'],
  ['AZ-008', 'Motorola', 'Motorola Edge 50 Fusion', '256 GB · 8 GB RAM', '1299.00', 'edge.png'],
];
$directory = 'public://alezak';
\Drupal::service('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
$assets = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.module')->getPath('alezak_shop') . '/assets/';
foreach ($products as [$sku,$brand,$title,$specs,$price,$image]) {
  if ($etm->getStorage('commerce_product_variation')->loadByProperties(['sku' => $sku])) {
    continue;
  }
  $variation = ProductVariation::create(['type' => 'default', 'sku' => $sku, 'title' => $title, 'status' => TRUE, 'price' => new Price($price, 'PEN')]);
  $variation->save();
  $file = \Drupal::service('file.repository')->writeData(file_get_contents($assets . $image), $directory . '/' . $image, FileExists::Replace);
  $file->setPermanent();
  $file->save();
  $product = Product::create(['type' => 'default', 'title' => $title, 'stores' => [$store->id()], 'variations' => [$variation->id()], 'status' => TRUE, 'field_phone_brand' => $brand, 'field_phone_specs' => $specs, 'field_phone_image' => ['target_id' => $file->id(), 'alt' => 'Imagen ilustrativa de ' . $title]]);
  if ($product->hasField('body')) {
    $product->set('body', ['value' => 'Equipo de nuestro catálogo de demostración. Consulta las características y confirma disponibilidad antes de realizar el pago.', 'format' => 'plain_text']);
  }
  $product->save();
}

if (!PaymentGateway::load('alezak_manual')) {
  $gateway = PaymentGateway::create(['id' => 'alezak_manual', 'label' => 'Pago coordinado ALEZAK', 'plugin' => 'manual', 'status' => TRUE, 'weight' => 0]);
  $gateway->getPlugin()->setConfiguration(['display_label' => 'Pago coordinado (transferencia o efectivo)', 'instructions' => ['value' => 'Tu pedido ha sido registrado. No realices transferencias hasta que la tienda confirme el importe, la disponibilidad y la entrega. El administrador verificará el pago.', 'format' => 'plain_text']]);
  $gateway->save();
}
// Asegurar que el flujo estándar incluya los paneles de pago cuando existan.
$flow = $etm->getStorage('commerce_checkout_flow')->load('default');
if ($flow) {
  $configuration = $flow->get('configuration');
  $configuration['panes']['payment_information'] = array_replace($configuration['panes']['payment_information'] ?? [], ['step' => 'order_information', 'weight' => 9]);
  $configuration['panes']['payment_process'] = array_replace($configuration['panes']['payment_process'] ?? [], ['step' => 'payment', 'weight' => 0]);
  $flow->set('configuration', $configuration)->save();
}

// Los roles reciben solamente permisos que existen en la instalación.
$available = \Drupal::service('user.permissions')->getPermissions();
foreach (['anonymous', 'authenticated'] as $rid) {
  $role = Role::load($rid);
  foreach (['access content', 'view commerce_product', 'access checkout', 'view own commerce_order'] as $perm) {
    if (isset($available[$perm])) $role->grantPermission($perm);
  }
  $role->save();
}
$blocks = [
  'main' => ['system_main_block', 'content', 0],
  'messages' => ['system_messages_block', 'highlighted', 0],
  'title' => ['page_title_block', 'content', -20],
  'tabs' => ['local_tasks_block', 'content', -10],
];
foreach ($blocks as $key => [$plugin,$region,$weight]) {
  // Avoid duplicated blocks, including ones copied from the previous theme.
  $found = $etm->getStorage('block')->loadByProperties(['theme' => 'alezak', 'plugin' => $plugin]);
  if ($found) {
    foreach ($found as $block) {
      $block->setRegion($region)->setWeight($weight);
      if ($key === 'title') $block->setVisibilityConfig('request_path', ['id' => 'request_path', 'pages' => "<front>\n/tienda", 'negate' => TRUE, 'context_mapping' => []]);
      $block->save();
    }
    continue;
  }
  $block = Block::create(['id' => 'alezak_' . $key, 'theme' => 'alezak', 'region' => $region, 'weight' => $weight, 'plugin' => $plugin, 'settings' => ['id' => $plugin, 'label' => $key, 'label_display' => FALSE, 'provider' => 'system']]);
  if ($key === 'title') $block->setVisibilityConfig('request_path', ['id' => 'request_path', 'pages' => "<front>\n/tienda", 'negate' => TRUE, 'context_mapping' => []]);
  $block->save();
}
echo "Catálogo y configuración ALEZAK preparados.\n";
