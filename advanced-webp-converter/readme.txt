=== Advanced WebP Converter ===
Contributors: Mrunal Murkar
Tags: webp, image optimization, image converter, performance, speed, optimization, compression, images, convert
Requires at least: 5.0
Tested up to: 6.4
Stable tag: 3.0.0
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically convert JPEG, PNG, and GIF images to WebP format and serve them to supported browsers for faster page loading.

== Description ==

**Advanced WebP Converter** automatically converts your WordPress images to WebP format and serves them to browsers that support WebP. This significantly reduces page load times and improves your Core Web Vitals scores.

= 🚀 Key Features =

* **Automatic Conversion** – Converts images automatically when uploaded to WordPress
* **Bulk Converter** – Convert all existing images in your media library with one click
* **Smart Serving** – Automatically serves WebP images to supported browsers (Chrome, Firefox, Edge, Safari 14+)
* **Multiple Conversion Methods** – Supports GD Library, ImageMagick, and command-line cwebp
* **Quality Control** – Adjust WebP quality from 1-100 to balance size and quality
* **Resize Options** – Set maximum dimensions to automatically resize large images
* **Fallback System** – Original images are served automatically to browsers that don't support WebP
* **Developer Friendly** – Hooks and filters for developers to customize functionality
* **Multisite Compatible** – Works with WordPress Multisite networks
* **Translation Ready** – Easily translatable to any language

= 🎯 Benefits =

* **Faster Page Loads** – WebP images are 25-35% smaller than JPEGs
* **Better SEO** – Improved Core Web Vitals help search rankings
* **Bandwidth Savings** – Reduce hosting costs and mobile data usage
* **Higher Conversions** – Faster sites convert better, especially on mobile
* **CDN Friendly** – Works with any CDN that supports WebP

= 📊 Performance Gains =

| Image Type | Original Format | File Size Reduction |
|------------|-----------------|---------------------|
| Photos | JPEG | 25-35% smaller |
| Graphics | PNG | 26% smaller |
| Animations | GIF | 50-65% smaller |
| Transparent Images | PNG | 22% smaller |

= 🔧 How It Works =

1. **On Upload** – When you upload an image, the plugin automatically creates a WebP version
2. **On Request** – When a browser requests an image, the plugin checks if it supports WebP
3. **Smart Delivery** – If supported, the WebP version is served; otherwise, the original is served
4. **Bulk Processing** – Convert all existing images in your media library with the bulk converter

= 🌐 Browser Support =

* **Chrome** – Version 32+ (full support)
* **Firefox** – Version 65+ (full support)
* **Edge** – All versions (full support)
* **Safari** – Version 14+ (full support)
* **Opera** – Version 19+ (full support)
* **Internet Explorer** – Not supported (falls back to original images)

= 💖 Support =

* [GitHub Repository](https://github.com/mrunalmurkar/advanced-webp-converter)


== Installation ==

= 📥 Automatic Installation =

1. Go to **WordPress Admin → Plugins → Add New**
2. Search for "Advanced WebP Converter"
3. Click **Install Now** and then **Activate**

= 📦 Manual Installation =

1. Download the plugin zip file
2. Go to **WordPress Admin → Plugins → Add New → Upload Plugin**
3. Upload the zip file and click **Install Now**
4. Click **Activate**

= 🛠️ Server Requirements =

* PHP 7.2 or higher
* WordPress 5.0 or higher
* GD Library with WebP support **or** ImageMagick with WebP support

= ⚙️ Configuration =

1. Go to **WebP Converter** in your WordPress admin menu
2. Set your preferred **WebP Quality** (85 is recommended)
3. Enable **Auto Convert on Upload** (recommended)
4. Enable **Serve WebP** to deliver WebP to browsers
5. Select your **Conversion Method** (Auto is recommended)
6. Click **Save Settings**

= 🔄 Convert Existing Images =

1. Go to **WebP Converter → Bulk Convert**
2. Click **Start Bulk Conversion**
3. Wait for all images to process
4. All done! Your images are now converted to WebP

== Frequently Asked Questions ==

= ❓ What is WebP? =

WebP is a modern image format developed by Google that provides superior lossless and lossy compression for images. WebP images are typically 25-35% smaller than JPEGs and 26% smaller than PNGs, while maintaining the same visual quality.

= ❓ Does this plugin work with all WordPress themes? =

Yes! The plugin works with any WordPress theme. It hooks into WordPress core functions and filters to serve WebP images without modifying your theme files.

= ❓ What happens if a browser doesn't support WebP? =

The plugin automatically detects browser support and serves the original JPEG, PNG, or GIF image as a fallback. Your visitors will always see images, regardless of their browser.

= ❓ Will this plugin slow down my site? =

No, the plugin is optimized for performance. WebP files are created once and served from your server, so there's no performance impact on page loads. In fact, your site will load faster because WebP files are smaller!

= ❓ Does it work with CDNs like Cloudflare? =

Yes, the plugin adds proper Vary headers to ensure CDNs cache both WebP and non-WebP versions correctly. Works with Cloudflare, StackPath, KeyCDN, and most other CDNs.

= ❓ How do I know if WebP is working? =

1. Open your site in Chrome or Firefox
2. Press F12 to open Developer Tools
3. Go to the Network tab
4. Refresh the page
5. Look for files ending in .webp in the list

= ❓ Can I convert images manually? =

Yes! Go to **WebP Converter → Bulk Convert** to convert all existing images, or use the "Convert" button next to individual images in the media library.

= ❓ Will it convert images from previous uploads? =

By default, only new uploads are converted. Use the **Bulk Converter** tool to convert all existing images in your media library.

= ❓ Does it work with WordPress multisite? =

Yes, the plugin is fully compatible with WordPress Multisite networks. Each site in your network can have its own settings.

= ❓ Is it compatible with caching plugins? =

Yes! The plugin adds proper Vary: Accept headers to work correctly with caching plugins like WP Rocket, W3 Total Cache, WP Super Cache, and LiteSpeed Cache.

= ❓ What image types are supported? =

The plugin supports JPEG, PNG, and GIF images. Animated GIFs are supported if you have ImageMagick installed.

= ❓ My test says browser doesn't support WebP but I know it does? =

The canvas test can sometimes give false negatives. Check the Network tab in Developer Tools to verify - if you see .webp files loading, it's working!

== Screenshots ==

1. **Settings Page** – Configure WebP quality and conversion options
2. **Bulk Converter** – Convert all existing images with one click
3. **Statistics** – View conversion stats and savings

== Changelog ==

= 3.0.0 =
* Complete rewrite with improved architecture
* Added multiple conversion methods (GD, Imagick, exec)
* Added bulk converter with progress tracking
* Added system information panel
* Improved browser detection
* Added Vary header for CDN compatibility
* Added .htaccess rules for Apache servers
* Fixed false negative browser detection
* Enhanced error logging and debugging

= 2.0.1 =
* Fixed test conversion error
* Improved error handling
* Added file permission checks

= 2.0.0 =
* Major update with new admin interface
* Added bulk conversion
* Added statistics page
* Improved browser detection

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 3.0.0 =
Major update with improved performance, better browser detection, and enhanced conversion methods. Recommended for all users.

== Advanced Configuration ==

= 🖥️ Server-Level Redirects (Apache) =

The plugin automatically adds these rules to your .htaccess file, but you can add them manually:
