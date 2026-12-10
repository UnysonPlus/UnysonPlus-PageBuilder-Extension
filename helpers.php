<?php if (!defined('FW')) die('Forbidden');

/**
 * Returns whether the given post was built with the page builder.
 *
 * Returns whether or not a post was built with the page builder
 */
/** Returns whether the given post was built with the page builder. */
function fw_ext_page_builder_is_builder_post($post_id = '') {
        return fw()->extensions->get('page-builder')->is_builder_post($post_id);
}

/**
 * Post types the page builder is ALWAYS active for, regardless of the "Activate for"
 * setting — because another extension force-adds builder support for them and they have
 * no meaning without the builder (Snippets, and the theme-builder Header/Footer/Body
 * presets). The settings screen shows these checkboxes pre-checked and disabled so the
 * UI stops implying they are optional. Extensions that force support declare themselves
 * through the `fw_ext_page_builder_always_on_post_types` filter.
 *
 * @return string[] Post-type slugs.
 */
function fw_ext_page_builder_always_on_post_types() {
        /** Filters the post types the page builder is always active for (declared by the extensions that force builder support). */
        $types = apply_filters( 'fw_ext_page_builder_always_on_post_types', array() );

        return is_array( $types ) ? array_values( array_unique( array_filter( array_map( 'strval', $types ) ) ) ) : array();
}

/**
 * Returns all post types that can be integrated with the page builder
 */
function fw_ext_page_builder_get_supported_post_types() {
        $cache_key = fw()->extensions->get('page-builder')->get_cache_key('/supported_post_types');

        try {
                return FW_Cache::get($cache_key);
        } catch (FW_Cache_Not_Found_Exception $e) {
                $post_types = get_post_types(array('public' => true), 'objects');

                $result = array();
                foreach ($post_types as $key => $post_type) {
                        if (post_type_supports($key, 'editor')) {
                                $result[$key] = $post_type->labels->name;
                        }
                }

                /** Filters the list of editor-supporting post types the page builder can be enabled for. */
                $result = apply_filters('fw_ext_page_builder_supported_post_types', $result);

                FW_Cache::set($cache_key, $result);

                return $result;
        }
}

/**
 * Returns the shortcodes generated from a post's page-builder JSON builder value.
 *
 * @param int|WP_Post $post
 * @return string Shortcodes generated from post meta json builder value
 * @since 1.5.1
 */
function fw_ext_page_builder_get_post_content($post) {
        static $access_key = null;

        if (is_null($access_key)) {
                $access_key = new FW_Access_Key('fw:ext:page-builder:helper:get-post-content');
        }

        return fw_ext('page-builder')->_get_post_content($access_key, $post);
}


if ( ! function_exists( 'fw_pb_localize_blank_unique_ids' ) ) :
	/**
	 * For fw_pb_localize_cached(): blank every random id the `unique` option
	 * type made for this request (32 hex characters: any `unique_id`, and any
	 * such value inside `default_values`) and record its path.
	 */
	function fw_pb_localize_blank_unique_ids( $node, $path, &$paths ) {
		if ( ! is_array( $node ) ) {
			return $node;
		}

		foreach ( $node as $key => $value ) {
			$in_defaults = in_array( 'default_values', $path, true );

			if ( ( 'unique_id' === $key || $in_defaults ) && is_string( $value ) && preg_match( '/^[0-9a-f]{32}$/', $value ) ) {
				$node[ $key ] = '';
				$paths[]      = array_merge( $path, array( $key ) );
			} elseif ( is_array( $value ) ) {
				$node[ $key ] = fw_pb_localize_blank_unique_ids( $value, array_merge( $path, array( $key ) ), $paths );
			}
		}

		return $node;
	}
endif;

