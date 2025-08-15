=== Alt Meta Generator ===
Contributors: farazahmad
Tags: ai, accessibility, seo, image-processing, openai, gemini, claude, cohere, alt-tags, image-optimization
Requires at least: 5.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate and improve alt tags, names, and descriptions for images using AI services (OpenAI, Gemini, Claude, and Cohere). Enhance accessibility and SEO with intelligent image meta generation.

== Description ==

Alt Meta Generator is a powerful WordPress plugin that automatically generates and improves alt tags, names, and descriptions for images using multiple AI services. Perfect for improving website accessibility and SEO.

= Key Features =

* **Multi-AI Service Support**: Choose from OpenAI GPT-4o, Google Gemini Pro Vision, Anthropic Claude 3, and Cohere Command
* **Bulk Image Processing**: Generate meta for multiple images at once
* **Smart Filtering**: Filter images by post attachment, content type, alt text status, and more
* **Custom Prompts**: Add custom prompts or use default AI-optimized prompts
* **Auto-Generation**: Automatically generate alt tags when images are uploaded
* **Manual Editing**: Edit image meta directly from the admin interface
* **Usage Statistics**: Track your AI service usage and generation history
* **Responsive Interface**: Modern, user-friendly admin interface

= AI Services Supported =

* **OpenAI GPT-4o**: Most capable, best for complex images
* **Google Gemini Pro Vision**: Google's latest AI model for image understanding
* **Anthropic Claude 3**: High-quality, safe AI image analysis
* **Cohere Command**: Fast and efficient text generation

= Perfect For =

* **Accessibility**: Generate descriptive alt text for screen readers
* **SEO**: Create SEO-optimized image names and descriptions
* **Content Management**: Automate image meta generation for large libraries
* **E-commerce**: Improve product image accessibility and searchability

= Easy to Use =

1. Install and activate the plugin
2. Configure your API keys in Settings
3. Navigate to Media > Alt Meta Generator
4. Filter and select images
5. Generate alt tags, names, and descriptions with one click

= Privacy & Security =

* API keys stored securely in WordPress options
* Nonce verification for all AJAX requests
* Proper capability checks for admin functions
* Input sanitization and validation

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/alt-meta-generator` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Use the Settings > Alt Meta Generator screen to configure your API keys
4. Navigate to Media > Alt Meta Generator to start generating image meta

== Frequently Asked Questions ==

= Do I need API keys? =

Yes, you need API keys from at least one AI service. The plugin supports OpenAI, Google Gemini, Anthropic Claude, and Cohere.

= How much do the AI services cost? =

Costs vary by service and usage. OpenAI GPT-4o-mini is typically the most cost-effective option. Check each service's pricing page for current rates.

= Can I use my own prompts? =

Yes, you can add custom prompts or use the default AI-optimized prompts included with the plugin.

= Does this work with all image types? =

The plugin works with all standard web image formats (JPG, PNG, GIF, WebP) that WordPress supports.

= Is my data secure? =

Yes, API keys are stored securely in WordPress options, and all requests use proper security measures.

= Can I edit generated content? =

Yes, you can manually edit all generated content before saving it to your images.

== Screenshots ==

1. Main admin interface showing image filtering and selection
2. Settings page with API configuration options
3. Image details modal with generated content
4. Usage statistics dashboard

== Changelog ==

= 1.0.0 =
* Fixed auto-generate checkbox saving issue
* Enhanced debugging for settings save process
* Improved checkbox value processing

= 1.0.18 =
* Added comprehensive debugging for database save operations
* Enhanced checkbox value processing with custom handler
* Fixed checkbox name conflicts between admin and settings pages

= 1.0.17 =
* Fixed checkbox naming consistency across admin and settings pages
* Updated JavaScript selectors to match new checkbox names
* Enhanced debug logging for form submission

= 1.0.16 =
* Fixed JavaScript error in image display function
* Added null checks for image properties
* Enhanced debugging for settings save functionality

= 1.0.15 =
* Fixed form structure issue preventing settings save
* Moved save button inside form element
* Added comprehensive debugging tools

= 1.0.14 =
* Added view details and edit functionality for images
* Implemented modal dialogs for image details and editing
* Added Select2 integration for filterable dropdowns
* Extended content type filtering to include pages and custom post types

= 1.0.13 =
* Fixed "Has alt text" filter functionality
* Updated OpenAI model from deprecated gpt-4-vision-preview to gpt-4o
* Added multiple OpenAI model options
* Fixed UI hover effects in content type filter

= 1.0.12 =
* Added comprehensive debugging for AJAX requests
* Fixed API key configuration detection
* Enhanced error handling and logging

= 1.0.11 =
* Initial release with core functionality
* Support for OpenAI, Gemini, Claude, and Cohere
* Basic image filtering and bulk processing

== Upgrade Notice ==

= 1.0.0 =
This update fixes the auto-generate checkbox saving issue and improves overall stability.

== Support ==

For support, please visit [StadiaSoft](https://stadiasoft.com) or create an issue in the plugin repository.

== Credits ==

Built with WordPress best practices and modern AI APIs for intelligent image analysis. Designed for accessibility and SEO optimization.

== License ==
