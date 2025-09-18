<?php
/**
 * Plugin Name: PDF Generator
 * Description: A simple WordPress plugin to generate and download a PDF file.
 * Version: 1.0
 * Author: Gregory Sposato
 * Author URI: https://example.com
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Include TCPDF library
require_once ABSPATH . 'wp-content/plugins/pdf-generator-plugin/tcpdf/tcpdf.php';

// Function to generate PDF
function generate_pdf() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // company branding
    $showCompanyName = true;
    $companyName = "G&G"; // replace with your real company name

    // Get WordPress site information
    $timestamp = strtotime("last month");
    $site_url = get_site_url();
    $site_title = get_bloginfo('name');
    $wp_version = get_bloginfo('version');
    $active_theme = wp_get_theme();
    $active_plugins = get_option('active_plugins');
    $post_count = wp_count_posts()->publish;
    $comment_counts = wp_count_comments();
    $comments_approved = $comment_counts->approved;
    $comments_pending = $comment_counts->moderated;
    $comments_spam = $comment_counts->spam;
    $comments_trash = $comment_counts->trash;

    // Fetch backups (Assuming a backup plugin is being used)
    $backup_count = date("j", $timestamp); // This should be fetched from an actual backup plugin if available
    $latest_backup = date("F t, Y", $timestamp); // Replace with dynamic backup date if possible
    $backup_size = get_updraftplus_backup_size();
    $media_size = get_media_library_size();

    // Fetch uptime and response time
    $uptime_percentage_number = get_website_uptime();
    $uptime_percentage = $uptime_percentage_number . "%";
    $downtime_percentage_number = 100 - $uptime_percentage_number;
    $downtime_percentage = $downtime_percentage_number . "%";
    $uptime_responsetime = check_server_responsetime();
    $uptime_throughput = calculate_throughput();

    // Fetch analytics
    $stats = get_wp_statistics_last_month();

    // Fetch plugin update data
    $plugin_updates_arr = get_recent_plugin_updates();
    $plugin_updates_count = count($plugin_updates_arr);
    $pending_updates_arr = get_site_transient('update_plugins');
    $pending_updates_count = isset($pending_updates_arr->response) ? count($pending_updates_arr->response) : 0;

    // start pdf
    $pdf = new TCPDF();
    $pdf->SetCreator('WordPress');
    $pdf->SetAuthor('Gregory Sposato'); // replace with your real name
    $pdf->SetTitle(generate_safe_title());
    $pdf->SetMargins(15, 20, 15);
    $pdf->SetAutoPageBreak(TRUE, 15);

    // ** Title Page with Bright Orange Background **
    $pdf->AddPage();

    // Set background color for first page
    $pdf->SetFillColor(209, 70, 0); // Bright Orange (RGB: 255, 140, 0)
    $pdf->Rect(0, 0, 210, 297, 'F'); // Fill entire page (A4 size)

    // Set white text
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 32);

    // Move cursor to center of the page
    $pdf->SetY(120);
    $pdf->Cell(0, 20, "Website Maintenance Report", 0, 1, 'C');

    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Cell(0, 10, $site_title, 0, 1, 'C');

    $pdf->SetFont('helvetica', '', 18);
    $pdf->Cell(0, 10, date("F Y", $timestamp), 0, 1, 'C');

    if ($showCompanyName) {
    	$pdf->SetTextColor(255, 255, 255);
    	$pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, "\n\n\n\n\n\n\n\n\n", 0, 1, 'C');
        $pdf->Cell(0, 10, $companyName, 0, 1, 'C');
    	$pdf->SetTextColor(0, 0, 0); // Reset to black text
    }

    // Add a new page for actual report content (default white background)
    $pdf->AddPage();

    // date header
    $pdf->SetFont('helvetica', '', 12);
    $pdf->SetTextColor(194, 194, 194); // grey text
    $pdf->Write(0, date("F Y", $timestamp) . "\n\n\n");

    // Add data to PDF
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->SetTextColor(0, 0, 0); // grey text
    $pdf->Write(0, "OVERVIEW\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Write(0, "Website: $site_url\n");
    $pdf->Write(0, "WordPress Version: $wp_version\n");
    $pdf->Write(0, "Active Theme: " . $active_theme->get('Name') . "\n");
    $pdf->Write(0, "Active Plugins: " . count($active_plugins) . "\n");

    $pdf->Write(0, "\n\n");

    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Write(0, "UPDATES\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Write(0, "Total Plugins Updated: $plugin_updates_count\n");

    $pdf->Write(0, "\n\n");

    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Write(0, "BACKUPS\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Write(0, "Backups Created: $backup_count\n");
    $pdf->Write(0, "Latest Backup Date: $latest_backup\n");
    
    $pdf->Write(0, "\n\n");

    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Write(0, "UPTIME\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Write(0, "Overall Uptime: $uptime_percentage\n");
    $pdf->Write(0, "Overall Downtime: $downtime_percentage\n");

    $pdf->Write(0, "\n\n");

    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Write(0, "ANALYTICS\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Write(0, "Page Views: " . number_format($stats["pageviews"]) . "\n");
    $pdf->Write(0, "Site Sessions: " . number_format($stats["sessions"]) . "\n");

    $pdf->Write(0, "\n\n");

    if ($showCompanyName) {
    	$pdf->SetTextColor(194, 194, 194);
    	$pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, "\n\n\n\n\n\n\n\n\n", 0, 1, 'C');
        $pdf->Cell(0, 10, $companyName, 0, 1, 'C');
    	$pdf->SetTextColor(0, 0, 0); // Reset to black text
    }

    $pdf->AddPage();

    // date header
    $pdf->SetFont('helvetica', '', 12);
    $pdf->SetTextColor(194, 194, 194); // grey text
    $pdf->Write(0, date("F Y", $timestamp) . "\n\n\n");

    // plugin notes 
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->SetTextColor(209, 70, 0); // Orange
    $pdf->Write(0, "PLUGINS\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->SetTextColor(0, 0, 0); // Black
    $pdf->Write(0, "WordPress Version: $wp_version\n");
    $pdf->Write(0, "Active Theme: " . $active_theme->get('Name') . "\n");
    $pdf->Write(0, "Active Plugins: " . count($active_plugins) . "\n");
    $pdf->Write(0, "Updated Plugins: $plugin_updates_count\n");
    $pdf->Write(0, "Pending Plugins: $pending_updates_count\n\n");

    // plugin table
    if (empty($plugin_updates_arr)) {
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Write(0, "No plugin updates recorded in the last month.");
    } else {
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetFillColor(200, 200, 200); // Light gray background
        $pdf->Cell(60, 10, "Plugin Name", 1, 0, 'C', true);
        $pdf->Cell(40, 10, "Old Version", 1, 0, 'C', true);
        $pdf->Cell(40, 10, "New Version", 1, 0, 'C', true);
        $pdf->Cell(40, 10, "Update Date", 1, 1, 'C', true);
        $pdf->SetFont('helvetica', '', 12);
        $pdf->SetFillColor(240, 240, 240); // Light gray for alternating rows
        foreach ($plugin_updates_arr as $index => $update) {
            $fill = $index % 2 === 0; // Alternate row color
            $pdf->Cell(60, 10, $update['name'], 1, 0, 'L', $fill);
            $pdf->Cell(40, 10, $update['from_version'], 1, 0, 'C', $fill);
            $pdf->Cell(40, 10, $update['to_version'], 1, 0, 'C', $fill);
            $pdf->Cell(40, 10, $update['date'], 1, 1, 'C', $fill);
        }
    }

    $pdf->Write(0, "\n\n\n");

    if ($showCompanyName) {
    	$pdf->SetTextColor(194, 194, 194);
    	$pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, "\n\n\n\n\n\n\n\n\n", 0, 1, 'C');
        $pdf->Cell(0, 10, $companyName, 0, 1, 'C');
    	$pdf->SetTextColor(0, 0, 0); // Reset to black text
    }

    $pdf->AddPage();

    // date header
    $pdf->SetFont('helvetica', '', 12);
    $pdf->SetTextColor(194, 194, 194); // grey text
    $pdf->Write(0, date("F Y", $timestamp) . "\n\n\n");
 
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->SetTextColor(209, 70, 0); // Orange
    $pdf->Write(0, "BACKUPS\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->SetTextColor(0, 0, 0); // Black
    $pdf->Write(0, "Backups Created: $backup_count\n");
    $pdf->Write(0, "Latest Backup Date: $latest_backup\n");
    $pdf->Write(0, "Total Backup Size: $backup_size\n");
    $pdf->Write(0, "Media Library Size: $media_size\n");
    $pdf->Write(0, "WordPress Version: $wp_version\n");
    $pdf->Write(0, "Active Theme: " . $active_theme->get('Name') . "\n");
    $pdf->Write(0, "Active Plugins: " . count($active_plugins) . "\n");
    $pdf->write(0, "Total Published Posts: $post_count\n");
    $pdf->write(0, "Total Approved Comments: $comments_approved\n");
    $pdf->write(0, "Total Pending Comments: $comments_pending\n");
    $pdf->write(0, "Total Spam Comments: $comments_spam\n");
    $pdf->write(0, "Total Trashed Comments: $comments_trash\n");
    
    $pdf->Write(0, "\n\n");

    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->SetTextColor(209, 70, 0); // Orange
    $pdf->Write(0, "UPTIME\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->SetTextColor(0, 0, 0); // Black
    $pdf->Write(0, "Overall Uptime: $uptime_percentage\n");
    $pdf->Write(0, "Overall Downtime: $downtime_percentage\n");
    $pdf->Write(0, "Response Time: $uptime_responsetime\n");
    $pdf->Write(0, "Throughput: $uptime_throughput\n");
    
    $pdf->Write(0, "\n\n");

    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->SetTextColor(209, 70, 0); // Orange
    $pdf->Write(0, "ANALYTICS\n");
    $pdf->SetFont('helvetica', '', 12);
    $pdf->SetTextColor(0, 0, 0); // Black
    $pdf->Write(0, "Page Views: " . $stats['pageviews'] . "\n");
    $pdf->Write(0, "Sessions: " . $stats['sessions'] . "\n");
    $pdf->Write(0, "Unique Visitors: " . $stats['unique'] . "\n");
    
    $pdf->Write(0, "\n\n");

    if ($showCompanyName) {
    	$pdf->SetTextColor(194, 194, 194);
    	$pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, "\n\n\n\n\n\n\n\n\n", 0, 1, 'C');
        $pdf->Cell(0, 10, $companyName, 0, 1, 'C');
    	$pdf->SetTextColor(0, 0, 0); // Reset to black text
    }

    $pdf->AddPage();

    $pdf->SetFont('helvetica', 'B', 32);
    $pdf->SetY(120);
    $pdf->Cell(0, 20, "Ready for take off.", 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Cell(0, 10, "gregsposato@example.com", 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 18);
    $pdf->Cell(0, 10, "office: (123) 456-7890, x 123", 0, 1, 'C');

    if ($showCompanyName) {
    	$pdf->SetTextColor(194, 194, 194);
    	$pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, "\n\n\n\n\n\n\n\n\n", 0, 1, 'C');
        $pdf->Cell(0, 10, $companyName, 0, 1, 'C');
    	$pdf->SetTextColor(0, 0, 0); // Reset to black text
    }

    $pdf->Output(generate_safe_filename(), 'D');
    exit;
}

function get_recent_plugin_updates() {
    global $wpdb;
    $first_day = date('Y-m-01', strtotime('last month'));
    $last_day = date('Y-m-t', strtotime('last month'));
    $updates = $wpdb->get_results($wpdb->prepare(
        "SELECT name, version, version_from, date
        FROM {$wpdb->prefix}eum_logs
        WHERE type = 'plugin'
        AND date BETWEEN %s AND %s
        ORDER BY date DESC",
        $first_day, $last_day
    ));
    $update_list = [];
    foreach ($updates as $update) {
        $update_list[] = [
            'name' => $update->name,
            'from_version' => $update->version,
            'to_version' => $update->version_from,
            'date' => date('Y-m-d', strtotime($update->date))
        ];
    }
    return $update_list;
}

function get_updraftplus_backup_size() {
    $wp_upload_dir = wp_upload_dir();
    $updraft_dir = $wp_upload_dir['basedir'] . '/updraft/';
    $total_size = 0;
    if (is_dir($updraft_dir)) {
        foreach (glob($updraft_dir . '*') as $file) {
            if (is_file($file)) {
                $total_size += filesize($file); // Sum file sizes
            }
        }
    }
    return size_format($total_size, 2); // Convert to MB/GB
}

function get_media_library_size() {
    $wp_upload_dir = wp_upload_dir();
    $upload_path = $wp_upload_dir['basedir']; // Get the uploads directory path
    $total_size = 0;
    if (is_dir($upload_path)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($upload_path, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile()) {
                $total_size += $file->getSize(); // Sum file sizes
            }
        }
    }
    return size_format($total_size, 2); // Convert to human-readable format (MB, GB, etc.)
}


function check_server_responsetime() {
    $start_time = microtime(true);
    $response = wp_remote_get(site_url());
    $end_time = microtime(true);
    if (is_wp_error($response)) {
        return "0ms";
    }
    $response_time = round(($end_time - $start_time) * 1000, 2); // Convert to ms
    return $response_time . "ms";
}

function calculate_throughput() {
    $total_page_views = get_option('wp_statistics_pageviews'); // Example option
    $average_page_size_kb = 500; // Estimated avg page size (KB)
    $total_data_transferred_kb = $total_page_views * $average_page_size_kb;
    $time_period_seconds = 30 * 24 * 60 * 60; // 30 days in seconds
    $throughput = $total_data_transferred_kb / $time_period_seconds; // KB/sec
    return round($throughput, 2) . " KB/sec";
}

function get_website_uptime() {
    $api_key = 'YOUR_UPTIMEROBOT_API_KEY'; // Replace with your API key
    $url = "https://api.uptimerobot.com/v2/getMonitors";
    $args = [
        'body' => [
            'api_key' => $api_key,
            'format' => 'json'
        ]
    ];
    $response = wp_remote_post($url, $args);
    if (is_wp_error($response)) {
        return "100";
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!empty($data['monitors'][0]['all_time_uptime_ratio'])) {
        return $data['monitors'][0]['all_time_uptime_ratio'];
    }
    return "100";
}

function get_wp_statistics_last_month() {
    global $wpdb;
    $first_day = date('Y-m-01', strtotime('last month')); // First day of last month
    $last_day = date('Y-m-t', strtotime('last month'));  // Last day of last month
    $pageviews = $wpdb->get_var($wpdb->prepare(
        "SELECT SUM(count) FROM {$wpdb->prefix}statistics_pages WHERE date BETWEEN %s AND %s",
        $first_day, $last_day
    ));
    $sessions = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}statistics_visit WHERE last_visit BETWEEN %s AND %s",
        $first_day, $last_day
    ));
    $unique = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT ip) FROM {$wpdb->prefix}statistics_visitor WHERE last_counter BETWEEN %s AND %s",
        $first_day, $last_day
    ));
    return [
        'pageviews' => $pageviews ? $pageviews : 0,
	'sessions' => $sessions ? $sessions : 0,
	'unique' => $unique ? $unique : 0
    ];
}

function generate_safe_filename() {
    $site_title = get_bloginfo('name'); // Get WordPress site title
    $date_part = date('F_Y', strtotime("last month")); // Format: "January_2024"
    $safe_title = preg_replace('/[^a-zA-Z0-9_-]/', '_', $site_title);
    $filename = strtolower($safe_title . '_' . $date_part . '.pdf');
    return $filename;
}

function generate_safe_title() {
    $site_title = get_bloginfo('name'); // Get WordPress site title
    $date_part = date('F Y'); // Format: "January_2024"
    $safe_title = preg_replace('/[^a-zA-Z0-9_-]/', ' ', $site_title);
    return $safe_title . " " . $date_part;
}


// Add an admin menu item
function pdf_generator_menu() {
    add_menu_page('PDF Generator', 'PDF Generator', 'manage_options', 'pdf-generator', 'pdf_generator_page');
}
add_action('admin_menu', 'pdf_generator_menu');

// Admin page content
function pdf_generator_page() {
    echo '<div class="wrap">';
    echo '<h1>PDF Generator</h1>';
    echo '<p>Click the button below to generate a PDF file.</p>';
    echo '<a href="'.admin_url('admin-post.php?action=generate_pdf').'" class="button button-primary">Generate PDF</a>';
    echo '</div>';
}

// Handle PDF generation request
function handle_generate_pdf() {
    generate_pdf();
}
add_action('admin_post_generate_pdf', 'handle_generate_pdf');

