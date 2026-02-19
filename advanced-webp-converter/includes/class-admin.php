<?php
/**
 * Admin Interface Class
 */
class AWC_Admin {
    
    private $plugin;
    private $options;
    
    public function __construct($plugin) {
        $this->plugin = $plugin;
        $this->options = $plugin->options;
        
        add_action('admin_menu', [$this, 'add_menus']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_ajax_awc_get_unconverted', [$this, 'ajax_get_unconverted']);
    }
    
    public function add_menus() {
        add_menu_page(
            'WebP Converter',
            'WebP Converter',
            'manage_options',
            'webp-converter',
            [$this, 'render_main_page'],
            'dashicons-images-alt2',
            80
        );
        
        add_submenu_page(
            'webp-converter',
            'Bulk Convert',
            'Bulk Convert',
            'manage_options',
            'webp-bulk',
            [$this, 'render_bulk_page']
        );
    }
    
    public function render_main_page() {
        ?>
        <div class="wrap">
            <h1>Advanced WebP Converter</h1>
            
            <?php settings_errors(); ?>
            
            <div class="notice notice-info">
                <p>
                    <strong>Status:</strong> 
                    <?php if ($this->options['serve_webp']): ?>
                        ✅ WebP serving is ENABLED - browsers that support WebP will get smaller images
                    <?php else: ?>
                        ❌ WebP serving is DISABLED - enable it below to improve site speed
                    <?php endif; ?>
                </p>
            </div>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('awc_options_group');
                do_settings_sections('webp-converter');
                submit_button('Save Settings');
                ?>
            </form>
            
            <div class="card" style="padding: 20px; margin-top: 20px; max-width: 100%;">
                <h2>Test WebP Delivery</h2>
                <p>Click the button below to test if your browser receives WebP images:</p>
                <button id="awc-test-browser" class="button button-primary">Test Browser Support</button>
                <button id="awc-test-conversion" class="button">Test Image Conversion</button>
                <div id="awc-test-result" style="margin-top: 15px; padding: 10px; background: #f9f9f9; border-left: 4px solid #ccc;"></div>
            </div>
            
            <div class="card" style="padding: 20px; margin-top: 20px;">
                <h2>Quick Stats</h2>
                <?php
                $total = $this->get_total_images();
                $converted = $this->get_converted_count();
                $pending = $total - $converted;
                ?>
                <table class="widefat" style="width: auto;">
                    <tr>
                        <td><strong>Total Images:</strong></td>
                        <td><?php echo $total; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Converted to WebP:</strong></td>
                        <td><?php echo $converted; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Pending Conversion:</strong></td>
                        <td><?php echo $pending; ?></td>
                    </tr>
                </table>
                <?php if ($pending > 0): ?>
                <p style="margin-top: 10px;">
                    <a href="<?php echo admin_url('admin.php?page=webp-bulk'); ?>" class="button button-primary">Convert Pending Images</a>
                </p>
                <?php endif; ?>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#awc-test-browser').click(function() {
                var canvas = document.createElement('canvas');
                canvas.width = 1;
                canvas.height = 1;
                var supportsWebP = canvas.toDataURL('image/webp').indexOf('image/webp') === 0;
                
                var html = '<strong>' + (supportsWebP ? '✅' : '❌') + ' Your browser ' + 
                          (supportsWebP ? 'supports' : 'does NOT support') + ' WebP</strong>';
                
                if (supportsWebP) {
                    html += '<p style="margin-top: 5px;">✓ WebP images will be served automatically. Open Network tab (F12) and refresh to see .webp files.</p>';
                } else {
                    html += '<p style="margin-top: 5px;">⚠️ Original JPEG/PNG images will be served as fallback.</p>';
                }
                
                $('#awc-test-result').html(html).css('border-left-color', supportsWebP ? '#46b450' : '#ffb900');
            });
            
