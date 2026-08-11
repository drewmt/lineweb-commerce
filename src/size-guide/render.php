<?php
/** Server-rendered smart size guide. @package Lineweb_Commerce */
defined( 'ABSPATH' ) || exit;

( static function ( $attributes, $block ) {
	$product     = lineweb_commerce_resolve_product( $attributes, $block );
	$resource_id = lineweb_commerce_resolve_content_resource( 'lwc_size_guide', $product, $attributes['guideId'] ?? 0 );
	$content     = lineweb_commerce_render_content_resource( $resource_id, 'lwc_size_guide' );
	if ( '' === $content ) {
		return;
	}

	$heading     = lineweb_commerce_text_attribute( $attributes['heading'] ?? '', 180 );
	$heading     = '' !== $heading ? $heading : get_the_title( $resource_id );
	$heading_tag = lineweb_commerce_heading_tag( $attributes['headingLevel'] ?? 2 );
	$mode        = 'dialog' === ( $attributes['displayMode'] ?? 'inline' ) ? 'dialog' : 'inline';
	$wrapper     = get_block_wrapper_attributes( array( 'class' => 'lwc-size-guide lwc-size-guide--' . $mode ) );

	if ( 'dialog' === $mode ) {
		$dialog_id = wp_unique_id( 'lwc-size-guide-dialog-' );
		$button    = lineweb_commerce_text_attribute( $attributes['buttonLabel'] ?? __( 'View size guide', 'lineweb-commerce' ), 80 );
		?>
		<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-lwc-size-guide>
			<button type="button" class="lwc-size-guide__trigger" data-lwc-size-guide-open aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $dialog_id ); ?>"><?php echo esc_html( $button ); ?><span aria-hidden="true"> ↗</span></button>
			<dialog id="<?php echo esc_attr( $dialog_id ); ?>" class="lwc-size-guide__dialog" data-lwc-size-guide-dialog aria-labelledby="<?php echo esc_attr( $dialog_id . '-title' ); ?>">
				<div class="lwc-size-guide__dialog-inner">
					<header><<?php echo esc_attr( $heading_tag ); ?> id="<?php echo esc_attr( $dialog_id . '-title' ); ?>"><?php echo esc_html( $heading ); ?></<?php echo esc_attr( $heading_tag ); ?>><button type="button" class="lwc-size-guide__close" data-lwc-size-guide-close aria-label="<?php esc_attr_e( 'Close size guide', 'lineweb-commerce' ); ?>">×</button></header>
					<div class="lwc-size-guide__content"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</div>
			</dialog>
		</div>
		<?php
		return;
	}
	?>
	<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<<?php echo esc_attr( $heading_tag ); ?> class="lwc-size-guide__heading"><?php echo esc_html( $heading ); ?></<?php echo esc_attr( $heading_tag ); ?>>
		<div class="lwc-size-guide__content"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	</section>
	<?php
} )( $attributes, $block );
