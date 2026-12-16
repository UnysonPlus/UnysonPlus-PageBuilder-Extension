<?php if (!defined('FW')) die('Forbidden');

class FW_Option_Type_Page_Builder extends FW_Option_Type_Builder
{
	private $editor_integration_enabled = false;

	private $shortcode_visibility_property = 'fw-visibility';

	public function get_type()
	{
		return 'page-builder';
	}

	/**
	 * @internal
	 */
	protected function _get_defaults()
	{
		return array(
			'editor_integration'  => false,
			'fixed_header'        => true,
			'compress_form_value' => true,
			'value'               => array(
				'json' => '[]',
				'builder_active' => false
			),
		);
	}

	/**
	 * @internal
	 * {@inheritdoc}
	 */
	protected function _enqueue_static( $id, $option, $data ) {
		parent::_enqueue_static($id, $option, $data);

		$static_uri = fw()->extensions->get('page-builder')->get_uri('/includes/page-builder/static');
		$version = fw()->extensions->get('page-builder')->manifest->get_version();

		wp_enqueue_style(
			'fw-option-type-' . $this->get_type(),
			$static_uri . '/css/styles.css',
			array(),
			$version
		);

		// Modernized flexbox canvas — lay out column rows with flexbox so the
		// editor matches the flexbox frontend (equal-height columns, clean wrap)
		// instead of the legacy inline-block. Loaded ONLY when Bootstrap-3 Legacy
		// Mode is OFF, gating it by the same setting the frontend grid uses (no
		// separate toggle). Editor-only — saved output is unchanged.
		// filter_var() normalizes whatever the checkbox stored (bool / '1' / '0' /
		// '' / 'false' / int) — load the flex canvas unless legacy is truthy-ON.
		$bs3_legacy = function_exists( 'fw_get_db_ext_settings_option' )
			? fw_get_db_ext_settings_option( 'page-builder', 'load_bootstrap_3_legacy_css', false )
			: false;
		if ( ! filter_var( $bs3_legacy, FILTER_VALIDATE_BOOLEAN ) ) {
			wp_enqueue_style(
				'fw-option-type-' . $this->get_type() . '-flex-canvas',
				$static_uri . '/css/flex-canvas.css',
				array( 'fw-option-type-' . $this->get_type() ),
				$version
			);
			// Tags column rows/items with helper classes (.fw-pb-flex-row /
			// .fw-pb-flex-col) so the CSS can avoid :has() and exact-nesting
			// assumptions; re-tags on canvas DOM changes via MutationObserver.
			wp_enqueue_script(
				'fw-option-type-' . $this->get_type() . '-flex-canvas',
				$static_uri . '/js/flex-canvas.js',
				array(),
				$version,
				true
			);
		}

		/*
		 * there should not be (and it does not make sens to be)
		 * more than one page builder per page that is integrated
		 * with the default post content editor
		 * integration in the sens of inserting the button to activate/deactivate
		 * the builder, to replace the post content with the shortcode notation
		 */
		if ($this->editor_integration_enabled && $option['editor_integration'] === true) {
			trigger_error(
				__('There must not be more than one page Editor integrated with the wp post editor per page', 'fw'),
				E_USER_ERROR
			);
		} elseif ($option['editor_integration'] === true) {
			wp_enqueue_style(
				'fw-option-type-' . $this->get_type() . '-editor-integration',
				$static_uri . '/css/editor_integration.css',
				array(),
				$version
			);

			wp_enqueue_script(
				'fw-option-type-' . $this->get_type() . '-editor-integration',
				$static_uri . '/js/editor_integration.js',
				/**
				 * Free of Backbone and Underscore as of 1.6.79: the event hub is
				 * Object.assign({}, fw.Events) instead of Backbone.Events, and the
				 * _.bind() callbacks are arrow functions. It never declared
				 * 'backbone' despite using Backbone.Events — it worked only
				 * because other page-builder scripts happened to load it. 'fw' is
				 * declared because fw.Events lives there.
				 */
				array('jquery', 'fw', 'fw-events'),
				$version,
				true
			);

			wp_enqueue_script(
				'fw-option-type-' . $this->get_type() . '-visual-elements',
				$static_uri . '/js/visual-elements.js',
				array(
					'jquery', 'fw-events', 'fw-option-type-' . $this->get_type() . '-editor-integration'
				),
				$version,
				true
			);

			{
				if ( ! $this->editor_integration_enabled && post_type_supports( get_post_type(), 'editor' ) ) { // first time and only one time
					/**
					 * Hide the Publish button until the builder is not fully initialized in js
					 * Fixes https://github.com/ThemeFuse/Unyson/issues/1542#issuecomment-218094104
					 */
					wp_add_inline_style(
						'fw-option-type-' . $this->get_type() . '-editor-integration',
						'#publish { display: none; }'
					);
				}

				$this->editor_integration_enabled = true;
			}

			{
				/** Filters the list of PHP page templates the page builder recognizes as builder templates. */
				$builder_templates = apply_filters('fw_ext_page_builder_templates', array(
					// 'template-file.php', 'dir/template-file.php' // these needs to match http://bit.ly/1LAMfjN
				));

				// remove not existing templates
				$builder_templates = array_intersect(
					array_keys(wp_get_theme()->get_page_templates()),
					$builder_templates
				);

				/**
				 * Make sure the array is not associative array('template.php', ...)
				 * instead of array(2 => 'template.php', ...)
				 * because the json needs to be ['template.php', ...] instead of {2: 'template.php', ...}
				 */
				$builder_templates = array_values($builder_templates);
			}

			wp_localize_script(
				'fw-option-type-' . $this->get_type() . '-editor-integration',
				'fw_option_type_' . str_replace('-', '_', $this->get_type()) . '_editor_integration_data',
				array(
					'l10n' => array(
						'showButton' => __('Unyson+ Builder', 'fw'),
						'hideButton' => __('Default Editor', 'fw'),
						'eye' => __('Hide / Show', 'fw'),
						'responsive' => __( 'Display Controls', 'fw' ),
						'more'   => __( 'More', 'fw' ),
						'edit'   => __( 'Edit', 'fw' ),
						'duplicate' => __( 'Duplicate', 'fw' ),
						'remove' => __( 'Delete', 'fw' ),
						'copy'   => __( 'Copy', 'fw' ),
						'paste'  => __( 'Paste', 'fw' ),
						'copySettings'  => __( 'Copy Settings', 'fw' ),
						'pasteSettings' => __( 'Paste Settings', 'fw' ),
						'hideOn' => __( 'Hide on', 'fw' ),
						'showOn' => __( 'Show on', 'fw' ),
						// Removes the element from the page output entirely (the
						// `fw-visibility` att), as opposed to the per-breakpoint CSS hide
						// above. Worded so the two read as different strengths of the
						// same idea rather than as duplicates.
						'hideAlways' => __( 'Hide completely', 'fw' ),
						'showAlways' => __( 'Show element', 'fw' ),
						'saveTemplate' => __( 'Save as Template', 'fw' ),
						'clipboardEmpty'  => __( 'Nothing to paste — copy an element first.', 'fw' ),
						'pasteNeedSection' => __( 'Paste a column after another column, or onto a section.', 'fw' ),
						'pasteNeedColumn'  => __( 'Paste an element after another element, or onto a column.', 'fw' ),
						'noSettings'        => __( 'No settings copied yet — use "Copy Settings" first.', 'fw' ),
						'noSettingsApplied' => __( 'None of the copied settings apply to this element.', 'fw' ),
						'copied'         => __( 'Copied', 'fw' ),
						'settingsCopied' => __( 'Settings copied', 'fw' ),
						'pasted'         => __( 'Pasted', 'fw' ),
						'settingsPasted' => __( 'Settings pasted', 'fw' ),
					),
					'visibility_key' => $this->shortcode_visibility_property,
					'optionId'            => $option['attr']['id'],
					'builderTemplates' => $builder_templates,
				)
			);
		}

		// Section-like registry / view factory — loaded BEFORE section variants
		// so they can call window.createSectionLikeItem() during their own register-items handler.
		wp_enqueue_script(
			'fw-section-like-factory',
			$static_uri . '/js/section-like-factory.js',
			// 'backbone' dropped: section-like-factory.js contains no Backbone call.
			array( 'jquery', 'fw-events' ),
			$version,
			true
		);

		wp_localize_script(
			'fw-section-like-factory',
			'_fw_section_like_types',
			array(
				'types' => FW_Section_Like_Registry::get_types(),
			)
		);

		wp_enqueue_style(
			'fw-option-type-' . $this->get_type() . '-section-sorter',
			$static_uri . '/css/section-sorter.css',
			array('fw-option-type-' . $this->get_type()),
			$version
		);

		wp_enqueue_script(
			'fw-option-type-' . $this->get_type() . '-section-sorter',
			$static_uri . '/js/section-sorter.js',
			array('jquery', 'jquery-ui-sortable', 'fw-events', 'fw-tooltip', 'fw-section-like-factory'),
			$version,
			true
		);

		wp_localize_script(
			'fw-option-type-' . $this->get_type() . '-section-sorter',
			'_fw_page_builder_section_sorter',
			array(
				'l10n' => array(
					'btn'          => __('Sort Sections', 'fw'),
					'empty'        => __('No sections yet', 'fw'),
					'sectionLabel' => __('Section', 'fw'),
					'collapse'     => __('Collapse', 'fw'),
					'expand'       => __('Expand', 'fw'),
					'scrollTo'     => __('Scroll to this section', 'fw'),
				),
			)
		);

		// The Library — the one window the toolbar's "Library" link opens. Layouts (below),
		// Templates, Effects and Shortcodes each add themselves to it as a tab. Editor-only.
		wp_enqueue_style(
			'fw-option-type-' . $this->get_type() . '-library',
			$static_uri . '/css/library.css',
			array( 'fw-option-type-' . $this->get_type(), 'dashicons' ),
			$version
		);

		wp_enqueue_script(
			'fw-option-type-' . $this->get_type() . '-library',
			$static_uri . '/js/library.js',
			array( 'jquery', 'fw-events' ),
			$version,
			true
		);

		wp_localize_script(
			'fw-option-type-' . $this->get_type() . '-library',
			'_fw_page_builder_library',
			array(
				'l10n' => array(
					'title'  => __( 'Library', 'fw' ),
					'close'  => __( 'Close', 'fw' ),
					'search' => __( 'Search…', 'fw' ),
				),
			)
		);

		// Insert Section — the Library's "Layouts" tab: predefined column layouts;
		// picking one appends a section pre-filled with those columns to the end of
		// the page. Its own toolbar link opens the Library on that tab. Editor-only.
		wp_enqueue_style(
			'fw-option-type-' . $this->get_type() . '-insert-section',
			$static_uri . '/css/insert-section.css',
			array( 'fw-option-type-' . $this->get_type() ),
			$version
		);

		wp_enqueue_script(
			'fw-option-type-' . $this->get_type() . '-insert-section',
			$static_uri . '/js/insert-section.js',
			array( 'jquery', 'fw-events', 'fw-section-like-factory', 'fw-option-type-' . $this->get_type() . '-library' ),
			$version,
			true
		);

		wp_localize_script(
			'fw-option-type-' . $this->get_type() . '-insert-section',
			'_fw_page_builder_insert_section',
			array(
				'l10n' => array(
					'link'       => __( 'Insert Section', 'fw' ),
					'tab'        => __( 'Layouts', 'fw' ),
					'hint'       => __( 'Pick a column layout. It is added to the end of your page as an empty section, ready to fill.', 'fw' ),
					'newSection' => __( 'New Section', 'fw' ),
					'close'      => __( 'Close', 'fw' ),
					'equal'       => __( 'Equal Columns', 'fw' ),
					'offset'      => __( 'Offset & Sidebar', 'fw' ),
					'multirow'    => __( 'Multi-Row', 'fw' ),
					'multicolumn' => __( 'Multi-Column', 'fw' ),
					'masonry'     => __( 'Masonry', 'fw' ),
				),
			)
		);

		// Device preview toggle (Desktop / Tablet / Phone) — re-previews the canvas
		// at each breakpoint so responsive column widths/offsets and masonry column
		// counts are visible while editing. Editor-only.
		wp_enqueue_style(
			'fw-option-type-' . $this->get_type() . '-device-preview',
			$static_uri . '/css/device-preview.css',
			array( 'fw-option-type-' . $this->get_type() ),
			$version
		);

		wp_enqueue_script(
			'fw-option-type-' . $this->get_type() . '-device-preview',
			$static_uri . '/js/device-preview.js',
			array( 'jquery', 'fw-events' ),
			$version,
			true
		);

		wp_localize_script(
			'fw-option-type-' . $this->get_type() . '-device-preview',
			'_fw_page_builder_device_preview',
			array(
				'l10n' => array(
					'largeDesktop' => __( 'Large Desktop', 'fw' ),
					'desktop'      => __( 'Desktop', 'fw' ),
					'tablet'       => __( 'Tablet', 'fw' ),
					'phone'        => __( 'Phone', 'fw' ),
				),
			)
		);

		/** Filters whether the builder's modal save-all script is enqueued (defaults on for version 2.6.14 and later). */
		if ( apply_filters(
			'fw:ext:page-builder:modal-save-all',
			version_compare(fw()->manifest->get_version(), '2.6.14', '>=')
		) ) {
			wp_enqueue_script(
				$script_handle = 'fw-page-builder-modal-save-all',
				$static_uri .'/js/modal-save-all.js',
				// 'underscore' declared explicitly — see note on 'fw' in
				// framework/core/components/backend.php: 'fw' no longer carries it.
				array('fw'),
				fw()->manifest->get_version(),
				true
			);
			wp_localize_script(
				$script_handle,
				'_fw_page_builder_modal_save_all',
				array(
					'btn_text_suffix' => __(' All', 'fw'),
				)
			);
		}
	}

