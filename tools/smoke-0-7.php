<?php
/** Local WordPress/WooCommerce smoke checks for the 0.7 features. */

defined( 'ABSPATH' ) || exit;

if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
	WP_CLI::error( 'The 0.7 smoke check is restricted to local/development environments.' );
}

$product_id = wc_get_product_id_by_sku( 'LWC-DEMO-START' );
$product    = $product_id ? wc_get_product( $product_id ) : false;
if ( ! $product instanceof WC_Product ) {
	WP_CLI::error( 'Run seed-demo.php before the Commerce 0.7 smoke check.' );
}

$guide_id    = lineweb_commerce_resolve_content_resource( 'lwc_size_guide', $product );
$documents_id = lineweb_commerce_resolve_content_resource( 'lwc_document_set', $product );
if ( $guide_id <= 0 || $documents_id <= 0 ) {
	WP_CLI::error( 'Category assignment did not resolve both reusable resources.' );
}

$guide = render_block(
	array(
		'blockName'    => 'lineweb-commerce/size-guide',
		'attrs'        => array( 'productId' => $product_id, 'displayMode' => 'dialog' ),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	)
);
$documents = render_block(
	array(
		'blockName'    => 'lineweb-commerce/product-documents',
		'attrs'        => array( 'productId' => $product_id ),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	)
);
if ( ! str_contains( $guide, '<dialog' ) || ! str_contains( $guide, '<table' ) || ! str_contains( $documents, 'Product installation and care guide' ) ) {
	WP_CLI::error( 'Reusable Commerce content did not render through the public blocks.' );
}

$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ids' ) );
if ( empty( $admin ) ) {
	WP_CLI::error( 'No local administrator was found for the REST smoke check.' );
}
wp_set_current_user( (int) $admin[0] );
$request  = new WP_REST_Request( 'GET', '/wp/v2/lwc_size_guide' );
$request->set_param( 'context', 'edit' );
$response = rest_do_request( $request );
if ( $response->is_error() || 200 !== $response->get_status() ) {
	WP_CLI::error( 'The size-guide REST collection is not available to the merchant editor.' );
}

$hooked = lineweb_commerce_hooked_block_types( array(), 'after', 'woocommerce/add-to-cart-form', (object) array( 'content' => '' ) );
if ( ! in_array( 'lineweb-commerce/size-guide', $hooked, true ) || ! in_array( 'lineweb-commerce/delivery-estimate', $hooked, true ) ) {
	WP_CLI::error( 'The product Block Hooks placement did not include the expected blocks.' );
}
$document_hooks = lineweb_commerce_hooked_block_types( array(), 'after', 'woocommerce/product-details', (object) array( 'content' => '' ) );
if ( ! in_array( 'lineweb-commerce/product-documents', $document_hooks, true ) ) {
	WP_CLI::error( 'The Product Details Block Hook did not include Product Documents.' );
}

$query = new WP_Query( array( 'post_type' => 'product', 'p' => $product_id ) );
if ( ! $query->have_posts() ) {
	WP_CLI::error( 'The product query could not establish a storefront context.' );
}
$GLOBALS['wp_query']     = $query;
$GLOBALS['wp_the_query'] = $query;
$query->the_post();

ob_start();
lineweb_commerce_classic_product_size_guide();
$classic_guide = ob_get_clean();
$tabs          = lineweb_commerce_product_documents_tab( array() );
$template_guide = lineweb_commerce_single_product_template_has_block( 'lineweb-commerce/size-guide' );
$template_documents = lineweb_commerce_single_product_template_has_block( 'lineweb-commerce/product-documents' );
wp_reset_postdata();

if ( ( ! str_contains( $classic_guide, 'lwc-auto-placement--product-size-guide' ) && ! $template_guide ) || ( ! isset( $tabs['lineweb_documents'] ) && ! $template_documents ) ) {
	WP_CLI::error(
		sprintf(
			'Neither product placement path nor a documents placement was registered (is_product=%1$s, classic=%2$s, guide_hook=%3$s, documents_hook=%4$s, tabs=%5$s).',
			is_product() ? 'yes' : 'no',
			str_contains( $classic_guide, 'lwc-auto-placement--product-size-guide' ) ? 'yes' : 'no',
			$template_guide ? 'yes' : 'no',
			$template_documents ? 'yes' : 'no',
			implode( ',', array_keys( $tabs ) )
		)
	);
}

WP_CLI::success( 'Commerce 0.7 resolved assignments, REST records, blocks, and active classic/block-template placement paths.' );
