<?php
/** Fetch and normalize publicly published Behind the Tax Data datasets. */

defined( 'ABSPATH' ) || exit;

/**
 * Keep small, non-autoloaded snapshots and throttle retries after upstream failures.
 * A previous successful snapshot can be used for up to seven days.
 */
function behindtaxdata_data( $dataset ) {
	$sources = array(
		'deadlines' => array( 'deadlines', 'behindtaxdata_deadline_rows' ),
		'figures'   => array( 'facts-index', 'behindtaxdata_figure_rows' ),
		'calendar'  => array( 'calendars', 'behindtaxdata_calendar_rows' ),
	);
	if ( ! isset( $sources[ $dataset ] ) ) {
		return null;
	}

	$key = 'behindtaxdata_' . $dataset . '_v1';
	$snapshot = get_transient( $key );
	$now = time();
	if ( is_array( $snapshot ) && $snapshot['fresh_until'] > $now ) {
		return $snapshot['rows'];
	}
	if ( get_transient( $key . '_retry' ) ) {
		return is_array( $snapshot ) ? $snapshot['rows'] : null;
	}

	list( $file, $normalize ) = $sources[ $dataset ];
	$response = wp_safe_remote_get(
		BEHINDTAXDATA_SITE . '/data/' . $file . '.json',
		array(
			'timeout'             => 4,
			'redirection'         => 0,
			'limit_response_size' => 8 * MB_IN_BYTES,
		)
	);
	if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
		$rows = $normalize( json_decode( wp_remote_retrieve_body( $response ), true ) );
		if ( null !== $rows ) {
			set_transient( $key, array( 'fresh_until' => $now + HOUR_IN_SECONDS, 'rows' => $rows ), WEEK_IN_SECONDS );
			return $rows;
		}
	}

	set_transient( $key . '_retry', 1, 5 * MINUTE_IN_SECONDS );
	return is_array( $snapshot ) ? $snapshot['rows'] : null;
}

function behindtaxdata_fact_url( $url ) {
	return is_string( $url ) && preg_match( '~^https://behindthetaxdata\.com/facts/[a-z0-9/-]+/\z~', $url );
}

function behindtaxdata_deadline_rows( $data ) {
	if ( ! is_array( $data['deadlines'] ?? null ) ) {
		return null;
	}
	$rows = array();
	foreach ( $data['deadlines'] as $row ) {
		if ( ! behindtaxdata_fact_url( $row['fact_page'] ?? null ) ||
			! is_string( $row['date'] ?? null ) ||
			! preg_match( '/^\d{4}-\d{2}-\d{2}\z/', $row['date'] ?? '' ) ||
			! is_array( $row['applies_to'] ?? null ) ) {
			continue;
		}
		$rows[] = array(
			'date'    => $row['date'],
			'url'     => $row['fact_page'],
			'filers'  => array_filter( $row['applies_to'], 'is_string' ),
			'name'    => implode( ' — ', array_filter( array( $row['form'] ?? '', $row['obligation'] ?? '' ), 'behindtaxdata_nonempty_text' ) ),
			'details' => implode( ' · ', array_filter( array( $row['audience_label'] ?? '', $row['condition'] ?? '', $row['extension'] ?? '' ), 'behindtaxdata_nonempty_text' ) ),
		);
	}
	usort( $rows, static function ( $a, $b ) { return strcmp( $a['date'], $b['date'] ); } );
	return $rows;
}

function behindtaxdata_nonempty_text( $value ) {
	return is_string( $value ) && '' !== $value;
}

function behindtaxdata_figure_rows( $data ) {
	if ( ! is_array( $data['facts'] ?? null ) ) {
		return null;
	}
	$slugs = array( 'standard-deduction/single', 'mileage/business', 'interest/underpayment' );
	$rows = array();
	foreach ( $data['facts'] as $fact ) {
		$slug = $fact['slug'] ?? '';
		if ( ! in_array( $slug, $slugs, true ) || true !== ( $fact['complete'] ?? false ) ||
			! behindtaxdata_fact_url( $fact['page'] ?? null ) || ! is_array( $fact['versions'] ?? null ) ) {
			continue;
		}
		foreach ( $fact['versions'] as $version ) {
			if ( 'live' !== ( $version['status'] ?? '' ) || ! is_string( $version['value'] ?? null ) ||
				! is_string( $version['period'] ?? null ) ||
				! is_string( $version['effective_from'] ?? null ) ||
				! is_string( $version['effective_to'] ?? null ) ||
				! preg_match( '/^\d{4}-\d{2}-\d{2}\z/', $version['effective_from'] ?? '' ) ||
				! preg_match( '/^\d{4}-\d{2}-\d{2}\z/', $version['effective_to'] ?? '' ) ) {
				continue;
			}
			$rows[ $slug ][] = array(
				'from'   => $version['effective_from'],
				'to'     => $version['effective_to'],
				'value'  => $version['value'],
				'period' => $version['period'],
				'url'    => $fact['page'],
			);
		}
	}
	foreach ( $rows as &$versions ) {
		usort( $versions, static function ( $a, $b ) {
			return strcmp( $b['from'], $a['from'] ) ?: strcmp( $a['to'], $b['to'] );
		} );
	}
	return $rows;
}

function behindtaxdata_calendar_rows( $data ) {
	if ( ! is_array( $data['feeds'] ?? null ) ) {
		return null;
	}
	$rows = array();
	foreach ( $data['feeds'] as $feed ) {
		$slug = $feed['slug'] ?? '';
		if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9-]+\z/', $slug ) || ! is_string( $feed['name'] ?? null ) ||
			( $feed['url'] ?? '' ) !== BEHINDTAXDATA_SITE . '/calendar/' . $slug . '.ics' ) {
			continue;
		}
		$rows[] = array( 'name' => $feed['name'], 'url' => $feed['url'] );
	}
	return $rows;
}
