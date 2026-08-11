<?php
/**
 * Reusable size guides and product-document sets.
 *
 * @package Lineweb_Commerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return the reusable content types managed by the suite.
 *
 * @return array<string, array<string, string>>
 */
function lineweb_commerce_content_library_types() {
	return array(
		'lwc_size_guide' => array(
			'singular'    => __( 'Size Guide', 'lineweb-commerce' ),
			'plural'      => __( 'Size Guides', 'lineweb-commerce' ),
			'option'      => 'lineweb_commerce_default_size_guide_id',
			'product_meta' => '_lineweb_size_guide_id',
		),
		'lwc_document_set' => array(
			'singular'    => __( 'Document Set', 'lineweb-commerce' ),
			'plural'      => __( 'Document Sets', 'lineweb-commerce' ),
			'option'      => 'lineweb_commerce_default_document_set_id',
			'product_meta' => '_lineweb_document_set_id',
		),
	);
}

/**
 * Reuse WooCommerce's merchant capability for every library operation.
 *
 * @return array<string, string>
 */
function lineweb_commerce_content_library_capabilities() {
	$capabilities = array(
		'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts',
		'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts',
		'delete_published_posts', 'delete_others_posts', 'edit_private_posts',
		'edit_published_posts', 'create_posts',
	);

	return array_fill_keys( $capabilities, 'manage_woocommerce' );
}

/** Register the two private, block-editor-backed content libraries. */
function lineweb_commerce_register_content_library() {
	foreach ( lineweb_commerce_content_library_types() as $post_type => $labels ) {
		register_post_type(
			$post_type,
			array(
				'labels' => array(
					'name'               => $labels['plural'],
					'singular_name'      => $labels['singular'],
					/* translators: %s: singular content library item label. */
					'add_new_item'       => sprintf( __( 'Add %s', 'lineweb-commerce' ), $labels['singular'] ),
					/* translators: %s: singular content library item label. */
					'edit_item'          => sprintf( __( 'Edit %s', 'lineweb-commerce' ), $labels['singular'] ),
					/* translators: %s: singular content library item label. */
					'new_item'           => sprintf( __( 'New %s', 'lineweb-commerce' ), $labels['singular'] ),
					/* translators: %s: singular content library item label. */
					'view_item'          => sprintf( __( 'Preview %s', 'lineweb-commerce' ), $labels['singular'] ),
					/* translators: %s: plural content library item label. */
					'search_items'       => sprintf( __( 'Search %s', 'lineweb-commerce' ), $labels['plural'] ),
					/* translators: %s: lowercase plural content library item label. */
					'not_found'          => sprintf( __( 'No %s found.', 'lineweb-commerce' ), strtolower( $labels['plural'] ) ),
					/* translators: %s: singular content library item label. */
					'item_published'     => sprintf( __( '%s published.', 'lineweb-commerce' ), $labels['singular'] ),
					/* translators: %s: singular content library item label. */
					'item_updated'       => sprintf( __( '%s updated.', 'lineweb-commerce' ), $labels['singular'] ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=product',
				'show_in_rest'        => true,
				'supports'            => array( 'title', 'editor', 'page-attributes' ),
				'capabilities'        => lineweb_commerce_content_library_capabilities(),
				'map_meta_cap'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'menu_position'       => 58,
			)
		);
	}
}
add_action( 'init', 'lineweb_commerce_register_content_library', 5 );

/**
 * Keep reusable entries native and prevent recursive commerce blocks.
 *
 * @param bool|string[] $allowed Existing allowed blocks.
 * @param WP_Block_Editor_Context $context Editor context.
 * @return bool|string[]
 */
function lineweb_commerce_content_library_allowed_blocks( $allowed, $context ) {
	$post_type = isset( $context->post ) && $context->post instanceof WP_Post ? $context->post->post_type : '';
	if ( ! isset( lineweb_commerce_content_library_types()[ $post_type ] ) ) {
		return $allowed;
	}

	return array(
		'core/paragraph', 'core/heading', 'core/table', 'core/image', 'core/list',
		'core/list-item', 'core/file', 'core/details', 'core/separator', 'core/group',
		'core/columns', 'core/column', 'core/buttons', 'core/button',
	);
}
add_filter( 'allowed_block_types_all', 'lineweb_commerce_content_library_allowed_blocks', 10, 2 );

/** Add product-category assignment controls to both libraries. */
function lineweb_commerce_content_library_meta_boxes() {
	foreach ( lineweb_commerce_content_library_types() as $post_type => $labels ) {
		add_meta_box(
			'lineweb-commerce-product-categories',
			__( 'Product assignment', 'lineweb-commerce' ),
			'lineweb_commerce_render_content_assignment_box',
			$post_type,
			'side',
			'default'
		);
	}

	add_meta_box(
		'lineweb-commerce-product-content',
		__( 'Lineweb Commerce content', 'lineweb-commerce' ),
		'lineweb_commerce_render_product_content_box',
		'product',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'lineweb_commerce_content_library_meta_boxes' );

/** Render the category-assignment box for one reusable entry. */
function lineweb_commerce_render_content_assignment_box( $post ) {
	wp_nonce_field( 'lineweb_commerce_save_content_assignment', 'lineweb_commerce_content_assignment_nonce' );
	$selected = array_map( 'absint', get_post_meta( $post->ID, '_lineweb_product_cat', false ) );
	$terms    = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	?>
	<p><?php esc_html_e( 'Use as a category default. A product-level selection always wins.', 'lineweb-commerce' ); ?></p>
	<select name="lineweb_commerce_product_categories[]" class="wc-enhanced-select" multiple="multiple" style="width:100%" data-placeholder="<?php esc_attr_e( 'Choose product categories', 'lineweb-commerce' ); ?>">
		<?php if ( ! is_wp_error( $terms ) ) : ?>
			<?php foreach ( $terms as $term ) : ?>
				<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( in_array( (int) $term->term_id, $selected, true ) ); ?>><?php echo esc_html( $term->name ); ?></option>
			<?php endforeach; ?>
		<?php endif; ?>
	</select>
	<p class="description"><?php esc_html_e( 'Use Order in Page Attributes to choose which category default wins when several match.', 'lineweb-commerce' ); ?></p>
	<?php
}

/** Persist category assignments as individual, queryable meta rows. */
function lineweb_commerce_save_content_assignment( $post_id ) {
	if (
		! isset( $_POST['lineweb_commerce_content_assignment_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lineweb_commerce_content_assignment_nonce'] ) ), 'lineweb_commerce_save_content_assignment' ) ||
		! current_user_can( 'manage_woocommerce' ) ||
		( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
	) {
		return;
	}

	$raw_ids = isset( $_POST['lineweb_commerce_product_categories'] )
		? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['lineweb_commerce_product_categories'] ) )
		: array();
	$ids     = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $raw_ids ) ) ) ), 0, 100 );

	delete_post_meta( $post_id, '_lineweb_product_cat' );
	foreach ( $ids as $term_id ) {
		if ( term_exists( $term_id, 'product_cat' ) ) {
			add_post_meta( $post_id, '_lineweb_product_cat', $term_id, false );
		}
	}
}
add_action( 'save_post_lwc_size_guide', 'lineweb_commerce_save_content_assignment' );
add_action( 'save_post_lwc_document_set', 'lineweb_commerce_save_content_assignment' );

