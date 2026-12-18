<?php
/**
 * Define API Endpoint
 *
 * @package viewpoint
 */

namespace Viewpoint\ViewpointApi;

/**
 * Define API Endpoint
 */
class Endpoint {
	/**
	 * Call url.
	 *
	 * @var string
	 */
	public $url;

	/**
	 * Set up API.
	 *
	 * @param string       $base API endpoint.
	 * @param array|Api    $api  API options.
	 * @param mixed        $params   Query params.
	 * @param "POST"|"GET" $type Request type.
	 * @param Formatter    $formatter Formatter.
	 */
	public function __construct(
		public string $base,
		public Api $api,
		public mixed $params = [],
		public string $type = 'POST',
		public Formatter $formatter = new Formatter(),
		public Pagination $pagination = new Pagination(),
	) {
		$this->url = $this->make_url();
	}

	/**
	 * Build the url.
	 *
	 * @return string
	 */
	private function make_url() {
		$url = $this->api->base . '/' . $this->base;
		return apply_filters( 'viewpoint_api_url', $url, $this );
	}

	/**
	 * Update params so they can be changed before running request.
	 *
	 * @param string $key   Key to update.
	 * @param mixed  $value  Value to update.
	 * @return void
	 */
	public function updateParams( $key, $value ) {
		$this->params[ $key ] = $value;
	}

	/**
	 * Initialize a Request.
	 *
	 * Returns false when no data came back: a failed remote call with no cached data to fall back on.
	 *
	 * @return mixed|false
	 */
	public function request() {
		// Paginated request.
		if ( true === $this->pagination->isPaginated ) {
			return $this->paginatedRequest();
		}
		// Single request. Only format data that was actually returned.
		$request = $this->singleRequest();
		if ( ! $request->response ) {
			return false;
		}
		return $this->formatter->format( $request->response );
	}

	/**
	 * Loop on pages until no more!
	 *
	 * Bails with false if any page's remote call fails, so callers never act on a partial result.
	 *
	 * @return array|false
	 */
	public function paginatedRequest() {
		$responses = [];

		// Pagination state and the page param are advanced while looping, so start every
		// request from the configured first page and restore the originals when done.
		// Otherwise a second request in the same PHP process sees no pages and returns nothing.
		$initialParams      = $this->params;
		$initialCurrentPage = $this->pagination->currentPage;
		$initialTotalPages  = $this->pagination->totalPages;

		$pagesFetched = 0;

		while ( true === $this->pagination->hasMorePages() ) {
			$request = $this->singleRequest();
			if ( $request->failed ) {
				$responses = false;
				break;
			}
			$data                          = $this->formatter->format( $request->response, true );
			$this->pagination->totalPages  = intval( Formatter::getNestedKeys( [ 'pagination', 'totalPages' ], $data ) );
			$this->pagination->currentPage = intval( Formatter::getNestedKeys( [ 'pagination', 'currentPage' ], $data ) );
			$formattedResponse = $this->formatter->format( $request->response );
			if ( is_array( $formattedResponse ) ) {
				$responses = array_merge( $responses, $this->formatter->format( $request->response ) );
			}
			// Stop once every page has been fetched, so an API that doesn't advance its
			// reported currentPage can't loop forever.
			++$pagesFetched;
			if ( $pagesFetched >= $this->pagination->totalPages ) {
				break;
			}
			if ( is_array( $this->pagination->pageParam ) && ! empty( $this->pagination->pageParam ) ) {
				$currentParam = &$this->params;
				foreach ( $this->pagination->pageParam as $param ) {
					$currentParam = &$currentParam[ $param ];
				}
				++$currentParam;
				unset( $currentParam );
			}
		}

		$this->params                  = $initialParams;
		$this->pagination->currentPage = $initialCurrentPage;
		$this->pagination->totalPages  = $initialTotalPages;

		return $responses;
	}

	/**
	 * Make a single authenticated request.
	 *
	 * @return Request
	 */
	public function singleRequest() {
		if ( $this->api->authentication ) {
			$this->api->authentication->authenticate();
		}

		if ( 'get' === $this->type && is_array( $this->params ) ) {
			// Modify url with params.
			$url_args = [];
			foreach ( $this->params as $key => $value ) {
				$url_args[ $key ] = is_string( $value ) ? rawurlencode( $value ) : $value;
			}
			$this->url = add_query_arg( $url_args, $this->url );
		}

		return new Request(
			name: $this->base,
			url: $this->url,
			body: $this->params,
			type: $this->type,
			headers: $this->api->headers,
			cache: $this->api->cache,
			debug: $this->api->debug
		);
	}
}
