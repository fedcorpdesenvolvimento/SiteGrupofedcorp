<?php
/**
 * Plugin Name: Fedcorp – Rodapé: créditos e ano automático
 * Description: Retira do rodapé o texto "Criado por OMS Desenvolvimento" (empresa que não presta mais serviço à Fedcorp) e troca o ano fixo do "© 2025 Grupo Fedcorp" pelo ano atual. Os widgets continuam no template do Elementor (Footer, ID 685); a troca é feita na renderização.
 * Version:     1.1.1
 * Author:      Grupo Fedcorp
 *
 * Para remover de vez: abra Templates > Footer no Elementor, apague o widget de texto
 * "Criado por OMS Desenvolvimento" e depois este arquivo pode ser excluído.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FEDCORP_RODAPE_CREDITOS_VERSAO', '1.1.1' );

/**
 * O Elementor guarda o HTML pronto de cada template em _elementor_element_cache (validade de 24 h)
 * e, enquanto ele existe, o filtro abaixo não é consultado. Uma vez por versão deste plugin,
 * apaga o cache dos templates que contêm o crédito, para a remoção valer de imediato.
 */
add_action( 'init', 'fedcorp_rodape_creditos_limpar_cache', 5 );
function fedcorp_rodape_creditos_limpar_cache() {
	if ( get_option( 'fedcorp_rodape_creditos_v' ) === FEDCORP_RODAPE_CREDITOS_VERSAO ) {
		return;
	}
	global $wpdb;
	foreach ( array_merge( fedcorp_rodape_creditos_marcas(), array( '© 20', '&copy; 20' ) ) as $marca ) {
		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data' AND meta_value LIKE %s",
			'%' . $wpdb->esc_like( $marca ) . '%'
		) );
		foreach ( $ids as $id ) {
			delete_post_meta( (int) $id, '_elementor_element_cache' );
		}
	}
	update_option( 'fedcorp_rodape_creditos_v', FEDCORP_RODAPE_CREDITOS_VERSAO, false );
}

/** Trechos que identificam o widget a ocultar (busca sem distinção de maiúsculas). */
function fedcorp_rodape_creditos_marcas() {
	return apply_filters( 'fedcorp_rodape_creditos_marcas', array( 'omsdesenvolvimento', 'OMS Desenvolvimento' ) );
}

add_filter( 'elementor/frontend/builder_content_data', 'fedcorp_rodape_creditos_remover', 10, 2 );
function fedcorp_rodape_creditos_remover( $data, $post_id ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	return fedcorp_rodape_creditos_filtrar( $data );
}

function fedcorp_rodape_creditos_filtrar( $elementos ) {
	$saida = array();
	foreach ( $elementos as $el ) {
		if ( ! is_array( $el ) ) {
			continue;
		}
		if ( isset( $el['elType'] ) && 'widget' === $el['elType'] && fedcorp_rodape_creditos_contem( $el ) ) {
			continue; // widget do crédito: fica de fora
		}
		// "© 2025 Grupo Fedcorp" (ou qualquer "© ano") vira o ano corrente
		if ( isset( $el['elType'] ) && 'widget' === $el['elType'] && ! empty( $el['settings']['editor'] ) && is_string( $el['settings']['editor'] ) ) {
			$el['settings']['editor'] = preg_replace( '/(©|&copy;|&#169;)(\s*)(19|20)\d{2}\b/u', '${1}${2}' . wp_date( 'Y' ), $el['settings']['editor'] );
		}
		if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
			$el['elements'] = fedcorp_rodape_creditos_filtrar( $el['elements'] );
		}
		$saida[] = $el;
	}
	return $saida;
}

function fedcorp_rodape_creditos_contem( $el ) {
	$texto = wp_json_encode( isset( $el['settings'] ) ? $el['settings'] : array() );
	foreach ( fedcorp_rodape_creditos_marcas() as $marca ) {
		if ( false !== stripos( $texto, $marca ) ) {
			return true;
		}
	}
	return false;
}
