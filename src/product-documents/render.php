<?php
/** Server-rendered product documents. @package Lineweb_Commerce */
defined( 'ABSPATH' ) || exit;

( static function ( $attributes, $block ) {
	$product     = lineweb_commerce_resolve_product( $attributes, $block );
	$resource_id = lineweb_commerce_resolve_content_resource( 'lwc_document_set', $product, $attributes['documentSetId'] ?? 0 );
	$content     = lineweb_commerce_render_content_resource( $resource_id, 'lwc_document_set' );
	if ( '' === $content ) {
		return;
	}

	$heading     = lineweb_commerce_text_attribute( $attributes['heading'] ?? '', 180 );
	$heading     = '' !== $heading ? $heading : get_the_title( $resource_id );
	$heading_tag = lineweb_commerce_heading_tag( $attributes['headingLevel'] ?? 2 );
	$wrapper     = get_block_wrapper_attributes( array( 'class' => 'lwc-product-documents' ) );
	?>
	<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php if ( ! empty( $attributes['showHeading'] ) ) : ?><<?php echo esc_attr( $heading_tag ); ?> class="lwc-product-documents__heading"><?php echo esc_html( $heading ); ?></<?php echo esc_attr( $heading_tag ); ?>><?php endif; ?>
		<div class="lwc-product-documents__content"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	</section>
	<?php
} )( $attributes, $block );
