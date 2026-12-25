<?php
/**
 * Live Elementor control schema and setting validation for agent abilities.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes writable widget controls and validates agent-supplied settings.
 *
 * The first release writes a documented subset of Elementor control types.
 * Controls outside that subset, and sensitive controls, are omitted.
 *
 * @since 3.0.14
 */
class Agent_Widget_Schema {

	const MAX_SCHEMA_CONTROLS = 250;
	const MAX_REPEATER_ITEMS  = 40;
	const MAX_STRING_LENGTH   = 20000;
	const MAX_OPTIONS         = 80;
	const MAX_CHOICE_ITEMS    = 40;
	const MAX_PAYLOAD_BYTES   = 100000;
	const MAX_SHORT_STRING    = 500;

	/**
	 * Control types an agent may write in this release.
	 *
	 * @return string[]
	 */
	public static function writable_types() {
		return array(
			'text',
			'textarea',
			'wysiwyg',
			'number',
			'slider',
			'switcher',
			'select',
			'select2',
			'choose',
			'color',
			'url',
			'media',
			'icons',
			'repeater',
			'date_time',
		);
	}

	/**
	 * Whether a control type is writable.
	 *
	 * @param string $type Control type.
	 * @return bool
	 */
	public static function is_writable_type( $type ) {
		return in_array( (string) $type, self::writable_types(), true );
	}

	/**
	 * Describe a widget's own controls. Common Elementor controls are excluded.
	 *
	 * @param object $widget Elementor widget instance.
	 * @return array<int,array<string,mixed>>
	 */
	public static function describe_widget( $widget ) {
		$controls = self::widget_controls( $widget );
		$out      = array();

		foreach ( $controls as $name => $control ) {
			if ( count( $out ) >= self::MAX_SCHEMA_CONTROLS ) {
				break;
			}
			$described = self::describe_control( (string) $name, $control );
			if ( null !== $described ) {
				$out[] = $described;
			}
		}

		return $out;
	}

	/**
	 * Map of writable control name => described control.
	 *
	 * @param object $widget Elementor widget instance.
	 * @return array<string,array<string,mixed>>
	 */
	public static function writable_map( $widget ) {
		$map = array();
		foreach ( self::describe_widget( $widget ) as $control ) {
			if ( ! empty( $control['name'] ) ) {
				$map[ (string) $control['name'] ] = $control;
			}
		}
		return $map;
	}

