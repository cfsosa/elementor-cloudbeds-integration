<?php

/**
* Template Name: Property Card
* Description: A custom template for displaying a protertie inside a query
*/

$post_id = isset($post_id) ? $post_id : 0;

// Main Fields
$bedrooms = carbon_get_post_meta(get_the_ID(), 'greatpm_property_bedrooms');
$bathrooms = carbon_get_post_meta(get_the_ID(), 'greatpm_property_bathrooms');
$area = carbon_get_post_meta(get_the_ID(), 'greatpm_property_area');
$parking_sloths = carbon_get_post_meta(get_the_ID(), 'greatpm_property_parking_sloths');
$guests = carbon_get_post_meta(get_the_ID(), 'greatpm_property_guests');

// Pricing Fields
$daily_price = carbon_get_post_meta(get_the_ID(), 'greatpm_property_daily_price_show') ? carbon_get_post_meta(get_the_ID(), 'greatpm_property_daily_price') : null;
$monthly_price = carbon_get_post_meta(get_the_ID(), 'greatpm_property_monthly_price_show') ? carbon_get_post_meta(get_the_ID(), 'greatpm_property_monthly_price') : null;
$sale_price = carbon_get_post_meta(get_the_ID(), 'greatpm_property_sale_price_show') ? carbon_get_post_meta(get_the_ID(), 'greatpm_property_sale_price') : null;
$annual_property_taxes = carbon_get_post_meta(get_the_ID(), 'greatpm_property_annual_property_taxes');
$monthly_hoa = carbon_get_post_meta(get_the_ID(), 'greatpm_property_monthly_hoa');


// Listing Info Fields
$is_furnished = carbon_get_post_meta(get_the_ID(), 'greatpm_property_is_furnished');
$available = carbon_get_post_meta(get_the_ID(), 'greatpm_property_available');
$airbnb_url = carbon_get_post_meta(get_the_ID(), 'greatpm_property_airbnb_url');
$map_location = carbon_get_post_meta(get_the_ID(), 'greatpm_property_map_location');

// Custom Portfolio Meta Box Data
$selected_portfolio_id = get_post_meta(get_the_ID(), 'selected_portfolio', true);
$selected_portfolio = get_post($selected_portfolio_id);
$selected_agent_id = get_post_meta($selected_portfolio->ID, 'selected_agent', true);
$selected_agent = get_post($selected_agent_id);



/* Gallery Fields */
$featured_image = wp_get_attachment_url( get_post_thumbnail_id(get_the_ID()), 'large' );
$media_gallery = carbon_get_post_meta(get_the_ID(), 'greatpm_media_gallery');

if ( !$featured_image && count($media_gallery) > 0)  { $featured_image = wp_get_attachment_image_src(intval($media_gallery[0]), 'large')[0]; }

?>

<div class="property-card" data-lat="<?php echo $map_location['lat']; ?>" data-lng="<?php echo $map_location['lng']; ?>" data-zoom="<?php echo $map_location['zoom']; ?>" data-property="<?php echo get_the_ID(); ?>">
    <a href="<?php echo get_permalink(get_the_ID()) ?>" target="_blank">
        <div class="card-header" style="height:192px;">
            <img src="<?php echo esc_url($featured_image); ?>" alt="<?php the_title_attribute(); ?>">
            <div class="card-badge">
                <?php if ($daily_price > 0 || $monthly_price > 0) { ?>
                    <span class="badge">
                        <?php echo esc_html__( 'For Rent', 'greatpm' ); ?>
                    </span>
                <?php } ?>
                <?php if ($sale_price > 0 ) { ?>
                    <span class="badge">
                        <?php echo esc_html__( 'For Sale', 'greatpm' ); ?>
                    </span>
                <?php } ?>
            </div>
            <div class="card-text">
                <?php echo esc_html($bedrooms ? $bedrooms : '0'); ?>
                <span>Bedrooms
                </span>
            </div>

        </div>


        <div class="card-body">
            <h3><?php the_title(); ?></h3>
            <div class="agent-info">
                <?php if ($agent_image = get_the_post_thumbnail_url($selected_agent->ID, 'thumbnail')) : ?>
                    <img class="border border-success rounded-circle me-1" src="<?php echo $agent_image; ?>" style="height:18px;width:18px;object-fit: cover;">
                <?php endif; ?>
                <p class="agent-name"><?php echo esc_html($selected_agent->post_title); ?></p>
            </div>



            <div class="details" style="margin-top: auto;">
                <div>
                    <?php echo esc_html($bathrooms ? $bathrooms : '0'); ?>
                    <span>Bathrooms
                    </span>
                </div>
                <div>
                    <?php echo esc_html($guests ? $guests : '1'); ?>
                    <span>Guests
                    </span>

                </div>
                <div>
                    <?php echo esc_html($area); ?>&nbsp;M&sup2;
                    <span>Area
                    </span>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <!-- Pricing Fields -->

            <?php if ($daily_price) { ?>
                <p>
                    <strong>
                        <?php echo esc_html__( 'USD', 'greatpm' ); ?>&nbsp;<?php echo esc_html__( '$', 'greatpm' ); ?>
                        <?php echo esc_html(number_format($daily_price, 2, ',', '.')); ?>
                    </strong>
                    /<?php echo esc_html__( 'night', 'greatpm' ); ?>
                </p>
            <?php } ?>
            <?php if ($monthly_price) { ?>
                <p>
                    <strong>
                        <?php echo esc_html__( 'USD', 'greatpm' ); ?>&nbsp;<?php echo esc_html__( '$', 'greatpm' ); ?>
                        <?php echo esc_html(number_format($monthly_price, 2, ',', '.')); ?>
                    </strong>
                    /<?php echo esc_html__( 'month', 'greatpm' ); ?>
                </p>
            <?php } ?>
            <?php if ($sale_price) { ?>
                <p>
                    <strong>
                        <?php echo esc_html__( 'USD', 'greatpm' ); ?>&nbsp;<?php echo esc_html__( '$', 'greatpm' ); ?>
                        <?php echo esc_html(number_format($sale_price, 2, ',', '.')); ?>
                    </strong>
                    /<?php echo esc_html__( 'sale Pzrice', 'greatpm' ); ?>
                </p>
                <?php if ($annual_property_taxes) { ?>
                    <p>
                        <strong>
                            <?php echo esc_html__( 'USD', 'greatpm' ); ?>&nbsp;<?php echo esc_html__( '$', 'greatpm' ); ?>
                            <?php echo esc_html(number_format($annual_property_taxes, 2, ',', '.')); ?>
                        </strong>
                        /<?php echo esc_html__( 'Annual Taxes', 'greatpm' ); ?>
                    </p>
                <?php } ?>
                <?php if ($monthly_hoa) { ?>
                    <p>
                        <strong>
                            <?php echo esc_html__( 'USD', 'greatpm' ); ?>&nbsp;<?php echo esc_html__( '$', 'greatpm' ); ?>
                            <?php echo esc_html(number_format($monthly_hoa, 2, ',', '.')); ?>
                        </strong>
                        /<?php echo esc_html__( 'Monthly HOA:', 'greatpm' ); ?>
                    </p>
                <?php } ?>
            <?php } ?>
        </div>
    </a>
</div>

<?php