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
<?php
/*
Plugin Name: LearnPress Stats Addon
Description: Hiển thị các thống kê LearnPress (tổng khóa học, tổng học viên, khóa học hoàn thành) dưới dạng Dashboard Widget và shortcode [lp_total_stats].
Version: 1.0
Author: Student
Text Domain: lp-stats-addon
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function lp_stats_get_totals() {
    global $wpdb;

    $results = array(
        'total_courses'   => 0,
        'total_students'  => 0,
        'total_completed' => 0,
    );

    // 1) Tổng số khóa học: kiểm tra các post_type thường dùng của LearnPress
    $post_types = array( 'lp_course', 'course' );
    foreach ( $post_types as $pt ) {
        $count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish','private')",
            $pt
        ) );
        if ( $count > 0 ) {
            $results['total_courses'] = $count;
            break;
        }
    }

    // 2) Tổng số học viên và 3) Số khóa học đã hoàn thành: dùng bảng LearnPress user items nếu tồn tại
    $lp_table = $wpdb->prefix . 'learnpress_user_items';
    $table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $lp_table ) );

    if ( $table_exists ) {
        $results['total_students'] = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM {$lp_table}" );
        $results['total_completed'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$lp_table} WHERE item_type = 'lp_course' AND status = 'completed'" );
    } else {
        // Fallback: nếu bảng LearnPress không tồn tại, dùng count users tổng (ít chính xác nhưng có tác dụng)
        $counts = count_users();
        $results['total_students'] = isset( $counts['total_users'] ) ? (int) $counts['total_users'] : 0;
        $results['total_completed'] = 0;
    }

    return $results;
}

// Dashboard widget display
function lp_stats_dashboard_widget_display() {
    $totals = lp_stats_get_totals();
    echo '<div class="lp-stats-widget">';
    echo '<p><strong>Tổng số khóa học:</strong> ' . intval( $totals['total_courses'] ) . '</p>';
    echo '<p><strong>Tổng số học viên đã đăng ký:</strong> ' . intval( $totals['total_students'] ) . '</p>';
    echo '<p><strong>Số khóa học đã hoàn thành:</strong> ' . intval( $totals['total_completed'] ) . '</p>';
    echo '</div>';
}

function lp_stats_add_dashboard_widget() {
    wp_add_dashboard_widget( 'lp_stats_widget', 'LearnPress Stats', 'lp_stats_dashboard_widget_display' );
}
add_action( 'wp_dashboard_setup', 'lp_stats_add_dashboard_widget' );

// Shortcode [lp_total_stats]
function lp_stats_shortcode_display() {
    $totals = lp_stats_get_totals();
    $html  = '<div class="lp-stats-shortcode">';
    $html .= '<ul>';
    $html .= '<li><strong>Tổng số khóa học:</strong> ' . intval( $totals['total_courses'] ) . '</li>';
    $html .= '<li><strong>Tổng số học viên đã đăng ký:</strong> ' . intval( $totals['total_students'] ) . '</li>';
    $html .= '<li><strong>Số khóa học đã hoàn thành:</strong> ' . intval( $totals['total_completed'] ) . '</li>';
    $html .= '</ul>';
    $html .= '</div>';
    return $html;
}
add_shortcode( 'lp_total_stats', 'lp_stats_shortcode_display' );