	public function _render($id, $option, $data)
	{
		if ($option['editor_integration'] === true) {
			if (isset($data['value']['builder_active'])
				? $data['value']['builder_active']
				/** Filters whether the page builder starts active by default when a value has no stored builder_active flag. */
				: apply_filters('fw_page_builder_set_as_default', false)
			) {
				$option['attr']['data-builder-active'] = '~';
			}
		}

		return parent::_render($id, $option, $data);
	}

	protected function item_type_is_valid($item_type_instance)
	{
		return is_subclass_of($item_type_instance, 'Page_Builder_Item');
	}

	/*
	 * Sorts the element-picker tabs into a deliberate, logical order
	 * (Layout → Content → Media → Interactive → Components → Header/Footer)
	 * rather than alphabetically. Any tab not in the list (e.g. third-party
	 * or WooCommerce Elements) falls to the end, alphabetically among itself.
	 */
	protected function sort_thumbnails(&$thumbnails)
	{
		uksort($thumbnails, array($this, 'sort_thumbnails_helper'));

		/*
		 * Within the Layout Elements tab, order the width tiles + structural
		 * elements by a deliberate human sequence — halves, thirds, quarters,
		 * sixths, twelfths, then the fifths, then the structural containers —
		 * instead of the lexical title sort the parent's ksort() produces
		 * ("1/1, 1/12, 1/2, 1/3, …", which scatters 1/5 and the new 2/5·3/5·4/5
		 * fifths). The thumbnails are keyed by their TITLE (see
		 * Page_Builder_Item::get_thumbnails), so the order map is keyed by title.
		 * Any tile not listed (e.g. a third-party layout element) falls to the
		 * end, keeping its lexical order among the unlisted ones.
		 */
		$layout_tab = __( 'Layout Elements', 'fw' );
		if ( isset( $thumbnails[ $layout_tab ] ) && is_array( $thumbnails[ $layout_tab ] ) ) {
			uksort( $thumbnails[ $layout_tab ], array( $this, 'sort_layout_elements_helper' ) );
		}

		// An element whose config sets 'first_in_tab' leads its tab; the rest stay alphabetical.
		foreach ( fw_ext( 'shortcodes' )->get_builder_data() as $item ) {
			if ( empty( $item['first_in_tab'] ) || ! isset( $thumbnails[ $item['tab'] ][ $item['title'] ] ) ) {
				continue;
			}
			$thumbnails[ $item['tab'] ] = array( $item['title'] => $thumbnails[ $item['tab'] ][ $item['title'] ] ) + $thumbnails[ $item['tab'] ];
		}
	}

