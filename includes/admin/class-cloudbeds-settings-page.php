<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Global Cloudbeds settings screen.
 */
class CBINT_Cloudbeds_Settings_Page {

	/**
	 * Settings group slug.
	 *
	 * @var string
	 */
	const SETTINGS_GROUP = 'cbint_cloudbeds_settings_group';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'cbint-cloudbeds-settings';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_menu', [ __CLASS__, 'register_menu' ] );
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
	}

	/**
	 * Register the settings page.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_options_page(
			__( 'Cloudbeds Integration', 'elementor-cloudbeds-integration' ),
			__( 'Cloudbeds Integration', 'elementor-cloudbeds-integration' ),
			'manage_options',
			self::PAGE_SLUG,
			[ __CLASS__, 'render_page' ]
		);
	}

	/**
	 * Register settings and fields.
	 *
	 * @return void
	 */
	public static function register_settings() {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();

		self::ensure_option_exists( $option_keys['client_id'], '' );
		self::ensure_option_exists( $option_keys['client_secret'], '' );
		self::ensure_option_exists( $option_keys['default_auth_strategy'], CBINT_Cloudbeds_Config::get_default_auth_strategy() );
		self::ensure_option_exists( $option_keys['api_base_url'], CBINT_Cloudbeds_Config::get_api_base_url() );
		self::ensure_option_exists( $option_keys['request_timeout'], CBINT_Cloudbeds_Config::get_request_timeout() );
		self::ensure_option_exists( $option_keys['debug_logging'], CBINT_Cloudbeds_Config::is_debug_logging_enabled() ? '1' : '0' );
		self::ensure_option_exists( $option_keys['log_retention_days'], CBINT_Cloudbeds_Config::get_log_retention_days() );

		register_setting( self::SETTINGS_GROUP, $option_keys['client_id'], [ __CLASS__, 'sanitize_client_id' ] );
		register_setting( self::SETTINGS_GROUP, $option_keys['client_secret'], [ __CLASS__, 'sanitize_client_secret' ] );
		register_setting( self::SETTINGS_GROUP, $option_keys['default_auth_strategy'], [ __CLASS__, 'sanitize_auth_strategy' ] );
		register_setting( self::SETTINGS_GROUP, $option_keys['api_base_url'], [ __CLASS__, 'sanitize_api_base_url' ] );
		register_setting( self::SETTINGS_GROUP, $option_keys['request_timeout'], [ __CLASS__, 'sanitize_request_timeout' ] );
		register_setting( self::SETTINGS_GROUP, $option_keys['debug_logging'], [ __CLASS__, 'sanitize_checkbox' ] );
		register_setting( self::SETTINGS_GROUP, $option_keys['log_retention_days'], [ __CLASS__, 'sanitize_log_retention_days' ] );

		add_settings_section(
			'cbint_cloudbeds_application_settings',
			__( 'Application Settings', 'elementor-cloudbeds-integration' ),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field(
			$option_keys['client_id'],
			__( 'Cloudbeds Client ID', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_client_id_field' ],
			self::PAGE_SLUG,
			'cbint_cloudbeds_application_settings'
		);

		add_settings_field(
			$option_keys['client_secret'],
			__( 'Cloudbeds Client Secret', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_client_secret_field' ],
			self::PAGE_SLUG,
			'cbint_cloudbeds_application_settings'
		);

		add_settings_field(
			'cbint_cloudbeds_redirect_uri',
			__( 'Redirect URI', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_redirect_uri_field' ],
			self::PAGE_SLUG,
			'cbint_cloudbeds_application_settings'
		);

		add_settings_field(
			$option_keys['default_auth_strategy'],
			__( 'Default Authentication Strategy', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_auth_strategy_field' ],
			self::PAGE_SLUG,
			'cbint_cloudbeds_application_settings'
		);

		add_settings_field(
			$option_keys['api_base_url'],
			__( 'Cloudbeds API Base URL', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_api_base_url_field' ],
			self::PAGE_SLUG,
			'cbint_cloudbeds_application_settings'
		);

		add_settings_field(
			$option_keys['request_timeout'],
			__( 'Request Timeout', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_request_timeout_field' ],
			self::PAGE_SLUG,
			'cbint_cloudbeds_application_settings'
		);

		add_settings_field(
			$option_keys['debug_logging'],
			__( 'Debug Logging', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_debug_logging_field' ],
			self::PAGE_SLUG,
			'cbint_cloudbeds_application_settings'
		);

		add_settings_field(
			$option_keys['log_retention_days'],
			__( 'Log Retention (days)', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_log_retention_field' ],
			self::PAGE_SLUG,
			'cbint_cloudbeds_application_settings'
		);
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Cloudbeds Integration', 'elementor-cloudbeds-integration' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::SETTINGS_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( __( 'Save Settings', 'elementor-cloudbeds-integration' ) );
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render client ID field.
	 *
	 * @return void
	 */
	public static function render_client_id_field() {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();
		$value       = get_option( $option_keys['client_id'], '' );

		self::render_secret_field(
			$option_keys['client_id'],
			__( 'Leave blank to keep the current Client ID.', 'elementor-cloudbeds-integration' ),
			(string) $value
		);
	}

	/**
	 * Render client secret field.
	 *
	 * @return void
	 */
	public static function render_client_secret_field() {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();
		$value       = get_option( $option_keys['client_secret'], '' );

		self::render_secret_field(
			$option_keys['client_secret'],
			__( 'Leave blank to keep the current Client Secret.', 'elementor-cloudbeds-integration' ),
			(string) $value
		);
	}

	/**
	 * Render redirect URI field.
	 *
	 * @return void
	 */
	public static function render_redirect_uri_field() {
		printf(
			'<input type="text" class="regular-text code" readonly value="%s">',
			esc_attr( CBINT_Cloudbeds_Config::get_callback_url() )
		);
		echo '<p class="description">' . esc_html__( 'This value is generated by the plugin and will be used for the Cloudbeds callback flow.', 'elementor-cloudbeds-integration' ) . '</p>';
	}

	/**
	 * Render auth strategy field.
	 *
	 * @return void
	 */
	public static function render_auth_strategy_field() {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();
		$value       = CBINT_Cloudbeds_Config::get_default_auth_strategy();
		$options     = [
			'partner_api_key' => __( 'Partner API Key', 'elementor-cloudbeds-integration' ),
			'oauth'           => __( 'OAuth', 'elementor-cloudbeds-integration' ),
			'legacy_x_api_key'=> __( 'Legacy X-API-KEY', 'elementor-cloudbeds-integration' ),
		];

		printf( '<select name="%s">', esc_attr( $option_keys['default_auth_strategy'] ) );

		foreach ( $options as $option_value => $label ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $option_value ),
				selected( $value, $option_value, false ),
				esc_html( $label )
			);
		}

		echo '</select>';
	}

	/**
	 * Render API base URL field.
	 *
	 * @return void
	 */
	public static function render_api_base_url_field() {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();

		printf(
			'<input type="url" class="regular-text code" name="%1$s" value="%2$s">',
			esc_attr( $option_keys['api_base_url'] ),
			esc_attr( CBINT_Cloudbeds_Config::get_api_base_url() )
		);
	}

	/**
	 * Render timeout field.
	 *
	 * @return void
	 */
	public static function render_request_timeout_field() {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();

		printf(
			'<input type="number" min="1" step="1" class="small-text" name="%1$s" value="%2$d"> <span>%3$s</span>',
			esc_attr( $option_keys['request_timeout'] ),
			(int) CBINT_Cloudbeds_Config::get_request_timeout(),
			esc_html__( 'seconds', 'elementor-cloudbeds-integration' )
		);
	}

	/**
	 * Render debug logging field.
	 *
	 * @return void
	 */
	public static function render_debug_logging_field() {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();

		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>',
			esc_attr( $option_keys['debug_logging'] ),
			checked( CBINT_Cloudbeds_Config::is_debug_logging_enabled(), true, false ),
			esc_html__( 'Enable sanitized Cloudbeds diagnostics logging.', 'elementor-cloudbeds-integration' )
		);
	}

	/**
	 * Render log retention field.
	 *
	 * @return void
	 */
	public static function render_log_retention_field() {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();

		printf(
			'<input type="number" min="1" step="1" class="small-text" name="%1$s" value="%2$d"> <span>%3$s</span>',
			esc_attr( $option_keys['log_retention_days'] ),
			(int) CBINT_Cloudbeds_Config::get_log_retention_days(),
			esc_html__( 'days', 'elementor-cloudbeds-integration' )
		);
	}

	/**
	 * Sanitize client ID while preserving the old value when left blank.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_client_id( $value ) {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();
		return self::sanitize_secret_setting( $option_keys['client_id'], $value );
	}

	/**
	 * Sanitize client secret while preserving the old value when left blank.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_client_secret( $value ) {
		$option_keys = CBINT_Cloudbeds_Config::get_option_keys();
		return self::sanitize_secret_setting( $option_keys['client_secret'], $value );
	}

	/**
	 * Sanitize auth strategy.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_auth_strategy( $value ) {
		$value = sanitize_key( (string) $value );

		if ( ! in_array( $value, [ 'partner_api_key', 'oauth', 'legacy_x_api_key' ], true ) ) {
			return CBINT_Cloudbeds_Config::get_default_auth_strategy();
		}

		return $value;
	}

	/**
	 * Sanitize API base URL.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_api_base_url( $value ) {
		$value = esc_url_raw( trim( (string) $value ) );

		if ( '' === $value ) {
			return (string) CBINT_Cloudbeds_Config::get_default( 'api_base_url', 'https://api.cloudbeds.com/api/v1.3' );
		}

		return untrailingslashit( $value );
	}

	/**
	 * Sanitize timeout.
	 *
	 * @param mixed $value Submitted value.
	 * @return int
	 */
	public static function sanitize_request_timeout( $value ) {
		return max( 1, (int) $value );
	}

	/**
	 * Sanitize checkbox input.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_checkbox( $value ) {
		return ! empty( $value ) ? '1' : '0';
	}

	/**
	 * Sanitize log retention.
	 *
	 * @param mixed $value Submitted value.
	 * @return int
	 */
	public static function sanitize_log_retention_days( $value ) {
		return max( 1, (int) $value );
	}

	/**
	 * Render a password-style settings input while masking stored values.
	 *
	 * @param string $field_name Option name.
	 * @param string $description Field description.
	 * @param string $current_value Stored value.
	 * @return void
	 */
	protected static function render_secret_field( $field_name, $description, $current_value ) {
		printf(
			'<input type="password" class="regular-text" name="%1$s" value="" autocomplete="new-password">',
			esc_attr( $field_name )
		);
		echo '<p class="description">' . esc_html( $description ) . '</p>';

		if ( '' !== $current_value ) {
			echo '<p class="description">' . esc_html( sprintf( __( 'Current value: %s', 'elementor-cloudbeds-integration' ), self::mask_secret( $current_value ) ) ) . '</p>';
		}
	}

	/**
	 * Preserve a secret option when the submitted value is blank.
	 *
	 * @param string $option_name Option name.
	 * @param mixed  $value Submitted value.
	 * @return string
	 */
	protected static function sanitize_secret_setting( $option_name, $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return sanitize_text_field( (string) get_option( $option_name, '' ) );
		}

		return sanitize_text_field( $value );
	}

	/**
	 * Ensure an option exists and is created with autoload disabled where possible.
	 *
	 * @param string $option_name Option name.
	 * @param mixed  $default_value Default value.
	 * @return void
	 */
	protected static function ensure_option_exists( $option_name, $default_value ) {
		if ( '' === $option_name || ! function_exists( 'add_option' ) || ! function_exists( 'get_option' ) ) {
			return;
		}

		if ( false === get_option( $option_name, false ) ) {
			add_option( $option_name, $default_value, '', 'no' );
		}
	}

	/**
	 * Mask a secret value for admin display.
	 *
	 * @param string $value Secret value.
	 * @return string
	 */
	protected static function mask_secret( $value ) {
		$value  = (string) $value;
		$length = strlen( $value );

		if ( $length <= 4 ) {
			return str_repeat( '*', max( 4, $length ) );
		}

		return substr( $value, 0, 4 ) . str_repeat( '*', max( 4, $length - 8 ) ) . substr( $value, -4 );
	}
}