/** Return published resource options for settings and product assignment. */
function lineweb_commerce_content_library_options( $post_type ) {
	if ( ! isset( lineweb_commerce_content_library_types()[ $post_type ] ) ) {
		return array();
	}

	$posts   = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'order'          => 'ASC',
		)
	);
	$options = array();
	foreach ( $posts as $post ) {
		$options[ $post->ID ] = $post->post_title;
	}
	return $options;
}

/** Render product-level overrides in the product editor. */
function lineweb_commerce_render_product_content_box( $post ) {
	wp_nonce_field( 'lineweb_commerce_save_product_content', 'lineweb_commerce_product_content_nonce' );
	$fields = array(
		'_lineweb_size_guide_id'   => array( 'lwc_size_guide', __( 'Size guide', 'lineweb-commerce' ) ),
		'_lineweb_document_set_id' => array( 'lwc_document_set', __( 'Document set', 'lineweb-commerce' ) ),
	);
	foreach ( $fields as $meta_key => $field ) {
		$current = absint( get_post_meta( $post->ID, $meta_key, true ) );
		?>
		<p><label for="<?php echo esc_attr( $meta_key ); ?>"><strong><?php echo esc_html( $field[1] ); ?></strong></label></p>
		<select id="<?php echo esc_attr( $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" class="widefat">
			<option value="0"><?php esc_html_e( 'Automatic: category or global default', 'lineweb-commerce' ); ?></option>
			<?php foreach ( lineweb_commerce_content_library_options( $field[0] ) as $resource_id => $title ) : ?>
				<option value="<?php echo esc_attr( $resource_id ); ?>" <?php selected( $current, $resource_id ); ?>><?php echo esc_html( $title ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}
	?><p class="description"><?php esc_html_e( 'Product overrides take priority over category and global defaults.', 'lineweb-commerce' ); ?></p><?php
}

/** Persist product-level reusable-content selections. */
function lineweb_commerce_save_product_content( $post_id ) {
	if (
		! isset( $_POST['lineweb_commerce_product_content_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lineweb_commerce_product_content_nonce'] ) ), 'lineweb_commerce_save_product_content' ) ||
		! current_user_can( 'manage_woocommerce' ) ||
		( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
	) {
		return;
	}

	$fields = array(
		'_lineweb_size_guide_id'   => 'lwc_size_guide',
		'_lineweb_document_set_id' => 'lwc_document_set',
	);
	foreach ( $fields as $meta_key => $post_type ) {
		$value = isset( $_POST[ $meta_key ] ) ? absint( wp_unslash( $_POST[ $meta_key ] ) ) : 0;
		if ( $value > 0 && lineweb_commerce_content_resource_is_valid( $value, $post_type ) ) {
			update_post_meta( $post_id, $meta_key, $value );
		} else {
			delete_post_meta( $post_id, $meta_key );
		}
	}
}
add_action( 'save_post_product', 'lineweb_commerce_save_product_content' );

