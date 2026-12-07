<?php
/**
 * Adobe Fonts.
 *
 * Font files are added in WordPress's own Fonts screen (Appearance > Fonts), which stores
 * them in uploads/fonts and loads the ones that are active. That screen cannot load an
 * Adobe Fonts web project, so Dock adds one box for it: Appearance > Adobe Fonts.
 *
 * Dock only loads the project. Where each font is used is decided in CSS, through the
 * child theme's tokens (for example --font-heading) and classes.
 *
 * With the box empty, nothing on this page runs on the front end and no tag is added.
 * The project ID is a theme mod, so reading it costs no database query on page views.
 *
 * @package Dock
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the saved Adobe Fonts project ID.
 *
 * @since 1.3.0
 * @return string Project ID, or an empty string when none is set.
 */
function dock_adobe_fonts_kit() {
	/**
	 * Filter the Adobe Fonts project ID.
	 *
	 * Lets a child theme set the project in code instead of in wp-admin.
	 *
	 * @since 1.3.0
	 * @param string $kit Project ID from Appearance > Adobe Fonts.
	 */
	$kit = (string) apply_filters( 'dock_adobe_fonts_kit', (string) get_theme_mod( 'dock_adobe_fonts_kit', '' ) );

	return dock_sanitize_adobe_fonts_kit( $kit );
}

/**
 * Clean an Adobe Fonts project ID.
 *
 * Project IDs are short strings of lowercase letters and numbers, such as abc1def.
 * Anything else is rejected, so the value is always safe in a URL.
 *
 * @since 1.3.0
 * @param string $kit Raw project ID.
 * @return string Clean project ID, or an empty string if it is not valid.
 */
function dock_sanitize_adobe_fonts_kit( $kit ) {
	$kit = strtolower( trim( (string) $kit ) );

	return preg_match( '/^[a-z0-9]{5,16}$/', $kit ) ? $kit : '';
}

/**
 * Stylesheet URL of the saved Adobe Fonts project.
 *
 * @since 1.3.0
 * @return string URL, or an empty string when no project is set.
 */
function dock_adobe_fonts_url() {
	$kit = dock_adobe_fonts_kit();

	return '' === $kit ? '' : 'https://use.typekit.net/' . $kit . '.css';
}

/*
 * -----------------------------------------------------------------------------
 * Loading
 * -----------------------------------------------------------------------------
 */

/**
 * Load the Adobe Fonts project on the front end.
 *
 * @since 1.3.0
 * @return void
 */
function dock_adobe_fonts_enqueue() {
	$url = dock_adobe_fonts_url();

	if ( '' === $url ) {
		return;
	}

	// Adobe serves and versions this file; a ?ver query would only add a cache miss.
	wp_enqueue_style( 'dock-adobe-fonts', $url, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
}
add_action( 'wp_enqueue_scripts', 'dock_adobe_fonts_enqueue' );

/**
 * Load the Adobe Fonts project in the block editor, so editor text matches the front end.
 *
 * The enqueue_block_assets hook also runs on the front end, where
 * dock_adobe_fonts_enqueue() already handles it.
 *
 * @since 1.3.0
 * @return void
 */
function dock_adobe_fonts_editor_enqueue() {
	if ( is_admin() ) {
		dock_adobe_fonts_enqueue();
	}
}
add_action( 'enqueue_block_assets', 'dock_adobe_fonts_editor_enqueue' );

/**
 * Open the connection to Adobe's font server early.
 *
 * @since 1.3.0
 * @param array  $urls          URLs to print for resource hints.
 * @param string $relation_type The relation type the URLs are printed for.
 * @return array
 */
function dock_adobe_fonts_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && '' !== dock_adobe_fonts_kit() ) {
		$urls[] = array(
			'href'        => 'https://use.typekit.net',
			'crossorigin' => 'anonymous',
		);
	}

	return $urls;
}
add_filter( 'wp_resource_hints', 'dock_adobe_fonts_resource_hints', 10, 2 );

/*
 * -----------------------------------------------------------------------------
 * Appearance > Adobe Fonts
 * -----------------------------------------------------------------------------
 */

