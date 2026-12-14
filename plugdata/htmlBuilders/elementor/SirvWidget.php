<?php
namespace SirvElementorWidget\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


class SirvWidget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'SIRV';
	}


	public function get_title() {
		return __( 'Sirv gallery', 'sirv' );
	}


	public function get_icon() {
		//return 'fa fa-picture-o';
		//return 'eicon-image-box';
		return 'eicon-image';
	}


	public function get_categories() {
		return [ 'general' ];
	}


	public function get_keywords(){
		return ['sirv', 'gallery'];
	}


	protected function register_controls() {

		$this->start_controls_section(
			'content_section',
			[
				'label' => __( 'Content', 'sirv' ),
				'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'sirv-gallery',
			[
				'label' => __( 'Sirv add media', 'sirv' ),
				'type' => 'sirvcontrol',
				'dynamic' => [
					'active' => true,
				],
				'description' => "You're adding Sirv gallery. Choose your image(s) or spin(s):"
			]
		);

		$this->add_control(
			'sirv-data-string',
			[
				'label' => __( 'View', 'sirv' ),
				'type' => \Elementor\Controls_Manager::HIDDEN,
				'default' => '',
			]
		);

		$this->end_controls_section();

	}


	protected function render() {

		$settings = $this->get_settings_for_display();

		//saved widget data is author-controlled and may not be a string; json_decode() throws a TypeError on arrays
		$dataString = isset($settings['sirv-data-string']) && is_string($settings['sirv-data-string']) ? $settings['sirv-data-string'] : '';
		$shData = json_decode($dataString, true);
		if(!is_array($shData)) $shData = array();


		$shortcodeId = isset($shData['shortcode']['id']) ? $this->toPositiveInt($shData['shortcode']['id']) : 0;
		$imagesData = isset($shData['images']['full']['imagesData']) ? $shData['images']['full']['imagesData'] : null;

		//a gallery wins over images, as in the editor preview (renderElementorControlShData in sirvControlManager.js)
		$content = '';
		if($shortcodeId){
			$content = do_shortcode('[sirv-gallery id="'. $shortcodeId . '"]');
		}else if(is_array($imagesData) && !empty($imagesData) && array_values($imagesData) === $imagesData){
			$content = $this->render_sirv_imgs($shData['images']['full']);
		}

		echo '<div>';

		if(\Elementor\Plugin::$instance->editor->is_edit_mode()){
			echo '<div class="sirv-elementor-click-overlay" style="position: absolute;top: 0;left: 0;bottom: 100%;right: 100%;width: 100%;height: 100%;z-index: 1000000;"></div>';

			//nothing to output: no data, no valid image, or a gallery that no longer exists
			if($content === ''){
				echo '<div class="sirv-empty-widget"><img class="sirv-empty-widget__img" src="'. SIRV_PLUGIN_SUBDIR_URL_PATH .'assets/logo.svg" /><div class="sirv-empty-widget__text">Sirv gallery</div></div>';
			}
		}

		echo $content;

		echo '</div>';

		//if(empty($settings['sirv-data-string'])) echo "<br>Hidden field is empty<br>"; else echo "<br>Hidden string: " . $settings['sirv-data-string'] . "<br>";

	}


	// $full is author-controlled JSON: validate every field and escape every output.
	protected function render_sirv_imgs($full){
		$placeholder_grey_params = 'q=1&w=10&colorize.color=efefef';

		$isResponsive = !empty($full['isResponsive']);
		//only an explicit false disables lazy loading; widgets saved without the field keep the Sirv default
		$isLazyLoadingOff = isset($full['isLazyLoading']) && $full['isLazyLoading'] === false;
		$width = isset($full['width']) ? absint($full['width']) : 0;
		$align = isset($full['align']) && in_array($full['align'], array('alignleft', 'aligncenter', 'alignright'), true) ? $full['align'] : '';
		$linkType = isset($full['linkType']) && in_array($full['linkType'], array('none', 'large', 'url'), true) ? $full['linkType'] : 'none';
		$customLink = isset($full['customLink']) && is_string($full['customLink']) ? $full['customLink'] : '';
		$isBlankWindow = !empty($full['isBlankWindow']);
		$isAltCaption = !empty($full['isAltCaption']);

		$sirvClass = $isResponsive ? 'Sirv' : '';

		//backward compatibility for old isLinkToBigImage
		if(!empty($full['linkToBigImage'])) $linkType = 'large';

		$this->add_render_attribute('figure', [
			'class' => ['sirv-flx', 'sirv-img-container', $align]
		]);

		if($width){
			//$style = $isResponsive ? "max-width: {$width}px;" : "width: {$width}px;";
			$style = "width: {$width}px;";
			$this->add_render_attribute('figure', 'style', $style);
		}

		$images = '';
		foreach ($full['imagesData'] as $index => $imageData) {
			if(!is_array($imageData)) continue;

			$origUrl = isset($imageData['origUrl']) && is_string($imageData['origUrl']) ? $imageData['origUrl'] : '';
			$modUrl = isset($imageData['modUrl']) && is_string($imageData['modUrl']) ? esc_url($imageData['modUrl']) : '';
			//an empty src would load the current page again
			if($modUrl === '') continue;
			$caption = isset($imageData['caption']) && is_string($imageData['caption']) ? $imageData['caption'] : '';
			$imgWidth = isset($imageData['img_width']) ? absint($imageData['img_width']) : 0;
			$imgHeight = isset($imageData['img_height']) ? absint($imageData['img_height']) : 0;

			//per-image key: attributes added to a shared key would accumulate across images
			$imgKey = 'figure__img_' . $index;
			$this->add_render_attribute($imgKey, 'class', [$sirvClass, 'sirv-img-container__img']);
			if($isResponsive && $isLazyLoadingOff) $this->add_render_attribute($imgKey, 'data-options', 'autostart: created;');

			$fcaption = '';
			if($caption !== ''){
				$this->add_render_attribute($imgKey, 'alt', $caption);
				if($isAltCaption){
					$fcaption = '<figcaption class="sirv-img-container__cap">'. esc_html($caption) .'</figcaption>';
				}
			}

			$img_size = $isResponsive ? array('width' => $imgWidth, 'height' => $imgHeight) : $this->calcImgSize($imgWidth, $imgHeight, $width);
			if($imgWidth) $this->add_render_attribute($imgKey, 'width', $img_size['width']);
			if($imgHeight) $this->add_render_attribute($imgKey, 'height', $img_size['height']);

			//origUrl may already carry profile params; add_query_arg() would rewrite them (dots in Sirv param names become underscores)
			if($isResponsive){
				//without origUrl the placeholder would be a bare query string that loads the current page again; Sirv JS loads data-src anyway
				$srcAttr = $origUrl === '' ? '' : ' src="' . esc_url($origUrl . (strpos($origUrl, '?') === false ? '?' : '&') . $placeholder_grey_params) . '"';
				$srcAttr .= ' data-src="' . $modUrl . '"';
			}else{
				$srcAttr = ' src="' . $modUrl . '"';
			}

			$imgTag = '<img '. $this->get_render_attribute_string( $imgKey ) . $srcAttr .'>';
			$build = '<figure '. $this->get_render_attribute_string( 'figure' ) .'>';
			//an empty href would reload the current page on click, so such a link is left out
			$linkTo = $linkType === 'none' ? '' : esc_url($linkType === 'url' ? $customLink : $origUrl);
			if($linkTo !== ''){
				$blankAttr = $isBlankWindow ? ' target="_blank"' : '';

				$build .= '<a class="sirv-img-container__link"'. $blankAttr .' href="'. $linkTo .'">' . $imgTag . '</a>';
			}else{
				$build .= $imgTag;
			}
			$build .= $fcaption .'</figure>' . PHP_EOL;

			$images .= $build;

		}


		return $images;

	}


	// same rule as toPositiveInt() in assets/js/sirvControlManager.js; JSON.parse there cannot tell 5 from 5.0, so integral floats count too
	protected function toPositiveInt($value){
		if(is_string($value) && preg_match('/^\d+$/D', $value)) $value = (int) $value;
		if(is_float($value) && $value >= 1 && $value <= PHP_INT_MAX && floor($value) == $value) $value = (int) $value;

		return (is_int($value) && $value > 0) ? $value : 0;
	}


	protected function calcImgSize($orig_width, $orig_height, $width){
		$size = array('width' => $orig_width, 'height' => $orig_height);

			if($width && $orig_width){
					$size['width'] = $width;
					$size['height'] = floor( $width * $this->calcProportion($orig_width, $orig_height) );
			}

    return $size;
	}


	protected function calcProportion($width, $height){
		return (int)$height / (int)$width;
	}

	/**
	 * Render the widget output in the editor.
	 *
	 * Written as a Backbone JavaScript template and used to generate the live preview.
	 *
	 * @since 1.1.0
	 *
	 * @access protected
	 */
	/*protected function _content_template() {

	}*/

}