	/**
	 * Comparator for the Layout Elements tab items (keyed by title). Widths run
	 * in a logical fraction order, then Auto Column, then the structural
	 * section-like containers. Unlisted titles sort last, alphabetically.
	 */
	private function sort_layout_elements_helper( $title1, $title2 )
	{
		static $order = null;
		if ( null === $order ) {
			$order = array_flip( array(
				// Modern layout primitives first — the tiles you reach for to START a layout, ahead of
				// the column-width tiles. The modernised, self-contained Bleed / Masonry sections live
				// here too; the Bootstrap-grid Section / Container remain in the "Classic Layout" tab.
				__( 'Section', 'fw' ),
				__( 'Flexbox', 'fw' ),
				__( 'Grid', 'fw' ),
				__( 'Bleed Section', 'fw' ),
				__( 'Masonry Section', 'fw' ),
				// Column-width tiles, in a logical fraction sequence.
				'1/1',
				'1/2',
				'1/3',
				'2/3',
				'1/4',
				'3/4',
				'1/6',
				'5/6',
				'1/12',
				'5/12',
				'7/12',
				'11/12',
				'1/5 (20%)',
				'2/5 (40%)',
				'3/5 (60%)',
				'4/5 (80%)',
				__( 'Auto Column', 'fw' ),
			) );
		}

		$i1 = isset( $order[ $title1 ] ) ? $order[ $title1 ] : 1000;
		$i2 = isset( $order[ $title2 ] ) ? $order[ $title2 ] : 1000;

		if ( $i1 === $i2 ) {
			return strcasecmp( $title1, $title2 );
		}

		return ( $i1 < $i2 ) ? -1 : 1;
	}

