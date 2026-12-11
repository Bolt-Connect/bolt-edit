<?php
/**
 * Regular pages: edit the texts and images of normal WordPress pages on the website.
 *
 * Off by default. When it is on, the text, buttons and images in the content of a page or post built with blocks
 * become clickable. A save replaces only that text or image in the page itself and keeps the rest as it was.
 * Headers, footers, menus, widgets, forms and pages made with a pagebuilder are left alone.
 *
 * @package Bolt_Edit
 */

defined( 'ABSPATH' ) || exit;

final class Bolt_Edit_Pages {

	const OPTION = 'bolt_edit_pages';

	/** Every field ID of this mode starts with this, followed by the post, block and part number. */
	const PREFIX = 'page-content.';

	/** Attribute that carries the fields of a block that is rendered by PHP. Only in memory, never saved. */
	const MARK = 'boltEditPageFields';

	/** Maximum length of a text without formatting. */
	const MAX_TEXT = 1000;

	/** Content inside these blocks repeats, comes from elsewhere or belongs to another plugin. */
	const CLOSED_PARENTS = array(
		'core/query',
		'core/post-template',
		'core/comments',
		'core/navigation',
		'core/template-part',
		'core/block',
		'uagb/forms',
		'uagb/popup-builder',
		'spectra/loop-builder',
		'srfm/form',
	);

