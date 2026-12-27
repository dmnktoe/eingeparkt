<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_args = isset( $args ) && is_array( $args ) ? $args : array();

$fahrzeugsync_selection = isset( $fahrzeugsync_args['selection'] ) && is_array( $fahrzeugsync_args['selection'] ) ? $fahrzeugsync_args['selection'] : array();
$fahrzeugsync_only      = isset( $fahrzeugsync_args['only'] ) && is_array( $fahrzeugsync_args['only'] ) ? $fahrzeugsync_args['only'] : array();
$fahrzeugsync_layout    = ( isset( $fahrzeugsync_args['layout'] ) && 'sidebar' === $fahrzeugsync_args['layout'] ) ? 'sidebar' : 'bar';
$fahrzeugsync_counts    = ! isset( $fahrzeugsync_args['counts'] ) || (bool) $fahrzeugsync_args['counts'];
$fahrzeugsync_heading   = isset( $fahrzeugsync_args['heading'] ) ? (string) $fahrzeugsync_args['heading'] : '';

$fahrzeugsync_facets = Fahrzeugsync_Facets::definitions();
if ( $fahrzeugsync_only ) {
	$fahrzeugsync_facets = array_intersect_key( $fahrzeugsync_facets, array_flip( $fahrzeugsync_only ) );
}

$fahrzeugsync_lead      = array();
$fahrzeugsync_primary   = array();
$fahrzeugsync_secondary = array();
foreach ( $fahrzeugsync_facets as $fahrzeugsync_key => $fahrzeugsync_facet ) {
	$fahrzeugsync_type = isset( $fahrzeugsync_facet['type'] ) ? $fahrzeugsync_facet['type'] : 'select';
	if ( ! empty( $fahrzeugsync_facet['icons'] ) ) {
		if ( Fahrzeugsync_Facets::tiles( $fahrzeugsync_key, $fahrzeugsync_selection ) ) {
			$fahrzeugsync_lead[ $fahrzeugsync_key ] = $fahrzeugsync_facet;
			continue;
		}
		unset( $fahrzeugsync_facet['icons'] );
		if ( count( isset( $fahrzeugsync_selection[ $fahrzeugsync_key ] ) ? (array) $fahrzeugsync_selection[ $fahrzeugsync_key ] : array() ) < 2 ) {
			$fahrzeugsync_type          = 'select';
			$fahrzeugsync_facet['type'] = 'select';
		}
	}
	if ( in_array( $fahrzeugsync_type, array( 'search', 'select' ), true ) ) {
		$fahrzeugsync_primary[ $fahrzeugsync_key ] = $fahrzeugsync_facet;
	} else {
		$fahrzeugsync_secondary[ $fahrzeugsync_key ] = $fahrzeugsync_facet;
	}
}

$fahrzeugsync_open = 0;
foreach ( array_keys( $fahrzeugsync_secondary ) as $fahrzeugsync_key ) {
	if ( isset( $fahrzeugsync_selection[ $fahrzeugsync_key ] ) ) {
		++$fahrzeugsync_open;
	}
}

$fahrzeugsync_chips = Fahrzeugsync_Facets::chips( $fahrzeugsync_selection );

$fahrzeugsync_panel = wp_unique_id( 'fahrzeugsync-facets-' );
$fahrzeugsync_title = ( '' !== $fahrzeugsync_heading ) ? $fahrzeugsync_heading : __( 'Filters', 'fahrzeugsync' );

/**
 * @param string $key
 * @param array $facet
 * @param array $selection
 * @param bool $counts
 */
