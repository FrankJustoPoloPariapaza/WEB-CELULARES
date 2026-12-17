<?php
// Se carga al final de settings.php. El proxy es el único acceso web externo.
$alezak_address = getenv('STORE_HOST') ?: 'http://localhost';
$alezak_host = parse_url(str_contains($alezak_address, '://') ? $alezak_address : 'https://' . $alezak_address, PHP_URL_HOST);
$settings['trusted_host_patterns'] = ['^localhost$', '^127\.0\.0\.1$', '^drupal$'];
if ($alezak_host) $settings['trusted_host_patterns'][] = '^' . preg_quote($alezak_host, '/') . '$';
$settings['reverse_proxy'] = TRUE;
$alezak_proxy = gethostbyname('edge');
$settings['reverse_proxy_addresses'] = filter_var($alezak_proxy, FILTER_VALIDATE_IP) ? [$alezak_proxy] : [];
$settings['reverse_proxy_trusted_headers'] = \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_FOR | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_HOST | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PROTO | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PORT;
