<?php
/**
 * Global Content Helper Functions
 *
 * @package Jcore\Maailma
 */

namespace Jcore\Maailma;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Retrieves global content by ID or slug.
 *
 * This function fetches the content of a 'jcore-global-content' post by its numeric ID or slug.
 * If a slug is provided, it attempts to resolve it to a post ID, also through
 * the slugs an item had before it was renamed. If Polylang is active and translation
 * is enabled, it retrieves the translated post ID. The function then renders the post's blocks
 * and returns them. Only published global content is returned, and an item that is already
 * being rendered (content that includes itself) returns an empty string.
 *
 * @param int|string $id        The post ID or slug of the global content.
 * @param bool       $translate Whether to retrieve the translated version if available. Default true.
 * @return string               The rendered content, or an empty string if not found or not published.
 */
function get_global_content( $id, $translate = true ) {
	if ( empty( $id ) ) {
		return '';
	} elseif ( is_numeric( $id ) ) {
		$post_id = $id;
		if ( get_post_type( $post_id ) !== JCORE_MAAILMA_POST_TYPE ) {
			return '';
		}
	} else {
		$content_post = get_page_by_path( $id, OBJECT, JCORE_MAAILMA_POST_TYPE );
		$post_id      = $content_post ? $content_post->ID : find_by_old_slug( $id );
		if ( ! $post_id ) {
			return '';
		}
	}
	if ( $translate && function_exists( 'pll_get_post' ) ) {
		$pll_id = pll_get_post( $post_id );
		if ( $pll_id ) {
			$post_id = $pll_id;
		}
	}
	if ( empty( $post_id ) ) {
		return '';
	}

	// Only published content is shown, also for the translated post.
	if ( 'publish' !== get_post_status( $post_id ) ) {
		return '';
	}

	// Content that includes itself, directly or through other global content,
	// would render forever: skip any item that is already being rendered.
	static $rendering = array();
	if ( isset( $rendering[ $post_id ] ) ) {
		return '';
	}
	$rendering[ $post_id ] = true;

	$content = get_the_content( null, false, $post_id );
	$output  = render_blocks( $content );

	unset( $rendering[ $post_id ] );

	return $output;
}

/**
 * Finds published global content by a slug it had before it was renamed.
 *
 * WordPress keeps the previous slugs of published posts in the `_wp_old_slug`
 * meta, so templates and blocks that still use an old slug keep working. A
 * current slug always wins: this is only called when no item has the slug now.
 *
 * @param string $slug The slug to look for.
 * @return int The post ID, or 0 if no item ever had the slug.
 */
function find_by_old_slug( $slug ) {
	$ids = get_posts(
		array(
			'post_type'              => JCORE_MAAILMA_POST_TYPE,
			'post_status'            => 'publish',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only runs when the current slug is not found.
			'meta_query'             => array(
				array(
					'key'   => '_wp_old_slug',
					'value' => $slug,
				),
			),
			'fields'                 => 'ids',
			'posts_per_page'         => 1,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			// Polylang: search every language, the caller picks the translation.
			'lang'                   => '',
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Renders block content.
 *
 * This function takes a string containing block-encoded content, parses it into
 * individual blocks, and renders each one into HTML.
 *
 * @param string $content The block-encoded content to render.
 * @return string         The rendered HTML content.
 */
function render_blocks( $content ) {
	$blocks = parse_blocks( $content );
	if ( empty( $blocks ) ) {
		return '';
	}

	$block_content = '';
	foreach ( $blocks as $block_item ) {
		$rendered_block = render_block( $block_item );
		if ( empty( $rendered_block ) ) {
			continue;
		}
		$block_content .= $rendered_block;
	}
	return $block_content;
}
