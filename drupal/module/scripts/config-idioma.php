<?php
use Drupal\language\Entity\ConfigurableLanguage;
if (!ConfigurableLanguage::load('es')) {
  ConfigurableLanguage::createFromLangcode('es')->save();
}
\Drupal::configFactory()->getEditable('system.site')->set('default_langcode','es')->save();
// Preserve the existing /tienda, /user and /cart URLs for default Spanish.
$neg = \Drupal::configFactory()->getEditable('language.negotiation');
if (!$neg->isNew()) {
  $neg->set('url.prefixes.es','')->set('url.prefixes.en','en')->save();
}
\Drupal::languageManager()->reset();
echo "Idioma predeterminado: español".PHP_EOL;