$fahrzeugsync_render_facet = static function ( $key, array $facet, array $selection, $counts ) {
	$type  = isset( $facet['type'] ) ? $facet['type'] : 'select';
	$label = isset( $facet['label'] ) ? $facet['label'] : $key;
	$id    = 'fahrzeugsync-facet-' . sanitize_html_class( $key );
	$name  = Fahrzeugsync_Facets::PREFIX . $key;
	$value = isset( $selection[ $key ] ) ? $selection[ $key ] : null;

	if ( 'search' === $type ) :
		?>
		<div class="fahrzeugsync-facet fahrzeugsync-facet--search">
			<label class="fahrzeugsync-facet__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<span class="fahrzeugsync-input-icon">
				<?php Fahrzeugsync_Templates::the_icon( 'search' ); ?>
				<input type="search" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"
					value="<?php echo esc_attr( is_string( $value ) ? $value : '' ); ?>"
					placeholder="<?php esc_attr_e( 'Make, model, keyword', 'fahrzeugsync' ); ?>">
			</span>
		</div>
		<?php
		return;
	endif;

	if ( 'range' === $type ) :
		$bounds = Fahrzeugsync_Facets::bounds( $key, $selection );
		if ( ! $bounds ) {
			return;
		}

		$step     = isset( $facet['step'] ) ? (float) $facet['step'] : 1;
		$unit     = isset( $facet['unit'] ) ? (string) $facet['unit'] : '';
		$grouping = ! isset( $facet['grouping'] ) || false !== $facet['grouping'];
		$min      = isset( $value['min'] ) ? (float) $value['min'] : $bounds['min'];
		$max      = isset( $value['max'] ) ? (float) $value['max'] : $bounds['max'];
		?>
		<fieldset class="fahrzeugsync-facet fahrzeugsync-facet--range" data-fahrzeugsync-range
			data-min="<?php echo esc_attr( $bounds['min'] ); ?>"
			data-max="<?php echo esc_attr( $bounds['max'] ); ?>"
			data-step="<?php echo esc_attr( $step ); ?>"
			data-unit="<?php echo esc_attr( $unit ); ?>"
			<?php echo $grouping ? '' : 'data-plain'; ?>>
			<legend class="fahrzeugsync-facet__label">
				<?php echo esc_html( $label ); ?>
				<span class="fahrzeugsync-range__readout" data-fahrzeugsync-range-readout>
					<?php
					echo esc_html(
						Fahrzeugsync_Facets::range_label(
							array(
								'min' => $min,
								'max' => $max,
							),
							$unit,
							$grouping
						)
					);
					?>
				</span>
			</legend>

			<div class="fahrzeugsync-range" aria-hidden="true">
				<span class="fahrzeugsync-range__track"><span class="fahrzeugsync-range__fill" data-fahrzeugsync-range-fill></span></span>
				<input type="range" class="fahrzeugsync-range__slider" data-fahrzeugsync-range-slider="min" tabindex="-1"
					min="<?php echo esc_attr( $bounds['min'] ); ?>"
					max="<?php echo esc_attr( $bounds['max'] ); ?>"
					step="<?php echo esc_attr( $step ); ?>"
					value="<?php echo esc_attr( $min ); ?>">
				<input type="range" class="fahrzeugsync-range__slider" data-fahrzeugsync-range-slider="max" tabindex="-1"
					min="<?php echo esc_attr( $bounds['min'] ); ?>"
					max="<?php echo esc_attr( $bounds['max'] ); ?>"
					step="<?php echo esc_attr( $step ); ?>"
					value="<?php echo esc_attr( $max ); ?>">
			</div>

			<div class="fahrzeugsync-range__inputs">
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'from', 'fahrzeugsync' ); ?></span>
					<input type="number" inputmode="numeric" data-fahrzeugsync-range-input="min"
						name="<?php echo esc_attr( $name . '_min' ); ?>"
						step="any"
						placeholder="<?php echo esc_attr( Fahrzeugsync_Facets::number( $bounds['min'], $grouping ) ); ?>"
						value="<?php echo esc_attr( isset( $value['min'] ) ? round( (float) $value['min'], 2 ) : '' ); ?>">
				</label>
				<span class="fahrzeugsync-range__dash" aria-hidden="true">–</span>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'up to', 'fahrzeugsync' ); ?></span>
					<input type="number" inputmode="numeric" data-fahrzeugsync-range-input="max"
						name="<?php echo esc_attr( $name . '_max' ); ?>"
						step="any"
						placeholder="<?php echo esc_attr( Fahrzeugsync_Facets::number( $bounds['max'], $grouping ) ); ?>"
						value="<?php echo esc_attr( isset( $value['max'] ) ? round( (float) $value['max'], 2 ) : '' ); ?>">
				</label>
				<?php if ( '' !== $unit ) : ?>
					<span class="fahrzeugsync-range__unit"><?php echo esc_html( $unit ); ?></span>
				<?php endif; ?>
			</div>
		</fieldset>
		<?php
		return;
	endif;

	if ( ! Fahrzeugsync_Facets::offered( $key, $selection ) ) {
		return;
	}

	$choices = Fahrzeugsync_Facets::options( $key, $selection, 'select' !== $type );

	$chosen = array_map( 'strval', (array) $value );

	if ( 'select' === $type ) :
		$logos = array();
		if ( ! empty( $facet['logos'] ) && class_exists( 'Fahrzeugsync_Logos' ) ) {
			foreach ( array_keys( $choices ) as $choice ) {
				$logo = Fahrzeugsync_Logos::url( (string) $choice );
				if ( '' !== $logo ) {
					$logos[ (string) $choice ] = $logo;
				}
			}
		}
		$current = ( $chosen && isset( $logos[ $chosen[0] ] ) ) ? $logos[ $chosen[0] ] : '';
		?>
		<div class="fahrzeugsync-facet fahrzeugsync-facet--select">
			<label class="fahrzeugsync-facet__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<span class="fahrzeugsync-select<?php echo $logos ? ' fahrzeugsync-select--logo' : ''; ?><?php echo $current ? ' fahrzeugsync-select--has-logo' : ''; ?>">
				<?php if ( $logos ) : ?>
					<img class="fahrzeugsync-select__logo" src="<?php echo esc_url( $current ); ?>" alt="" width="24" height="24" decoding="async"<?php echo $current ? '' : ' hidden'; ?>>
				<?php endif; ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
					<option value=""><?php esc_html_e( 'Any', 'fahrzeugsync' ); ?></option>
					<?php foreach ( $choices as $choice => $total ) : ?>
						<option value="<?php echo esc_attr( $choice ); ?>"<?php echo isset( $logos[ (string) $choice ] ) ? ' data-logo="' . esc_url( $logos[ (string) $choice ] ) . '"' : ''; ?> <?php selected( in_array( (string) $choice, $chosen, true ) ); ?>>
							<?php echo esc_html( $counts ? sprintf( '%s (%s)', $choice, number_format_i18n( $total ) ) : $choice ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</span>
		</div>
		<?php
		return;
	endif;

	$radio = ( 'radio' === $type );
	$icons = empty( $facet['icons'] ) ? array() : Fahrzeugsync_Facets::icon_keys( $key );
	?>
	<fieldset class="fahrzeugsync-facet fahrzeugsync-facet--<?php echo esc_attr( $type ); ?><?php echo $icons ? ' fahrzeugsync-facet--icons' : ''; ?>">
		<legend class="fahrzeugsync-facet__label"><?php echo esc_html( $label ); ?></legend>
		<div class="fahrzeugsync-pills<?php echo $icons ? ' fahrzeugsync-pills--icons' : ''; ?>">
			<?php if ( $radio ) : ?>
				<label class="fahrzeugsync-pill">
					<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="" <?php checked( null === $value ); ?>>
					<span class="fahrzeugsync-pill__text"><?php esc_html_e( 'Any', 'fahrzeugsync' ); ?></span>
				</label>
			<?php endif; ?>

			<?php foreach ( $choices as $choice => $total ) : ?>
				<?php $empty = ( 0 === $total && ! in_array( (string) $choice, $chosen, true ) ); ?>
				<label class="fahrzeugsync-pill<?php echo $icons ? ' fahrzeugsync-tile' : ''; ?><?php echo $empty ? ' fahrzeugsync-pill--empty' : ''; ?>">
					<input type="<?php echo $radio ? 'radio' : 'checkbox'; ?>"
						name="<?php echo esc_attr( $radio ? $name : $name . '[]' ); ?>"
						value="<?php echo esc_attr( $choice ); ?>"
						<?php checked( in_array( (string) $choice, $chosen, true ) ); ?>
						<?php disabled( $empty ); ?>>
					<span class="fahrzeugsync-pill__text">
						<?php if ( $icons ) : ?>
							<?php Fahrzeugsync_Templates::the_vehicle_icon( isset( $icons[ (string) $choice ] ) ? $icons[ (string) $choice ] : '' ); ?>
							<span class="fahrzeugsync-pill__label"><?php echo esc_html( $choice ); ?></span>
						<?php else : ?>
							<?php echo esc_html( $choice ); ?>
						<?php endif; ?>
						<?php if ( $counts ) : ?>
							<span class="fahrzeugsync-pill__count"><?php echo esc_html( number_format_i18n( $total ) ); ?></span>
						<?php endif; ?>
						<?php if ( $icons ) : ?>
							<span class="fahrzeugsync-pill__check"><?php Fahrzeugsync_Templates::the_icon( 'check' ); ?></span>
						<?php endif; ?>
					</span>
				</label>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<?php
};
?>
<form class="fahrzeugsync-scope fahrzeugsync-facets fahrzeugsync-facets--<?php echo esc_attr( $fahrzeugsync_layout ); ?>" method="get"
	action="<?php echo esc_url( Fahrzeugsync_Facets::base_url() ); ?>" data-fahrzeugsync-facets
	data-fahrzeugsync-facets-counts="<?php echo esc_url( Fahrzeugsync_Facets::counts_url() ); ?>"<?php echo $fahrzeugsync_counts ? ' data-fahrzeugsync-counts' : ''; ?>>

	<?php
	$fahrzeugsync_base_args = array();
	wp_parse_str( (string) wp_parse_url( Fahrzeugsync_Facets::base_url(), PHP_URL_QUERY ), $fahrzeugsync_base_args );
	foreach ( $fahrzeugsync_base_args as $fahrzeugsync_arg => $fahrzeugsync_arg_value ) :
		if ( ! is_scalar( $fahrzeugsync_arg_value ) || 0 === strpos( (string) $fahrzeugsync_arg, Fahrzeugsync_Facets::PREFIX ) ) {
			continue;
		}
		?>
		<input type="hidden" name="<?php echo esc_attr( $fahrzeugsync_arg ); ?>" value="<?php echo esc_attr( $fahrzeugsync_arg_value ); ?>">
	<?php endforeach; ?>

	<button type="button" class="fahrzeugsync-button fahrzeugsync-facets__open" data-fahrzeugsync-facets-open
		aria-expanded="false" aria-controls="<?php echo esc_attr( $fahrzeugsync_panel ); ?>">
		<?php Fahrzeugsync_Templates::the_icon( 'sliders' ); ?>
		<span><?php echo esc_html( $fahrzeugsync_title ); ?></span>
		<?php if ( $fahrzeugsync_chips ) : ?>
			<span class="fahrzeugsync-facets__badge"><?php echo esc_html( number_format_i18n( count( $fahrzeugsync_chips ) ) ); ?></span>
		<?php endif; ?>
	</button>

	<div class="fahrzeugsync-facets__panel" id="<?php echo esc_attr( $fahrzeugsync_panel ); ?>" data-fahrzeugsync-facets-panel tabindex="-1"
		aria-labelledby="<?php echo esc_attr( $fahrzeugsync_panel . '-title' ); ?>">

		<div class="fahrzeugsync-facets__sheet-head">
			<h2 class="fahrzeugsync-facets__sheet-title" id="<?php echo esc_attr( $fahrzeugsync_panel . '-title' ); ?>"><?php echo esc_html( $fahrzeugsync_title ); ?></h2>
			<button type="button" class="fahrzeugsync-facets__close" data-fahrzeugsync-facets-close>
				<?php Fahrzeugsync_Templates::the_icon( 'close' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Close filters', 'fahrzeugsync' ); ?></span>
			</button>
		</div>

		<?php if ( '' !== $fahrzeugsync_heading ) : ?>
			<h2 class="fahrzeugsync-facets__heading"><?php echo esc_html( $fahrzeugsync_heading ); ?></h2>
		<?php endif; ?>

		<?php if ( $fahrzeugsync_lead ) : ?>
			<div class="fahrzeugsync-facets__lead">
				<?php
				foreach ( $fahrzeugsync_lead as $fahrzeugsync_key => $fahrzeugsync_facet ) {
					$fahrzeugsync_render_facet( $fahrzeugsync_key, $fahrzeugsync_facet, $fahrzeugsync_selection, $fahrzeugsync_counts );
				}
				?>
			</div>
		<?php endif; ?>

		<?php if ( $fahrzeugsync_primary ) : ?>
			<div class="fahrzeugsync-facets__fields fahrzeugsync-facets__primary">
				<?php
				foreach ( $fahrzeugsync_primary as $fahrzeugsync_key => $fahrzeugsync_facet ) {
					$fahrzeugsync_render_facet( $fahrzeugsync_key, $fahrzeugsync_facet, $fahrzeugsync_selection, $fahrzeugsync_counts );
				}
				?>
			</div>
		<?php endif; ?>

		<div class="fahrzeugsync-facets__footer<?php echo $fahrzeugsync_secondary ? ' fahrzeugsync-facets__footer--more' : ''; ?>">
			<?php if ( $fahrzeugsync_secondary ) : ?>
				<details class="fahrzeugsync-facets__more" data-fahrzeugsync-facets-more <?php echo ( $fahrzeugsync_open || 'sidebar' === $fahrzeugsync_layout || ! $fahrzeugsync_primary ) ? 'open' : ''; ?>>
					<summary class="fahrzeugsync-facets__toggle">
						<?php Fahrzeugsync_Templates::the_icon( 'sliders' ); ?>
						<span><?php esc_html_e( 'More filters', 'fahrzeugsync' ); ?></span>
						<?php if ( $fahrzeugsync_open ) : ?>
							<span class="fahrzeugsync-facets__badge"><?php echo esc_html( number_format_i18n( $fahrzeugsync_open ) ); ?></span>
						<?php endif; ?>
						<?php Fahrzeugsync_Templates::the_icon( 'chevron-down' ); ?>
					</summary>
					<div class="fahrzeugsync-facets__fields fahrzeugsync-facets__secondary">
						<?php
						foreach ( $fahrzeugsync_secondary as $fahrzeugsync_key => $fahrzeugsync_facet ) {
							$fahrzeugsync_render_facet( $fahrzeugsync_key, $fahrzeugsync_facet, $fahrzeugsync_selection, $fahrzeugsync_counts );
						}
						?>
					</div>
				</details>
			<?php endif; ?>

			<div class="fahrzeugsync-facets__actions">
				<div class="fahrzeugsync-facet fahrzeugsync-facet--sort">
					<label class="fahrzeugsync-facet__label" for="<?php echo esc_attr( $fahrzeugsync_panel . '-sort' ); ?>"><?php esc_html_e( 'Sort by', 'fahrzeugsync' ); ?></label>
					<span class="fahrzeugsync-select">
						<select id="<?php echo esc_attr( $fahrzeugsync_panel . '-sort' ); ?>" name="<?php echo esc_attr( Fahrzeugsync_Facets::PREFIX . 'sort' ); ?>">
							<?php foreach ( Fahrzeugsync_Facets::sorts() as $fahrzeugsync_sort_key => $fahrzeugsync_sort ) : ?>
								<option value="<?php echo esc_attr( $fahrzeugsync_sort_key ); ?>"
									<?php selected( isset( $fahrzeugsync_selection['sort'] ) ? $fahrzeugsync_selection['sort'] : 'newest', $fahrzeugsync_sort_key ); ?>>
									<?php echo esc_html( $fahrzeugsync_sort['label'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</span>
				</div>

				<div class="fahrzeugsync-facets__buttons">
					<?php if ( $fahrzeugsync_chips ) : ?>
						<a class="fahrzeugsync-button fahrzeugsync-button--quiet" href="<?php echo esc_url( Fahrzeugsync_Facets::base_url() ); ?>">
							<?php esc_html_e( 'Reset', 'fahrzeugsync' ); ?>
						</a>
					<?php endif; ?>

					<button type="submit" class="fahrzeugsync-button fahrzeugsync-button--primary" data-fahrzeugsync-facets-submit>
						<?php esc_html_e( 'Show vehicles', 'fahrzeugsync' ); ?>
					</button>
				</div>
			</div>
		</div>

	</div>

	<?php if ( $fahrzeugsync_chips ) : ?>
		<ul class="fahrzeugsync-facets__chips">
			<?php foreach ( $fahrzeugsync_chips as $fahrzeugsync_chip ) : ?>
				<li>
					<a class="fahrzeugsync-chip" href="<?php echo esc_url( $fahrzeugsync_chip['url'] ); ?>">
						<span class="fahrzeugsync-chip__label"><?php echo esc_html( $fahrzeugsync_chip['label'] ); ?>:</span>
						<span class="fahrzeugsync-chip__value"><?php echo esc_html( $fahrzeugsync_chip['value'] ); ?></span>
						<span class="fahrzeugsync-chip__remove" aria-hidden="true">×</span>
						<span class="screen-reader-text"><?php esc_html_e( 'Remove this filter', 'fahrzeugsync' ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</form>