/** Validate a published reusable entry. */
function lineweb_commerce_content_resource_is_valid( $post_id, $post_type ) {
	$post = get_post( absint( $post_id ) );
	return $post instanceof WP_Post && $post_type === $post->post_type && 'publish' === $post->post_status;
}

/**
 * Resolve explicit, product, category, then global reusable content.
 *
 * @param string           $post_type   Resource post type.
 * @param WC_Product|false $product     Optional product.
 * @param int              $explicit_id Optional explicit block selection.
 * @return int
 */
function lineweb_commerce_resolve_content_resource( $post_type, $product = false, $explicit_id = 0 ) {
	$types = lineweb_commerce_content_library_types();
	if ( ! isset( $types[ $post_type ] ) ) {
		return 0;
	}

	$explicit_id = absint( $explicit_id );
	if ( $explicit_id > 0 && lineweb_commerce_content_resource_is_valid( $explicit_id, $post_type ) ) {
		return $explicit_id;
	}

	$product_id = $product instanceof WC_Product ? $product->get_id() : 0;
	$cache_key  = $post_type . ':' . $product_id;
	static $cache = array();
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	if ( $product instanceof WC_Product ) {
		$parent = $product->is_type( 'variation' ) ? wc_get_product( $product->get_parent_id() ) : $product;
		if ( $parent instanceof WC_Product ) {
			$override = absint( $parent->get_meta( $types[ $post_type ]['product_meta'], true ) );
			if ( $override > 0 && lineweb_commerce_content_resource_is_valid( $override, $post_type ) ) {
				$cache[ $cache_key ] = $override;
				return $override;
			}

			$category_ids = array_map( 'absint', $parent->get_category_ids() );
			foreach ( $category_ids as $category_id ) {
				$category_ids = array_merge( $category_ids, get_ancestors( $category_id, 'product_cat', 'taxonomy' ) );
			}
			$category_ids = array_values( array_unique( array_filter( array_map( 'absint', $category_ids ) ) ) );
			if ( ! empty( $category_ids ) ) {
				$matches = get_posts(
					array(
						'post_type'      => $post_type,
						'post_status'    => 'publish',
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
						'order'          => 'ASC',
						'meta_query'     => array(
							array(
								'key'     => '_lineweb_product_cat',
								'value'   => $category_ids,
								'compare' => 'IN',
							),
						),
					)
				);
				if ( ! empty( $matches ) ) {
					$cache[ $cache_key ] = absint( $matches[0] );
					return $cache[ $cache_key ];
				}
			}
		}
	}

	$global = absint( get_option( $types[ $post_type ]['option'], 0 ) );
	$cache[ $cache_key ] = lineweb_commerce_content_resource_is_valid( $global, $post_type ) ? $global : 0;
	return $cache[ $cache_key ];
}

/** Render trusted native block content from a reusable entry. */
function lineweb_commerce_render_content_resource( $post_id, $post_type ) {
	if ( ! lineweb_commerce_content_resource_is_valid( $post_id, $post_type ) ) {
		return '';
	}

	$content = (string) get_post_field( 'post_content', $post_id );
	if ( '' === trim( $content ) ) {
		return '';
	}

	return has_blocks( $content ) ? do_blocks( $content ) : wpautop( wp_kses_post( $content ) );
}
