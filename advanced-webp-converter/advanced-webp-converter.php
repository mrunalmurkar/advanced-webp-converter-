<?php
/**
 * Plugin Name: Advanced WebP Converter
 * Plugin URI: https://yourwebsite.com/
 * Description: Convert images to WebP and serve them to supported browsers automatically
 * Version: 3.0.0
 * Author: Mrunal Murkar
 * License: GPL v2 or later
 * Text Domain: advanced-webp-converter
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AWC_VERSION', '3.0.0');
define('AWC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AWC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AWC_UPLOAD_DIR', wp_upload_dir()['basedir']);
define('AWC_UPLOAD_URL', wp_upload_dir()['baseurl']);

// Include required files
require_once AWC_PLUGIN_DIR . 'includes/class-converter.php';
require_once AWC_PLUGIN_DIR . 'includes/class-delivery.php';
require_once AWC_PLUGIN_DIR . 'includes/class-admin.php';

/**
 * Main plugin class
 */
class AdvancedWebPConverter {
    
    private static $instance = null;
    public $converter;
    public $delivery;
    public $admin;
    public $options;
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->options = get_option('awc_options', $this->getDefaultOptions());
        
        // Initialize components
        $this->converter = new AWC_Converter($this);
        $this->delivery = new AWC_Delivery($this);
        $this->admin = new AWC_Admin($this);
        
        // Initialize plugin
        add_action('init', [$this, 'init']);
        add_action('wp_ajax_awc_test_conversion', [$this, 'ajax_test_conversion']);
        
        // Register activation/deactivation hooks
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
    }
    
    public function init() {
        load_plugin_textdomain('advanced-webp-converter', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    private function getDefaultOptions() {
        return [
            'quality' => 85,
            'max_width' => 0,
            'max_height' => 0,
            'auto_convert' => true,
            'serve_webp' => true,
            'conversion_method' => 'auto',
            'enable_logging' => false,
            'force_convert' => false
        ];
    }
    
    public function activate() {
        // Create .htaccess file for Apache servers
        $this->createHtaccess();
        
        // Set default options
        if (!get_option('awc_options')) {
            add_option('awc_options', $this->getDefaultOptions());
        }
        
        // Schedule cleanup
        if (!wp_next_scheduled('awc_cleanup_cache')) {
            wp_schedule_event(time(), 'daily', 'awc_cleanup_cache');
        }
    }
    
    public function deactivate() {
        wp_clear_scheduled_hook('awc_cleanup_cache');
        
        // Remove .htaccess rules (optional)
        $this->removeHtaccess();
    }
    
    private function createHtaccess() {
        $htaccess_path = ABSPATH . '.htaccess';
        $backup_path = ABSPATH . '.htaccess.backup';
        
        // Create backup
        if (file_exists($htaccess_path) && !file_exists($backup_path)) {
            copy($htaccess_path, $backup_path);
        }
        
        $webp_rules = "\n# BEGIN Advanced WebP Converter\n";
        $webp_rules .= "<IfModule mod_rewrite.c>\n";
        $webp_rules .= "  RewriteEngine On\n";
        $webp_rules .= "  RewriteCond %{HTTP_ACCEPT} image/webp\n";
        $webp_rules .= "  RewriteCond %{REQUEST_FILENAME}.webp -f\n";
        $webp_rules .= "  RewriteRule ^(.*\.(jpe?g|png|gif))$ $1.webp [T=image/webp,NC,L]\n";
        $webp_rules .= "</IfModule>\n";
        $webp_rules .= "<IfModule mod_headers.c>\n";
        $webp_rules .= "  Header append Vary Accept env=REDIRECT_accept\n";
        $webp_rules .= "</IfModule>\n";
        $webp_rules .= "# END Advanced WebP Converter\n\n";
        
        if (file_exists($htaccess_path) && is_writable($htaccess_path)) {
            $content = file_get_contents($htaccess_path);
            if (strpos($content, '# BEGIN Advanced WebP Converter') === false) {
                file_put_contents($htaccess_path, $webp_rules . $content);
            }
        }
    }
    
    private function removeHtaccess() {
        $htaccess_path = ABSPATH . '.htaccess';
        if (file_exists($htaccess_path) && is_writable($htaccess_path)) {
            $content = file_get_contents($htaccess_path);
            $content = preg_replace('/# BEGIN Advanced WebP Converter.*?# END Advanced WebP Converter\n/s', '', $content);
            file_put_contents($htaccess_path, $content);
        }
    }
    
    public function ajax_test_conversion() {
        check_ajax_referer('awc_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $test_file = AWC_UPLOAD_DIR . '/awc-test-' . uniqid() . '.jpg';
        $test_webp = $test_file . '.webp';
        
        // Create test image
        $im = imagecreatetruecolor(200, 200);
        $red = imagecolorallocate($im, 255, 0, 0);
        $green = imagecolorallocate($im, 0, 255, 0);
        $blue = imagecolorallocate($im, 0, 0, 255);
        
        imagefilledrectangle($im, 0, 0, 200, 200, $red);
        imagefilledrectangle($im, 50, 50, 150, 150, $green);
        imagestring($im, 5, 60, 90, 'WebP Test', $blue);
        
        imagejpeg($im, $test_file, 90);
        imagedestroy($im);
        
        if (!file_exists($test_file)) {
            wp_send_json_error('Failed to create test image');
        }
        
        // Try conversion
        $result = $this->converter->convert_to_webp($test_file);
        
        if ($result && file_exists($test_webp)) {
            $orig_size = filesize($test_file);
            $webp_size = filesize($test_webp);
            $saving = round((1 - $webp_size / $orig_size) * 100, 2);
            
            $message = sprintf(
                "✅ Conversion Successful!\n\n" .
                "Original: %s\n" .
                "WebP: %s\n" .
                "Saved: %s (%.1f%%)\n\n" .
                "Check your browser's Network tab - you should see .webp files loading.",
                size_format($orig_size),
                size_format($webp_size),
                size_format($orig_size - $webp_size),
                $saving
            );
            
            // Cleanup
            unlink($test_file);
            unlink($test_webp);
            
            wp_send_json_success(['message' => nl2br($message)]);
        } else {
            // Cleanup
            if (file_exists($test_file)) unlink($test_file);
            if (file_exists($test_webp)) unlink($test_webp);
            
            wp_send_json_error('Conversion failed. Please check server requirements (GD with WebP support or ImageMagick).');
        }
    }
}

// Initialize the plugin
AdvancedWebPConverter::getInstance();