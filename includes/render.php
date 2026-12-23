<?php
/** Shared server renderer for Gutenberg and shortcodes. */

defined( 'ABSPATH' ) || exit;

function behindtaxdata_filers() {
	return array(
		'all'                  => __( 'All filer types', 'behind-the-tax-data' ),
		'individuals'          => __( 'Individuals', 'behind-the-tax-data' ),
		'partnerships'         => __( 'Partnerships', 'behind-the-tax-data' ),
		's_corporations'       => __( 'S corporations', 'behind-the-tax-data' ),
		'c_corporations'       => __( 'C corporations', 'behind-the-tax-data' ),
		'estates_trusts'       => __( 'Estates and trusts', 'behind-the-tax-data' ),
		'exempt_organizations' => __( 'Exempt organizations', 'behind-the-tax-data' ),
		'employers'            => __( 'Employers', 'behind-the-tax-data' ),
	);
}

function behindtaxdata_eastern_date( $timestamp ) {
	return wp_date( 'Y-m-d', $timestamp, new DateTimeZone( 'America/New_York' ) );
}

function behindtaxdata_render( $widget, $attributes, $wrapper = '' ) {
	$titles = array(
		'deadlines' => __( 'Upcoming federal tax deadlines', 'behind-the-tax-data' ),
		'figures'   => __( 'Key federal tax figures', 'behind-the-tax-data' ),
		'calendar'  => __( 'Federal deadline calendars', 'behind-the-tax-data' ),
	);
	$theme = $attributes['theme'] ?? 'auto';
	if ( ! in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ) {
		$theme = 'auto';
	}
	$filers = behindtaxdata_filers();
	$filer  = $attributes['filer'] ?? 'all';
	if ( ! is_string( $filer ) || ! isset( $filers[ $filer ] ) ) {
		$filer = 'all';
	}
	$credit = in_array( $attributes['attribution'] ?? false, array( true, '1', 'true' ), true );

	wp_enqueue_style( 'behindtaxdata-widgets' );
	wp_enqueue_script( 'behindtaxdata-widgets' );
	$rows  = behindtaxdata_data( $widget );
	$today = behindtaxdata_eastern_date( time() );

	ob_start();
	// The wrapper is escaped by get_block_wrapper_attributes().
	?>
	<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<section class="behindtaxdata-widget" data-theme="<?php echo esc_attr( $theme ); ?>" aria-label="<?php echo esc_attr( $titles[ $widget ] ); ?>">
			<header class="behindtaxdata-head">
				<h2><?php echo esc_html( $titles[ $widget ] ); ?></h2>
				<?php if ( 'deadlines' === $widget && null !== $rows ) : ?>
					<label>
						<?php esc_html_e( 'Calendar-year filers', 'behind-the-tax-data' ); ?>
						<select data-behindtaxdata-filer>
							<?php foreach ( $filers as $id => $label ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $filer, $id ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
			</header>
			<?php
			if ( null === $rows ) {
				?>
				<p class="behindtaxdata-message"><?php esc_html_e( 'Data is temporarily unavailable.', 'behind-the-tax-data' ); ?></p>
				<?php
			} elseif ( 'deadlines' === $widget ) {
				behindtaxdata_render_deadlines( $rows, $today, $filer );
			} elseif ( 'figures' === $widget ) {
				behindtaxdata_render_figures( $rows, $today );
			} else {
				behindtaxdata_render_calendar( $rows );
			}
			?>
			<footer class="behindtaxdata-foot">
				<?php if ( $credit ) : ?>
					<a href="<?php echo esc_url( BEHINDTAXDATA_SITE ); ?>"><?php esc_html_e( 'Data: Behind the Tax Data', 'behind-the-tax-data' ); ?></a>
				<?php endif; ?>
				<span><?php esc_html_e( 'Reference data, not tax advice', 'behind-the-tax-data' ); ?></span>
			</footer>
		</section>
	</div>
	<?php
	return ob_get_clean();
}

function behindtaxdata_render_deadlines( $rows, $today, $filer ) {
	// Match the embed's four upcoming deadlines independently for each filer type.
	$counts      = array_fill_keys( array_keys( behindtaxdata_filers() ), 0 );
	$has_visible = false;
	?>
	<ul class="behindtaxdata-list">
		<?php foreach ( $rows as $row ) : ?>
			<?php
			if ( $row['date'] < $today ) {
				continue;
			}
			$shown_for = array();
			foreach ( $counts as $audience => $count ) {
				$matches = 'all' === $audience || in_array( $audience, $row['filers'], true ) ||
					( 'estates_trusts' !== $audience && in_array( 'any_business', $row['filers'], true ) );
				if ( $matches && $count < 4 ) {
					$shown_for[] = $audience;
					++$counts[ $audience ];
				}
			}
			if ( ! $shown_for ) {
				continue;
			}
			$visible     = in_array( $filer, $shown_for, true );
			$has_visible = $has_visible || $visible;
			?>
			<li data-behindtaxdata-filers="<?php echo esc_attr( implode( ' ', $shown_for ) ); ?>" <?php if ( ! $visible ) { echo 'hidden'; } ?>>
				<time datetime="<?php echo esc_attr( $row['date'] ); ?>"><?php echo esc_html( wp_date( 'F j, Y', strtotime( $row['date'] . ' UTC' ), new DateTimeZone( 'UTC' ) ) ); ?></time>
				<a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['name'] ); ?></a>
				<span class="behindtaxdata-dim"><?php echo esc_html( $row['details'] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="behindtaxdata-message" data-behindtaxdata-empty <?php if ( $has_visible ) { echo 'hidden'; } ?>><?php esc_html_e( 'No upcoming deadlines for this filer type in the published calendar.', 'behind-the-tax-data' ); ?></p>
	<?php
}

function behindtaxdata_render_figures( $rows, $today ) {
	$labels = array(
		'standard-deduction/single' => __( 'Standard deduction for single filers', 'behind-the-tax-data' ),
		'mileage/business'          => __( 'Business mileage rate', 'behind-the-tax-data' ),
		'interest/underpayment'     => __( 'IRS underpayment interest rate', 'behind-the-tax-data' ),
	);
	?>
	<dl class="behindtaxdata-list">
		<?php foreach ( $labels as $slug => $label ) : ?>
			<?php
			$current = null;
			foreach ( $rows[ $slug ] ?? array() as $entry ) {
				if ( $entry['from'] <= $today && $today <= $entry['to'] ) {
					$current = $entry;
					break;
				}
			}
			?>
			<div>
				<dt><?php echo esc_html( $label ); ?></dt>
				<?php if ( $current ) : ?>
					<dd>
						<a href="<?php echo esc_url( $current['url'] ); ?>"><strong><?php echo esc_html( 'mileage/business' === $slug ? sprintf( /* translators: %s: Mileage rate. */ __( '%s per mile', 'behind-the-tax-data' ), $current['value'] ) : $current['value'] ); ?></strong></a>
						<span class="behindtaxdata-dim"><?php echo esc_html( $current['period'] ); ?></span>
					</dd>
				<?php else : ?>
					<dd class="behindtaxdata-dim"><?php esc_html_e( 'Current period unavailable', 'behind-the-tax-data' ); ?></dd>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</dl>
	<?php
}

function behindtaxdata_render_calendar( $rows ) {
	if ( ! $rows ) {
		?>
		<p class="behindtaxdata-message"><?php esc_html_e( 'No federal deadline calendars have been published yet.', 'behind-the-tax-data' ); ?></p>
		<?php
		return;
	}
	?>
	<p class="behindtaxdata-message"><?php esc_html_e( 'Subscribe by URL for updates. On Google Calendar, add subscriptions from a desktop browser.', 'behind-the-tax-data' ); ?></p>
	<ul class="behindtaxdata-list">
		<?php foreach ( $rows as $row ) : ?>
			<?php $webcal = 'webcal:' . substr( $row['url'], strlen( 'https:' ) ); ?>
			<li class="behindtaxdata-feed">
				<strong><?php echo esc_html( $row['name'] ); ?></strong>
				<div class="behindtaxdata-actions">
					<a href="<?php echo esc_url( 'https://calendar.google.com/calendar/r?cid=' . rawurlencode( $webcal ) ); ?>"><?php esc_html_e( 'Add to Google Calendar', 'behind-the-tax-data' ); ?></a>
					<a href="<?php echo esc_url( $webcal, array( 'webcal' ) ); ?>"><?php esc_html_e( 'Subscribe in Apple Calendar', 'behind-the-tax-data' ); ?></a>
					<button type="button" data-behindtaxdata-copy hidden><?php esc_html_e( 'Copy URL', 'behind-the-tax-data' ); ?></button>
				</div>
				<input type="url" readonly aria-label="<?php esc_attr_e( 'Calendar subscription URL', 'behind-the-tax-data' ); ?>" value="<?php echo esc_url( $row['url'] ); ?>">
				<span class="behindtaxdata-dim" role="status" data-behindtaxdata-copied="<?php esc_attr_e( 'Calendar URL copied.', 'behind-the-tax-data' ); ?>" data-behindtaxdata-manual="<?php esc_attr_e( 'Select and copy the URL.', 'behind-the-tax-data' ); ?>"></span>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}
