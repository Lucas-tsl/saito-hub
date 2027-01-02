<?php
/**
 * Textes français : chaque texte du code doit avoir sa traduction dans
 * hub/i18n.php, avec les mêmes marqueurs (%s, {amount}, balises).
 * Sans WordPress : php tests/test-i18n.php
 *
 * @package SaitoHub
 */

define( 'ABSPATH', __DIR__ . '/' );

$locale = 'fr_FR';

function add_filter() {}
function determine_locale() {
	return $GLOBALS['locale'];
}

$root = dirname( __DIR__ ) . '/hub';
require dirname( __DIR__ ) . '/hub/i18n.php';

// Fichiers du plugin, sans les tests ni le code recopié d'ailleurs.
function saito_hub_test_files( $root, $extension, $skip ) {
	$files = array();
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		$path = str_replace( '\\', '/', $file->getPathname() );
		if ( $extension === $file->getExtension() && ! preg_match( $skip, substr( $path, strlen( $root ) ) ) ) {
			$files[] = $path;
		}
	}
	return $files;
}

// Textes passés à __(), esc_html_e(), _n()... : un tableau d'un ou deux textes par appel.
function saito_hub_test_strings( $file ) {
	$functions = array( '__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e', '_n' );
	$tokens    = array();
	foreach ( token_get_all( file_get_contents( $file ) ) as $token ) {
		if ( ! is_array( $token ) || ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
			$tokens[] = $token;
		}
	}
	$calls = array();
	foreach ( $tokens as $i => $token ) {
		if ( ! is_array( $token ) || T_STRING !== $token[0] || ! in_array( $token[1], $functions, true ) || '(' !== ( $tokens[ $i + 1 ] ?? '' ) ) {
			continue;
		}
		$call = array();
		foreach ( '_n' === $token[1] ? array( 2, 4 ) : array( 2 ) as $offset ) {
			$argument = $tokens[ $i + $offset ] ?? null;
			if ( is_array( $argument ) && T_CONSTANT_ENCAPSED_STRING === $argument[0] ) {
				$body   = substr( $argument[1], 1, -1 );
				$call[] = "'" === $argument[1][0] ? str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $body ) : stripcslashes( $body );
			}
		}
		// Textes de WooCommerce (domaine « woocommerce ») : traduits par WooCommerce.
		$domain = $tokens[ $i + 4 ] ?? null;
		if ( '_n' !== $token[1] && is_array( $domain ) && "'woocommerce'" === $domain[1] ) {
			continue;
		}
		if ( $call ) {
			$calls[] = $call;
		}
	}
	return $calls;
}

function saito_hub_test_placeholders( $text ) {
	preg_match_all( '#%(?:\d\$)?[sd]|\{\w+\}|<[^>]+>|\[\w+#', $text, $found );
	sort( $found[0] );
	return $found[0];
}

$skip         = '#/(tests|vendor)/#';
$dictionary   = saito_hub_dictionary_fr();
$failures     = array();
$used         = array();
$plural_pairs = array();
$js_checked   = 0;

foreach ( saito_hub_test_files( $root, 'php', $skip ) as $file ) {
	foreach ( saito_hub_test_strings( $file ) as $call ) {
		foreach ( $call as $string ) {
			$used[ $string ] = true;
		}
		if ( 2 === count( $call ) ) {
			$plural_pairs[] = $call;
		}
	}
}

unset( $used[''] );
foreach ( array_keys( $used ) as $string ) {
	if ( ! isset( $dictionary[ $string ] ) ) {
		$failures[] = 'sans traduction : ' . $string;
	}
}
foreach ( $dictionary as $english => $french ) {
	if ( ! isset( $used[ $english ] ) ) {
		$failures[] = 'plus utilisé dans le code : ' . $english;
	}
	if ( saito_hub_test_placeholders( $french ) !== saito_hub_test_placeholders( $english ) ) {
		$failures[] = 'marqueurs différents : ' . $english;
	}
}

// Le filtre ne traduit qu'en français, que ce text domain, et laisse passer une autre traduction.
$english = array_key_first( array_diff_assoc( $dictionary, array_combine( array_keys( $dictionary ), array_keys( $dictionary ) ) ) );
$french  = $dictionary[ $english ];
$cases   = array(
	array( 'en_US', $english, 'saito-hub', $english ),
	array( 'fr_FR', $english, 'saito-hub', $french ),
	array( 'fr_CA', $english, 'saito-hub', $french ),
	array( 'de_DE', $english, 'saito-hub', $english ),
	array( 'fr_FR', $english, 'autre-domaine', $english ),
	array( 'fr_FR', 'Autre traduction', 'saito-hub', 'Autre traduction' ),
);
foreach ( $cases as $case ) {
	$locale = $case[0];
	if ( saito_hub_translate( $case[1], $english, $case[2] ) !== $case[3] ) {
		$failures[] = 'filtre : ' . implode( ' | ', $case );
	}
}

if ( $failures ) {
	fwrite( STDERR, implode( "\n", $failures ) . "\n\n" . count( $failures ) . " échec(s).\n" );
	exit( 1 );
}
echo 'OK : ' . count( $used ) . " textes traduits en français.\n";