            $('#awc-test-conversion').click(function() {
                var button = $(this);
                button.prop('disabled', true).text('Testing...');
                $('#awc-test-result').html('Running conversion test...');
                
                $.post(ajaxurl, {
                    action: 'awc_test_conversion',
                    nonce: '<?php echo wp_create_nonce('awc_ajax_nonce'); ?>'
                }, function(response) {
                    button.prop('disabled', false).text('Test Image Conversion');
                    if (response.success) {
                        $('#awc-test-result').html('<strong>✅ ' + response.data.message + '</strong>').css('border-left-color', '#46b450');
                    } else {
                        $('#awc-test-result').html('<strong>❌ ' + response.data + '</strong>').css('border-left-color', '#dc3232');
                    }
                }).fail(function() {
                    button.prop('disabled', false).text('Test Image Conversion');
                    $('#awc-test-result').html('<strong>❌ Test failed - AJAX error</strong>').css('border-left-color', '#dc3232');
                });
            });
        });
        </script>
        <?php
    }
    
    public function render_bulk_page() {
        ?>
        <div class="wrap">
            <h1>Bulk Convert Images to WebP</h1>
            
            <div class="notice notice-info">
                <p>This tool will convert all your images to WebP format. The process runs in batches to avoid server overload.</p>
            </div>
            
            <div id="awc-bulk-container">
                <div class="card" style="padding: 20px; margin-bottom: 20px;">
                    <h3>Conversion Progress</h3>
                    <div style="background: #f0f0f0; height: 30px; width: 100%; border-radius: 5px; overflow: hidden;">
                        <div id="awc-progress-bar" style="background: #0073aa; height: 100%; width: 0%; transition: width 0.3s;"></div>
                    </div>
                    <p id="awc-progress-text">Loading images...</p>
                    
                    <div style="margin-top: 15px;">
                        <button id="awc-start-conversion" class="button button-primary" disabled>Start Bulk Conversion</button>
                        <button id="awc-pause-conversion" class="button" disabled>Pause</button>
                        <button id="awc-cancel-conversion" class="button" disabled>Cancel</button>
                    </div>
                </div>
                
                <div class="card" style="padding: 20px;">
                    <h3>Image List</h3>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Filename</th>
                                    <th>Size</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="awc-image-list">
                                <tr>
                                    <td colspan="5">Loading images...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var images = [];
            var currentIndex = 0;
            var isPaused = false;
            var isCancelled = false;
            var totalImages = 0;
            
            // Load unconverted images
            $.post(ajaxurl, {
                action: 'awc_get_unconverted',
                nonce: '<?php echo wp_create_nonce('awc_ajax_nonce'); ?>'
            }, function(response) {
                if (response.success) {
                    images = response.data;
                    totalImages = images.length;
                    
                    if (totalImages === 0) {
                        $('#awc-image-list').html('<tr><td colspan="5">No images need conversion. All images are already WebP!</td></tr>');
                        $('#awc-progress-text').text('No images to convert');
                    } else {
                        renderImageList();
                        $('#awc-start-conversion').prop('disabled', false);
                        $('#awc-progress-text').text('Ready to convert ' + totalImages + ' images');
                    }
                }
            });
            
            function renderImageList() {
                var html = '';
                images.forEach(function(img) {
                    html += '<tr data-id="' + img.id + '">' +
                            '<td>' + img.id + '</td>' +
                            '<td>' + img.filename + '</td>' +
                            '<td>' + img.size + '</td>' +
                            '<td>' + img.mime + '</td>' +
                            '<td class="status-cell">Pending</td>' +
                            '</tr>';
                });
                $('#awc-image-list').html(html);
            }
            
            function updateProgress() {
                var percent = totalImages > 0 ? (currentIndex / totalImages) * 100 : 0;
                $('#awc-progress-bar').css('width', percent + '%');
                $('#awc-progress-text').text('Processed: ' + currentIndex + ' of ' + totalImages + ' images');
            }
            
            function updateRowStatus(id, status, isSuccess) {
                var row = $('tr[data-id="' + id + '"]');
                var color = isSuccess ? '#d4edda' : '#f8d7da';
                var textColor = isSuccess ? '#155724' : '#721c24';
                row.find('.status-cell').html('<span style="background:' + color + '; color:' + textColor + '; padding:2px 5px; border-radius:3px;">' + status + '</span>');
            }
            
            function processNext() {
                if (isCancelled || isPaused || currentIndex >= totalImages) {
                    if (currentIndex >= totalImages && !isCancelled) {
                        $('#awc-progress-text').text('Conversion completed! All images converted to WebP.');
                        $('#awc-start-conversion, #awc-pause-conversion, #awc-cancel-conversion').prop('disabled', true);
                    }
                    return;
                }
                
                var image = images[currentIndex];
                updateRowStatus(image.id, 'Converting...', false);
                
                $.post(ajaxurl, {
                    action: 'awc_bulk_convert',
                    image_id: image.id,
                    nonce: '<?php echo wp_create_nonce('awc_ajax_nonce'); ?>'
                }, function(response) {
                    if (response.success) {
                        updateRowStatus(image.id, 'Converted ✓', true);
                    } else {
                        updateRowStatus(image.id, 'Failed ✗', false);
                    }
                    
                    currentIndex++;
                    updateProgress();
                    
                    if (!isPaused && !isCancelled && currentIndex < totalImages) {
                        setTimeout(processNext, 300);
                    }
                }).fail(function() {
                    updateRowStatus(image.id, 'Failed ✗', false);
                    currentIndex++;
                    updateProgress();
                    
                    if (!isPaused && !isCancelled && currentIndex < totalImages) {
                        setTimeout(processNext, 300);
                    }
                });
            }
            
            $('#awc-start-conversion').click(function() {
                $(this).prop('disabled', true);
                $('#awc-pause-conversion, #awc-cancel-conversion').prop('disabled', false);
                isPaused = false;
                isCancelled = false;
                currentIndex = 0;
                updateProgress();
                processNext();
            });
            
            $('#awc-pause-conversion').click(function() {
                isPaused = !isPaused;
                $(this).text(isPaused ? 'Resume' : 'Pause');
                if (!isPaused && !isCancelled) {
                    processNext();
                }
            });
            
            $('#awc-cancel-conversion').click(function() {
                isCancelled = true;
                $('#awc-start-conversion').prop('disabled', false);
                $('#awc-pause-conversion, #awc-cancel-conversion').prop('disabled', true);
                $('#awc-pause-conversion').text('Pause');
                $('#awc-progress-text').text('Cancelled at ' + currentIndex + ' of ' + totalImages + ' images');
            });
        });
        </script>
        <?php
    }
    
    public function register_settings() {
        register_setting('awc_options_group', 'awc_options', [$this, 'validate_options']);
        
        add_settings_section('awc_main_section', 'Conversion Settings', null, 'webp-converter');
        
        add_settings_field(
            'quality',
            'WebP Quality',
            [$this, 'field_quality'],
            'webp-converter',
            'awc_main_section'
        );
        
        add_settings_field(
            'max_dimensions',
            'Max Dimensions',
            [$this, 'field_dimensions'],
            'webp-converter',
            'awc_main_section'
        );
        
        add_settings_field(
            'auto_convert',
            'Auto Convert',
            [$this, 'field_checkbox'],
            'webp-converter',
            'awc_main_section',
            ['field' => 'auto_convert', 'label' => 'Convert images automatically when uploaded']
        );
        
        add_settings_field(
            'serve_webp',
            'Serve WebP',
            [$this, 'field_checkbox'],
            'webp-converter',
            'awc_main_section',
            ['field' => 'serve_webp', 'label' => 'Serve WebP images to supported browsers']
        );
        
        add_settings_field(
            'conversion_method',
            'Conversion Method',
            [$this, 'field_method'],
            'webp-converter',
            'awc_main_section'
        );
        
        add_settings_field(
            'enable_logging',
            'Enable Logging',
            [$this, 'field_checkbox'],
            'webp-converter',
            'awc_main_section',
            ['field' => 'enable_logging', 'label' => 'Log conversions to file (for debugging)']
        );
    }
    
    public function field_quality() {
        $value = $this->options['quality'] ?? 85;
        echo '<input type="number" name="awc_options[quality]" value="' . esc_attr($value) . '" min="1" max="100" step="1">';
        echo '<p class="description">1-100 (higher = better quality, larger file)</p>';
    }
    
    public function field_dimensions() {
        $width = $this->options['max_width'] ?? 0;
        $height = $this->options['max_height'] ?? 0;
        echo '<input type="number" name="awc_options[max_width]" value="' . esc_attr($width) . '" placeholder="Width" min="0"> px<br>';
        echo '<input type="number" name="awc_options[max_height]" value="' . esc_attr($height) . '" placeholder="Height" min="0"> px';
        echo '<p class="description">0 = no limit. Images larger than this will be resized.</p>';
    }
    
    public function field_checkbox($args) {
        $checked = isset($this->options[$args['field']]) && $this->options[$args['field']] ? 'checked' : '';
        echo '<label><input type="checkbox" name="awc_options[' . $args['field'] . ']" value="1" ' . $checked . '> ' . $args['label'] . '</label>';
    }
    
    public function field_method() {
        $method = $this->options['conversion_method'] ?? 'auto';
        $methods = [
            'auto' => 'Auto (try all methods)',
            'gd' => 'GD Library',
            'imagick' => 'ImageMagick',
            'exec' => 'Exec (cwebp command line)'
        ];
        echo '<select name="awc_options[conversion_method]">';
        foreach ($methods as $value => $label) {
            echo '<option value="' . $value . '" ' . selected($method, $value, false) . '>' . $label . '</option>';
        }
        echo '</select>';
    }
    
    public function validate_options($input) {
        $input['quality'] = min(100, max(1, intval($input['quality'])));
        $input['max_width'] = max(0, intval($input['max_width']));
        $input['max_height'] = max(0, intval($input['max_height']));
        $input['auto_convert'] = isset($input['auto_convert']) ? true : false;
        $input['serve_webp'] = isset($input['serve_webp']) ? true : false;
        $input['enable_logging'] = isset($input['enable_logging']) ? true : false;
        $input['conversion_method'] = sanitize_text_field($input['conversion_method']);
        return $input;
    }
    
    public function enqueue_scripts($hook) {
        if (strpos($hook, 'webp-converter') === false && strpos($hook, 'webp-bulk') === false) {
            return;
        }
        
        wp_enqueue_script('awc-admin', AWC_PLUGIN_URL . 'assets/admin.js', ['jquery'], AWC_VERSION, true);
        wp_localize_script('awc-admin', 'awc_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('awc_ajax_nonce')
        ]);
        
        wp_enqueue_style('awc-admin', AWC_PLUGIN_URL . 'assets/admin.css', [], AWC_VERSION);
    }
    
    public function ajax_get_unconverted() {
        check_ajax_referer('awc_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied');
        }
        
        $args = [
            'post_type' => 'attachment',
            'post_mime_type' => ['image/jpeg', 'image/png', 'image/gif'],
            'post_status' => 'inherit',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ];
        
        $ids = get_posts($args);
        $unconverted = [];
        
        foreach ($ids as $id) {
            $path = get_attached_file($id);
            if (file_exists($path) && !file_exists($path . '.webp')) {
                $unconverted[] = [
                    'id' => $id,
                    'filename' => basename($path),
                    'size' => size_format(filesize($path)),
                    'mime' => get_post_mime_type($id)
                ];
            }
        }
        
        wp_send_json_success($unconverted);
    }
    
    private function get_total_images() {
        $args = [
            'post_type' => 'attachment',
            'post_mime_type' => ['image/jpeg', 'image/png', 'image/gif'],
            'post_status' => 'inherit',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ];
        return count(get_posts($args));
    }
    
    private function get_converted_count() {
        $args = [
            'post_type' => 'attachment',
            'post_mime_type' => ['image/jpeg', 'image/png', 'image/gif'],
            'post_status' => 'inherit',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ];
        
        $ids = get_posts($args);
        $converted = 0;
        
        foreach ($ids as $id) {
            $path = get_attached_file($id);
            if (file_exists($path . '.webp')) {
                $converted++;
            }
        }
        
        return $converted;
    }
}