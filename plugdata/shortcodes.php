<?php

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

function sirv_gallery($atts){

    //if(is_admin()) return false;

    wp_enqueue_style('sirv-gallery', plugins_url('/css/wp-sirv-gallery.css', __FILE__));
    //wp_enqueue_script('sirv-js', 'https://scripts.sirv.com/sirv.js', array(), false, true);

    extract(shortcode_atts( array('id' => ''), $atts));

    global $wpdb;

    $table_name = $wpdb->base_prefix . 'sirv_shortcodes';

    $row =  $wpdb->get_row("SELECT * FROM $table_name WHERE id = " . intval($id), ARRAY_A);

    if (empty($row)) return;

    //sirv_safe_unserialize() returns the raw value for data it cannot read; damaged rows must not break the page
    $items_data = sirv_safe_unserialize($row['images']);
    if(!is_array($items_data)) $items_data = array();
    $shortcode_options = sirv_safe_unserialize($row['shortcode_options']);
    if(!is_array($shortcode_options)) $shortcode_options = array();

    foreach (array('global_options', 'spin_options', 'zgallery_data_options') as $group) {
        if(!isset($shortcode_options[$group]) || !is_array($shortcode_options[$group])) $shortcode_options[$group] = array();
    }
    if(empty($shortcode_options['zgallery_data_options']['thumbnails']) || !is_string($shortcode_options['zgallery_data_options']['thumbnails'])) $shortcode_options['zgallery_data_options']['thumbnails'] = 'bottom';

    $items = array();
    $captions = array();

    foreach ($items_data as $item) {
        if(!is_array($item) || !isset($item['url']) || !is_string($item['url']) || $item['url'] === '') continue;

        $image_width = array_key_exists('image_width', $item) ? $item['image_width'] : 0;
        $image_height = array_key_exists('image_height', $item) ? $item['image_height'] : 0;
        $caption = isset($item['caption']) && is_string($item['caption']) ? stripslashes($item['caption']) : '';
        array_push($items, array(
            'url' =>$item['url'],
            'image_width'=> $image_width,
            'image_height'=> $image_height,
            'caption' => $caption,
            'type' => isset($item['type']) ? $item['type'] : ''
        ));
        array_push($captions, $caption);
    }

    //an empty gallery renders nothing, so callers such as the Elementor widget can show their placeholder
    if (empty($items)) return '';

    $options = array(
        'width' => $row['width'],
        'height' => 'auto',
        'link_image' => filter_var($row['link_image'], FILTER_VALIDATE_BOOLEAN),
        'profile' => trim($row['profile']),
        'show_caption' => filter_var($row['show_caption'], FILTER_VALIDATE_BOOLEAN),
        'is_gallery' => filter_var($row['use_as_gallery'], FILTER_VALIDATE_BOOLEAN),
        'apply_zoom' => filter_var($row['use_sirv_zoom'], FILTER_VALIDATE_BOOLEAN),
        'thumbnails_height' => $row['thumbs_height'],
        'gallery_styles' => $row['gallery_styles'],
        'gallery_align' => $row['align'],
        'zgallery_data_options' => $shortcode_options['zgallery_data_options'],
        'zgallery_thumbs_position' => $shortcode_options['zgallery_data_options']['thumbnails'],
        'spin_options' => $shortcode_options['spin_options'],
        'global_options' => $shortcode_options['global_options']
    );

    $gallery = null;
    $dependencies = array('jquery');

    /*global $pagenow;
    if ( !in_array($pagenow, array('post-new.php', 'post.php', 'edit-tags.php')) ) {
        $dependencies[] = 'sirv-js';
    } */

    wp_enqueue_script('sirv-gallery-mv-viewer', plugins_url('/js/wp-sirv-mv-gallery.js', __FILE__), $dependencies, SIRV_PLUGIN_VERSION, true);
    require_once 'sirv-gallery-mv.php';
    $gallery = new Sirv_Gallery_MV($options, $items, $captions);

    return $gallery->render();
}

add_shortcode( 'sirv-gallery', 'sirv_gallery' );
?>
