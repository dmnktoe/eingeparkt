<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Tab_Design {
	/** @return string[] */
	public static function fields() {
		return Fahrzeugsync_Style::keys();
	}

	public static function render() {
		echo '<div class="fahrzeugsync-design">';

		echo '<div class="fahrzeugsync-design__form">';
		Fahrzeugsync_Admin_Ui::form_open( 'design' );
		self::colours();
		self::shape();
		submit_button( __( 'Save design', 'fahrzeugsync' ) );
		echo '</form>';
		echo '</div>';

		self::preview();

		echo '</div>';
	}

	/** @return array<string,array{0:string,1:string}> */
	private static function colour_fields() {
		return array(
			'style_accent'    => array(
				__( 'Primary colour', 'fahrzeugsync' ),
				__( 'Buttons, chosen filters, the price slider and the focus outline.', 'fahrzeugsync' ),
			),
			'style_on_accent' => array(
				__( 'Text on the primary colour', 'fahrzeugsync' ),
				__( 'If empty, white or black, whichever is easier to read.', 'fahrzeugsync' ),
			),
			'style_surface'   => array(
				__( 'Cards and fields', 'fahrzeugsync' ),
				__( 'Background of the vehicle cards, the filter bar, the price box and the form fields.', 'fahrzeugsync' ),
			),
			'style_line'      => array(
				__( 'Borders', 'fahrzeugsync' ),
				__( 'Outlines of cards and fields; field borders are drawn a little stronger.', 'fahrzeugsync' ),
			),
		);
	}

	private static function colours() {
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Colours', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'An empty field keeps the plugin\'s own colour. Text colour and font always come from your theme.', 'fahrzeugsync' ); ?>
				<?php if ( Fahrzeugsync_Style::theme_palette() ) : ?>
					<?php esc_html_e( 'The colours of your theme are offered below each colour picker.', 'fahrzeugsync' ); ?>
				<?php endif; ?>
			</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="fahrzeugsync_style_scheme"><?php esc_html_e( 'Colour scheme', 'fahrzeugsync' ); ?></label></th>
					<td>
						<select name="fahrzeugsync_style_scheme" id="fahrzeugsync_style_scheme">
							<option value="light" <?php selected( Fahrzeugsync_Settings::get( 'style_scheme' ), 'light' ); ?>><?php esc_html_e( 'Light', 'fahrzeugsync' ); ?></option>
							<option value="dark" <?php selected( Fahrzeugsync_Settings::get( 'style_scheme' ), 'dark' ); ?>><?php esc_html_e( 'Dark', 'fahrzeugsync' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Dark suits a theme with a dark background and light text.', 'fahrzeugsync' ); ?></p>
					</td>
				</tr>
				<?php foreach ( self::colour_fields() as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="fahrzeugsync_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
						<td>
							<input type="text" class="fahrzeugsync-colour" name="fahrzeugsync_<?php echo esc_attr( $key ); ?>" id="fahrzeugsync_<?php echo esc_attr( $key ); ?>"
								value="<?php echo esc_attr( Fahrzeugsync_Settings::get( $key ) ); ?>" maxlength="7" spellcheck="false" placeholder="#">
							<p class="description"><?php echo esc_html( $field[1] ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
		</div>
		<?php
	}

	private static function shape() {
		$radii = array(
			'square'   => __( 'Square', 'fahrzeugsync' ),
			'small'    => __( 'Slightly rounded', 'fahrzeugsync' ),
			'standard' => __( 'Rounded (default)', 'fahrzeugsync' ),
			'large'    => __( 'Strongly rounded', 'fahrzeugsync' ),
		);
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Shape', 'fahrzeugsync' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="fahrzeugsync_style_radius"><?php esc_html_e( 'Corners', 'fahrzeugsync' ); ?></label></th>
					<td>
						<select name="fahrzeugsync_style_radius" id="fahrzeugsync_style_radius">
							<?php foreach ( $radii as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( Fahrzeugsync_Settings::get( 'style_radius' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Cards, buttons, fields and pictures. Filter chips stay round.', 'fahrzeugsync' ); ?></p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function preview() {
		$current = Fahrzeugsync_Style::current();
		?>
		<div class="fahrzeugsync-card fahrzeugsync-design__preview">
			<h2><?php esc_html_e( 'Preview', 'fahrzeugsync' ); ?></h2>
			<div class="fahrzeugsync-design__page<?php echo Fahrzeugsync_Style::is_dark() ? ' ' . esc_attr( Fahrzeugsync_Style::DARK_CLASS ) : ''; ?>">
				<div class="fahrzeugsync-scope fahrzeugsync-facets" style="<?php echo esc_attr( Fahrzeugsync_Style::declarations( Fahrzeugsync_Style::properties( $current ) ) ); ?>">
					<fieldset class="fahrzeugsync-facet">
						<legend class="fahrzeugsync-facet__label"><?php esc_html_e( 'Body type', 'fahrzeugsync' ); ?></legend>
						<div class="fahrzeugsync-pills">
							<label class="fahrzeugsync-pill">
								<input type="checkbox" checked>
								<span class="fahrzeugsync-pill__text"><?php esc_html_e( 'Estate car', 'fahrzeugsync' ); ?> <span class="fahrzeugsync-pill__count">12</span></span>
							</label>
							<label class="fahrzeugsync-pill">
								<input type="checkbox">
								<span class="fahrzeugsync-pill__text"><?php esc_html_e( 'Saloon', 'fahrzeugsync' ); ?> <span class="fahrzeugsync-pill__count">8</span></span>
							</label>
						</div>
					</fieldset>
					<p class="fahrzeugsync-field">
						<label for="fahrzeugsync-design-make"><?php esc_html_e( 'Make', 'fahrzeugsync' ); ?></label>
						<input type="text" id="fahrzeugsync-design-make" value="Volvo">
					</p>
					<p class="fahrzeugsync-design__actions">
						<button type="button" class="fahrzeugsync-button fahrzeugsync-button--primary"><?php esc_html_e( 'Show vehicles', 'fahrzeugsync' ); ?></button>
						<button type="button" class="fahrzeugsync-button"><?php esc_html_e( 'More filters', 'fahrzeugsync' ); ?></button>
					</p>
				</div>
			</div>
			<p class="fahrzeugsync-design__warning"<?php echo Fahrzeugsync_Style::readable( $current ) ? ' hidden' : ''; ?>>
				<?php esc_html_e( 'Text is hard to read on these cards in this colour scheme. Choose a light card colour for the light scheme and a dark one for the dark scheme.', 'fahrzeugsync' ); ?>
			</p>
			<p class="description"><?php esc_html_e( 'Changes show here at once; the site follows when you save. With a page cache, clear it after saving.', 'fahrzeugsync' ); ?></p>
		</div>
		<?php
	}
}