/**
 * Add the Adobe Fonts screen under Appearance, next to WordPress's Fonts screen.
 *
 * @since 1.3.0
 * @return void
 */
function dock_adobe_fonts_menu() {
	add_theme_page(
		__( 'Adobe Fonts', 'dock' ),
		__( 'Adobe Fonts', 'dock' ),
		'edit_theme_options',
		'dock-adobe-fonts',
		'dock_adobe_fonts_page'
	);
}
add_action( 'admin_menu', 'dock_adobe_fonts_menu' );

/**
 * Print the Adobe Fonts screen.
 *
 * @since 1.3.0
 * @return void
 */
function dock_adobe_fonts_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$kit = (string) get_theme_mod( 'dock_adobe_fonts_kit', '' );

	// Read-only status flag set by dock_adobe_fonts_save() after its own nonce check.
	$status = isset( $_GET['dock-fonts'] ) ? sanitize_key( wp_unslash( $_GET['dock-fonts'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Adobe Fonts', 'dock' ); ?></h1>

		<?php if ( 'saved' === $status ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'dock' ); ?></p></div>
		<?php elseif ( 'removed' === $status ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Adobe Fonts project removed. Dock no longer loads it.', 'dock' ); ?></p></div>
		<?php elseif ( 'invalid' === $status ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'That does not look like a project ID. Paste only the short ID, such as abc1def, not the whole embed code.', 'dock' ); ?></p></div>
		<?php endif; ?>

		<?php if ( file_exists( ABSPATH . 'wp-admin/font-library.php' ) ) : // WordPress 7.0+ has its own Fonts screen. ?>
			<p>
				<?php
				printf(
					/* translators: %s: link to WordPress's Fonts screen. */
					esc_html__( 'To upload font files, use %s. Use this box only for an Adobe Fonts web project.', 'dock' ),
					'<a href="' . esc_url( admin_url( 'font-library.php' ) ) . '">' . esc_html__( 'Appearance > Fonts', 'dock' ) . '</a>'
				);
				?>
			</p>
		<?php endif; ?>
		<p><?php esc_html_e( 'Dock loads the project on every page and in the editor. Your CSS decides where each font is used, using the font names Adobe lists for the project.', 'dock' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="dock_adobe_fonts_save">
			<?php wp_nonce_field( 'dock_adobe_fonts_save', 'dock_adobe_fonts_nonce' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="dock-adobe-fonts-kit"><?php esc_html_e( 'Project ID', 'dock' ); ?></label></th>
					<td>
						<input type="text" id="dock-adobe-fonts-kit" name="dock_adobe_fonts_kit" class="regular-text code" value="<?php echo esc_attr( $kit ); ?>" autocomplete="off" spellcheck="false" aria-describedby="dock-adobe-fonts-kit-help">
						<p class="description" id="dock-adobe-fonts-kit-help"><?php esc_html_e( 'In Adobe Fonts, open Web Projects and copy the project ID shown next to the project name (for example abc1def). Leave empty to stop loading Adobe Fonts.', 'dock' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save', 'dock' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Save the Adobe Fonts project ID.
 *
 * @since 1.3.0
 * @return void
 */
function dock_adobe_fonts_save() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to change fonts on this site.', 'dock' ), 403 );
	}

	check_admin_referer( 'dock_adobe_fonts_save', 'dock_adobe_fonts_nonce' );

	$raw = isset( $_POST['dock_adobe_fonts_kit'] ) ? sanitize_text_field( wp_unslash( $_POST['dock_adobe_fonts_kit'] ) ) : '';
	$kit = dock_sanitize_adobe_fonts_kit( $raw );

	if ( '' === trim( $raw ) ) {
		remove_theme_mod( 'dock_adobe_fonts_kit' );
		$status = 'removed';
	} elseif ( '' === $kit ) {
		$status = 'invalid';
	} else {
		set_theme_mod( 'dock_adobe_fonts_kit', $kit );
		$status = 'saved';
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'       => 'dock-adobe-fonts',
				'dock-fonts' => $status,
			),
			admin_url( 'themes.php' )
		)
	);
	exit;
}
add_action( 'admin_post_dock_adobe_fonts_save', 'dock_adobe_fonts_save' );
