<?php
/**
 * WebP Delivery Class
 * Multiple methods to ensure WebP is served
 */
class AWC_Delivery {
    
    private $plugin;
    private $options;
    
    public function __construct($plugin) {
        $this->plugin = $plugin;
        $this->options = $plugin->options;
        
        // Only hook if serving is enabled
        if ($this->options['serve_webp']) {
            $this->init_delivery();
        }
    }
    
    /**
     * Initialize all delivery methods
     */
    private function init_delivery() {
        // Method 1: WordPress core filters
        add_filter('wp_get_attachment_url', [$this, 'rewrite_url'], 10, 2);
        add_filter('wp_get_attachment_image_src', [$this, 'rewrite_image_src'], 10, 4);
        add_filter('wp_calculate_image_srcset', [$this, 'rewrite_srcset'], 10, 5);
        
        // Method 2: Content filtering
        add_filter('the_content', [$this, 'rewrite_content'], 9999);
        add_filter('post_thumbnail_html', [$this, 'rewrite_content'], 9999);
        add_filter('get_header', [$this, 'start_output_buffer'], 9999);
        
        // Method 3: Template redirect
        add_action('template_redirect', [$this, 'check_browser_support']);
        
        // Method 4: Add Vary header for caching
        add_filter('wp_headers', [$this, 'add_vary_header']);
    }
    
    /**
     * Start output buffering to catch all images
     */
    public function start_output_buffer() {
        if (!$this->is_admin_area() && $this->browser_supports_webp()) {
            ob_start([$this, 'process_buffer']);
        }
    }
    
    /**
     * Process HTML buffer and replace image URLs
     */
    public function process_buffer($buffer) {
        if (!$this->browser_supports_webp()) {
            return $buffer;
        }
        
        // Replace image src attributes
        $buffer = preg_replace_callback(
            '/<img[^>]+src=([\'"])(.+?)\1/i',
            function($matches) {
                $webp_url = $this->get_webp_url($matches[2]);
                if ($webp_url !== $matches[2]) {
                    return str_replace($matches[2], $webp_url, $matches[0]);
                }
                return $matches[0];
            },
            $buffer
        );
        
        // Replace srcset attributes
        $buffer = preg_replace_callback(
            '/srcset=([\'"])(.+?)\1/i',
            function($matches) {
                $srcset = $matches[2];
                $urls = explode(',', $srcset);
                $new_urls = [];
                
                foreach ($urls as $item) {
                    $item = trim($item);
                    $parts = preg_split('/\s+/', $item);
                    if (!empty($parts[0])) {
                        $webp_url = $this->get_webp_url($parts[0]);
                        if ($webp_url !== $parts[0]) {
                            $parts[0] = $webp_url;
                        }
                    }
                    $new_urls[] = implode(' ', $parts);
                }
                
                $new_srcset = implode(', ', $new_urls);
                return str_replace($srcset, $new_srcset, $matches[0]);
            },
            $buffer
        );
        
        return $buffer;
    }
    
    /**
     * Rewrite single URL
     */
    public function rewrite_url($url, $post_id) {
        if ($this->browser_supports_webp()) {
            return $this->get_webp_url($url);
        }
        return $url;
    }
    
    /**
     * Rewrite image source array
     */
    public function rewrite_image_src($image, $attachment_id, $size, $icon) {
        if ($this->browser_supports_webp() && is_array($image) && isset($image[0])) {
            $webp_url = $this->get_webp_url($image[0]);
            if ($webp_url !== $image[0]) {
                $image[0] = $webp_url;
            }
        }
        return $image;
    }
    
    /**
     * Rewrite srcset URLs
     */
    public function rewrite_srcset($sources, $size_array, $image_src, $image_meta, $attachment_id) {
        if (!$this->browser_supports_webp() || !is_array($sources)) {
            return $sources;
        }
        
        foreach ($sources as &$source) {
            $webp_url = $this->get_webp_url($source['url']);
            if ($webp_url !== $source['url']) {
                $source['url'] = $webp_url;
            }
        }
        
        return $sources;
    }
    
    /**
     * Rewrite content images
     */
    public function rewrite_content($content) {
        if (!$this->browser_supports_webp()) {
            return $content;
        }
        
        return preg_replace_callback(
            '/<img[^>]+src=([\'"])(.+?)\1/i',
            function($matches) {
                $webp_url = $this->get_webp_url($matches[2]);
                if ($webp_url !== $matches[2]) {
                    return str_replace($matches[2], $webp_url, $matches[0]);
                }
                return $matches[0];
            },
            $content
        );
    }
    
    /**
     * Get WebP URL if exists
     */
    private function get_webp_url($url) {
        static $cache = [];
        
        if (isset($cache[$url])) {
            return $cache[$url];
        }
        
        // Clean URL (remove query strings)
        $clean_url = strtok($url, '?');
        
        // Only process local images
        $upload_dir = wp_upload_dir();
        if (strpos($clean_url, $upload_dir['baseurl']) !== 0) {
            $cache[$url] = $url;
            return $url;
        }
        
        // Get file path from URL
        $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $clean_url);
        $webp_path = $file_path . '.webp';
        
        // Return WebP URL if exists
        if (file_exists($webp_path) && filesize($webp_path) > 0) {
            $webp_url = $clean_url . '.webp';
            // Add back query string if it existed
            if (strpos($url, '?') !== false) {
                $query = substr($url, strpos($url, '?'));
                $webp_url .= $query;
            }
            $cache[$url] = $webp_url;
            return $webp_url;
        }
        
        $cache[$url] = $url;
        return $url;
    }
    
    /**
     * Check if browser supports WebP
     */
    public function browser_supports_webp() {
        static $supports = null;
        
        if ($supports !== null) {
            return $supports;
        }
        
        // Check Accept header
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? $_SERVER['HTTP_ACCEPT'] : '';
        if (strpos($accept, 'image/webp') !== false) {
            $supports = true;
            return true;
        }
        
        // Check User Agent for browsers that support WebP
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        
        // Chrome 32+
        if (preg_match('/Chrome\/([0-9]+)/', $ua, $matches) && intval($matches[1]) >= 32) {
            $supports = true;
            return true;
        }
        
        // Firefox 65+
        if (preg_match('/Firefox\/([0-9]+)/', $ua, $matches) && intval($matches[1]) >= 65) {
            $supports = true;
            return true;
        }
        
        // Edge (all versions)
        if (strpos($ua, 'Edge/') !== false || strpos($ua, 'Edg/') !== false) {
            $supports = true;
            return true;
        }
        
        // Opera 19+
        if (preg_match('/OPR\/([0-9]+)/', $ua, $matches) && intval($matches[1]) >= 19) {
            $supports = true;
            return true;
        }
        
        // Safari 14+
        if (preg_match('/Version\/([0-9]+).*Safari/', $ua, $matches) && intval($matches[1]) >= 14) {
            $supports = true;
            return true;
        }
        
        $supports = false;
        return false;
    }
    
    /**
     * Check browser support early
     */
    public function check_browser_support() {
        if ($this->browser_supports_webp() && !defined('AWC_WEBP_SUPPORT')) {
            define('AWC_WEBP_SUPPORT', true);
        }
    }
    
    /**
     * Add Vary header for caching
     */
    public function add_vary_header($headers) {
        if ($this->browser_supports_webp()) {
            $headers['Vary'] = isset($headers['Vary']) ? $headers['Vary'] . ', Accept' : 'Accept';
        }
        return $headers;
    }
    
    /**
     * Check if not admin area
     */
    private function is_admin_area() {
        return is_admin() || defined('DOING_AJAX') || defined('DOING_CRON');
    }
}