if ( ! function_exists( 'fw_pb_localize_cached' ) ) :
	/**
	 * wp_localize_script() for large builder data, served as a cacheable file.
	 *
	 * The page builder's item data (every element's option definitions, several
	 * MB) used to be printed inline into every edit screen, so it was downloaded
	 * again on each page open. This writes `var <name> = <json>;` once to
	 * uploads/unysonplus/builder-data/<name>-<hash>.js and enqueues it as a
	 * dependency of $handle: the browser and any CDN cache it, and the hash in
	 * the name changes whenever the data does. The variable exists before the
	 * handle's script runs, exactly as with wp_localize_script(), so readers are
	 * unchanged. Falls back to wp_localize_script() if the file cannot be written.
	 *
	 * @param string $handle Registered script that reads the variable.
	 * @param string $name   Global JS variable name.
	 * @param mixed  $data
	 */
	function fw_pb_localize_cached( $handle, $name, $data ) {
		global $wp_scripts;

		// `unique` options default to a random id on every request, so they
		// would change the file on every page load. Blank them in the file and
		// give each a fresh random id in the browser, before $handle runs: the
		// same per-page-load ids as before, and the file stays the same.
		$unique_paths = array();
		$file_data    = fw_pb_localize_blank_unique_ids( $data, array(), $unique_paths );

		$json = wp_json_encode( $file_data );
		unset( $file_data );

		/**
		 * Filters whether large builder data is served from a cacheable file in
		 * uploads/unysonplus/builder-data/ instead of being printed inline. Return
		 * false to force the classic inline wp_localize_script() for this script.
		 *
		 * @param bool   $use_file Whether to serve the data as a cacheable file (default true).
		 * @param string $handle   The registered script the data is attached to.
		 * @param string $name     The global JS variable name the data is assigned to.
		 */
		$use_file = apply_filters( 'fw:ext:page-builder:localize_cached', true, $handle, $name );

		if ( ! is_string( $json ) || ! function_exists( 'fw_upw_uploads_dir' )
			|| ! ( $wp_scripts instanceof WP_Scripts ) || ! isset( $wp_scripts->registered[ $handle ] )
			|| ! $use_file
		) {
			wp_localize_script( $handle, $name, $data );
			return;
		}

		$dir  = fw_upw_uploads_dir( 'builder-data' );
		$hash = substr( md5( $json ), 0, 12 );
		$file = $name . '-' . $hash . '.js';
		$path = $dir['path'] . '/' . $file;

		if ( ! file_exists( $path ) ) {
			if ( ! wp_mkdir_p( $dir['path'] ) ) {
				wp_localize_script( $handle, $name, $data );
				return;
			}

			$tmp = $path . '.' . uniqid( '', true ) . '.tmp';

			if ( false === @file_put_contents( $tmp, 'var ' . $name . ' = ' . $json . ';' ) || ! @rename( $tmp, $path ) ) {
				@unlink( $tmp );
				if ( ! file_exists( $path ) ) {
					wp_localize_script( $handle, $name, $data );
					return;
				}
			}
		}

		// Sweep older versions of this variable on every edit-screen request, not
		// only when a new hash is written: a site whose builder data has settled,
		// or one that flips back to a hash whose file still exists, would otherwise
		// never prune. Keep the current file and any touched within the last day (a
		// page opened just before the data changed may still be loading its copy).
		// At most one glob + a few filemtime() calls per request, admin-side only.
		foreach ( (array) glob( $dir['path'] . '/' . $name . '-*.js' ) as $old ) {
			if ( $old !== $path && @filemtime( $old ) < time() - DAY_IN_SECONDS ) {
				@unlink( $old );
			}
		}

		$data_handle = $handle . '-data-' . $name;

		wp_register_script( $data_handle, $dir['url'] . '/' . $file, array(), null, true );

		if ( $unique_paths ) {
			wp_add_inline_script(
				$data_handle,
				'(function(d,p){function r(){var s="",i;for(i=0;i<32;i++)s+=(Math.random()*16|0).toString(16);return s}'
				. 'p.forEach(function(k){var o=d,i;for(i=0;i<k.length-1;i++){if(!o||typeof o!=="object")return;o=o[k[i]]}'
				. 'if(o&&typeof o==="object"&&o[k[k.length-1]]==="")o[k[k.length-1]]=r()})})(window[' . wp_json_encode( $name ) . '],'
				. wp_json_encode( $unique_paths ) . ');',
				'after'
			);
		}

		if ( ! in_array( $data_handle, $wp_scripts->registered[ $handle ]->deps, true ) ) {
			$wp_scripts->registered[ $handle ]->deps[] = $data_handle;
		}
	}
endif;
