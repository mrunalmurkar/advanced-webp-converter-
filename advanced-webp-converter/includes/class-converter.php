<?php
/**
 * Image Conversion Class
 */
class AWC_Converter {
    
    private $plugin;
    private $options;
    
    public function __construct($plugin) {
        $this->plugin = $plugin;
        $this->options = $plugin->options;
        
        // Hook into WordPress image upload process
        add_filter('wp_generate_attachment_metadata', [$this, 'convert_on_upload'], 10, 2);
        add_action('delete_attachment', [$this, 'delete_webp_images']);
        add_action('wp_ajax_awc_bulk_convert', [$this, 'ajax_bulk_convert']);
        add_action('awc_cleanup_cache', [$this, 'cleanup_cache']);
    }
    
    /**
     * Convert images when uploaded
     */
    public function convert_on_upload($metadata, $attachment_id) {
        if (!$this->options['auto_convert']) {
            return $metadata;
        }
        
        $file_path = get_attached_file($attachment_id);
        
        if (!file_exists($file_path)) {
            return $metadata;
        }
        
        // Convert main image
        $this->convert_to_webp($file_path);
        
        // Convert all thumbnails
        if (isset($metadata['sizes']) && is_array($metadata['sizes'])) {
            $upload_dir = wp_upload_dir();
            $file_info = pathinfo($file_path);
            $base_dir = $file_info['dirname'];
            
            foreach ($metadata['sizes'] as $size) {
                $thumbnail_path = $base_dir . '/' . $size['file'];
                if (file_exists($thumbnail_path)) {
                    $this->convert_to_webp($thumbnail_path);
                }
            }
        }
        
        return $metadata;
    }
    
    /**
     * Main conversion function
     */
    public function convert_to_webp($source_path) {
        if (!file_exists($source_path) || !is_file($source_path)) {
            return false;
        }
        
        $webp_path = $source_path . '.webp';
        
        // Skip if already converted (unless forced)
        if (file_exists($webp_path) && !$this->options['force_convert']) {
            if (filemtime($webp_path) >= filemtime($source_path)) {
                return true;
            }
        }
        
        // Check if directory is writable
        if (!is_writable(dirname($webp_path))) {
            $this->log_error('Directory not writable: ' . dirname($webp_path));
            return false;
        }
        
        $converted = false;
        $method = $this->options['conversion_method'];
        
        // Try methods based on setting
        if ($method === 'auto' || $method === 'gd') {
            $converted = $this->convert_with_gd($source_path, $webp_path);
        }
        
        if ((!$converted && $method === 'auto') || $method === 'imagick') {
            $converted = $this->convert_with_imagick($source_path, $webp_path);
        }
        
        if ((!$converted && $method === 'auto') || $method === 'exec') {
            $converted = $this->convert_with_exec($source_path, $webp_path);
        }
        
        if ($converted && file_exists($webp_path) && filesize($webp_path) > 0) {
            $this->log_conversion($source_path, $webp_path);
            return true;
        }
        
        $this->log_error('Conversion failed for: ' . $source_path);
        return false;
    }
    
