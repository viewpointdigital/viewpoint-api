<?php
/**
 * Define Authentication for the API.
 *
 * @package viewpoint
 */

namespace Viewpoint\ViewpointApi;

class Auth {
	/**
	 * Construct Auth interface.
	 *
	 * @param string   $type              Authentication type: Basic, JWT, oAuth.
	 * @param Api      $api               API to apply authentication to.
	 * @param Endpoint|null $authEndpoint      Endpoint to authenticate against.
	 * @param string   $accessToken       Access token.
	 * @param int      $accessTokenExpiry Access token expiry in seconds.
	 */
	public function __construct(
		public string $type,
		public Api $api,
		private Endpoint|null $authEndpoint = null,
		private string $accessToken = '',
		private int $accessTokenExpiry = 0,
	) {
	}

	/**
	 * Get the access token.
	 *
	 * @return string
	 */
	public function getAccessToken(): string {
		$this->authenticate();
		return $this->accessToken;
	}

	/**
	 * Authenticate the api.
	 *
	 * @return void
	 */
	public function authenticate() {
		switch ( $this->type ) {
			case 'Basic':
				$this->authenticateBasic();
				break;
			case 'Bearer':
				$this->authenticateBearer();
				break;
			case 'JWT':
				$this->authenticateJWT();
				break;
		}
	}

	/**
	 * Authenticate Basic.
	 *
	 * @return void
	 */
	private function authenticateBasic() {
		$this->api->headers['Authorization'] = 'Basic ' . base64_encode( $this->accessToken );
	}

	/**
	 * Authenticate Bearer.
	 *
	 * @return void
	 */
	private function authenticateBearer() {
		$this->api->headers['Authorization'] = 'Bearer ' . $this->accessToken;
	}

	/**
	 * Authenticate JWT.
	 *
	 * @return void
	 */
	private function authenticateJWT() {
		if ( ! $this->authEndpoint ) {
			return;
		}
		$authTokenTransient = new Transient(
			name: $this->authEndpoint->api->name . '_auth',
		);
		if ( $authTokenTransient->get() ) {
			$this->accessToken = $authTokenTransient->get();
		} else {
			// A failed call returns stale cached data, whose token may have expired, so ignore it.
			$request     = $this->authEndpoint->singleRequest();
			$authRequest = $request->failed ? false : $this->authEndpoint->formatter->format( $request->response );
			if ( $authRequest && isset( $authRequest->access_token ) ) {
				$this->accessToken       = $authRequest->access_token;
				$this->accessTokenExpiry = $authRequest->expires_in;
				$authTokenTransient->set( $this->accessToken, $this->accessTokenExpiry );
			}
		}
		$this->api->headers['Authorization'] = 'Bearer ' . $this->accessToken;
	}
}
