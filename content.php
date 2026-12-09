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
 * A number, or a string of digits, is tried as a post ID first; if no global content has that
 * ID it is looked up as a slug, so items whose title is a number can still be found. A slug is
 * also found through the slugs an item had before it was renamed. If Polylang is active and
 * translation is enabled, it retrieves the translated post ID. The function then renders the
 * post's blocks and returns them. Only published global content is returned, and an item that
 * is already being rendered (content that includes itself) returns an empty string.
 *
 * @param int|string $id        The post ID or slug of the global content.
 * @param bool       $translate Whether to retrieve the translated version if available. Default true.
 * @return string               The rendered content, or an empty string if not found or not published.
 */
function get_global_content( $id, $translate = true ) {
	if ( empty( $id ) || ! is_scalar( $id ) ) {
		return '';
	}

	$post_id = 0;
	if ( is_int( $id ) || ctype_digit( (string) $id ) ) {
		if ( get_post_type( (int) $id ) === JCORE_MAAILMA_POST_TYPE ) {
			$post_id = (int) $id;
		}
	}
	if ( ! $post_id && is_string( $id ) ) {
		$post_id = find_by_slug( $id );
	}

	return render_global_content( $post_id, $translate );
}

/**
 * Retrieves global content by slug only.
 *
 * Unlike get_global_content(), a slug made of digits is never read as a post ID.
 *
 * @param string $slug      The slug of the global content.
 * @param bool   $translate Whether to retrieve the translated version if available. Default true.
 * @return string           The rendered content, or an empty string if not found or not published.
 */
function get_global_content_by_slug( $slug, $translate = true ) {
	return render_global_content( find_by_slug( (string) $slug ), $translate );
}

/**
 * Finds global content by its slug, or by a slug it had before it was renamed.
 *
 * @param string $slug The slug to look for.
 * @return int The post ID, or 0 if not found.
 */
function find_by_slug( $slug ) {
	if ( '' === $slug ) {
		return 0;
	}
	$content_post = get_page_by_path( $slug, OBJECT, JCORE_MAAILMA_POST_TYPE );
	return $content_post ? $content_post->ID : find_by_old_slug( $slug );
}

/**
 * Renders a global content item.
 *
 * @param int  $post_id   The post ID of the global content.
 * @param bool $translate Whether to retrieve the translated version if available.
 * @return string The rendered content, or an empty string if not published.
 */
function render_global_content( $post_id, $translate ) {
	if ( empty( $post_id ) ) {
		return '';
	}
	if ( $translate && function_exists( 'pll_get_post' ) ) {
		$pll_id = pll_get_post( $post_id );
		if ( $pll_id ) {
			$post_id = $pll_id;
		}
	}

	// Only published content is shown, also for the translated post. A password
	// would have no form to enter it in, so protected items are not shown.
	$content_post = get_post( $post_id );
	if ( ! $content_post || 'publish' !== $content_post->post_status || post_password_required( $content_post ) ) {
		return '';
	}

	// Content that includes itself, directly or through other global content,
	// would render forever: skip any item that is already being rendered.
	static $rendering = array();
	if ( isset( $rendering[ $post_id ] ) ) {
		return '';
	}
	$rendering[ $post_id ] = true;

	// The raw content: get_the_content() is meant for the post being viewed, and
	// would cut the content at a More block and show only one page of a Page Break.
	$output = render_blocks( $content_post->post_content );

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
