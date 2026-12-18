<?php
/**
 * Define Transient
 *
 * @package viewpoint
 */

namespace Viewpoint\ViewpointApi;

/**
 * Transient stored data.
 */
class Transient {
	/**
	 * Constructor
	 *
	 * @param string $name Name of transient.
	 * @param int    $cache Cache timeout in seconds.
	 */
	public function __construct( public string $name, public int $cache = YEAR_IN_SECONDS ) {
	}

	/**
	 * Get transient value.
	 *
	 * @return mixed
	 */
	public function get() {
		$data = get_transient( $this->name );
		if ( is_serialized( $data ) ) {
			$data = maybe_unserialize( $data );
		}
		return $data;
	}

	/**
	 * Set transient value.
	 *
	 * @param mixed    $data   Data to store.
	 * @param int|null $expiry Cache timeout in seconds. Defaults to the transient's cache timeout.
	 * @return void
	 */
	public function set( $data, $expiry = null ) {
		if ( ! $expiry ) {
			$expiry = $this->cache;
		}
		if ( ! is_serialized( $data ) ) {
			$data = maybe_serialize( $data );
		}
		set_transient( $this->name, $data, $expiry );
	}
}