	/** Connect the render filters. */
	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'mark_content' ), PHP_INT_MIN );
		add_filter( 'render_block', array( __CLASS__, 'mark_rendered_block' ), 10, 2 );
	}

	/** Whether the mode is on. */
	public static function is_on() {
		return '1' === (string) get_option( self::OPTION, '0' );
	}

	/** Save the switch from the settings form. */
	public static function save_from_post() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in Bolt_Edit_Client::save_settings().
		update_option( self::OPTION, ! empty( $_POST['edit_pages'] ) ? '1' : '0', true );
	}

	/** Whether a field ID belongs to this mode. */
	public static function owns( $id ) {
		return 0 === strpos( (string) $id, self::PREFIX );
	}

	/**
	 * Whether the current user may edit this post's content with Bolt Edit.
	 *
	 * @param WP_Post|null $post Post.
	 * @return bool
	 */
	private static function can_edit_post( $post ) {
		/**
		 * Filter the post types whose content can be edited.
		 *
		 * @param string[] $types Post types.
		 */
		$types = (array) apply_filters( 'bolt_edit_page_post_types', array( 'page', 'post' ) );

		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, $types, true ) || ! has_blocks( $post->post_content ) ) {
			return false;
		}

		if ( ! Bolt_Edit_Plugin::can_edit() || ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}

		// A pagebuilder keeps its own copy of the content, so a change here would not show.
		return 'builder' !== get_post_meta( $post->ID, '_elementor_edit_mode', true )
			&& 'on' !== get_post_meta( $post->ID, '_et_pb_use_builder', true )
			&& ! get_post_meta( $post->ID, '_fl_builder_enabled', true )
			&& ! get_post_meta( $post->ID, '_bricks_page_content_2', true );
	}

	/*
	 * What can be edited.
	 */

	/**
	 * The editable parts per block.
	 *
	 * type:  line (one line of text), rich (text with bold, italic and links), plain (text without formatting), button or image.
	 * find:  the element: array( 'class' or 'tag', value, optional tag inside it ).
	 * attr:  the block attribute that holds the same text, for blocks that also store it there.
	 * php:   the block is rendered by PHP from its attributes, so there is no HTML to change.
	 * many:  the part repeats inside one block; attr then holds %d for the number.
	 *
	 * @return array<string, array<int, array>>
	 */
	private static function parts() {
		static $parts = null;

		if ( null !== $parts ) {
			return $parts;
		}

		$heading = __( 'Heading', 'bolt-edit' );
		$text    = __( 'Text', 'bolt-edit' );
		$image   = __( 'Image', 'bolt-edit' );
		$button  = __( 'Button', 'bolt-edit' );
		$caption = __( 'Caption', 'bolt-edit' );
		$item    = __( 'List item', 'bolt-edit' );

		$parts = array(
			'core/paragraph'        => array( array( 'type' => 'rich', 'find' => array( 'tag', 'p' ), 'label' => $text ) ),
			'core/heading'          => array( array( 'type' => 'line', 'find' => array( 'tag', 'h[1-6]' ), 'label' => $heading ) ),
			'core/list-item'        => array( array( 'type' => 'rich', 'find' => array( 'tag', 'li' ), 'label' => $item ) ),
			'core/quote'            => array( array( 'type' => 'rich', 'find' => array( 'tag', 'cite' ), 'label' => $caption ) ),
			'core/button'           => array( array( 'type' => 'button', 'find' => array( 'class', 'wp-block-button__link' ), 'label' => $button ) ),
			'core/image'            => array(
				array( 'type' => 'image', 'find' => array( 'tag', 'img' ), 'label' => $image ),
				array( 'type' => 'rich', 'find' => array( 'tag', 'figcaption' ), 'label' => $caption ),
			),
			'core/media-text'       => array( array( 'type' => 'image', 'find' => array( 'tag', 'img' ), 'label' => $image ) ),
			'uagb/advanced-heading' => array(
				array( 'type' => 'line', 'find' => array( 'class', 'uagb-heading-text' ), 'label' => $heading ),
				array( 'type' => 'rich', 'find' => array( 'class', 'uagb-desc-text' ), 'label' => $text ),
			),
			'uagb/info-box'         => array(
				array( 'type' => 'image', 'find' => array( 'tag', 'img' ), 'label' => $image ),
				array( 'type' => 'line', 'find' => array( 'class', 'uagb-ifb-title-prefix' ), 'label' => $heading ),
				array( 'type' => 'line', 'find' => array( 'class', 'uagb-ifb-title' ), 'label' => $heading ),
				array( 'type' => 'rich', 'find' => array( 'class', 'uagb-ifb-desc' ), 'label' => $text ),
				array( 'type' => 'plain', 'find' => array( 'class', 'uagb-inline-editing' ), 'attr' => 'ctaText', 'label' => $button ),
			),
			'uagb/call-to-action'   => array(
				array( 'type' => 'line', 'find' => array( 'class', 'uagb-cta__title' ), 'label' => $heading ),
				array( 'type' => 'rich', 'find' => array( 'class', 'uagb-cta__desc' ), 'label' => $text ),
				array( 'type' => 'plain', 'find' => array( 'class', 'uagb-cta__button-link-wrapper' ), 'attr' => 'ctaText', 'label' => $button ),
			),
			'uagb/buttons-child'    => array( array( 'type' => 'button', 'find' => array( 'class', 'uagb-buttons-repeater' ), 'inner' => array( 'class', 'uagb-button__link' ), 'attr' => 'label', 'link' => 'link', 'label' => $button ) ),
			'uagb/icon-list-child'  => array( array( 'type' => 'rich', 'find' => array( 'class', 'uagb-icon-list__label' ), 'attr' => 'label', 'label' => $item ) ),
			'uagb/counter'          => array( array( 'type' => 'plain', 'find' => array( 'class', 'wp-block-uagb-counter__title' ), 'attr' => 'heading', 'label' => $heading ) ),
			'uagb/image'            => array(
				array( 'type' => 'image', 'find' => array( 'tag', 'img' ), 'label' => $image ),
				array( 'type' => 'line', 'find' => array( 'class', 'uagb-image-heading' ), 'attr' => 'heading', 'label' => $heading ),
				array( 'type' => 'rich', 'find' => array( 'class', 'uagb-image-caption' ), 'attr' => 'caption', 'label' => $caption ),
			),
			'uagb/testimonial'      => array(
				array( 'type' => 'rich', 'find' => array( 'class', 'uagb-tm__desc' ), 'attr' => 'test_block.%d.description', 'many' => true, 'label' => $text ),
				array( 'type' => 'plain', 'find' => array( 'class', 'uagb-tm__author-name' ), 'attr' => 'test_block.%d.name', 'many' => true, 'label' => $text ),
				array( 'type' => 'plain', 'find' => array( 'class', 'uagb-tm__company' ), 'attr' => 'test_block.%d.company', 'many' => true, 'label' => $text ),
			),
			'uagb/faq-child'        => array(
				array( 'type' => 'line', 'find' => array( 'class', 'uagb-question' ), 'attr' => 'question', 'php' => true, 'label' => $heading ),
				array( 'type' => 'rich', 'find' => array( 'class', 'uagb-faq-content', 'p' ), 'attr' => 'answer', 'php' => true, 'label' => $text ),
			),
			'spectra/content'       => array( array( 'type' => 'rich', 'find' => array( 'tag', 'p|h[1-6]|div|span' ), 'attr' => 'text', 'php' => true, 'label' => $text ) ),
			'spectra/button'        => array( array( 'type' => 'button', 'find' => array( 'tag', 'a' ), 'attr' => 'text', 'link' => 'linkURL', 'php' => true, 'label' => $button ) ),
		);

		return $parts;
	}

	/*
	 * Reading the stored page.
	 */

	/**
	 * Split stored content into blocks, with the exact position of every piece.
	 *
	 * @param string $content Post content.
	 * @return array<int, array> Empty when the content is not well formed.
	 */
	private static function read_blocks( $content ) {
		// The same expression WordPress uses in WP_Block_Parser.
		$pattern = '/<!--\s+(?P<closer>\/)?wp:(?P<namespace>[a-z][a-z0-9_-]*\/)?(?P<name>[a-z][a-z0-9_-]*)\s+(?P<attrs>{(?:(?:[^}]+|}+(?=})|(?!}\s+\/?-->).)*+)?}\s+)?(?P<void>\/)?-->/s';
		$blocks  = array();
		$stack   = array();
		$offset  = 0;

		while ( true ) {
			$found = preg_match( $pattern, $content, $match, PREG_OFFSET_CAPTURE, $offset );

			if ( false === $found ) {
				return array();
			}
			if ( ! $found ) {
				break;
			}

			$start   = $match[0][1];
			$end     = $start + strlen( $match[0][0] );
			$name    = ( '' === $match['namespace'][0] ? 'core/' : $match['namespace'][0] ) . $match['name'][0];
			$current = $stack ? end( $stack ) : -1;

			// Whatever stands before this delimiter belongs to the open block.
			if ( $current >= 0 && $start > $offset ) {
				$blocks[ $current ]['chunks'][] = array( $offset, $start );
			}

			if ( '' !== $match['closer'][0] ) {
				if ( $current < 0 || $blocks[ $current ]['name'] !== $name ) {
					return array();
				}
				array_pop( $stack );
			} else {
				$has_attrs = isset( $match['attrs'] ) && -1 !== $match['attrs'][1] && '' !== $match['attrs'][0];
				$is_void   = ! empty( $match['void'][0] );
				$blocks[]  = array(
					'name'   => $name,
					'raw'    => $has_attrs ? rtrim( $match['attrs'][0] ) : '',
					'raw_at' => $has_attrs ? $match['attrs'][1] : $match['name'][1] + strlen( $match['name'][0] ),
					'parent' => $current,
					'void'   => $is_void,
					'chunks' => array(),
				);

				if ( ! $is_void ) {
					$stack[] = count( $blocks ) - 1;
				}
			}

			$offset = $end;
		}

		return $stack ? array() : $blocks;
	}

	/**
	 * Find the editable parts of stored content.
	 *
	 * @param string $content Post content.
	 * @return array<string, array> Key "block.part" or "block.part.number".
	 */
	private static function find_slots( $content ) {
		$parts  = self::parts();
		$blocks = self::read_blocks( $content );
		$slots  = array();
		$closed = array();
		$parent = array();

		foreach ( $blocks as $index => $block ) {
			$above            = $block['parent'];
			$closed[ $index ] = ( $above >= 0 && $closed[ $above ] ) || in_array( $block['name'], self::CLOSED_PARENTS, true );

			if ( $above >= 0 ) {
				$parent[ $above ] = true;
			}
		}

		foreach ( $blocks as $index => $block ) {
			if ( $closed[ $index ] || ! isset( $parts[ $block['name'] ] ) || ! self::is_own_content( $block ) ) {
				continue;
			}
			// A list item with a list inside it holds more than its own text.
			if ( 'core/list-item' === $block['name'] && isset( $parent[ $index ] ) ) {
				continue;
			}

			$attrs = '' === $block['raw'] ? new stdClass() : json_decode( $block['raw'] );

			if ( ! is_object( $attrs ) ) {
				continue;
			}

			foreach ( $parts[ $block['name'] ] as $number => $part ) {
				$slot = array_merge(
					array(
						'attr' => '',
						'php'  => false,
						'many' => false,
					),
					$part,
					array(
						'block' => $block,
						'index' => $index,
						'attrs' => $attrs,
					)
				);

				if ( $slot['php'] ) {
					// An older version of the block may also hold HTML. That copy would go out of date.
					$slot = $block['void'] ? self::read_php_slot( $slot ) : null;
					if ( $slot ) {
						$slots[ $index . '.' . $number ] = $slot;
					}
					continue;
				}

				$elements = self::find_elements( $content, $block['chunks'], $slot['find'] );

				// Two matches would make it unclear which one is stored in the block.
				if ( ! $slot['many'] && 1 !== count( $elements ) ) {
					continue;
				}

				foreach ( $elements as $nth => $element ) {
					$one         = $slot;
					$one['attr'] = str_replace( '%d', (string) $nth, $slot['attr'] );
					$one['el']   = $element;
					$one         = self::read_html_slot( $content, $one );

					if ( $one ) {
						$slots[ $index . '.' . $number . ( $slot['many'] ? '.' . $nth : '' ) ] = $one;
					}
				}
			}
		}

		return $slots;
	}

	/** Whether a block shows what is stored in it, rather than a value from somewhere else. */
	private static function is_own_content( $block ) {
		if ( false !== strpos( $block['raw'], '"bindings"' ) || preg_match( '/"(imageFill|useFeaturedImage)":true/', $block['raw'] ) ) {
			return false;
		}
		return false === strpos( $block['raw'], '"dynamicContent"' ) || false === strpos( $block['raw'], '"enable":true' );
	}

	/** Read the value of a part that is in the HTML. */
	private static function read_html_slot( $content, $slot ) {
		$el = $slot['el'];

		if ( 'image' === $slot['type'] ) {
			$src = self::get_attr( self::cut( $content, $el['open'] ), 'src' );
			if ( '' === $src ) {
				return null;
			}
			$slot['field'] = 'image';
			$slot['value'] = self::attached_id( $slot );
			$slot['hash']  = md5( $src );
			return $slot;
		}

		if ( 'button' === $slot['type'] ) {
			$slot['label_el'] = $el;
			if ( isset( $slot['inner'] ) ) {
				$inner = self::find_elements( $content, array( $el['inner'] ), $slot['inner'] );
				if ( 1 !== count( $inner ) ) {
					return null;
				}
				$slot['label_el'] = $inner[0];
			}
			$html = self::cut( $content, $slot['label_el']['inner'] );
			if ( false !== strpos( $html, '<' ) || 'a' !== $el['tag'] ) {
				return null;
			}
			return self::button_slot( $slot, self::to_plain( $html ), self::get_attr( self::cut( $content, $el['open'] ), 'href' ) );
		}

		return self::text_slot( $slot, self::cut( $content, $el['inner'] ) );
	}

	/** Read the value of a part that is only in the block attributes. */
	private static function read_php_slot( $slot ) {
		$value = isset( $slot['attrs']->{$slot['attr']} ) ? $slot['attrs']->{$slot['attr']} : null;

		if ( ! is_string( $value ) ) {
			return null;
		}

		if ( 'button' === $slot['type'] ) {
			$link = isset( $slot['attrs']->{$slot['link']} ) ? $slot['attrs']->{$slot['link']} : '';
			return is_string( $link ) && false === strpos( $value, '<' ) ? self::button_slot( $slot, self::to_plain( $value ), $link ) : null;
		}

		return self::text_slot( $slot, $value );
	}

	/** Complete a button. */
	private static function button_slot( $slot, $text, $url ) {
		if ( '' === $text ) {
			return null;
		}
		$slot['field'] = 'button';
		$slot['value'] = array(
			'text' => $text,
			'url'  => $url,
		);
		$slot['hash']  = md5( $text . '|' . $url );

		return $slot;
	}

	/** Complete a text. Null when it holds something the small editor cannot keep intact. */
	private static function text_slot( $slot, $html ) {
		$html = trim( $html );

		if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
			return null;
		}

		// Text from a shortcode, and images or icons inside the text.
		if ( preg_match( '/\[[a-z_][^\]]*\]/i', $html ) ) {
			return null;
		}
		if ( preg_match_all( '/<\/?([a-z][a-z0-9-]*)/i', $html, $tags ) && array_diff( array_map( 'strtolower', $tags[1] ), array_keys( self::inline_tags() ) ) ) {
			return null;
		}

		$has_tags = false !== strpos( $html, '<' );

		if ( 'plain' === $slot['type'] && $has_tags ) {
			return null;
		}

		$slot['field'] = 'rich' === $slot['type'] || $has_tags ? 'richtext' : 'text';
		$slot['value'] = 'text' === $slot['field'] ? self::to_plain( $html ) : $html;
		$slot['hash']  = md5( $html );

		return $slot;
	}

	/** The image a block uses now, as attachment ID. */
	private static function attached_id( $slot ) {
		$attrs = $slot['attrs'];

		switch ( $slot['block']['name'] ) {
			case 'core/media-text':
				return isset( $attrs->mediaId ) ? absint( $attrs->mediaId ) : 0;
			case 'uagb/info-box':
				return isset( $attrs->iconImage->id ) ? absint( $attrs->iconImage->id ) : 0;
			default:
				return isset( $attrs->id ) ? absint( $attrs->id ) : 0;
		}
	}

	/*
	 * Small HTML helpers. They work on positions, so nothing else in the content changes.
	 */

	/** Cut a range out of the content. */
	private static function cut( $content, $range ) {
		return substr( $content, $range[0], $range[1] - $range[0] );
	}

	/**
	 * Find elements by tag or class.
	 *
	 * @param string $content Content.
	 * @param array  $chunks  Ranges to look in.
	 * @param array  $find    array( 'tag', expression ) or array( 'class', name, optional tag inside it ).
	 * @return array<int, array> tag, open (range of the opening tag) and inner (range between the tags).
	 */
	private static function find_elements( $content, $chunks, $find ) {
		$found = array();

		foreach ( $chunks as $chunk ) {
			$html = self::cut( $content, $chunk );
			$tag  = 'tag' === $find[0] ? $find[1] : '[a-z][a-z0-9]*';

			if ( ! preg_match_all( '/<(' . $tag . ')(?=[\s>\/])(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>/i', $html, $matches, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}

			foreach ( $matches[0] as $i => $match ) {
				if ( 'class' === $find[0] && ! in_array( $find[1], preg_split( '/\s+/', self::get_attr( $match[0], 'class' ) ), true ) ) {
					continue;
				}

				$name  = strtolower( $matches[1][ $i ][0] );
				$open  = array( $chunk[0] + $match[1], $chunk[0] + $match[1] + strlen( $match[0] ) );
				$inner = array( $open[1], $open[1] );

				if ( 'img' !== $name ) {
					$close = self::find_close( $html, $name, $match[1] + strlen( $match[0] ) );
					if ( null === $close ) {
						continue;
					}
					$inner[1] = $chunk[0] + $close;
				}

				if ( isset( $find[2] ) ) {
					$found = array_merge( $found, self::find_elements( $content, array( $inner ), array( 'tag', $find[2] ) ) );
					continue;
				}

				$found[] = array(
					'tag'   => $name,
					'open'  => $open,
					'inner' => $inner,
				);
			}
		}

		return $found;
	}

	/** Position of the closing tag that matches an opening tag, or null. */
	private static function find_close( $html, $tag, $from ) {
		if ( ! preg_match_all( '/<(\/?)' . $tag . '(?=[\s>\/])[^>]*>/i', $html, $matches, PREG_OFFSET_CAPTURE, $from ) ) {
			return null;
		}

		$depth = 1;

		foreach ( $matches[0] as $i => $match ) {
			$depth += '/' === $matches[1][ $i ][0] ? -1 : 1;
			if ( 0 === $depth ) {
				return $match[1];
			}
		}

		return null;
	}

	/** Read an attribute from an opening tag. */
	private static function get_attr( $tag, $name ) {
		if ( preg_match( '/\s' . preg_quote( $name, '/' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag, $match ) ) {
			return html_entity_decode( isset( $match[2] ) ? $match[2] : $match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		return '';
	}

	/** Set an attribute on an opening tag. */
	private static function set_attr( $tag, $name, $value ) {
		$new     = $name . '="' . htmlspecialchars( $value, ENT_COMPAT, 'UTF-8' ) . '"';
		$pattern = '/(\s)' . preg_quote( $name, '/' ) . '\s*=\s*(?:"[^"]*"|\'[^\']*\')/i';

		if ( preg_match( $pattern, $tag ) ) {
			return preg_replace_callback(
				$pattern,
				static function ( $match ) use ( $new ) {
					return $match[1] . $new;
				},
				$tag,
				1
			);
		}

		return preg_replace_callback(
			'/\s*(\/?>)$/',
			static function ( $match ) use ( $new ) {
				return ' ' . $new . $match[1];
			},
			$tag,
			1
		);
	}

	/** HTML to the plain text a visitor reads. */
	private static function to_plain( $html ) {
		return trim( html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/** Plain text to HTML, the way the block editor stores it. */
	private static function to_html( $text ) {
		return htmlspecialchars( $text, ENT_NOQUOTES, 'UTF-8' );
	}

	/** The inline formatting a text may hold. */
	private static function inline_tags() {
		$common = array(
			'class' => true,
			'id'    => true,
			'style' => true,
		);
		$tags   = array_fill_keys( array( 'strong', 'b', 'em', 'i', 'span', 'mark', 'sub', 'sup', 'code', 'kbd', 's', 'del', 'ins', 'u', 'small', 'cite', 'q', 'abbr' ), $common );

		$tags['br'] = array();
		$tags['a']  = $common + array(
			'href'       => true,
			'target'     => true,
			'rel'        => true,
			'title'      => true,
			'aria-label' => true,
			'data-type'  => true,
			'data-id'    => true,
		);

		return $tags;
	}

	/** Clean the HTML from the small editor: inline formatting only, with a line break between paragraphs. */
	private static function clean_rich( $html, $old ) {
		$html = preg_replace( '#</(?:p|div)>\s*(?:<(?:p|div)[^>]*>)?#i', '<br>', (string) $html );
		$html = preg_replace( '#^\s*<(?:p|div)[^>]*>#i', '', $html );
		$html = preg_replace( '#<(?:p|div)[^>]*>#i', '<br>', $html );
		$html = wp_kses( str_replace( '<!--', '&lt;!--', preg_replace( '/<!--.*?-->/s', '', $html ) ), self::inline_tags() );

		// The browser adds styles while typing. Only styles that were already there stay.
		$bare = static function ( $style ) {
			return strtolower( preg_replace( '/[\s;]+/', '', html_entity_decode( $style, ENT_QUOTES ) ) );
		};
		preg_match_all( '/\sstyle="([^"]*)"/i', $old, $known );
		$known = array_map( $bare, $known[1] );
		$html  = preg_replace_callback(
			'/\sstyle="([^"]*)"/i',
			static function ( $match ) use ( $known, $bare ) {
				return in_array( $bare( $match[1] ), $known, true ) ? $match[0] : '';
			},
			$html
		);
		$html  = preg_replace( '#<span>(.*?)</span>#is', '$1', $html );
		$html  = preg_replace( '#(?:\s|&nbsp;|<br\s*/?>)+$#i', '', $html );

		return trim( preg_replace( '#<br\s*/?>#i', '<br>', $html ) );
	}

	/*
	 * Showing the page.
	 */

	/**
	 * Add the Bolt Edit attributes to the content of the page that is being viewed.
	 *
	 * Runs before anything else touches the content, so it is still the stored content with block comments.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function mark_content( $content ) {
		if ( ! self::is_on() || is_admin() || ! is_singular() || is_preview() || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) || Bolt_Edit_Plugin::in_iframe() ) {
			return $content;
		}

		$post = get_post();

		// Content that differs from the stored page, such as one part of a page in several parts, is not safe to save back.
		if ( ! $post || (int) get_queried_object_id() !== (int) $post->ID || $content !== $post->post_content || post_password_required( $post ) || ! self::can_edit_post( $post ) ) {
			return $content;
		}

		$edits = array();
		$marks = array();

		foreach ( self::find_slots( $content ) as $key => $slot ) {
			$attributes = self::field_attributes( self::PREFIX . $post->ID . '.' . $key, $slot );

			if ( $slot['php'] ) {
				$marks[ $slot['index'] ]['slot']     = $slot;
				$marks[ $slot['index'] ]['fields'][] = array( $attributes, $slot['find'] );
				continue;
			}

			$edits[] = self::attributes_edit( $slot['el'], $attributes );

			if ( 'button' === $slot['field'] && $slot['label_el']['open'] !== $slot['el']['open'] ) {
				$label   = self::cut( $content, $slot['label_el']['open'] );
				$edits[] = array( $slot['label_el']['open'], self::set_attr( $label, 'class', self::get_attr( $label, 'class' ) . ' bolt-edit-button__text' ) );
			}
		}

		foreach ( $marks as $mark ) {
			$attrs                = clone $mark['slot']['attrs'];
			$attrs->{self::MARK}  = $mark['fields'];
			$edits[]              = self::attrs_edit( $mark['slot']['block'], $attrs );
		}

		return self::apply( $content, $edits );
	}

	/**
	 * Add the attributes to a block that PHP renders.
	 *
	 * @param string $html  Block HTML.
	 * @param array  $block Parsed block.
	 * @return string
	 */
	public static function mark_rendered_block( $html, $block ) {
		if ( empty( $block['attrs'][ self::MARK ] ) || ! is_array( $block['attrs'][ self::MARK ] ) || ! self::is_on() || ! Bolt_Edit_Plugin::can_edit() ) {
			return $html;
		}

		$edits = array();

		foreach ( $block['attrs'][ self::MARK ] as $field ) {
			$elements = self::find_elements( $html, array( array( 0, strlen( $html ) ) ), $field[1] );
			if ( $elements ) {
				$edits[] = self::attributes_edit( $elements[0], $field[0] );
			}
		}

		return self::apply( $html, $edits );
	}

	/** The change that puts attributes right after the tag name. */
	private static function attributes_edit( $element, $attributes ) {
		$at = $element['open'][0] + 1 + strlen( $element['tag'] );

		return array( array( $at, $at ), $attributes );
	}

	/** The attributes the Edit button looks for. */
	private static function field_attributes( $id, $slot ) {
		$attributes = array(
			'data-bolt-edit-field' => $id,
			'data-bolt-edit-type'  => $slot['field'],
			'data-bolt-edit-label' => $slot['label'],
			'data-bolt-edit-hash'  => $slot['hash'],
		);

		if ( 'image' === $slot['field'] ) {
			$attributes['data-bolt-edit-attachment-id'] = (string) $slot['value'];
		} elseif ( 'button' === $slot['field'] ) {
			$attributes['data-bolt-edit-max-length'] = '120';
		} else {
			// The stored text, so quotes and emoji that WordPress only changes on screen are not saved back.
			$attributes['data-bolt-edit-value']      = $slot['value'];
			$attributes['data-bolt-edit-max-length'] = (string) self::MAX_TEXT;
		}

		$html = '';
		foreach ( $attributes as $name => $value ) {
			$html .= ' ' . $name . '="' . str_replace( array( '[', ']' ), array( '&#091;', '&#093;' ), htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ) ) . '"';
		}

		return $html;
	}

	/*
	 * Saving.
	 */

	/**
	 * Save one text or image into its page.
	 *
	 * @param WP_REST_Request $request Request with id, value and hash.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save( WP_REST_Request $request ) {
		$id   = (string) $request->get_param( 'id' );
		$path = explode( '.', substr( $id, strlen( self::PREFIX ) ), 2 );
		$post = isset( $path[1] ) ? get_post( absint( $path[0] ) ) : null;

		if ( ! self::is_on() || ! self::can_edit_post( $post ) ) {
			return new WP_Error( 'bolt_edit_forbidden', __( 'You cannot edit this page.', 'bolt-edit' ), array( 'status' => 403 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/post.php';

		$locked_by = wp_check_post_lock( $post->ID );
		if ( $locked_by ) {
			$user = get_userdata( $locked_by );
			/* translators: %s: user name */
			return new WP_Error( 'bolt_edit_locked', sprintf( __( '%s is editing this page in WordPress right now. Try again later.', 'bolt-edit' ), $user ? $user->display_name : __( 'Unknown user', 'bolt-edit' ) ), array( 'status' => 409 ) );
		}

		$content = $post->post_content;
		$slots   = self::find_slots( $content );
		$slot    = isset( $slots[ $path[1] ] ) ? $slots[ $path[1] ] : null;

		if ( ! $slot || $slot['hash'] !== (string) $request->get_param( 'hash' ) ) {
			return new WP_Error( 'bolt_edit_changed', __( 'This page was changed in the meantime. Reload the page and try again.', 'bolt-edit' ), array( 'status' => 409 ) );
		}

		$edits = self::value_edits( $content, $slot, $request->get_param( 'value' ) );

		if ( is_wp_error( $edits ) ) {
			return $edits;
		}

		$new_content = self::apply( $content, $edits );
		$new_slots   = self::find_slots( $new_content );
		$saved       = isset( $new_slots[ $path[1] ] ) ? $new_slots[ $path[1] ] : null;

		// A save may never change the structure of the page.
		if ( ! $saved || wp_list_pluck( self::read_blocks( $new_content ), 'name' ) !== wp_list_pluck( self::read_blocks( $content ), 'name' ) ) {
			return self::not_saved();
		}

		if ( $new_content !== $content ) {
			// The new value is already clean. Filtering the rest of the page again could remove markup an administrator put there.
			kses_remove_filters();
			$result = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => $new_content,
					)
				),
				true
			);
			kses_init();

			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		Bolt_Edit_Activity::record(
			$id,
			array(
				'type'  => $saved['field'],
				'label' => $saved['label'],
			),
			$slot['value'],
			$saved['value'],
			$post->ID
		);

		/** This action is documented in includes/class-bolt-edit-fields.php */
		do_action( 'bolt_edit_saved', $id, $saved['value'] );

		$response = array(
			'id'    => $id,
			'type'  => $saved['field'],
			'value' => $saved['value'],
			'hash'  => $saved['hash'],
		);

		if ( 'image' === $saved['field'] ) {
			$response['image'] = Bolt_Edit_Fields::get_image_data( $saved['value'], self::image_size( $saved, $saved['value'] ) );
		}

		return rest_ensure_response( $response );
	}

	/** The error for a save that would break the page. */
	private static function not_saved() {
		return new WP_Error( 'bolt_edit_structure', __( 'This text could not be saved.', 'bolt-edit' ), array( 'status' => 500 ) );
	}

	/**
	 * The changes to the content for a new value.
	 *
	 * @param string $content Post content.
	 * @param array  $slot    Editable part.
	 * @param mixed  $value   Submitted value.
	 * @return array|WP_Error
	 */
	private static function value_edits( $content, $slot, $value ) {
		if ( 'image' === $slot['field'] ) {
			return self::image_edits( $content, $slot, absint( $value ) );
		}

		$empty = new WP_Error( 'bolt_edit_empty', __( 'Fill in a text.', 'bolt-edit' ), array( 'status' => 400 ) );
		$attrs = self::copy( $slot['attrs'] );
		$edits = array();

		if ( 'button' === $slot['field'] ) {
			$value = is_array( $value ) ? $value : array();
			$text  = self::one_line( isset( $value['text'] ) ? $value['text'] : '' );
			$url   = isset( $value['url'] ) && is_scalar( $value['url'] ) ? esc_url_raw( trim( (string) $value['url'] ) ) : '';

			if ( '' === $text ) {
				return $empty;
			}
			// The popup shows "#" as an empty link.
			if ( '' === $url && '' !== $slot['value']['url'] ) {
				$url = '#';
			}

			if ( ! $slot['php'] ) {
				if ( '' !== $url ) {
					$edits[] = array( $slot['el']['open'], self::set_attr( self::cut( $content, $slot['el']['open'] ), 'href', $url ) );
				}
				$edits[] = array( $slot['label_el']['inner'], self::to_html( $text ) );
			}
			if ( '' !== $slot['attr'] ) {
				$attrs->{$slot['attr']} = self::to_html( $text );
				if ( '' !== $url ) {
					$attrs->{$slot['link']} = $url;
				}
				$edits[] = self::attrs_edit( $slot['block'], $attrs );
			}

			return $edits;
		}

		if ( ! is_scalar( $value ) ) {
			return $empty;
		}

		$old  = $slot['php'] ? (string) $slot['attrs']->{$slot['attr']} : self::cut( $content, $slot['el']['inner'] );
		$html = 'text' === $slot['field'] ? self::to_html( self::one_line( $value ) ) : self::clean_rich( $value, $old );

		if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
			return $empty;
		}

		if ( ! $slot['php'] ) {
			$edits[] = array( $slot['el']['inner'], $html );
		}
		// A linked list item repeats its text in the label of the link.
		if ( 'uagb/icon-list-child' === $slot['block']['name'] ) {
			foreach ( self::find_elements( $content, $slot['block']['chunks'], array( 'tag', 'a' ) ) as $link ) {
				$tag = self::cut( $content, $link['open'] );
				if ( $link['open'][1] <= $slot['el']['open'][0] && '' !== self::get_attr( $tag, 'aria-label' ) ) {
					$edits[] = array( $link['open'], self::set_attr( $tag, 'aria-label', self::to_plain( preg_replace( '/<[^>]+>/', '', $html ) ) ) );
				}
			}
		}
		if ( '' !== $slot['attr'] ) {
			if ( ! self::set_path( $attrs, explode( '.', $slot['attr'] ), $html ) ) {
				return self::not_saved();
			}
			$edits[] = self::attrs_edit( $slot['block'], $attrs );
		}

		return $edits;
	}

	/** A copy of block attributes that can be changed safely. */
	private static function copy( $attrs ) {
		return json_decode( wp_json_encode( $attrs ) );
	}

	/** One line of plain text. */
	private static function one_line( $value ) {
		$value = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value ) : '';
		return trim( mb_substr( preg_replace( '/[\r\n\t ]+/', ' ', $value ), 0, self::MAX_TEXT ) );
	}

	/** Set a value deep inside the block attributes. */
	private static function set_path( $target, $path, $value ) {
		$last = array_pop( $path );

		foreach ( $path as $step ) {
			if ( is_array( $target ) && isset( $target[ (int) $step ] ) ) {
				$target = $target[ (int) $step ];
			} elseif ( is_object( $target ) && isset( $target->{$step} ) ) {
				$target = $target->{$step};
			} else {
				return false;
			}
		}

		if ( ! is_object( $target ) ) {
			return false;
		}

		$target->{$last} = $value;
		return true;
	}

	/** The change that writes new attributes into a block comment. */
	private static function attrs_edit( $block, $attrs ) {
		$raw = serialize_block_attributes( $attrs );

		return '' === $block['raw']
			? array( array( $block['raw_at'], $block['raw_at'] ), ' ' . $raw )
			: array( array( $block['raw_at'], $block['raw_at'] + strlen( $block['raw'] ) ), $raw );
	}

	/** Apply changes, from the end of the content to the start so that positions stay right. */
	private static function apply( $content, $edits ) {
		usort(
			$edits,
			static function ( $a, $b ) {
				return $b[0][0] - $a[0][0];
			}
		);

		foreach ( $edits as $edit ) {
			$content = substr( $content, 0, $edit[0][0] ) . $edit[1] . substr( $content, $edit[0][1] );
		}

		return $content;
	}

	/*
	 * Images.
	 */

	/** The size a block shows, when the new image has it. */
	private static function image_size( $slot, $attachment_id ) {
		$attrs = $slot['attrs'];
		$keys  = array(
			'uagb/info-box'   => 'imageSize',
			'core/media-text' => 'mediaSizeSlug',
		);
		$key   = isset( $keys[ $slot['block']['name'] ] ) ? $keys[ $slot['block']['name'] ] : 'sizeSlug';
		$size  = isset( $attrs->{$key} ) && is_string( $attrs->{$key} ) ? $attrs->{$key} : 'full';
		$meta  = wp_get_attachment_metadata( $attachment_id );

		return isset( $meta['sizes'][ $size ] ) ? $size : 'full';
	}

	/** The changes to the content for a new image. */
	private static function image_edits( $content, $slot, $attachment_id ) {
		$size  = self::image_size( $slot, $attachment_id );
		$image = wp_attachment_is_image( $attachment_id ) ? Bolt_Edit_Fields::get_image_data( $attachment_id, $size ) : null;

		if ( ! $image ) {
			return new WP_Error( 'bolt_edit_image', __( 'Choose an image.', 'bolt-edit' ), array( 'status' => 400 ) );
		}

		$name  = $slot['block']['name'];
		$attrs = self::copy( $slot['attrs'] );
		$tag   = self::cut( $content, $slot['el']['open'] );
		$old   = self::get_attr( $tag, 'src' );
		$title = get_the_title( $attachment_id );
		$edits = array();

		$tag = self::set_attr( $tag, 'src', $image['url'] );
		$tag = self::set_attr( $tag, 'alt', $image['alt'] );

		if ( 'uagb/image' === $name ) {
			$olds = array( $old );
			foreach ( array( 'url', 'urlTablet', 'urlMobile' ) as $key ) {
				if ( ! empty( $attrs->{$key} ) && is_string( $attrs->{$key} ) ) {
					$olds[]        = $attrs->{$key};
					$attrs->{$key} = $image['url'];
				}
			}
			$srcset = self::get_attr( $tag, 'srcset' );
			if ( '' !== $srcset ) {
				$tag = self::set_attr( $tag, 'srcset', str_replace( array_unique( $olds ), $image['url'], $srcset ) );
			}
			$attrs->url           = $image['url'];
			$attrs->id            = $attachment_id;
			$attrs->alt           = $image['alt'];
			$attrs->title         = $title;
			$attrs->naturalWidth  = $image['width'];
			$attrs->naturalHeight = $image['height'];

			$presentation = isset( $attrs->imgRole ) && 'presentation' === $attrs->imgRole;
			$tag          = self::set_attr( $tag, 'alt', $presentation ? '' : $image['alt'] );
			$tag          = self::set_attr( $tag, 'title', $presentation ? '' : $title );
			$tag          = self::set_attr( $tag, 'class', 'uag-image-' . $attachment_id );

			if ( empty( $attrs->width ) ) {
				$tag = self::set_attr( $tag, 'width', (string) $image['width'] );
			}
			if ( empty( $attrs->height ) ) {
				$tag = self::set_attr( $tag, 'height', (string) $image['height'] );
			}
			if ( ! empty( $attrs->customHeightSetDesktop ) && empty( $attrs->objectFit ) ) {
				$attrs->objectFit = 'cover';
			}
		} elseif ( 'uagb/info-box' === $name ) {
			$data = wp_prepare_attachment_for_js( $attachment_id );

			$attrs->iconImage = (object) array(
				'id'     => $attachment_id,
				'url'    => $data['url'],
				'alt'    => $image['alt'],
				'title'  => $title,
				'width'  => isset( $data['width'] ) ? $data['width'] : 0,
				'height' => isset( $data['height'] ) ? $data['height'] : 0,
				'type'   => 'image',
				'sizes'  => isset( $data['sizes'] ) ? $data['sizes'] : new stdClass(),
			);
			$attrs->imageSize = $size;
		} else {
			$key           = 'core/media-text' === $name ? 'mediaId' : 'id';
			$attrs->{$key} = $attachment_id;
			$class         = trim( preg_replace( '/(^|\s)wp-image-\d+/', '', self::get_attr( $tag, 'class' ) ) );
			$tag           = self::set_attr( $tag, 'class', trim( 'wp-image-' . $attachment_id . ' ' . $class ) );

			if ( 'core/media-text' === $name && ! empty( $attrs->mediaLink ) ) {
				$attrs->mediaLink = (string) get_attachment_link( $attachment_id );
			}
			// A fixed width and height would stretch an image with another shape, so fill the frame instead.
			if ( 'core/image' === $name && ! empty( $attrs->width ) && ! empty( $attrs->height ) && empty( $attrs->scale ) && preg_match( '/style="[^"]*(?<![-\w])width:/', $tag ) ) {
				$attrs->scale = 'cover';
				$tag          = preg_replace( '/(style="[^"]*?)(?<![-\w])width:/', '$1object-fit:cover;width:', $tag, 1 );
			}
			// A link to the image file itself follows the image.
			if ( isset( $attrs->linkDestination ) && 'media' === $attrs->linkDestination ) {
				foreach ( self::find_elements( $content, $slot['block']['chunks'], array( 'tag', 'a' ) ) as $link ) {
					if ( $link['inner'][0] <= $slot['el']['open'][0] && $link['inner'][1] >= $slot['el']['open'][1] ) {
						$edits[] = array( $link['open'], self::set_attr( self::cut( $content, $link['open'] ), 'href', (string) wp_get_attachment_url( $attachment_id ) ) );
					}
				}
			}
		}

		$edits[] = array( $slot['el']['open'], $tag );
		$edits[] = self::attrs_edit( $slot['block'], $attrs );

		return $edits;
	}

	/*
	 * Settings.
	 */

	/** The panel in Features. */
	public static function render_panel() {
		?>
		<div class="bolt-edit-content"><div class="bolt-edit-card bolt-edit-card--full">
			<?php Bolt_Edit_Admin_UI::intro( __( 'For existing websites', 'bolt-edit' ), __( 'Regular pages', 'bolt-edit' ) ); ?>
			<p class="bolt-edit-focus__lead"><?php esc_html_e( 'Use Bolt Edit on a website with a normal theme, such as Astra with Spectra. Click Edit on a page to change its texts and images. The change is saved in the WordPress page itself, so it stays when Bolt Edit is turned off.', 'bolt-edit' ); ?></p>
			<?php Bolt_Edit_Admin_UI::save_form_open( 'pages' ); ?>
				<div class="bolt-edit-setting-row bolt-edit-setting-row--first bolt-edit-focus__row"><span><strong><?php esc_html_e( 'Edit regular pages', 'bolt-edit' ); ?></strong><small><?php esc_html_e( 'Makes the headings, texts, buttons and images in the content of pages and posts clickable. Off leaves Bolt Edit as it is.', 'bolt-edit' ); ?></small></span><?php Bolt_Edit_Admin_UI::toggle( 'edit_pages', __( 'Edit regular pages', 'bolt-edit' ), self::is_on() ); ?></div>
			<?php Bolt_Edit_Admin_UI::save_form_close(); ?>
			<h3 class="bolt-edit-focus__title"><?php esc_html_e( 'Good to know', 'bolt-edit' ); ?></h3>
			<p class="bolt-edit-focus__sub"><?php esc_html_e( 'It works for pages made with the WordPress block editor. The header, footer, menus, widgets and forms, and pages made with Elementor or another pagebuilder, are left alone.', 'bolt-edit' ); ?></p>
			<p class="bolt-edit-focus__sub"><?php esc_html_e( 'Every change becomes a revision of the page, so you can always go back. Someone also needs permission in WordPress to edit the page.', 'bolt-edit' ); ?></p>
		</div></div>
		<?php
	}
}
