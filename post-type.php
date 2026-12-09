<?php
/**
 * Global Content Post Type
 *
 * @package Jcore\Maailma
 */

namespace Jcore\Maailma;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

add_action(
	'init',
	function () {
		register_post_type(
			JCORE_MAAILMA_POST_TYPE,
			array(
				'labels'                => array(
					'name'                     => __( 'Global Content', 'jcore-maailma' ),
					'singular_name'            => __( 'Global Content', 'jcore-maailma' ),
					'menu_name'                => __( 'Global Content', 'jcore-maailma' ),
					'all_items'                => __( 'All Global Content', 'jcore-maailma' ),
					'edit_item'                => __( 'Edit Global Content', 'jcore-maailma' ),
					'view_item'                => __( 'View Global Content', 'jcore-maailma' ),
					'view_items'               => __( 'View Global Content', 'jcore-maailma' ),
					'add_new_item'             => __( 'Add New Global Content', 'jcore-maailma' ),
					'add_new'                  => __( 'Add New Global Content', 'jcore-maailma' ),
					'new_item'                 => __( 'New Global Content', 'jcore-maailma' ),
					'parent_item_colon'        => __( 'Parent Global Content:', 'jcore-maailma' ),
					'search_items'             => __( 'Search Global Content', 'jcore-maailma' ),
					'not_found'                => __( 'No global content found', 'jcore-maailma' ),
					'not_found_in_trash'       => __( 'No global content found in Trash', 'jcore-maailma' ),
					'archives'                 => __( 'Global Content Archives', 'jcore-maailma' ),
					'attributes'               => __( 'Global Content Attributes', 'jcore-maailma' ),
					'insert_into_item'         => __( 'Insert into global content', 'jcore-maailma' ),
					'uploaded_to_this_item'    => __( 'Uploaded to this global content', 'jcore-maailma' ),
					'filter_items_list'        => __( 'Filter global content list', 'jcore-maailma' ),
					'filter_by_date'           => __( 'Filter global content by date', 'jcore-maailma' ),
					'items_list_navigation'    => __( 'Global Content list navigation', 'jcore-maailma' ),
					'items_list'               => __( 'Global Content list', 'jcore-maailma' ),
					'item_published'           => __( 'Global Content published.', 'jcore-maailma' ),
					'item_published_privately' => __( 'Global Content published privately.', 'jcore-maailma' ),
					'item_reverted_to_draft'   => __( 'Global Content reverted to draft.', 'jcore-maailma' ),
					'item_scheduled'           => __( 'Global Content scheduled.', 'jcore-maailma' ),
					'item_updated'             => __( 'Global Content updated.', 'jcore-maailma' ),
					'item_link'                => __( 'Global Content Link', 'jcore-maailma' ),
					'item_link_description'    => __( 'A link to a global content.', 'jcore-maailma' ),
				),
				'public'                => false,
				'show_ui'               => true,
				'supports'              => array( 'title', 'editor', 'revisions' ),
				'show_in_rest'          => true,
				'rest_controller_class' => Rest_Controller::class,
				// Global content can appear on any page, so it takes the page
				// capabilities: only Editors and Administrators manage it.
				'capability_type'       => 'page',
				'menu_icon'             => 'dashicons-admin-site-alt3',
				'rewrite'               => false,
				'delete_with_user'      => false,
			)
		);
	}
);

add_filter(
	'pll_get_post_types',
	function ( $post_types ) {
		$post_types[ JCORE_MAAILMA_POST_TYPE ] = JCORE_MAAILMA_POST_TYPE;
		return $post_types;
	}
);

add_filter(
	'manage_' . JCORE_MAAILMA_POST_TYPE . '_posts_columns',
	function ( $columns ) {
		$new_columns = array();
		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;
			if ( 'title' === $key ) {
				$new_columns['slug'] = __( 'Slug', 'jcore-maailma' );
			}
		}
		return $new_columns;
	}
);

add_action(
	'manage_' . JCORE_MAAILMA_POST_TYPE . '_posts_custom_column',
	function ( $column, $post_id ) {
		if ( 'slug' === $column ) {
			$slug = get_post_field( 'post_name', $post_id );
			if ( '' === $slug ) {
				// WordPress makes the slug from the title when the item is first published.
				printf( '<span class="description">%s</span>', esc_html__( 'Set on publish', 'jcore-maailma' ) );
				return;
			}
			printf(
				'<button type="button" class="jcore-copy-slug" title="%s">%s</button>',
				esc_attr__( 'Click to copy', 'jcore-maailma' ),
				esc_html( $slug )
			);
		}
	},
	10,
	2
);

/**
 * Lets the slug be changed in Quick Edit.
 *
 * The slug is made from the title when the item is first published and is not
 * changed after that, because templates and blocks refer to it. The post type
 * is not viewable, so WordPress hides its own slug field in both the editor and
 * Quick Edit; this adds one to Quick Edit only. WordPress fills an input named
 * `post_name` from the row's inline data, and saves it with the rest of the
 * Quick Edit form.
 */
add_action(
	'quick_edit_custom_box',
	function ( $column, $post_type ) {
		if ( 'slug' !== $column || JCORE_MAAILMA_POST_TYPE !== $post_type ) {
			return;
		}
		?>
		<fieldset class="inline-edit-col-left">
			<div class="inline-edit-col">
				<label>
					<span class="title"><?php esc_html_e( 'Slug', 'jcore-maailma' ); ?></span>
					<span class="input-text-wrap"><input type="text" name="post_name" value="" autocomplete="off" spellcheck="false" /></span>
				</label>
				<p class="description">
					<?php esc_html_e( 'Templates and blocks that use the old slug keep working.', 'jcore-maailma' ); ?>
				</p>
			</div>
		</fieldset>
		<?php
	},
	10,
	2
);

add_filter(
	'manage_edit-' . JCORE_MAAILMA_POST_TYPE . '_sortable_columns',
	function ( $sortable_columns ) {
		$sortable_columns['slug'] = 'name';
		return $sortable_columns;
	}
);

add_action(
	'admin_footer',
	function () {
		$screen = get_current_screen();
		if ( $screen && 'edit-' . JCORE_MAAILMA_POST_TYPE === $screen->id ) {
			printf(
				'<div id="jcore-copy-toast" role="status" data-error="%s">',
				esc_attr__( 'Copying failed. Select the slug and copy it by hand.', 'jcore-maailma' )
			);
			echo esc_html__( 'Slug copied to clipboard!', 'jcore-maailma' );
			echo '</div>';
		}
	}
);
