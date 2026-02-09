<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MDG_Updater {

	private $slug;
	private $plugin_data;
	private $username;
	private $repo;
	private $plugin_file;
	private $github_api_result;
	private $access_token;

	public function __construct( $plugin_file, $username, $repo, $access_token = '' ) {
		$this->plugin_file = $plugin_file;
		$this->username    = $username;
		$this->repo        = $repo;
		$this->access_token = $access_token;

		add_filter( 'pre_set_site_transient_update_plugins', [ $this, 'check_update' ] );
		add_filter( 'plugins_api', [ $this, 'plugin_popup' ], 10, 3 );
		add_filter( 'upgrader_post_install', [ $this, 'after_install' ], 10, 3 );
	}

	private function get_plugin_slug() {
		if ( empty( $this->slug ) ) {
			$this->slug = plugin_basename( $this->plugin_file );
		}
		return $this->slug;
	}

	private function get_plugin_data() {
		if ( empty( $this->plugin_data ) ) {
			$this->plugin_data = get_plugin_data( $this->plugin_file );
		}
		return $this->plugin_data;
	}

	private function get_repo_release_info() {
		if ( ! empty( $this->github_api_result ) ) {
			return $this->github_api_result;
		}

		$url = "https://api.github.com/repos/{$this->username}/{$this->repo}/releases/latest";

		$args = [
			'method' => 'GET',
			'timeout' => 5,
			'redirection' => 5,
			'httpversion' => '1.0',
			'headers' => [
				'Accept' => 'application/vnd.github.v3+json',
				'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url(),
			],
			'sslverify' => false,
		];

		if ( ! empty( $this->access_token ) ) {
			$args['headers']['Authorization'] = "token {$this->access_token}";
		}

		$request = wp_remote_get( $url, $args );

		if ( is_wp_error( $request ) || 200 !== wp_remote_retrieve_response_code( $request ) ) {
			return false;
		}

		$response = json_decode( wp_remote_retrieve_body( $request ) );

		if ( empty( $response ) ) {
			return false;
		}

		if ( is_array( $response ) ) {
			$response = current( $response );
		}

		$this->github_api_result = $response;

		return $response;
	}

	public function check_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		if ( empty( $transient->checked[ $this->get_plugin_slug() ] ) ) {
			return $transient;
		}

		$release_info = $this->get_repo_release_info();

		if ( ! $release_info ) {
			return $transient;
		}

		$release_version = $release_info->tag_name;
		// Remove 'v' prefix if present
		if ( strpos( $release_version, 'v' ) === 0 ) {
			$release_version = substr( $release_version, 1 );
		}

		$do_update = version_compare( $release_version, $transient->checked[ $this->get_plugin_slug() ], '>' );

		if ( $do_update ) {
			$package = $release_info->zipball_url;

			if ( ! empty( $this->access_token ) ) {
				$package = add_query_arg( [ 'access_token' => $this->access_token ], $package );
			}

			$obj = new stdClass();
			$obj->slug = $this->get_plugin_slug();
			$obj->new_version = $release_version;
			$obj->url = $release_info->html_url;
			$obj->package = $package;
			$obj->icons = [
				'default' => 'https://s.w.org/plugins/geopattern-icon/' . $this->slug . '.svg',
			];
			$obj->requires = '5.0';
			$obj->tested = get_bloginfo( 'version' );

			$transient->response[ $this->get_plugin_slug() ] = $obj;
		}

		return $transient;
	}

	public function plugin_popup( $result, $action, $args ) {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		if ( ! isset( $args->slug ) || $args->slug !== $this->get_plugin_slug() ) {
			return $result;
		}

		$release_info = $this->get_repo_release_info();

		if ( ! $release_info ) {
			return $result;
		}

		$plugin_data = $this->get_plugin_data();

		$release_version = $release_info->tag_name;
		if ( strpos( $release_version, 'v' ) === 0 ) {
			$release_version = substr( $release_version, 1 );
		}

		$obj = new stdClass();
		$obj->name = $plugin_data['Name'];
		$obj->slug = $this->get_plugin_slug();
		$obj->version = $release_version;
		$obj->author = $plugin_data['AuthorName'];
		$obj->homepage = $release_info->html_url;
		$obj->requires = '5.0';
		$obj->tested = get_bloginfo( 'version' );
		$obj->last_updated = $release_info->published_at;
		$obj->sections = [
			'description' => $plugin_data['Description'],
			'changelog' => $release_info->body,
		];
		$obj->download_link = $release_info->zipball_url;

		return $obj;
	}

	public function after_install( $response, $hook_extra, $result ) {
		global $wp_filesystem;

		$install_directory = plugin_dir_path( $this->plugin_file );
		$wp_filesystem->move( $result['destination'], $install_directory );
		$result['destination'] = $install_directory;

		return $result;
	}
}
