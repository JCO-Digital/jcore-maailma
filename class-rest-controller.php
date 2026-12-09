<?php
/**
 * REST controller for the global content post type.
 *
 * @package Jcore\Maailma
 */

namespace Jcore\Maailma;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The core posts controller, with reads limited to users who write content.
 *
 * Global content is shown on the site only where it is placed, so the REST API
 * does not list it to visitors. Anyone who can edit posts can read it, because
 * the block editor lists the items when the Global Content block is used.
 */
class Rest_Controller extends \WP_REST_Posts_Controller {

	/**
	 * Checks if a given request has access to read global content items.
	 *
	 * @param \WP_REST_Request $request Full details about the request.
	 * @return true|\WP_Error True if the request has read access, WP_Error object otherwise.
	 */
	public function get_items_permissions_check( $request ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return $this->forbidden();
		}
		return parent::get_items_permissions_check( $request );
	}

	/**
	 * Checks if a given request has access to read a global content item.
	 *
	 * @param \WP_REST_Request $request Full details about the request.
	 * @return bool|\WP_Error True if the request has read access for the item, WP_Error object or false otherwise.
	 */
	public function get_item_permissions_check( $request ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return $this->forbidden();
		}
		return parent::get_item_permissions_check( $request );
	}

	/**
	 * The error returned to users who may not read global content.
	 *
	 * @return \WP_Error
	 */
	private function forbidden() {
		return new \WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to read global content.', 'jcore-maailma' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
}