	private function sort_thumbnails_helper($tab1, $tab2)
	{
		$order = array(
			__('Structure', 'fw')              => -3, // semantic HTML-tag containers (Flexbox) — first
			__('Dynamic Content', 'fw')        => -2, // post title/content/etc. — second
			__('Header/Footer Elements', 'fw') => -1, // site chrome (menu/nav/search/logo) — third; it is
			                                          // Theme-Builder-only (isolated elsewhere), so it
			                                          // groups beside the other TB-only tabs.
			__('Layout Elements', 'fw')        => 0,
			__('Content Elements', 'fw')       => 1,
			__('Media Elements', 'fw')         => 2,
			__('Interactive Elements', 'fw')   => 3,
			__('Components', 'fw')             => 4,
			__('WooCommerce Elements', 'fw')   => 5,
			// The Bootstrap-grid "Classic Layout" tab is the de-emphasised alternative to the modern
			// Div (Layout Elements), so it always sorts LAST — a high value keeps it after any
			// future (unmapped, default 100) tab too.
			__('Classic Layout', 'fw')         => 999,
		);

		$i1 = isset($order[$tab1]) ? $order[$tab1] : 100;
		$i2 = isset($order[$tab2]) ? $order[$tab2] : 100;

		if ($i1 === $i2) {
			return strcasecmp($tab1, $tab2);
		}

		return ($i1 < $i2) ? -1 : 1;
	}

