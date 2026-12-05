<?php
/**
 * Settings: defaults, saving rules (capability and sanitising) and reading.
 *
 * @package DevLab_Cookiemark
 */

defined( 'ABSPATH' ) || exit;

/**
 * Owns the single option the plugin stores.
 *
 * Every value is cleaned twice: when it is saved (Settings API callback) and
 * when it is read, because the option can also be written by WP-CLI or a
 * database tool that never goes through the callback.
 */
class DevLab_LGPD_Settings {

	/**
	 * Name of the option that holds all settings.
	 */
	const OPTION = 'devlab_lgpd_settings';

	/**
	 * Settings API option group.
	 */
	const GROUP = 'devlab_lgpd_group';

	/**
	 * Name of the cookie set in the visitor's browser when the notice is accepted.
	 */
	const COOKIE_NAME = 'devlab_lgpd_accepted';

	/**
	 * How long the "accepted" cookie lasts, in days.
	 */
	const COOKIE_DAYS = 180;

	/**
	 * Maximum length of the notice text, in characters.
	 */
	const TEXT_MAX = 1000;

	/**
	 * Maximum length of the button label, in characters.
	 */
	const BUTTON_MAX = 40;

	/**
	 * Registers the setting with the Settings API.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	/**
	 * Registers the option. Saving goes through options.php, which checks the
	 * nonce of the settings form and the manage_options capability.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Default values.
	 *
	 * The two text fields are empty on purpose: empty means "use the default
	 * text in the current site language" (see default_text()). Keeping the
	 * translated sentence out of the database lets the notice follow the site
	 * language if it changes.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'      => 1,
			'text'         => '',
			'button_text'  => '',
			'privacy_url'  => '',
			'position'     => 'bottom',
			'color_bg'     => '#111827',
			'color_text'   => '#f9fafb',
			'color_button' => '#60a5fa',
		);
	}

	/**
	 * Default notice text, in the site language.
	 *
	 * @return string
	 */
	public static function default_text() {
		return __( 'We use cookies to improve your experience on this site. By continuing to browse, you agree to their use.', 'devlab-cookiemark' );
	}

	/**
	 * Default label of the accept button, in the site language.
	 *
	 * @return string
	 */
	public static function default_button_text() {
		return __( 'Accept', 'devlab-cookiemark' );
	}

	/**
	 * The only HTML the notice text may contain.
	 *
	 * @return array Allowed tags and attributes, in wp_kses() format.
	 */
	public static function allowed_html() {
		return array(
			'a'      => array(
				'href'   => true,
				'title'  => true,
				'target' => true,
				'rel'    => true,
			),
			'strong' => array(),
			'em'     => array(),
		);
	}

	/**
	 * Makes every link that opens in a new tab carry rel="noopener".
	 *
	 * Expects HTML that already went through wp_kses(), where attributes are
	 * always double-quoted. WordPress' own helper for this is deprecated.
	 *
	 * @param string $html Clean HTML.
	 * @return string
	 */
	public static function add_noopener( $html ) {
		return preg_replace_callback(
			'#<a\s[^>]*>#i',
			static function ( $found ) {
				$tag = $found[0];

				if ( ! preg_match( '#\starget\s*=#i', $tag ) ) {
					return $tag;
				}

				if ( preg_match( '#\srel\s*=\s*"([^"]*)"#i', $tag, $rel ) ) {
					if ( preg_match( '#(^|\s)noopener(\s|$)#i', $rel[1] ) ) {
						return $tag;
					}

					return str_replace( $rel[0], ' rel="' . trim( $rel[1] . ' noopener' ) . '"', $tag );
				}

				return substr( $tag, 0, -1 ) . ' rel="noopener">';
			},
			(string) $html
		);
	}

	/**
	 * Whether the master switch is on. Cheap: reads the autoloaded option only
	 * and calls no translation function, so it is safe before init.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$stored = get_option( self::OPTION );

		if ( is_array( $stored ) && isset( $stored['enabled'] ) ) {
			return ! empty( $stored['enabled'] );
		}

		return (bool) self::defaults()['enabled'];
	}

	/**
	 * Returns the settings ready to use: cleaned, with empty text fields
	 * replaced by the default text in the site language, and with the
	 * automatic colour of the button label. Call it after init.
	 *
	 * @return array
	 */
	public static function get() {
		$stored = get_option( self::OPTION );
		$errors = array();
		$values = self::clean( is_array( $stored ) ? $stored : array(), $errors );

		if ( '' === $values['text'] ) {
			$values['text'] = self::default_text();
		}

		if ( '' === $values['button_text'] ) {
			$values['button_text'] = self::default_button_text();
		}

		$values['color_button_text'] = self::readable_text_color( $values['color_button'] );

		return $values;
	}

	/**
	 * Settings API callback: cleans what the form posted.
	 *
	 * The Settings API (options.php) has already unslashed the posted values.
	 *
	 * @param mixed $input Raw value of the option.
	 * @return array Value to store.
	 */
	public function sanitize( $input ) {
		$errors = array();
		$values = self::clean( is_array( $input ) ? $input : array(), $errors );

		foreach ( $errors as $code => $message ) {
			add_settings_error( self::OPTION, $code, $message, 'error' );
		}

		return $values;
	}