	/**
	 * Validate settings against the writable schema. Unknown keys fail.
	 *
	 * @param array<string,mixed>               $settings Incoming settings.
	 * @param array<string,array<string,mixed>> $schema   Writable control map.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function validate_settings( array $settings, array $schema ) {
		$encoded = wp_json_encode( $settings );
		if ( ! is_string( $encoded ) || strlen( $encoded ) > self::MAX_PAYLOAD_BYTES ) {
			return new \WP_Error(
				'landtech_extras_ability_invalid_value',
				__( 'Settings payload is too large.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		$clean = array();

		foreach ( $settings as $key => $value ) {
			$name = (string) $key;
			if ( ! isset( $schema[ $name ] ) ) {
				return new \WP_Error(
					'landtech_extras_ability_unknown_control',
					sprintf(
						/* translators: %s: control name. */
						__( 'Unknown or unsupported control: %s', 'landtech-extras-for-elementor' ),
						$name
					),
					array( 'status' => 400 )
				);
			}

			$validated = self::validate_value( $value, $schema[ $name ] );
			if ( is_wp_error( $validated ) ) {
				return $validated;
			}
			$clean[ $name ] = $validated;
		}

		return $clean;
	}

	/**
	 * Remove secret-looking keys and credential URLs from settings returned to an agent.
	 *
	 * @param mixed               $value    Settings value.
	 * @param array<string,mixed> $controls Optional control definitions keyed by name.
	 * @return mixed
	 */
	public static function redact_settings( $value, array $controls = array() ) {
		if ( ! is_array( $value ) ) {
			if ( is_string( $value ) && self::url_contains_secret( $value ) ) {
				return '';
			}
			return $value;
		}

		$out = array();
		foreach ( $value as $key => $item ) {
			$control = ( is_string( $key ) && isset( $controls[ $key ] ) && is_array( $controls[ $key ] ) ) ? $controls[ $key ] : array();
			if ( is_string( $key ) && self::is_sensitive_control( $key, $control ) ) {
				$out[ $key ] = '';
				continue;
			}
			if ( is_string( $item ) && self::url_contains_secret( $item ) ) {
				$out[ $key ] = '';
				continue;
			}
			if ( is_array( $item ) && isset( $item['url'] ) && is_string( $item['url'] ) && self::url_contains_secret( $item['url'] ) ) {
				$item['url'] = '';
			}
			$child_controls = array();
			if ( isset( $control['fields'] ) && is_array( $control['fields'] ) ) {
				foreach ( $control['fields'] as $field_name => $field ) {
					$child_name = is_array( $field ) && isset( $field['name'] ) ? (string) $field['name'] : (string) $field_name;
					if ( is_array( $field ) ) {
						$child_controls[ $child_name ] = $field;
					}
				}
			}
			$out[ $key ] = self::redact_settings( $item, $child_controls );
		}

		return $out;
	}

	/**
	 * Redact a widget's stored settings using that widget's control definitions.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @param object              $widget   Widget instance.
	 * @return array<string,mixed>
	 */
	public static function redact_widget_settings( array $settings, $widget ) {
		$redacted = self::redact_settings( $settings, self::widget_controls( $widget ) );
		return is_array( $redacted ) ? $redacted : array();
	}

	/**
	 * Whether a control name or URL should stay out of agent reads and writes.
	 *
	 * @param string               $key     Control or setting name.
	 * @param array<string,mixed>  $control Optional control definition.
	 * @return bool
	 */
	public static function is_sensitive_control( $key, $control = array() ) {
		$key = (string) $key;
		if ( '' === $key ) {
			return false;
		}

		$sensitive = (bool) preg_match(
			'/(^|[_-])(api[_-]?key|secret|token|password|passwd|credential|license[_-]?key|access[_-]?key|private[_-]?key|webhook|endpoint)([_-]|$)/i',
			$key
		) || (bool) preg_match( '/(^|[_-])(key|auth)$/i', $key );

		if ( ! $sensitive && is_array( $control ) ) {
			$type  = isset( $control['type'] ) ? (string) $control['type'] : '';
			$label = isset( $control['label'] ) ? (string) $control['label'] : '';
			if ( in_array( $type, array( 'url', 'text', 'textarea' ), true ) && preg_match( '/webhook|endpoint/i', $label ) ) {
				$sensitive = true;
			}
		}

		/**
		 * Filter whether an agent may read or write a widget control.
		 *
		 * @since 3.0.14
		 *
		 * @param bool                $sensitive Whether the control is treated as sensitive.
		 * @param string              $key       Control name.
		 * @param array<string,mixed> $control   Control definition.
		 */
		return (bool) apply_filters( 'landtech_extras/agent_abilities/sensitive_control', $sensitive, $key, is_array( $control ) ? $control : array() );
	}

	/**
	 * Widget controls without Elementor common controls.
	 *
	 * @param object $widget Widget.
	 * @return array<string,mixed>
	 */
	public static function widget_controls( $widget ) {
		if ( ! is_object( $widget ) ) {
			return array();
		}

		if ( is_callable( array( $widget, 'get_stack' ) ) ) {
			$stack = $widget->get_stack( false );
			if ( is_array( $stack ) && isset( $stack['controls'] ) && is_array( $stack['controls'] ) ) {
				return $stack['controls'];
			}
		}

		if ( is_callable( array( $widget, 'get_controls' ) ) ) {
			$controls = $widget->get_controls();
			return is_array( $controls ) ? $controls : array();
		}

		return array();
	}

	/**
	 * @param string $name    Control name.
	 * @param mixed  $control Control definition.
	 * @return array<string,mixed>|null
	 */
	private static function describe_control( $name, $control ) {
		if ( ! is_array( $control ) ) {
			return null;
		}

		$type = isset( $control['type'] ) ? (string) $control['type'] : '';
		if ( '' === $name || ! self::is_writable_type( $type ) ) {
			return null;
		}

		if ( self::is_sensitive_control( $name, $control ) ) {
			return null;
		}

		$described = array(
			'name'    => $name,
			'type'    => $type,
			'label'   => isset( $control['label'] ) ? self::plain_text( $control['label'] ) : '',
			'default' => self::serialisable_default( isset( $control['default'] ) ? $control['default'] : null ),
		);

		foreach ( array( 'min', 'max', 'step' ) as $bound ) {
			if ( isset( $control[ $bound ] ) && is_numeric( $control[ $bound ] ) ) {
				$described[ $bound ] = 0 + $control[ $bound ];
			}
		}

		if ( ! empty( $control['multiple'] ) ) {
			$described['multiple'] = true;
		}

		if ( isset( $control['size_units'] ) && is_array( $control['size_units'] ) ) {
			$described['size_units'] = array_values( array_map( 'strval', $control['size_units'] ) );
		}

		if ( isset( $control['range'] ) && is_array( $control['range'] ) ) {
			$described['range'] = self::serialisable_default( $control['range'] );
		}

		if ( isset( $control['options'] ) && is_array( $control['options'] ) ) {
			$options = self::describe_options( $control['options'] );
			if ( empty( $options ) ) {
				return null;
			}
			$described['options'] = $options;
		} elseif ( in_array( $type, array( 'select', 'select2', 'choose' ), true ) ) {
			return null;
		}

		if ( 'repeater' === $type ) {
			$fields = array();
			$raw    = isset( $control['fields'] ) && is_array( $control['fields'] ) ? $control['fields'] : array();
			foreach ( $raw as $field_name => $field ) {
				$child_name = is_array( $field ) && isset( $field['name'] ) ? (string) $field['name'] : (string) $field_name;
				$child      = self::describe_control( $child_name, $field );
				if ( null !== $child ) {
					$fields[] = $child;
				}
			}
			$described['fields'] = $fields;
		}

		if ( ! empty( $control['condition'] ) && is_array( $control['condition'] ) ) {
			$described['condition'] = self::serialisable_default( $control['condition'] );
		}

		return $described;
	}

	/**
	 * @param mixed               $value   Incoming value.
	 * @param array<string,mixed> $control Described control.
	 * @return mixed|\WP_Error
	 */
	private static function validate_value( $value, array $control ) {
		$type = isset( $control['type'] ) ? (string) $control['type'] : '';
		$name = isset( $control['name'] ) ? (string) $control['name'] : '';

		switch ( $type ) {
			case 'text':
			case 'date_time':
			case 'color':
				return self::validate_string( $value, $name, self::MAX_SHORT_STRING, false );

			case 'textarea':
				return self::validate_string( $value, $name, self::MAX_STRING_LENGTH, true );

			case 'wysiwyg':
				if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
					return self::invalid_value( $name );
				}
				$html = wp_kses_post( (string) $value );
				if ( strlen( $html ) > self::MAX_STRING_LENGTH ) {
					return self::invalid_value( $name );
				}
				return $html;

			case 'number':
				return self::validate_number( $value, $control );

			case 'switcher':
				if ( true === $value || 'yes' === $value || 1 === $value || '1' === $value ) {
					return 'yes';
				}
				if ( false === $value || '' === $value || 'no' === $value || 0 === $value || '0' === $value ) {
					return '';
				}
				return self::invalid_value( $name );

			case 'select':
			case 'select2':
			case 'choose':
				return self::validate_choice( $value, $control );

			case 'slider':
				return self::validate_slider( $value, $control );

			case 'url':
				return self::validate_url( $value, $name );

			case 'media':
				return self::validate_media( $value, $name );

			case 'icons':
				return self::validate_icons( $value, $name );

			case 'repeater':
				return self::validate_repeater( $value, $control );

			default:
				return self::invalid_value( $name );
		}
	}

	/**
	 * @param mixed  $value     Value.
	 * @param string $name      Control name.
	 * @param int    $max       Max length.
	 * @param bool   $multiline Whether newlines are allowed.
	 * @return string|\WP_Error
	 */
	private static function validate_string( $value, $name, $max, $multiline ) {
		if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
			return self::invalid_value( $name );
		}
		$string = $multiline ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
		if ( strlen( $string ) > $max ) {
			return self::invalid_value( $name );
		}
		return $string;
	}

	/**
	 * @param mixed               $value   Value.
	 * @param array<string,mixed> $control Control.
	 * @return int|float|\WP_Error
	 */
	private static function validate_number( $value, array $control ) {
		$name = isset( $control['name'] ) ? (string) $control['name'] : '';
		if ( ! is_numeric( $value ) || is_array( $value ) ) {
			return self::invalid_value( $name );
		}

		$number = 0 + $value;
		if ( isset( $control['min'] ) && $number < $control['min'] ) {
			return self::invalid_value( $name );
		}
		if ( isset( $control['max'] ) && $number > $control['max'] ) {
			return self::invalid_value( $name );
		}
		if ( isset( $control['step'] ) && is_numeric( $control['step'] ) && (float) $control['step'] > 0 ) {
			$step = (float) $control['step'];
			$base = isset( $control['min'] ) ? (float) $control['min'] : 0.0;
			$off  = ( (float) $number - $base ) / $step;
			if ( abs( $off - round( $off ) ) > 0.0001 ) {
				return self::invalid_value( $name );
			}
		}

		return $number;
	}

	/**
	 * @param mixed               $value   Value.
	 * @param array<string,mixed> $control Control.
	 * @return mixed|\WP_Error
	 */
	private static function validate_choice( $value, array $control ) {
		$name    = isset( $control['name'] ) ? (string) $control['name'] : '';
		$type    = isset( $control['type'] ) ? (string) $control['type'] : '';
		$options = isset( $control['options'] ) && is_array( $control['options'] ) ? $control['options'] : array();
		$allowed = array_map( 'strval', array_keys( $options ) );
		$multi   = ( 'select2' === $type && ! empty( $control['multiple'] ) );

		if ( empty( $allowed ) ) {
			return self::invalid_value( $name );
		}

		if ( is_array( $value ) ) {
			if ( ! $multi ) {
				return self::invalid_value( $name );
			}
			if ( count( $value ) > self::MAX_CHOICE_ITEMS ) {
				return self::invalid_value( $name );
			}
			$clean = array();
			foreach ( $value as $item ) {
				if ( ! is_string( $item ) && ! is_numeric( $item ) ) {
					return self::invalid_value( $name );
				}
				$item = (string) $item;
				if ( ! in_array( $item, $allowed, true ) ) {
					return self::invalid_value( $name );
				}
				$clean[] = sanitize_text_field( $item );
			}
			return $clean;
		}

		if ( $multi ) {
			return self::invalid_value( $name );
		}

		if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
			return self::invalid_value( $name );
		}

		$value = (string) $value;
		if ( ! in_array( $value, $allowed, true ) ) {
			return self::invalid_value( $name );
		}

		return sanitize_text_field( $value );
	}

	/**
	 * @param mixed               $value   Value.
	 * @param array<string,mixed> $control Control.
	 * @return array<string,mixed>|\WP_Error
	 */
	private static function validate_slider( $value, array $control ) {
		$name  = isset( $control['name'] ) ? (string) $control['name'] : '';
		$units = isset( $control['size_units'] ) && is_array( $control['size_units'] ) && ! empty( $control['size_units'] )
			? array_map( 'strval', $control['size_units'] )
			: array( 'px', 'em', 'rem', '%', 'vh', 'vw', 'deg' );

		if ( is_numeric( $value ) ) {
			$size = 0 + $value;
			$unit = isset( $units[0] ) ? (string) $units[0] : 'px';
		} elseif ( is_array( $value ) && isset( $value['size'] ) && is_numeric( $value['size'] ) ) {
			$size = 0 + $value['size'];
			$unit = isset( $value['unit'] ) ? sanitize_text_field( (string) $value['unit'] ) : ( isset( $units[0] ) ? (string) $units[0] : 'px' );
		} else {
			return self::invalid_value( $name );
		}

		if ( ! in_array( $unit, $units, true ) ) {
			return self::invalid_value( $name );
		}

		$range = array();
		if ( isset( $control['range'][ $unit ] ) && is_array( $control['range'][ $unit ] ) ) {
			$range = $control['range'][ $unit ];
		}
		$min = isset( $range['min'] ) ? $range['min'] : ( isset( $control['min'] ) ? $control['min'] : null );
		$max = isset( $range['max'] ) ? $range['max'] : ( isset( $control['max'] ) ? $control['max'] : null );
		if ( null !== $min && is_numeric( $min ) && $size < $min ) {
			return self::invalid_value( $name );
		}
		if ( null !== $max && is_numeric( $max ) && $size > $max ) {
			return self::invalid_value( $name );
		}

		$step = isset( $range['step'] ) ? $range['step'] : ( isset( $control['step'] ) ? $control['step'] : null );
		if ( null !== $step && is_numeric( $step ) && (float) $step > 0 ) {
			$base = ( null !== $min && is_numeric( $min ) ) ? (float) $min : 0.0;
			$off  = ( (float) $size - $base ) / (float) $step;
			if ( abs( $off - round( $off ) ) > 0.0001 ) {
				return self::invalid_value( $name );
			}
		}

		return array(
			'size' => $size,
			'unit' => $unit,
		);
	}

	/**
	 * @param mixed  $value Value.
	 * @param string $name  Control name.
	 * @return array<string,mixed>|\WP_Error
	 */
	private static function validate_url( $value, $name ) {
		$url         = '';
		$is_external = false;
		$nofollow    = false;

		if ( is_string( $value ) ) {
			$url = $value;
		} elseif ( is_array( $value ) ) {
			$url         = isset( $value['url'] ) ? (string) $value['url'] : '';
			$is_external = ! empty( $value['is_external'] );
			$nofollow    = ! empty( $value['nofollow'] );
		} else {
			return self::invalid_value( $name );
		}

		if ( strlen( $url ) > self::MAX_SHORT_STRING ) {
			return self::invalid_value( $name );
		}

		$safe = self::safe_url( $url );
		if ( '' !== $url && '' === $safe ) {
			return self::invalid_value( $name );
		}
		if ( self::url_contains_secret( $safe ) ) {
			return self::invalid_value( $name );
		}

		return array(
			'url'         => $safe,
			'is_external' => (bool) $is_external,
			'nofollow'    => (bool) $nofollow,
		);
	}

	/**
	 * @param mixed  $value Value.
	 * @param string $name  Control name.
	 * @return array<string,mixed>|\WP_Error
	 */
	private static function validate_media( $value, $name ) {
		if ( ! is_array( $value ) ) {
			return self::invalid_value( $name );
		}

		$id  = isset( $value['id'] ) ? absint( $value['id'] ) : 0;
		$url = isset( $value['url'] ) ? (string) $value['url'] : '';
		if ( strlen( $url ) > self::MAX_SHORT_STRING ) {
			return self::invalid_value( $name );
		}
		$safe = self::safe_url( $url );

		if ( '' !== $url && '' === $safe ) {
			return self::invalid_value( $name );
		}
		if ( self::url_contains_secret( $safe ) ) {
			return self::invalid_value( $name );
		}

		return array(
			'id'  => $id,
			'url' => $safe,
		);
	}

	/**
	 * @param mixed  $value Value.
	 * @param string $name  Control name.
	 * @return array<string,mixed>|\WP_Error
	 */
	private static function validate_icons( $value, $name ) {
		if ( ! is_array( $value ) ) {
			return self::invalid_value( $name );
		}

		$library = isset( $value['library'] ) ? sanitize_key( (string) $value['library'] ) : '';
		$icon    = isset( $value['value'] ) ? $value['value'] : '';

		if ( is_array( $icon ) || 'svg' === $library ) {
			$media = self::validate_media( is_array( $icon ) ? $icon : $value, $name );
			if ( is_wp_error( $media ) ) {
				return $media;
			}
			return array(
				'value'   => array(
					'id'  => $media['id'],
					'url' => $media['url'],
				),
				'library' => '' !== $library ? $library : 'svg',
			);
		}

		$icon = sanitize_text_field( (string) $icon );
		if ( strlen( $icon ) > self::MAX_SHORT_STRING ) {
			return self::invalid_value( $name );
		}

		return array(
			'value'   => $icon,
			'library' => $library,
		);
	}

	/**
	 * @param mixed               $value   Value.
	 * @param array<string,mixed> $control Control.
	 * @return array<int,array<string,mixed>>|\WP_Error
	 */
	private static function validate_repeater( $value, array $control ) {
		$name = isset( $control['name'] ) ? (string) $control['name'] : '';
		if ( ! is_array( $value ) ) {
			return self::invalid_value( $name );
		}
		if ( count( $value ) > self::MAX_REPEATER_ITEMS ) {
			return new \WP_Error(
				'landtech_extras_ability_repeater_limit',
				__( 'Repeater has too many items.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		$fields = array();
		if ( isset( $control['fields'] ) && is_array( $control['fields'] ) ) {
			foreach ( $control['fields'] as $field ) {
				if ( is_array( $field ) && ! empty( $field['name'] ) ) {
					$fields[ (string) $field['name'] ] = $field;
				}
			}
		}

		$clean = array();
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				return self::invalid_value( $name );
			}
			$validated = self::validate_settings( $row, $fields );
			if ( is_wp_error( $validated ) ) {
				return $validated;
			}
			$clean[] = $validated;
		}

		return $clean;
	}

	/**
	 * @param array<mixed> $options Options.
	 * @return array<string,string>
	 */
	private static function describe_options( array $options ) {
		$out   = array();
		$count = 0;
		foreach ( $options as $key => $label ) {
			if ( $count >= self::MAX_OPTIONS ) {
				break;
			}
			if ( is_array( $label ) ) {
				if ( ! isset( $label['title'] ) || ! is_scalar( $label['title'] ) ) {
					continue;
				}
				$label = $label['title'];
			}
			if ( ! is_scalar( $label ) && null !== $label ) {
				continue;
			}
			$out[ (string) $key ] = self::plain_text( $label );
			++$count;
		}
		return $out;
	}

	/**
	 * @param mixed $value Default value.
	 * @return mixed
	 */
	private static function serialisable_default( $value ) {
		if ( is_scalar( $value ) || null === $value ) {
			return $value;
		}
		if ( ! is_array( $value ) ) {
			return null;
		}

		$out = array();
		foreach ( $value as $key => $item ) {
			if ( is_scalar( $item ) || null === $item ) {
				$out[ $key ] = $item;
			} elseif ( is_array( $item ) ) {
				$out[ $key ] = self::serialisable_default( $item );
			}
		}
		return $out;
	}

	/**
	 * @param mixed $text Text.
	 * @return string
	 */
	private static function plain_text( $text ) {
		return sanitize_text_field( wp_strip_all_tags( (string) $text ) );
	}

	/**
	 * Whether a URL query string carries a credential.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private static function url_contains_secret( $url ) {
		$url = (string) $url;
		if ( '' === $url ) {
			return false;
		}

		$user = wp_parse_url( $url, PHP_URL_USER );
		$pass = wp_parse_url( $url, PHP_URL_PASS );
		if ( ( is_string( $user ) && '' !== $user ) || ( is_string( $pass ) && '' !== $pass ) ) {
			return true;
		}

		if ( false === strpos( $url, '?' ) ) {
			return false;
		}

		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		if ( '' === $query ) {
			return false;
		}

		parse_str( $query, $args );
		return is_array( $args ) && self::query_args_contain_secret( $args );
	}

	/**
	 * @param array<mixed> $args Query args.
	 * @return bool
	 */
	private static function query_args_contain_secret( array $args ) {
		foreach ( $args as $key => $value ) {
			if ( self::is_sensitive_control( (string) $key ) ) {
				return true;
			}
			if ( is_array( $value ) && self::query_args_contain_secret( $value ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Sanitise a URL and reject script schemes.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	private static function safe_url( $url ) {
		$url = (string) $url;
		if ( '' === $url ) {
			return '';
		}

		$safe = function_exists( 'landtech_extras_safe_href' ) ? landtech_extras_safe_href( $url ) : esc_url_raw( $url );
		if ( '' === $safe ) {
			return '';
		}

		$normalized = strtolower( preg_replace( '/[\x00-\x20]+/', '', html_entity_decode( $safe, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		if ( preg_match( '/^(javascript|data|vbscript):/', $normalized ) ) {
			return '';
		}

		return $safe;
	}

	/**
	 * @param string $name Control name.
	 * @return \WP_Error
	 */
	private static function invalid_value( $name ) {
		return new \WP_Error(
			'landtech_extras_ability_invalid_value',
			sprintf(
				/* translators: %s: control name. */
				__( 'Invalid value for control: %s', 'landtech-extras-for-elementor' ),
				$name
			),
			array( 'status' => 400 )
		);
	}
}
