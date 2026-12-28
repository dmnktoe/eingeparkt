<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Tab_Design {
	/** @return string[] */
	public static function fields() {
		return WMDS_Style::keys();
	}

	public static function render() {
		echo '<div class="wmds-design">';

		echo '<div class="wmds-design__form">';
		WMDS_Admin_Ui::form_open( 'design' );
		self::colours();
		self::shape();
		submit_button( __( 'Save design', 'eingeparkt' ) );
		echo '</form>';
		echo '</div>';

		self::preview();

		echo '</div>';
	}

	/** @return array<string,array{0:string,1:string}> */
	private static function colour_fields() {
		return array(
			'style_accent'    => array(
				__( 'Primary colour', 'eingeparkt' ),
				__( 'Buttons, chosen filters, the price slider and the focus outline.', 'eingeparkt' ),
			),
			'style_on_accent' => array(
				__( 'Text on the primary colour', 'eingeparkt' ),
				__( 'If empty, white or black, whichever is easier to read.', 'eingeparkt' ),
			),
			'style_surface'   => array(
				__( 'Cards and fields', 'eingeparkt' ),
				__( 'Background of the vehicle cards, the filter bar, the price box and the form fields.', 'eingeparkt' ),
			),
			'style_line'      => array(
				__( 'Borders', 'eingeparkt' ),
				__( 'Outlines of cards and fields; field borders are drawn a little stronger.', 'eingeparkt' ),
			),
		);
	}

	private static function colours() {
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Colours', 'eingeparkt' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'An empty field keeps the plugin\'s own colour. Text colour and font always come from your theme.', 'eingeparkt' ); ?>
				<?php if ( WMDS_Style::theme_palette() ) : ?>
					<?php esc_html_e( 'The colours of your theme are offered below each colour picker.', 'eingeparkt' ); ?>
				<?php endif; ?>
			</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wmds_style_scheme"><?php esc_html_e( 'Colour scheme', 'eingeparkt' ); ?></label></th>
					<td>
						<select name="wmds_style_scheme" id="wmds_style_scheme">
							<option value="light" <?php selected( WMDS_Settings::get( 'style_scheme' ), 'light' ); ?>><?php esc_html_e( 'Light', 'eingeparkt' ); ?></option>
							<option value="dark" <?php selected( WMDS_Settings::get( 'style_scheme' ), 'dark' ); ?>><?php esc_html_e( 'Dark', 'eingeparkt' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Dark suits a theme with a dark background and light text.', 'eingeparkt' ); ?></p>
					</td>
				</tr>
				<?php foreach ( self::colour_fields() as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="wmds_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
						<td>
							<input type="text" class="wmds-colour" name="wmds_<?php echo esc_attr( $key ); ?>" id="wmds_<?php echo esc_attr( $key ); ?>"
								value="<?php echo esc_attr( WMDS_Settings::get( $key ) ); ?>" maxlength="7" spellcheck="false" placeholder="#">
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
			'square'   => __( 'Square', 'eingeparkt' ),
			'small'    => __( 'Slightly rounded', 'eingeparkt' ),
			'standard' => __( 'Rounded (default)', 'eingeparkt' ),
			'large'    => __( 'Strongly rounded', 'eingeparkt' ),
		);
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Shape', 'eingeparkt' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wmds_style_radius"><?php esc_html_e( 'Corners', 'eingeparkt' ); ?></label></th>
					<td>
						<select name="wmds_style_radius" id="wmds_style_radius">
							<?php foreach ( $radii as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( WMDS_Settings::get( 'style_radius' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Cards, buttons, fields and pictures. Filter chips stay round.', 'eingeparkt' ); ?></p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function preview() {
		$current = WMDS_Style::current();
		?>
		<div class="wmds-card wmds-design__preview">
			<h2><?php esc_html_e( 'Preview', 'eingeparkt' ); ?></h2>
			<div class="wmds-design__page<?php echo WMDS_Style::is_dark() ? ' ' . esc_attr( WMDS_Style::DARK_CLASS ) : ''; ?>">
				<div class="wmds-scope wmds-facets" style="<?php echo esc_attr( WMDS_Style::declarations( WMDS_Style::properties( $current ) ) ); ?>">
					<fieldset class="wmds-facet">
						<legend class="wmds-facet__label"><?php esc_html_e( 'Body type', 'eingeparkt' ); ?></legend>
						<div class="wmds-pills">
							<label class="wmds-pill">
								<input type="checkbox" checked>
								<span class="wmds-pill__text"><?php esc_html_e( 'Estate car', 'eingeparkt' ); ?> <span class="wmds-pill__count">12</span></span>
							</label>
							<label class="wmds-pill">
								<input type="checkbox">
								<span class="wmds-pill__text"><?php esc_html_e( 'Saloon', 'eingeparkt' ); ?> <span class="wmds-pill__count">8</span></span>
							</label>
						</div>
					</fieldset>
					<p class="wmds-field">
						<label for="wmds-design-make"><?php esc_html_e( 'Make', 'eingeparkt' ); ?></label>
						<input type="text" id="wmds-design-make" value="Volvo">
					</p>
					<p class="wmds-design__actions">
						<button type="button" class="wmds-button wmds-button--primary"><?php esc_html_e( 'Show vehicles', 'eingeparkt' ); ?></button>
						<button type="button" class="wmds-button"><?php esc_html_e( 'More filters', 'eingeparkt' ); ?></button>
					</p>
				</div>
			</div>
			<p class="wmds-design__warning"<?php echo WMDS_Style::readable( $current ) ? ' hidden' : ''; ?>>
				<?php esc_html_e( 'Text is hard to read on these cards in this colour scheme. Choose a light card colour for the light scheme and a dark one for the dark scheme.', 'eingeparkt' ); ?>
			</p>
			<p class="description"><?php esc_html_e( 'Changes show here at once; the site follows when you save. With a page cache, clear it after saving.', 'eingeparkt' ); ?></p>
		</div>
		<?php
	}
}
