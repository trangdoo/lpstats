<?php
/**
 * Plugin Name: LearnPress Stats Addon
 * Plugin URI: https://example.com/
 * Description: Shows LearnPress statistics in an admin dashboard widget and via shortcode [lp_total_stats].
 * Version: 1.0
 * Author: Student
 * Text Domain: lp-stats-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class LP_Stats_Addon {

    public function __construct() {
        add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
        add_shortcode( 'lp_total_stats', array( $this, 'shortcode_display_stats' ) );
    }

    public function enqueue_admin_styles() {
        wp_register_style( 'lp-stats-addon-admin', plugins_url( 'assets/style.css', __FILE__ ) );
        wp_enqueue_style( 'lp-stats-addon-admin' );
    }

    public function register_dashboard_widget() {
        wp_add_dashboard_widget(
            'lp_stats_dashboard_widget',
            'LearnPress Stats',
            array( $this, 'dashboard_widget_display' )
        );
    }

    private function get_tables_ok() {
        global $wpdb;
        $tbl = $wpdb->prefix . 'learnpress_user_items';
        $exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $tbl ) );
        return (bool) $exists;
    }

    public function get_total_courses() {
        global $wpdb;
        if ( post_type_exists( 'lp_course' ) ) {
            $counts = wp_count_posts( 'lp_course' );
            return isset( $counts->publish ) ? intval( $counts->publish ) : 0;
        }

        $sql = $wpdb->prepare( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type IN (%s,%s) AND post_status = %s", 'lp_course', 'course', 'publish' );
        $res = $wpdb->get_var( $sql );
        return intval( $res );
    }

    public function get_total_students() {
        global $wpdb;
        $tbl = $wpdb->prefix . 'learnpress_user_items';
        if ( $this->get_tables_ok() ) {
            $sql = $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$tbl} WHERE item_type = %s", 'course' );
            $res = $wpdb->get_var( $sql );
            return intval( $res );
        }

        // Fallback: try counting users with common student roles, else total users
        if ( function_exists( 'get_users' ) ) {
            $roles = array( 'lp_student', 'student', 'subscriber' );
            foreach ( $roles as $role ) {
                $count = count_users();
                if ( isset( $count['avail_roles'][ $role ] ) ) {
                    return intval( $count['avail_roles'][ $role ] );
                }
            }
        }

        $tot = wp_count_users();
        return isset( $tot->total_users ) ? intval( $tot->total_users ) : 0;
    }

    public function get_total_completed() {
        global $wpdb;
        $tbl = $wpdb->prefix . 'learnpress_user_items';
        if ( $this->get_tables_ok() ) {
            $sql = $wpdb->prepare( "SELECT COUNT(*) FROM {$tbl} WHERE item_type = %s AND status = %s", 'course', 'completed' );
            $res = $wpdb->get_var( $sql );
            return intval( $res );
        }
        return 0;
    }

    public function dashboard_widget_display() {
        $courses = $this->get_total_courses();
        $students = $this->get_total_students();
        $completed = $this->get_total_completed();
        ?>
        <div class="lp-stats-widget">
            <ul>
                <li><strong>Tổng số khóa học:</strong> <?php echo esc_html( $courses ); ?></li>
                <li><strong>Tổng số học viên đã đăng ký:</strong> <?php echo esc_html( $students ); ?></li>
                <li><strong>Số khóa học hoàn thành (completed):</strong> <?php echo esc_html( $completed ); ?></li>
            </ul>
        </div>
        <?php
    }

    public function shortcode_display_stats( $atts = array() ) {
        $courses = $this->get_total_courses();
        $students = $this->get_total_students();
        $completed = $this->get_total_completed();

        $html  = '<div class="lp-stats-shortcode">';
        $html .= '<p><strong>Tổng số khóa học:</strong> ' . esc_html( $courses ) . '</p>';
        $html .= '<p><strong>Tổng số học viên đã đăng ký:</strong> ' . esc_html( $students ) . '</p>';
        $html .= '<p><strong>Số khóa học hoàn thành (completed):</strong> ' . esc_html( $completed ) . '</p>';
        $html .= '</div>';

        return $html;
    }
}

new LP_Stats_Addon();
