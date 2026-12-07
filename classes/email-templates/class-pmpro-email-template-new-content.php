<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PMPro_Email_Template_New_Content extends PMPro_Email_Template {

	/**
	 * The post IDs of the new content.
	 *
	 * @var int[]
	 */
	protected $post_ids;

	/**
	 * The user who will receive the email.
	 * @var WP_User
	 */
	protected $user;

	/**
	 * Constructor.
	 *
	 * @since 1.0
	 *
	 * @param int[] $post_ids The post IDs of the new content.
	 * @param WP_User $user The user who will receive the email.
	 */
	public function __construct( array $post_ids, WP_User $user ) {
		$this->post_ids = $post_ids;
		$this->user = $user;
	}

	/**
	 * Get the email template slug.
	 *
	 * @since 1.0
	 *
	 * @return string The email template slug.
	 */
	public static function get_template_slug() {
		return 'new_content';
	}

	/**
	 * Get the "nice name" of the email template.
	 *
	 * @since 1.0
	 *
	 * @return string The "nice name" of the email template.
	 */
	public static function get_template_name() {
		return esc_html__( 'New Series Content Notification', 'pmpro-series' );
	}

	/**
	 * Get "help text" to display to the admin when editing the email template.
	 *
	 * @since 1.0
	 *
	 * @return string The "help text" to display to the admin when editing the email template.
	 */
	public static function get_template_description() {
		return esc_html__( 'This email is sent to users when new content is available in a series.', 'pmpro-series' );
	}

	/**
	 * Get the email category so that members can opt out of this email.
	 *
	 * @since TBD
	 *
	 * @return string The email category slug.
	 */
	public static function get_email_category() {
		return 'series_new_content';
	}

	/**
	 * Get the default subject for the email.
	 *
	 * @since 1.0
	 *
	 * @return string The default subject for the email.
	 */
	public static function get_default_subject() {
		if ( ! class_exists( 'PMPro_Liquid_Renderer' ) ) {
			// Running a version of PMPro before liquid email rendering was available.
			return esc_html__( 'New content is available at !!sitename!!', 'pmpro-series' );
		}
		return esc_html__( 'New content is available at {{ sitename }}', 'pmpro-series' );
	}

	/**
	 * Get the default body content for the email.
	 *
	 * @since 1.0
	 *
	 * @return string The default body content for the email.
	 */
	public static function get_default_body() {
		if ( ! class_exists( 'PMPro_Liquid_Renderer' ) ) {
			// Running a version of PMPro before liquid email rendering was available.
			return pmpros_get_new_content_email_body();
		}
		ob_start(); ?>
<p><?php esc_html_e( 'New content is available at {{ sitename }}.', 'pmpro-series' ); ?></p>

{{ post_list }}<?php
		$body = ob_get_contents();
		ob_end_clean();
		return $body;
	}

	/**
	 * Get the email template variables for the email paired with a description of the variable.
	 *
	 * @since 1.0
	 *
	 * @return array The email template variables for the email (key => value pairs).
	 */
	public static function get_email_template_variables_with_description() {
		if ( ! class_exists( 'PMPro_Liquid_Renderer' ) ) {
			// Running a version of PMPro before liquid email rendering was available.
			return array(
				'!!display_name!!' => esc_html__( 'The display name of the user who will receive the email.', 'pmpro-series' ),
				'!!user_login!!' => esc_html__( 'The login name of the user who will receive the email.', 'pmpro-series' ),
				'!!user_email!!' => esc_html__( 'The email address of the user who will receive the email.', 'pmpro-series' ),
				'!!post_list!!' => esc_html__( 'A list of the new content posts, formatted as an HTML unordered list.', 'pmpro-series' ),
			);
		}
		return array(
			'{{ display_name }}' => esc_html__( 'The display name of the user who will receive the email.', 'pmpro-series' ),
			'{{ user_login }}' => esc_html__( 'The login name of the user who will receive the email.', 'pmpro-series' ),
			'{{ user_email }}' => esc_html__( 'The email address of the user who will receive the email.', 'pmpro-series' ),
			'{{ post_list }}' => esc_html__( 'A list of the new content posts, formatted as an HTML unordered list.', 'pmpro-series' ),
		);
	}

	/**
	 * Get the email template variables for the email.
	 *
	 * @since 1.0
	 *
	 * @return array The email template variables for the email (key => value pairs).
	 */
	public function get_email_template_variables() {
		// Build the post list.
		$post_list = "<ul>\n";
		foreach ( $this->post_ids as $post_id ) {
			$post_list .= '<li><a href="' . esc_url( get_permalink( $post_id ) ) . '">' . esc_html( get_the_title( $post_id ) ) . '</a></li>' . "\n";
		}
		$post_list .= "</ul>\n";

		/**
		 * Filter the list of posts included in the New Series Content email.
		 *
		 * The filtered value is inserted into the email as-is, so callbacks must escape their own output.
		 * This filter also runs for admin test emails, which pass the site's most recent posts of any type and the current user.
		 *
		 * @since 1.0.3
		 *
		 * @param string  $post_list The HTML list of posts.
		 * @param int[]   $post_ids  The IDs of the posts being sent.
		 * @param WP_User $user      The user who will receive the email.
		 */
		$post_list = apply_filters( 'pmpro_series_new_content_email_post_list', $post_list, $this->post_ids, $this->user );

		// Prepare the email template variables.
		$email_template_variables = array(
			'display_name' => $this->user->display_name,
			'name' => $this->user->display_name, // For backward compatibility.
			'user_login' => $this->user->user_login,
			'user_email' => $this->user->user_email,
			'post_list' => $post_list,
		);
		return $email_template_variables;
	}

	/**
	 * Get the email address to send the email to.
	 *
	 * @since 1.0
	 *
	 * @return string The email address to send the email to.
	 */
	public function get_recipient_email() {
		return $this->user->user_email;
	}

	/**
	 * Get the name of the email recipient.
	 *
	 * @since 1.0
	 *
	 * @return string The name of the email recipient.
	 */
	public function get_recipient_name() {
		return $this->user->display_name;
	}

	/**
	 * Returns the arguments to send the test email from the abstract class.
	 *
	 * @since 1.0
	 *
	 * @return array The arguments to send the test email from the abstract class.
	 */
	public static function get_test_email_constructor_args() {
		global $current_user;

		// Get a list of up to 3 post IDs from the database.
		$post_ids = get_posts( array(
			'numberposts' => 3,
			'post_type'   => 'any',
			'fields'      => 'ids',
			'orderby'     => 'date',
			'order'       => 'DESC',
		) );
		return array( $post_ids, $current_user );
	}
}
/**
 * Register the email template.
 *
 * @since 1.0
 *
 * @param array $email_templates The email templates (template slug => email template class name)
 * @return array The modified email templates array.
 */
function pmpros_email_template_new_content( $email_templates ) {
	$email_templates['new_content'] = 'PMPro_Email_Template_New_Content';
	return $email_templates;
}
add_filter( 'pmpro_email_templates', 'pmpros_email_template_new_content' );

/**
 * Register the email category for new series content emails.
 *
 * @since TBD
 *
 * @param array $email_categories Email categories (slug => array( 'label' => string, 'description' => string )).
 * @return array The modified email categories array.
 */
function pmpros_email_categories( $email_categories ) {
	$email_categories['series_new_content'] = array(
		'label'       => __( 'New series content', 'pmpro-series' ),
		'description' => __( 'Emails when new content in a series becomes available to you.', 'pmpro-series' ),
	);
	return $email_categories;
}
add_filter( 'pmpro_email_categories', 'pmpros_email_categories' );