    /**
     * Convert using GD Library
     */
    private function convert_with_gd($source, $destination) {
        if (!function_exists('imagewebp')) {
            return false;
        }
        
        $image = null;
        $type = exif_imagetype($source);
        
        if (!$type) {
            $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));
            $map = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'gif' => IMAGETYPE_GIF];
            $type = isset($map[$ext]) ? $map[$ext] : false;
        }
        
        try {
            switch ($type) {
                case IMAGETYPE_JPEG:
                    $image = imagecreatefromjpeg($source);
                    break;
                case IMAGETYPE_PNG:
                    $image = imagecreatefrompng($source);
                    imagepalettetotruecolor($image);
                    imagealphablending($image, true);
                    imagesavealpha($image, true);
                    break;
                case IMAGETYPE_GIF:
                    $image = imagecreatefromgif($source);
                    // Convert to true color
                    $width = imagesx($image);
                    $height = imagesy($image);
                    $new = imagecreatetruecolor($width, $height);
                    imagealphablending($new, false);
                    imagesavealpha($new, true);
                    $transparent = imagecolorallocatealpha($new, 0, 0, 0, 127);
                    imagefilledrectangle($new, 0, 0, $width, $height, $transparent);
                    imagecopy($new, $image, 0, 0, 0, 0, $width, $height);
                    $image = $new;
                    break;
                default:
                    return false;
            }
            
            if (!$image) {
                return false;
            }
            
            // Resize if needed
            if ($this->options['max_width'] > 0 || $this->options['max_height'] > 0) {
                $image = $this->resize_image($image, $type);
            }
            
            $quality = $this->options['quality'];
            $result = imagewebp($image, $destination, $quality);
            imagedestroy($image);
            
            return $result;
        } catch (Exception $e) {
            $this->log_error('GD error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Convert using ImageMagick
     */
    private function convert_with_imagick($source, $destination) {
        if (!class_exists('Imagick')) {
            return false;
        }
        
        try {
            $imagick = new Imagick($source);
            $quality = $this->options['quality'];
            
            $imagick->setImageFormat('webp');
            $imagick->setImageCompressionQuality($quality);
            
            // Handle transparency for PNG
            if (mime_content_type($source) === 'image/png') {
                $imagick->setImageAlphaChannel(Imagick::ALPHACHANNEL_ACTIVATE);
            }
            
            // Resize if needed
            if ($this->options['max_width'] > 0 || $this->options['max_height'] > 0) {
                $width = $imagick->getImageWidth();
                $height = $imagick->getImageHeight();
                
                $new_width = $width;
                $new_height = $height;
                
                if ($this->options['max_width'] > 0 && $width > $this->options['max_width']) {
                    $ratio = $this->options['max_width'] / $width;
                    $new_width = $this->options['max_width'];
                    $new_height = (int)($height * $ratio);
                }
                
                if ($this->options['max_height'] > 0 && $new_height > $this->options['max_height']) {
                    $ratio = $this->options['max_height'] / $new_height;
                    $new_height = $this->options['max_height'];
                    $new_width = (int)($new_width * $ratio);
                }
                
                if ($new_width != $width || $new_height != $height) {
                    $imagick->resizeImage($new_width, $new_height, Imagick::FILTER_LANCZOS, 1);
                }
            }
            
            $imagick->writeImage($destination);
            $imagick->clear();
            
            return file_exists($destination) && filesize($destination) > 0;
        } catch (Exception $e) {
            $this->log_error('Imagick error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Convert using exec() with cwebp
     */
    private function convert_with_exec($source, $destination) {
        if (!function_exists('exec')) {
            return false;
        }
        
        // Check if exec is disabled
        $disabled = explode(',', ini_get('disable_functions'));
        if (in_array('exec', array_map('trim', $disabled))) {
            return false;
        }
        
        $cwebp_paths = [
            '/usr/bin/cwebp',
            '/usr/local/bin/cwebp',
            '/opt/local/bin/cwebp',
            'cwebp'
        ];
        
        $cwebp = null;
        foreach ($cwebp_paths as $path) {
            $output = [];
            @exec("which $path 2>/dev/null", $output, $return_var);
            if ($return_var === 0 && !empty($output)) {
                $cwebp = $output[0];
                break;
            }
        }
        
        if (!$cwebp) {
            return false;
        }
        
        $quality = $this->options['quality'];
        $command = sprintf(
            '%s -q %d %s -o %s 2>&1',
            escapeshellcmd($cwebp),
            $quality,
            escapeshellarg($source),
            escapeshellarg($destination)
        );
        
        $output = [];
        $return_var = 0;
        @exec($command, $output, $return_var);
        
        return $return_var === 0 && file_exists($destination) && filesize($destination) > 0;
    }
    
    /**
     * Resize image using GD
     */
    private function resize_image($image, $type) {
        $width = imagesx($image);
        $height = imagesy($image);
        
        $new_width = $width;
        $new_height = $height;
        
        if ($this->options['max_width'] > 0 && $width > $this->options['max_width']) {
            $ratio = $this->options['max_width'] / $width;
            $new_width = $this->options['max_width'];
            $new_height = (int)($height * $ratio);
        }
        
        if ($this->options['max_height'] > 0 && $new_height > $this->options['max_height']) {
            $ratio = $this->options['max_height'] / $new_height;
            $new_height = $this->options['max_height'];
            $new_width = (int)($new_width * $ratio);
        }
        
        if ($new_width != $width || $new_height != $height) {
            $new_image = imagecreatetruecolor($new_width, $new_height);
            
            // Preserve transparency
            if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_GIF) {
                imagealphablending($new_image, false);
                imagesavealpha($new_image, true);
                $transparent = imagecolorallocatealpha($new_image, 0, 0, 0, 127);
                imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
            }
            
            imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
            imagedestroy($image);
            return $new_image;
        }
        
        return $image;
    }
    
    /**
     * Delete WebP files when original is deleted
     */
    public function delete_webp_images($attachment_id) {
        $file_path = get_attached_file($attachment_id);
        
        if ($file_path && file_exists($file_path)) {
            // Delete main WebP
            $webp_path = $file_path . '.webp';
            if (file_exists($webp_path)) {
                unlink($webp_path);
            }
            
            // Delete thumbnail WebPs
            $metadata = wp_get_attachment_metadata($attachment_id);
            if (isset($metadata['sizes'])) {
                $base_dir = dirname($file_path);
                foreach ($metadata['sizes'] as $size) {
                    $thumb_webp = $base_dir . '/' . $size['file'] . '.webp';
                    if (file_exists($thumb_webp)) {
                        unlink($thumb_webp);
                    }
                }
            }
        }
    }
    
    /**
     * AJAX handler for bulk conversion
     */
    public function ajax_bulk_convert() {
        check_ajax_referer('awc_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $image_id = intval($_POST['image_id']);
        $file_path = get_attached_file($image_id);
        
        if (!file_exists($file_path)) {
            wp_send_json_error('File not found');
        }
        
        $result = $this->convert_to_webp($file_path);
        
        // Convert thumbnails too
        $metadata = wp_get_attachment_metadata($image_id);
        if ($metadata && isset($metadata['sizes'])) {
            $base_dir = dirname($file_path);
            foreach ($metadata['sizes'] as $size) {
                $thumb_path = $base_dir . '/' . $size['file'];
                if (file_exists($thumb_path)) {
                    $this->convert_to_webp($thumb_path);
                }
            }
        }
        
        if ($result) {
            wp_send_json_success('Image converted successfully');
        } else {
            wp_send_json_error('Conversion failed');
        }
    }
    
    /**
     * Cleanup old cache files
     */
    public function cleanup_cache() {
        $upload_dir = wp_upload_dir();
        $files = glob($upload_dir['basedir'] . '/*/*.webp');
        $now = time();
        
        foreach ($files as $file) {
            // Delete files older than 30 days
            if ($now - filemtime($file) > 30 * DAY_IN_SECONDS) {
                unlink($file);
            }
        }
    }
    
    /**
     * Log successful conversion
     */
    private function log_conversion($source, $destination) {
        if (!$this->options['enable_logging']) return;
        
        $log_file = AWC_UPLOAD_DIR . '/webp-converter-log.txt';
        $log = sprintf(
            "[%s] Converted: %s (%s → %s, saved %s)\n",
            date('Y-m-d H:i:s'),
            basename($source),
            size_format(filesize($source)),
            size_format(filesize($destination)),
            size_format(filesize($source) - filesize($destination))
        );
        file_put_contents($log_file, $log, FILE_APPEND);
    }
    
    /**
     * Log error
     */
    private function log_error($message) {
        if (!$this->options['enable_logging']) return;
        
        $log_file = AWC_UPLOAD_DIR . '/webp-converter-log.txt';
        $log = sprintf("[%s] ERROR: %s\n", date('Y-m-d H:i:s'), $message);
        file_put_contents($log_file, $log, FILE_APPEND);
    }
}