	/**
	 * Cleans a settings array. Missing keys take their default; invalid values
	 * fall back to the default and, when the user typed something, are
	 * reported in $errors.
	 *
	 * @param array $input  Raw settings.
	 * @param array $errors Filled with error code => message pairs.
	 * @return array Clean settings; the text fields may be empty (= default text).
	 */
	private static function clean( array $input, array &$errors ) {
		$defaults = self::defaults();
		$input    = array_merge( $defaults, $input );
		$clean    = array();

		$clean['enabled'] = empty( $input['enabled'] ) ? 0 : 1;
		$clean['text']    = self::clean_text( $input['text'] );

		$button = is_string( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : '';
		$button = mb_substr( $button, 0, self::BUTTON_MAX );

		// Unchanged default label: store nothing so it keeps following the site language.
		$clean['button_text'] = ( '' !== $button && self::default_button_text() === $button ) ? '' : $button;

		$clean['privacy_url'] = self::clean_url( $input['privacy_url'], $errors );

		$clean['position'] = ( 'top' === $input['position'] ) ? 'top' : 'bottom';

		foreach ( array( 'color_bg', 'color_text', 'color_button' ) as $key ) {
			$clean[ $key ] = self::clean_color( $input[ $key ], $key, $errors );
		}

		return $clean;
	}

	/**
	 * Cleans the notice text: only <a>, <strong> and <em> survive, line breaks
	 * become spaces and the length is capped.
	 *
	 * @param mixed $text Raw text.
	 * @return string Clean HTML, or an empty string when it equals the default text.
	 */
	private static function clean_text( $text ) {
		if ( ! is_string( $text ) ) {
			return '';
		}

		$text = mb_substr( $text, 0, self::TEXT_MAX );

		// wp_kses() drops the tags but keeps their content; for scripts and styles that
		// would leave code as visible text, so remove the whole element first.
		$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text );
		$text = wp_kses( (string) $text, self::allowed_html() );
		$text = force_balance_tags( $text );
		$text = self::add_noopener( $text );
		$text = trim( preg_replace( '/\s+/', ' ', $text ) );

		// Unchanged default text: store nothing so it keeps following the site language.
		if ( '' !== $text && self::default_text() === $text ) {
			return '';
		}

		return $text;
	}

	/**
	 * Cleans the optional privacy policy link. Only http(s) addresses and
	 * paths on this site (starting with a single slash) are accepted.
	 *
	 * @param mixed $url    Raw URL.
	 * @param array $errors Filled with error code => message pairs.
	 * @return string Clean URL, or an empty string.
	 */
	private static function clean_url( $url, array &$errors ) {
		$url = is_string( $url ) ? trim( $url ) : '';

		if ( '' === $url ) {
			return '';
		}

		if ( ! preg_match( '#^(https?://|/(?!/))#i', $url ) ) {
			$errors['devlab_lgpd_url'] = __( 'The privacy policy link must start with http://, https:// or a single slash (/). It was not saved.', 'devlab-cookiemark' );
			return '';
		}

		return esc_url_raw( $url, array( 'http', 'https' ) );
	}

	/**
	 * Cleans one colour.
	 *
	 * @param mixed  $color  Raw colour.
	 * @param string $key    Setting key (color_bg, color_text or color_button).
	 * @param array  $errors Filled with error code => message pairs.
	 * @return string Hex colour; the default one when the value is invalid.
	 */
	private static function clean_color( $color, $key, array &$errors ) {
		$color = is_string( $color ) ? trim( $color ) : '';
		$hex   = sanitize_hex_color( $color );

		if ( $hex ) {
			return strtolower( $hex );
		}

		if ( '' !== $color ) {
			$labels = array(
				'color_bg'     => __( 'Background color', 'devlab-cookiemark' ),
				'color_text'   => __( 'Text color', 'devlab-cookiemark' ),
				'color_button' => __( 'Button color', 'devlab-cookiemark' ),
			);

			$errors[ 'devlab_lgpd_' . $key ] = sprintf(
				/* translators: %s: name of a color field, for example "Background color". */
				__( '%s is not a valid hex color, so the default color was used.', 'devlab-cookiemark' ),
				$labels[ $key ]
			);
		}

		$defaults = self::defaults();

		return $defaults[ $key ];
	}

	/**
	 * Relative luminance of a hex colour, as defined by WCAG 2.
	 *
	 * @param string $hex Colour like #abc or #aabbcc.
	 * @return float Value between 0 (black) and 1 (white).
	 */
	public static function luminance( $hex ) {
		$hex = ltrim( (string) $hex, '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return 0.0;
		}

		$sum     = 0.0;
		$weights = array( 0.2126, 0.7152, 0.0722 );

		foreach ( $weights as $index => $weight ) {
			$channel = hexdec( substr( $hex, $index * 2, 2 ) ) / 255;
			$channel = ( $channel <= 0.03928 ) ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
			$sum    += $weight * $channel;
		}

		return $sum;
	}

	/**
	 * Contrast ratio between two hex colours (1 to 21).
	 *
	 * @param string $first  Hex colour.
	 * @param string $second Hex colour.
	 * @return float
	 */
	public static function contrast_ratio( $first, $second ) {
		$a = self::luminance( $first );
		$b = self::luminance( $second );

		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

	/**
	 * Picks white or near-black text, whichever reads better on a background.
	 * Used for the button label, so any button colour stays legible.
	 *
	 * @param string $background Hex colour of the button.
	 * @return string Hex colour of the label.
	 */
	public static function readable_text_color( $background ) {
		$light = '#ffffff';
		$dark  = '#111827';

		return ( self::contrast_ratio( $background, $light ) >= self::contrast_ratio( $background, $dark ) ) ? $light : $dark;
	}
}