	/**
	 * @internal
	 */
	protected function _get_value_from_input($option, $input_value)
	{
		$value = parent::_get_value_from_input($option, $input_value);

		if (!is_null($input_value) && $_POST) {
			$value['builder_active'] = (
				$option['editor_integration'] === true &&
				$_POST &&
				isset($_POST['page-builder-active']) &&
				$_POST['page-builder-active'] === 'true'
			);
		} else {
			$value['builder_active'] = $option['value']['builder_active'];
		}

		return $value;
	}

	/**
	 * The correction should be done only when
	 * all the necessary item types exist and
	 * an explicit config disable setting isn't set
	 */
	private function needs_correction()
	{
		$item_types = $this->get_item_types();
		$page_builder_extension = fw_ext('page-builder');

		$disable_correction = (
				/**
				 * @since 1.3.9
				 */
				$page_builder_extension->get_config('disable_correction') === true
				||
				/**
				 * This has a typo 'disalbe'
				 * but it can't be removed because it was here for a very long time
				 * and some developers may have been using it.
				 */
				$page_builder_extension->get_config('disalbe_correction') === true
			)
			|| !isset($item_types['section'])
			|| !isset($item_types['row'])
			|| !isset($item_types['column']);

		return !$disable_correction;
	}

	private function get_shortcode_notation($items, $parent_type = null, $inner = false, $flex_depth = 0)
	{
		/**
		 * @var Page_Builder_Item[] $registered_items
		 */
		$registered_items   = $this->get_item_types();
		$generator          = new _Page_Builder_Notation_Generator();
		$shortcode_notation = '';
		foreach ($items as &$item_attributes) {
			$item_type  = $item_attributes['type'];
			$item_items = !empty($item_attributes['_items']) ? $item_attributes['_items'] : null;
			if (isset($registered_items[$item_type])) {
				unset($item_attributes['type'], $item_attributes['_items']);
				$shortcode_data = $registered_items[$item_type]->get_shortcode_data($item_attributes);
				$tag     = $shortcode_data['tag'];
				$atts    = isset($shortcode_data['atts']) ? $shortcode_data['atts'] : array();

				/**
				 * Nested-column aliasing. WordPress' shortcode parser is
				 * non-recursive for the same tag, so a row synthesized INSIDE a
				 * column — and the columns within that row — must use DISTINCT tags
				 * or the repeated [row]/[column] open/close pairs mis-match (the
				 * outer [column] binds to the first inner [/column], truncating the
				 * output and leaking [/column][/row] as text). The fw_inner_row /
				 * fw_inner_column tags are registered as aliases that render through
				 * the same row / column instances. (Editor caps authoring at one
				 * nested level; a deeper imported tree would re-collide at depth 2.)
				 */
				$child_inner = $inner;
				$child_flex_depth = $flex_depth;
				if ($item_type === 'row' && ($parent_type === 'column' || $inner)) {
					$tag         = 'fw_inner_row';
					$child_inner = true;
				} elseif ($item_type === 'column' && $inner) {
					$tag = 'fw_inner_column';
				} elseif ($item_type === 'flexbox') {
					// A flexbox nested inside another flexbox must use a DISTINCT alias
					// per nesting level — WP's shortcode parser is non-recursive for the
					// same tag, so [flexbox] inside [flexbox] (or alias inside the same
					// alias) mis-pairs and self-closes the inner box, leaking the
					// trailing close tag as text. The editor caps authoring at one nested
					// level, but a hand-authored / imported / theme-builder-preset tree
					// can legitimately nest deeper. fw_flexbox_alias_for_depth() cycles
					// through a pool of registered aliases keyed by depth so no
					// parent/child pair ever shares the same tag at any depth.
					if ($flex_depth > 0) {
						$tag = fw_flexbox_alias_for_depth($flex_depth);
					}
					$child_flex_depth = $flex_depth + 1;
				}

				$content = $item_items
					? $this->get_shortcode_notation($item_items, $item_type, $child_inner, $child_flex_depth)
					: null;

				$shortcode_notation .= $generator->generate_notation($tag, $atts, $content);
			}
		}

		return $shortcode_notation;
	}

