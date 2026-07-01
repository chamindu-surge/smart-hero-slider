<?php
/**
 * Frontend slider template for Smart Hero Slider.
 *
 * Included by SHS_Shortcode::render() via output buffering.
 * Variables in scope: $movies (array), $settings (array).
 *
 * @package SmartHeroSlider
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Build the Swiper config that swiper-init.js will read from the data attribute.
$slider_config = array(
	'slidesPerView' => 1,   // Mobile default; overridden by breakpoints below.
	'spaceBetween'  => 16,
	'loop'          => ! empty( $settings['loop'] ),
	'speed'         => (int) ( $settings['speed'] ?? 600 ),
	'autoplay'      => ! empty( $settings['autoplay'] ) ? array(
		'delay'                => (int) ( $settings['delay'] ?? 3000 ),
		'disableOnInteraction' => false,
	) : false,
	'navigation'    => ! empty( $settings['navigation'] ) ? array(
		'nextEl' => '.shs-button-next',
		'prevEl' => '.shs-button-prev',
	) : false,
	'pagination'    => ! empty( $settings['pagination'] ) ? array(
		'el'        => '.shs-pagination',
		'clickable' => true,
	) : false,
	'breakpoints'   => array(
		// Tablet.
		768  => array( 'slidesPerView' => 2 ),
		// Desktop: use the admin-configured value.
		1024 => array( 'slidesPerView' => (int) ( $settings['slides_per_view'] ?? 4 ) ),
	),
);
?>
<section class="shs-hero-section">
	<div class="swiper shs-swiper"
		 data-shs="<?php echo esc_attr( wp_json_encode( $slider_config ) ); ?>">

		<div class="swiper-wrapper">
			<?php foreach ( $movies as $movie ) : ?>
			<div class="swiper-slide shs-slide">
				<div class="shs-backdrop"
					 style="background-image:url('<?php echo esc_url( $movie['backdrop_url'] ); ?>');">
					<div class="shs-overlay"></div>
					<div class="shs-content">

						<h2 class="shs-title"><?php echo esc_html( $movie['title'] ); ?></h2>

						<?php if ( ! empty( $movie['overview'] ) ) : ?>
						<p class="shs-overview"><?php echo esc_html( $movie['overview'] ); ?></p>
						<?php endif; ?>

						<div class="shs-meta">
							<?php if ( $movie['rating'] > 0 ) : ?>
							<span class="shs-rating">
								&#9733; <?php echo esc_html( $movie['rating'] ); ?>
							</span>
							<?php endif; ?>
							<?php if ( ! empty( $movie['release_year'] ) ) : ?>
							<span class="shs-year"><?php echo esc_html( $movie['release_year'] ); ?></span>
							<?php endif; ?>
						</div>

						<a class="shs-cta"
						   href="<?php echo esc_url( 'https://www.themoviedb.org/movie/' . $movie['id'] ); ?>"
						   target="_blank"
						   rel="noopener noreferrer">
							<?php esc_html_e( 'Learn More', 'smart-hero-slider' ); ?>
						</a>

					</div><!-- .shs-content -->
				</div><!-- .shs-backdrop -->
			</div><!-- .swiper-slide -->
			<?php endforeach; ?>
		</div><!-- .swiper-wrapper -->

		<?php if ( ! empty( $settings['navigation'] ) ) : ?>
		<div class="swiper-button-next shs-button-next"></div>
		<div class="swiper-button-prev shs-button-prev"></div>
		<?php endif; ?>

		<?php if ( ! empty( $settings['pagination'] ) ) : ?>
		<div class="swiper-pagination shs-pagination"></div>
		<?php endif; ?>

	</div><!-- .shs-swiper -->
</section><!-- .shs-hero-section -->
