# Alt Meta Generator - WordPress Plugin

A powerful WordPress plugin that automatically generates and improves alt tags, names, and descriptions for images using multiple AI services including OpenAI, Google Gemini, Anthropic Claude, and Cohere.

## 🚀 Features

- **Multi-AI Service Support**: Choose from OpenAI GPT-4o, Google Gemini Pro Vision, Anthropic Claude 3, and Cohere Command
- **Bulk Image Processing**: Generate meta for multiple images at once
- **Smart Filtering**: Filter images by post attachment, content type, alt text status, and more
- **Custom Prompts**: Add custom prompts or use default AI-optimized prompts
- **Auto-Generation**: Automatically generate alt tags when images are uploaded
- **Manual Editing**: Edit image meta directly from the admin interface
- **Usage Statistics**: Track your AI service usage and generation history
- **Responsive Interface**: Modern, user-friendly admin interface

## 📋 Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- Valid API key for at least one AI service

## 🛠️ Installation

1. **Download the plugin** from this repository
2. **Upload to WordPress**: 
   - Go to `Plugins > Add New > Upload Plugin`
   - Choose the plugin zip file
   - Click "Install Now"
3. **Activate the plugin** from the WordPress admin
4. **Configure API keys** in `Settings > Alt Meta Generator`

## ⚙️ Configuration

### Setting Up API Keys

1. **OpenAI**: Get your API key from [OpenAI Platform](https://platform.openai.com/api-keys)
2. **Google Gemini**: Get your API key from [Google AI Studio](https://makersuite.google.com/app/apikey)
3. **Anthropic Claude**: Get your API key from [Anthropic Console](https://console.anthropic.com/)
4. **Cohere**: Get your API key from [Cohere Console](https://dashboard.cohere.com/)

### Default Settings

Configure your preferred settings in the plugin settings page:

- **Default AI Service**: Choose your preferred AI service
- **Default Prompt**: Customize the prompt used for generation
- **Generation Options**: Select which meta to generate (alt tags, names, descriptions)
- **Auto-Generation**: Enable automatic generation on image upload

## 🎯 Usage

### Generating Meta for Existing Images

1. **Navigate to Alt Meta Generator**: Go to `Media > Alt Meta Generator`
2. **Filter Images**: Use the filters to find specific images
   - Content Type: Posts, pages, custom post types
   - Attached to Content: Specific posts/pages
   - Has Alt Text: Filter by alt text status
   - Search: Search by image name
3. **Select Images**: Check the images you want to process
4. **Choose Options**: Select which meta to generate
5. **Generate**: Click "Generate for Selected" or use individual "Regenerate" buttons

### Viewing and Editing Image Meta

- **View Details**: Click the eye icon to see full image information
- **Edit Meta**: Click the edit icon to manually edit alt text, title, description, and caption
- **Media Library Link**: Click the media icon to go directly to the image in Media Library

### Auto-Generation on Upload

Enable this feature in settings to automatically generate alt tags when new images are uploaded to WordPress.

## 🔧 Advanced Features

### Custom Prompts

Create custom prompts for different types of images or specific requirements. The plugin includes default prompts optimized for accessibility and SEO.

### AI Model Selection (OpenAI)

Choose from different OpenAI models:
- **GPT-4o**: Most capable, best for complex images
- **GPT-4o-mini**: Faster and more cost-effective
- **GPT-4-turbo**: Balanced performance and cost
- **GPT-3.5-turbo**: Most economical option

### Usage Tracking

Monitor your AI service usage with detailed statistics:
- Total images processed
- Total generations performed
- Service usage breakdown
- Recent activity log

## 📊 Statistics and Monitoring

The plugin provides comprehensive usage statistics:
- **Total Images Processed**: Number of images that have been processed
- **Total Generations**: Total number of meta generations performed
- **Service Usage**: Breakdown of usage by AI service
- **Recent Activity**: Log of recent generations with details

## 🔒 Security and Privacy

- **API Key Security**: API keys are stored securely in WordPress options
- **Nonce Verification**: All AJAX requests are protected with WordPress nonces
- **Capability Checks**: Only users with `manage_options` capability can access settings
- **Input Sanitization**: All user inputs are properly sanitized

## 🐛 Troubleshooting

### Common Issues

**"Please configure the API key" Error**
- Ensure you've entered a valid API key in the settings
- Check that the API key has sufficient credits/quota
- Verify the API key is for the correct service

**Images Not Loading**
- Check if you have images in your Media Library
- Ensure the images are attached to posts/pages
- Try refreshing the page

**Generation Fails**
- Check your API key validity and quota
- Ensure you have selected at least one generation option
- Check the WordPress error log for detailed error messages

### Debug Mode

Enable WordPress debug mode to see detailed error messages:
```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## 📝 Changelog

### Version 1.0.0
- Initial release with core functionality
- Support for OpenAI, Gemini, Claude, and Cohere
- Bulk image processing with smart filtering
- Custom prompts and auto-generation on upload
- Manual editing and view details functionality
- Usage statistics and comprehensive monitoring
- Modern responsive admin interface
- Complete settings management with persistent storage
- Security features with nonce verification and capability checks
- Support for multiple OpenAI models with cost optimization
- Advanced filtering by content type, alt text status, and more
- Internationalization support with POT file

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

### Development Setup

1. Clone the repository
2. Install in a WordPress development environment
3. Configure API keys for testing
4. Make your changes
5. Test thoroughly
6. Submit a pull request

## 📄 License

This plugin is licensed under the GPL v2 or later.

## 🙏 Acknowledgments

- Built with WordPress best practices
- Uses modern AI APIs for intelligent image analysis
- Designed for accessibility and SEO optimization

## 📞 Support

For support, please:
1. Check the troubleshooting section above
2. Review the WordPress error logs
3. Create an issue in this repository with detailed information

---

**Made with ❤️ for the WordPress community**
