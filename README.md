# AI Product Description Generator - Shopware 6 Plugin

<img width="966" height="610" alt="Screenshot 2026-06-25 163531" src="https://github.com/user-attachments/assets/8ba87d88-2a4c-4ed9-acd1-949c2c01f6a2" />
<img width="888" height="836" alt="Screenshot 2026-06-25 163506" src="https://github.com/user-attachments/assets/0055cd55-a744-4b23-a8e1-5a960838f514" />
<img width="835" height="764" alt="Screenshot 2026-06-25 163357" src="https://github.com/user-attachments/assets/04c17b71-6928-4f78-8589-4f647ffb1ef8" />



Generate compelling product descriptions directly in the Shopware Admin using Claude (Anthropic) or ChatGPT (OpenAI).

## Features

- **One-click AI generation** - button appears above the description field in every product
- **Two AI providers** - Claude (Anthropic) and ChatGPT (OpenAI), switchable per generation
- **Bilingual** - generates in German or English
- **Three writing styles** - Professional, Casual, SEO-optimized
- **Server-side API calls** - your API keys never leave the server
- **Auto mode** - reads product name, meta description and categories automatically

## Requirements

- Shopware 6.7.x
- PHP 8.2+
- At least one API key: [Anthropic (Claude)](https://console.anthropic.com) or [OpenAI (ChatGPT)](https://platform.openai.com/api-keys)

## Installation

```bash
# Copy plugin to custom/plugins/
cp -r MichaAiProductDescription /var/www/html/custom/plugins/

# Install & activate
bin/console plugin:install --activate MichaAiProductDescription
bin/console cache:clear
```

Then rebuild the admin JS:
```bash
cd vendor/shopware/administration/Resources/app/administration
npm install && npm run build
bin/console assets:install
```

## Configuration

Go to **Extensions -> My extensions -> AI Product Description Generator -> Configure**:

| Setting | Description |
|---|---|
| Anthropic API Key (Claude) | From [console.anthropic.com](https://console.anthropic.com) under "API Keys" |
| OpenAI API Key (ChatGPT) | From [platform.openai.com/api-keys](https://platform.openai.com/api-keys) |

At least one key is required.

## Usage

1. Open any product in the Shopware Admin
2. Click **✨ AI Beschreibung generieren** above the description field
3. Choose mode, AI provider, language and writing style
4. Optionally add hints (target audience, materials, USPs...)
5. Click **Generieren** and review the result
6. Click **Ubernehmen** to apply it to the product

## Author

**Michael Barabanov** - [mbara.net](https://mbara.net)