	/**
	 * @param $json
	 * @return bool|string
	 * @since 1.6.2
	 */
	public function json_to_shortcodes($json) {
		if ( !is_array($json) && is_null($json = json_decode($json, true)) ) {
			return false;
		}

		$items_value = $this->get_value_from_items($json);

		/**
		 * Correction means that if someone drags a simple shortcode
		 * into the canvas area of the builder, it will be wrapped
		 * into a column, then a row and finally a section.
		 * This is done to ensure that a correct grid
		 * will be displayed on the frontend.
		 */
		if (
			/**
			 * Filters whether the builder JSON needs grid auto-correction before being converted to shortcodes.
			 *
			 * @since 1.6.14
			 */
			apply_filters(
				'fw:ext:page-builder:json-structure-needs-correction',
				$this->needs_correction(),
				$this->get_item_types()
			)
		) {
			$corrector             = new _Page_Builder_Items_Corrector($this->get_item_types());
			$corrected_items_value = $corrector->correct($items_value);

			/**
			 * Filters the corrected builder items structure right after the grid corrector runs.
			 *
			 * @since 1.6.14
			 */
			$corrected_items_value = apply_filters(
				'fw:ext:page-builder:json-structure-correction',
				$corrected_items_value,
				$this->get_item_types()
			);

			/**
			 * Filters the corrected builder items structure as a final pass after all correction is done.
			 *
			 * @since 1.6.14
			 */
			$corrected_items_value = apply_filters(
				'fw:ext:page-builder:json-structure-correction:complete',
				$corrected_items_value,
				$this->get_item_types()
			);

			return $this->get_shortcode_notation($corrected_items_value);
		} else {
			// Correction is disabled (e.g. the live-editor re-rendering a SINGLE
			// column/leaf, where full correction would wrap it in a section/row).
			// We still must normalize nested columns here, otherwise a
			// column-in-column subtree would emit raw same-tag [column] nesting and
			// mis-parse exactly like the full-page path did before the alias fix.
			$items_value = $this->normalize_nested_columns($items_value);
			return $this->get_shortcode_notation($items_value);
		}
	}

