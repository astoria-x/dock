<?php
/**
 * Named styles: the machinery, with no styles of its own.
 *
 * A named style is a look chosen from the Styles panel in Gutenberg's sidebar, for
 * example "Card Style 1" on a Group block. Dock ships none. Each project adds its own
 * in its child theme with the dock_named_styles filter, one entry and one small CSS file
 * per style:
 *
 *     add_filter(
 *         'dock_named_styles',
 *         function ( $styles ) {
 *             $styles['card-style-1'] = array(
 *                 'label'  => 'Card Style 1',
 *                 'blocks' => array( 'core/group', 'core/column' ),
 *                 'file'   => 'assets/css/styles/card-style-1.css',
 *             );
 *             return $styles;
 *         }
 *     );
 *
 * On the front end a style's CSS loads only on pages where a block uses that style,
 * and WordPress prints a small file inline instead of making another request. In the
 * block editor every style's CSS loads, so each choice previews as it will look.
 *
 * @package Dock
 * @since   1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The named styles this site uses, checked and ready to register.
 *
 * @since 1.4.0
 * @return array Styles keyed by slug: label, blocks, handle, path and uri.
 */
function dock_named_styles() {
	static $styles = null;

	if ( null !== $styles ) {
		return $styles;
	}

	/**
	 * Filter the named styles. Dock adds none.
	 *
	 * Each entry is keyed by its slug (lowercase letters, numbers and hyphens) and holds:
	 * label  (string) The name shown in the Styles panel.
	 * blocks (array)  Block names the style can be chosen on, such as 'core/group'.
	 * file   (string) Its CSS file, relative to the child theme (or Dock) folder.
	 *
	 * @since 1.4.0
	 * @param array $styles Named styles keyed by slug.
	 */
	$requested = (array) apply_filters( 'dock_named_styles', array() );
	$styles    = array();

	foreach ( $requested as $slug => $style ) {
		$slug = sanitize_key( $slug );

		if ( '' === $slug || empty( $style['label'] ) || empty( $style['blocks'] ) || empty( $style['file'] ) ) {
			continue;
		}

		$file = ltrim( (string) $style['file'], '/' );
		$path = get_theme_file_path( $file );

		if ( ! file_exists( $path ) ) {
			continue;
		}

		$styles[ $slug ] = array(
			'label'  => (string) $style['label'],
			'blocks' => array_map( 'strval', (array) $style['blocks'] ),
			'handle' => 'dock-style-' . $slug,
			'path'   => $path,
			'uri'    => get_theme_file_uri( $file ),
		);
	}

	return $styles;
}

/**
 * Add each named style to the Styles panel and register its CSS file.
 *
 * Registering does not load anything: the CSS is enqueued later, only where it is used.
 *
 * @since 1.4.0
 * @return void
 */
function dock_register_named_styles() {
	foreach ( dock_named_styles() as $slug => $style ) {
		// The file's save time is its version, so every CSS edit reaches visitors at once.
		wp_register_style( $style['handle'], $style['uri'], array(), (string) filemtime( $style['path'] ) );

		// Lets WordPress print a small file inline instead of making another request.
		wp_style_add_data( $style['handle'], 'path', $style['path'] );

		foreach ( $style['blocks'] as $block_name ) {
			register_block_style(
				$block_name,
				array(
					'name'  => $slug,
					'label' => $style['label'],
				)
			);
		}
	}
}
add_action( 'init', 'dock_register_named_styles' );

/**
 * Load a named style's CSS when a block on the page uses it.
 *
 * WordPress adds the class is-style-{slug} to a block when a style is chosen.
 * Only the styles actually used on the page are loaded.
 *
 * @since 1.4.0
 * @param string $block_content The block's HTML.
 * @param array  $block         The block, including its name and attributes.
 * @return string The block's HTML, unchanged.
 */
function dock_enqueue_used_named_styles( $block_content, $block ) {
	if ( empty( $block['attrs']['className'] ) || empty( $block['blockName'] ) ) {
		return $block_content;
	}

	$classes = (string) $block['attrs']['className'];

	foreach ( dock_named_styles() as $slug => $style ) {
		if ( in_array( $block['blockName'], $style['blocks'], true )
			&& preg_match( '/(^|\s)is-style-' . preg_quote( $slug, '/' ) . '(\s|$)/', $classes ) ) {
			wp_enqueue_style( $style['handle'] );
		}
	}

	return $block_content;
}
add_filter( 'render_block', 'dock_enqueue_used_named_styles', 10, 2 );

/**
 * Load every named style in the block editor so each choice previews correctly.
 *
 * @since 1.4.0
 * @return void
 */
function dock_enqueue_named_styles_in_editor() {
	if ( ! is_admin() ) {
		return;
	}

	foreach ( dock_named_styles() as $style ) {
		wp_enqueue_style( $style['handle'] );
	}
}
add_action( 'enqueue_block_assets', 'dock_enqueue_named_styles_in_editor' );
