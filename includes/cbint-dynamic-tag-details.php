<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

use Elementor\Controls_Manager;
use ElementorPro\Modules\DynamicTags\Tags\Base\Data_Tag;
use ElementorPro\Modules\DynamicTags\Module;

class Elementor_Dynamic_Tag_Property_Manager_Gallery extends \Elementor\Core\DynamicTags\Data_Tag {

    public function get_name(): string {
        return 'greatpm-gallery-tag';
    }

    public function get_title(): string {
        return esc_html__( 'Property Manager Gallery', 'greatpm' );
    }

    public function get_group() {
        return Module::POST_GROUP;
    }

    public function get_categories() {
        return [ Module::GALLERY_CATEGORY ];
    }


    public function get_value( array $options = [] ) {
        $value = [];
        $images = [];
        $blocks = parse_blocks( get_the_content() );

        foreach ( $blocks as $block ) {
            if ( 'core/image' === $block['blockName'] ) {
                $images[] = get_post( $block['attrs']['id'] );
            }
            if ( 'core/gallery' === $block['blockName'] ) {
                foreach ( $block['innerBlocks'] as $inner_block ) {
                    if ( 'core/image' === $inner_block['blockName'] ) {
                        $images[] = get_post( $inner_block['attrs']['id'] );
                    }
                }
            }
        }

        $featured_image = get_post_thumbnail_id(get_the_ID());
        $media_gallery = carbon_get_post_meta(get_the_ID(), 'greatpm_media_gallery');
        if ( $featured_image )  { array_unshift($media_gallery, $featured_image); }

        foreach ( $media_gallery as $image ) {
            if ( ! in_array( $image, array_column( $value, 'id' ), true ) ) {
                $value[] = [
                    'id' => $image,
                ];
            }
        }

        return $value;
    }



}

