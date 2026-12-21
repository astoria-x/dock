<?php
/**
 * Brand tokens as Gutenberg sidebar pickers.
 *
 * Opt-in: a child theme turns this on with add_theme_support( 'dock-editor-tokens' ).
 * The block editor's color and font size pickers then offer Dock's role tokens by name
 * (Text, Link, Surface, Large and so on). Each swatch points at the token itself, so when
 * a child theme changes a token in child.css, every block that uses it changes too.
 * The custom color, custom size and gradient boxes are switched off, so nobody can type
 * a hex code or an in-between size.
 *
 * Sites that do not declare the support keep WordPress's default pickers.
 *
 * @package Dock
 * @since   1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The color swatches offered in the block editor: Dock's role tokens.
 *
 * @since 1.4.0
 * @return array List of name, slug and color entries.
 */
function dock_editor_color_palette() {
	$palette = array(
		array(
			'name'  => esc_html__( 'Text', 'dock' ),
			'slug'  => 'text',
			'color' => 'var(--color-text)',
		),
		array(
			'name'  => esc_html__( 'Muted text', 'dock' ),
			'slug'  => 'text-muted',
			'color' => 'var(--color-text-muted)',
		),
		array(
			'name'  => esc_html__( 'Background', 'dock' ),
			'slug'  => 'bg',
			'color' => 'var(--color-bg)',
		),
		array(
			'name'  => esc_html__( 'Surface', 'dock' ),
			'slug'  => 'surface',
			'color' => 'var(--color-surface)',
		),
		array(
			'name'  => esc_html__( 'Border', 'dock' ),
			'slug'  => 'border',
			'color' => 'var(--color-border)',
		),
		array(
			'name'  => esc_html__( 'Link', 'dock' ),
			'slug'  => 'link',
			'color' => 'var(--color-link)',
		),
		array(
			'name'  => esc_html__( 'Link hover', 'dock' ),
			'slug'  => 'link-hover',
			'color' => 'var(--color-link-hover)',
		),
		array(
			'name'  => esc_html__( 'Accent', 'dock' ),
			'slug'  => 'accent',
			'color' => 'var(--color-accent)',
		),
	);

	/**
	 * Filter the color swatches. A child theme adds a brand token here, for example
	 * array( 'name' => 'Brand', 'slug' => 'brand', 'color' => 'var(--color-brand)' ).
	 * Always point at a token, never a raw color.
	 *
	 * @since 1.4.0
	 * @param array $palette List of name, slug and color entries.
	 */
	return (array) apply_filters( 'dock_editor_color_palette', $palette );
}

/**
 * The font sizes offered in the block editor: Dock's type scale.
 *
 * @since 1.4.0
 * @return array List of name, slug and size entries.
 */
function dock_editor_font_sizes() {
	$sizes = array(
		array(
			'name' => esc_html__( 'Small', 'dock' ),
			'slug' => 'sm',
			'size' => 'var(--font-size-sm)',
		),
		array(
			'name' => esc_html__( 'Body', 'dock' ),
			'slug' => 'base',
			'size' => 'var(--font-size-base)',
		),
		array(
			'name' => esc_html__( 'Medium', 'dock' ),
			'slug' => 'md',
			'size' => 'var(--font-size-md)',
		),
		array(
			'name' => esc_html__( 'Large', 'dock' ),
			'slug' => 'lg',
			'size' => 'var(--font-size-lg)',
		),
		array(
			'name' => esc_html__( 'Extra large', 'dock' ),
			'slug' => 'xl',
			'size' => 'var(--font-size-xl)',
		),
		array(
			'name' => esc_html__( 'Huge', 'dock' ),
			'slug' => '2xl',
			'size' => 'var(--font-size-2xl)',
		),
		array(
			'name' => esc_html__( 'Display', 'dock' ),
			'slug' => '3xl',
			'size' => 'var(--font-size-3xl)',
		),
	);

	/**
	 * Filter the font sizes. Each size points at a token from the type scale.
	 *
	 * @since 1.4.0
	 * @param array $sizes List of name, slug and size entries.
	 */
	return (array) apply_filters( 'dock_editor_font_sizes', $sizes );
}

/**
 * Replace the editor's pickers with Dock's tokens when the child theme opts in.
 *
 * Runs after the child theme's own setup (priority 20), so the child's
 * add_theme_support( 'dock-editor-tokens' ) call is already in place.
 *
 * @since 1.4.0
 * @return void
 */
function dock_editor_tokens_setup() {
	if ( ! current_theme_supports( 'dock-editor-tokens' ) ) {
		return;
	}

	add_theme_support( 'editor-color-palette', dock_editor_color_palette() );
	add_theme_support( 'editor-font-sizes', dock_editor_font_sizes() );
	add_theme_support( 'editor-gradient-presets', array() );
	add_theme_support( 'disable-custom-colors' );
	add_theme_support( 'disable-custom-font-sizes' );
	add_theme_support( 'disable-custom-gradients' );
}
add_action( 'after_setup_theme', 'dock_editor_tokens_setup', 30 );
