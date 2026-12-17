<?php
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;

$etm = \Drupal::entityTypeManager();
$store_list = $etm->getStorage('commerce_store')->loadByProperties(['name'=>'ALEZAK Celulares']);
$store = reset($store_list);
if (!$store) throw new \RuntimeException('La tienda ALEZAK debe existir.');

$items = [
  ['AZ-009','Samsung','Samsung Galaxy A26 5G','128 GB · 6 GB RAM','1099.00','a16.png'],
  ['AZ-010','Samsung','Samsung Galaxy A36 5G','256 GB · 8 GB RAM','1399.00','a56.png'],
  ['AZ-011','Samsung','Samsung Galaxy S24 FE','256 GB · 8 GB RAM','2199.00','a56.png'],
  ['AZ-012','Xiaomi','Redmi Note 14 Pro','256 GB · 8 GB RAM','1299.00','redmi.png'],
  ['AZ-013','Xiaomi','Redmi 14C','128 GB · 4 GB RAM','479.00','redmi.png'],
  ['AZ-014','Xiaomi','POCO X7','256 GB · 8 GB RAM','1199.00','poco.png'],
  ['AZ-015','Motorola','Moto G85 5G','256 GB · 8 GB RAM','1099.00','moto.png'],
  ['AZ-016','Motorola','Moto G35 5G','128 GB · 4 GB RAM','599.00','edge.png'],
  ['AZ-017','HONOR','HONOR 200 Lite','256 GB · 8 GB RAM','949.00','honor.png'],
  ['AZ-018','HONOR','HONOR Magic7 Lite','256 GB · 8 GB RAM','1399.00','honor.png'],
  ['AZ-019','Apple','iPhone 13','128 GB','1899.00','iphone.png'],
  ['AZ-020','Apple','iPhone 16','128 GB','3199.00','iphone.png'],
];
$added=0;
foreach ($items as [$sku,$brand,$title,$specs,$price,$img]) {
  if ($etm->getStorage('commerce_product_variation')->loadByProperties(['sku'=>$sku])) continue;
  $variation=ProductVariation::create(['type'=>'default','sku'=>$sku,'title'=>$title,'status'=>TRUE,'price'=>new Price($price,'PEN')]);
  $variation->save();
  $values=['type'=>'default','title'=>$title,'stores'=>[$store->id()],'variations'=>[$variation->id()],'status'=>TRUE,'field_phone_brand'=>$brand,'field_phone_specs'=>$specs];
  $files=$etm->getStorage('file')->loadByProperties(['uri'=>'public://alezak/'.$img]);
  if ($file=reset($files)) $values['field_phone_image']=['target_id'=>$file->id(),'alt'=>'Imagen ilustrativa del modelo '.$title];
  $product=Product::create($values);
  if ($product->hasField('body')) $product->set('body',['value'=>'Equipo de catálogo demostrativo. Imagen y precio referenciales. La compra seguirá una simulación académica; no se realizan cargos reales.','format'=>'plain_text']);
  $product->save();
  $added++;
}
foreach ([
  'alezak_demo_debit' => ['Tarjeta de débito — SIMULACIÓN', -20],
  'alezak_demo_credit' => ['Tarjeta de crédito — SIMULACIÓN', -19],
] as $id => [$label, $weight]) {
  if (!PaymentGateway::load($id)) {
    $gateway=PaymentGateway::create(['id'=>$id,'label'=>$label,'plugin'=>'alezak_demo_card','status'=>TRUE,'weight'=>$weight]);
    $gateway->getPlugin()->setConfiguration(['display_label'=>$label,'mode'=>'n/a','instructions'=>['value'=>'Pago de demostración aprobado. No se aplicó ningún cargo.','format'=>'plain_text']]);
    $gateway->save();
  }
}
echo 'Productos nuevos: '.$added.PHP_EOL;
echo 'Productos publicados: '.\Drupal::entityQuery('commerce_product')->accessCheck(FALSE)->condition('status', 1)->count()->execute().PHP_EOL;
echo "Tarjetas de prueba configuradas (sin cobro real).".PHP_EOL;
