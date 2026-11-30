<?php
/**
 * Interface texts in Polish and English. The plugin picks the language from the WordPress admin language
 * (Polish when it starts with "pl", English otherwise), so a Polish site owner sees Polish without translation files.
 *
 * @package Efekto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translated text for a key.
 *
 * @param string $key Text key.
 * @return string
 */
function efekto_t( $key ) {
	static $texts = null;
	if ( null === $texts ) {
		$texts = array(
			'pl' => array(
				'menu'            => 'Efekto',
				'title'           => 'Efekto - kod śledzący Facebooka',
				'intro'           => 'Połącz stronę z Efekto, a wtyczka sama wstawi kod śledzący Facebooka Twojej marki. Liczy wysłane formularze, kliknięcia w telefon, e-mail i WhatsApp oraz zapisy przez kalendarz, a w sklepie WooCommerce także oglądane produkty, dodania do koszyka i zakupy. Nic nie musisz kopiować.',
				'connect'         => 'Połącz z Efekto',
				'connect_hint'    => 'Otworzy się Efekto. Zaloguj się, wybierz markę i kliknij „Połącz” - wrócisz tutaj.',
				'code_label'      => 'Kod połączenia',
				'code_hint'       => 'Przycisk nie działa? W Efekto otwórz okno „Budżet i lokalizacja” w Kreacjach, kliknij „Pokaż kod połączenia” i wklej go tutaj.',
				'code_save'       => 'Zapisz kod',
				'connected'       => 'Połączono z Efekto',
				'brand'           => 'Marka',
				'pixel'           => 'Kod śledzący',
				'pixel_on'        => 'działa na stronie',
				'pixel_wait'      => 'czeka - w Efekto wybierz konto reklamowe, kod pojawi się tutaj sam',
				'pixel_other'     => 'Ten sam kod śledzący wstawia już inna wtyczka - nie dokładamy drugiego, dodajemy tylko automatyczne zdarzenia.',
				'woo'             => 'Sklep WooCommerce',
				'woo_on'          => 'liczymy oglądane produkty, koszyk, kasę i zakupy',
				'last_sync'       => 'Ostatnia synchronizacja',
				'refresh'         => 'Odśwież teraz',
				'disconnect'      => 'Odłącz od Efekto',
				'disconnect_ask'  => 'Odłączyć stronę od Efekto? Kod śledzący zniknie ze strony.',
				'msg_connected'   => 'Połączono. Kod śledzący jest już na stronie.',
				'msg_refreshed'   => 'Odświeżono ustawienia z Efekto.',
				'msg_disconnected' => 'Odłączono stronę od Efekto.',
				'err_state'       => 'Połączenie wygasło albo przyszło z innej karty. Kliknij „Połącz z Efekto” jeszcze raz.',
				'err_code'        => 'To nie wygląda na kod połączenia z Efekto (zaczyna się od efk_wp_).',
				'err_token'       => 'Efekto nie rozpoznaje tego połączenia. Połącz stronę jeszcze raz.',
				'err_network'     => 'Nie udało się połączyć z Efekto. Spróbuj ponownie za chwilę.',
				'settings'        => 'Ustawienia',
			),
			'en' => array(
				'menu'            => 'Efekto',
				'title'           => 'Efekto - Facebook tracking code',
				'intro'           => 'Connect your site to Efekto and the plugin adds your brand\'s Facebook tracking code on its own. It counts sent forms, taps on your phone number, email and WhatsApp and calendar bookings, and in a WooCommerce store also viewed products, add-to-carts and purchases. Nothing to copy.',
				'connect'         => 'Connect to Efekto',
				'connect_hint'    => 'Efekto will open. Log in, choose your brand and click “Connect” - you will come back here.',
				'code_label'      => 'Connection code',
				'code_hint'       => 'Button not working? In Efekto open the “Budget and location” window in Creatives, click “Show the connection code” and paste it here.',
				'code_save'       => 'Save code',
				'connected'       => 'Connected to Efekto',
				'brand'           => 'Brand',
				'pixel'           => 'Tracking code',
				'pixel_on'        => 'working on your site',
				'pixel_wait'      => 'waiting - choose an ad account in Efekto and the code will appear here on its own',
				'pixel_other'     => 'Another plugin already adds the same tracking code - we don\'t add a second one, only the automatic events.',
				'woo'             => 'WooCommerce store',
				'woo_on'          => 'we count viewed products, carts, checkouts and purchases',
				'last_sync'       => 'Last sync',
				'refresh'         => 'Refresh now',
				'disconnect'      => 'Disconnect from Efekto',
				'disconnect_ask'  => 'Disconnect this site from Efekto? The tracking code will be removed from your site.',
				'msg_connected'   => 'Connected. The tracking code is now on your site.',
				'msg_refreshed'   => 'Settings refreshed from Efekto.',
				'msg_disconnected' => 'This site is disconnected from Efekto.',
				'err_state'       => 'The connection expired or came from another tab. Click “Connect to Efekto” again.',
				'err_code'        => 'This doesn\'t look like an Efekto connection code (it starts with efk_wp_).',
				'err_token'       => 'Efekto doesn\'t recognise this connection. Please connect the site again.',
				'err_network'     => 'We couldn\'t reach Efekto. Please try again in a moment.',
				'settings'        => 'Settings',
			),
		);
	}
	$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
	$lang   = ( 0 === strpos( (string) $locale, 'pl' ) ) ? 'pl' : 'en';
	return isset( $texts[ $lang ][ $key ] ) ? $texts[ $lang ][ $key ] : $key;
}