	/**
	 * Serialize a page-builder tree to WordPress BLOCK MARKUP.
	 *
	 * The sibling of json_to_shortcodes(): same input, same correction pass, different
	 * output format. One-way by design — there is no block-markup → builder-JSON reader,
	 * because a lossless round trip would need a block equivalent for every shortcode and
	 * would leave two representations to keep in step forever. This is an EXIT path: it
	 * lets a builder page be handed to the block editor, not shared with it.
	 *
	 * Lossless by construction. An element whose shortcode has a matching block becomes
	 * that block; anything else is wrapped in core's `shortcode` block, which renders
	 * through the very same shortcode. So an unported element degrades to "still renders,
	 * just not natively editable" rather than being dropped.
	 *
	 * Note what is absent versus the shortcode path: none of the fw_inner_row /
	 * fw_inner_column / flexbox alias juggling. Those exist only because WordPress'
	 * shortcode parser is non-recursive for a repeated tag. Block markup delimits with
	 * comments, so nesting is unambiguous at any depth and the aliases are unnecessary.
	 *
	 * @param string|array $json Builder JSON (or an already-decoded tree).
	 * @return string|false Block markup, or false when the JSON cannot be decoded.
	 */
	public function json_to_blocks( $json ) {
		if ( ! is_array( $json ) && is_null( $json = json_decode( $json, true ) ) ) {
			return false;
		}

		$items_value = $this->get_value_from_items( $json );

		// Same grid correction the shortcode path applies, so a bare leaf dragged onto the
		// canvas is wrapped into column/row/section before it is serialized.
		if ( apply_filters(
			'fw:ext:page-builder:json-structure-needs-correction',
			$this->needs_correction(),
			$this->get_item_types()
		) ) {
			$corrector   = new _Page_Builder_Items_Corrector( $this->get_item_types() );
			$items_value = $corrector->correct( $items_value );
		}

		return $this->get_block_notation( $items_value );
	}

	/**
	 * Shortcode tag => block name, from the Blocks extension.
	 *
	 * Empty when the extension is inactive or absent, which is not an error: every element
	 * then takes the `core/shortcode` fallback and the export still renders correctly.
	 *
	 * @return array<string,string>
	 */
	private function get_shortcode_block_map() {
		$ext = function_exists( 'fw_ext' ) ? fw_ext( 'blocks' ) : null;

		if ( ! $ext || ! method_exists( $ext, 'get_shortcode_block_map' ) ) {
			return array();
		}

		/** Filters the shortcode => block name map used when exporting a builder tree to blocks. */
		return (array) apply_filters( 'fw:ext:page-builder:block-export-map', $ext->get_shortcode_block_map() );
	}

	/**
	 * Recursively render builder items as block markup.
	 *
	 * @param array $items
	 * @return string
	 */
	private function get_block_notation( $items ) {
		$registered_items = $this->get_item_types();
		$map              = $this->get_shortcode_block_map();
		$out              = '';

		foreach ( (array) $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['type'] ) ) {
				continue;
			}
			$item_type = $item['type'];
			if ( ! isset( $registered_items[ $item_type ] ) ) {
				continue;
			}

			// get_shortcode_data() expects the attributes WITHOUT the structural keys, but
			// the untouched item is still needed for the shortcode fallback below.
			$original   = $item;
			$item_items = ! empty( $item['_items'] ) ? $item['_items'] : null;
			unset( $item['type'], $item['_items'] );

			$data = $registered_items[ $item_type ]->get_shortcode_data( $item );
			$tag  = isset( $data['tag'] ) ? $data['tag'] : '';
			$atts = isset( $data['atts'] ) && is_array( $data['atts'] ) ? $data['atts'] : array();

			if ( $tag !== '' && isset( $map[ $tag ] ) ) {
				$inner = $item_items ? $this->get_block_notation( $item_items ) : '';
				$out  .= $this->render_block_notation( $map[ $tag ], $atts, $inner );
				continue;
			}

			// No block for this element — emit the WHOLE subtree as shortcode text inside
			// core's shortcode block, so it keeps rendering exactly as it does today.
			$out .= $this->render_shortcode_block_notation( array( $original ) );
		}

		return $out;
	}

	/**
	 * One UnysonPlus block. Options ride in the single `upOptions` object attribute the
	 * blocks declare, which is also what their server-side render reads.
	 *
	 * @param string $block_name
	 * @param array  $atts
	 * @param string $inner
	 * @return string
	 */
	private function render_block_notation( $block_name, $atts, $inner ) {
		$payload = wp_json_encode( array( 'upOptions' => (object) $atts ) );
		if ( false === $payload ) {
			$payload = '{"upOptions":{}}';
		}

		if ( $inner === '' ) {
			return '<!-- wp:' . $block_name . ' ' . $payload . " /-->\n\n";
		}

		return '<!-- wp:' . $block_name . ' ' . $payload . " -->\n"
			. $inner
			. '<!-- /wp:' . $block_name . " -->\n\n";
	}

	/**
	 * Fallback: a subtree emitted as shortcode text inside core's `html` block. Reuses the
	 * shortcode serializer, so the fallback and the page builder produce byte-for-byte the
	 * same notation.
	 *
	 * `core/html` and NOT `core/shortcode`, which looks like the obvious choice and is the
	 * wrong one. render_block_core_shortcode() is literally `wpautop( $content )`, and it
	 * runs during do_blocks() — i.e. on the shortcode text BEFORE do_shortcode expands it.
	 * wpautop then wraps `[row]` in a paragraph, expansion happens inside it, and the page
	 * ends up with `<p><div class="fw-row">` — invalid nesting, measured 4 times on a single
	 * exported demo page.
	 *
	 * `core/html` stores its content raw and has no server render, so the shortcode text
	 * reaches the_content untouched and is expanded by the normal filter chain (wpautop +
	 * shortcode_unautop + do_shortcode) — the same path a classic-editor page full of
	 * shortcodes already takes today, which is known to work.
	 *
	 * @param array $items
	 * @return string
	 */
	private function render_shortcode_block_notation( $items ) {
		$notation = trim( (string) $this->get_shortcode_notation( $items ) );

		if ( $notation === '' ) {
			return '';
		}

		return "<!-- wp:html -->\n" . $notation . "\n<!-- /wp:html -->\n\n";
	}

	/**
	 * Standalone nested-column pass for the correction-DISABLED render path.
	 * Wraps any column's child columns into a synthesized inner `row` item so the
	 * notation generator emits the fw_inner_row / fw_inner_column alias tags.
	 * (When correction is ON, the items-corrector already does this — this only
	 * covers single-item re-renders that bypass the corrector.)
	 *
	 * @param array $items
	 * @return array
	 */
	private function normalize_nested_columns($items) {
		if (!is_array($items)) {
			return $items;
		}

		foreach ($items as &$item) {
			if (!isset($item['type'])) {
				continue;
			}

			if (!empty($item['_items']) && is_array($item['_items'])) {
				$item['_items'] = $this->normalize_nested_columns($item['_items']);
			}

			if ($item['type'] === 'column' && !empty($item['_items']) && is_array($item['_items'])) {
				$has_child_column = false;
				foreach ($item['_items'] as $child) {
					if (isset($child['type']) && $child['type'] === 'column') {
						$has_child_column = true;
						break;
					}
				}

				if ($has_child_column) {
					$item['_items'] = array(
						array(
							'type'   => 'row',
							'atts'   => array(),
							'_items' => $item['_items'],
						),
					);
				}
			}
		}
		unset($item);

		return $items;
	}

	/**
	 * https://github.com/ThemeFuse/Unyson-Builder-Extension/blob/v1.2.3/includes/option-types/builder/extends/class-fw-option-type-builder.php#L597
	 */
	protected function storage_load_recursive(array $items, array $params) {
		$item_types = $this->get_item_types();

		foreach ($items as &$atts) {
			if ( ! fw_akg( $this->shortcode_visibility_property, $atts, true ) && ! is_admin() ) {
				// Hide shortcode JSON only in front-end.
				$atts = array();
				continue;
			}

			if (!isset($atts['type']) || !isset($item_types[ $atts['type'] ])) {
				continue; // invalid item
			}

			$atts = $item_types[ $atts['type'] ]->storage_load($atts, $params);

			if (isset($atts['_items'])) {
				$atts['_items'] = $this->storage_load_recursive($atts['_items'], $params);
			}
		}

		return $items;
	}
}
