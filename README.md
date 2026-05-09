# 🍪 CookieWoo

**GDPR-compliant cookie consent banner for WordPress + WooCommerce with Google Consent Mode v2 and GTM integration.**

[![WordPress](https://img.shields.io/badge/WordPress-6.3%2B-blue)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple)](https://php.net)
[![License](https://img.shields.io/badge/License-GPL%20v2-green)](https://www.gnu.org/licenses/gpl-2.0.txt)

## ✨ Features

- 🎯 **Google Consent Mode v2** — Updates `gtag('consent', 'update', {...})` in real-time
- 🏷️ **GTM Compatible** — Pushes consent to dataLayer for Google Tag Manager
- 🔍 **Auto-scan** — Detects cookies set by plugins and scripts on your site
- 📊 **Audit log** — Tracks every consent action (accept, reject, customize)
- 🎨 **Customizable** — Colors, position, text, categories — all from WP Admin
- 🌐 **Multi-language** — Ready for translation via standard WP i18n
- ⚡ **Vanilla JS** — No jQuery, under 10KB gzipped

## 🚀 Quick Start

1. Install the plugin via WordPress Admin → Plugins → Add New → Upload
2. Go to **Settings → CookieWoo**
3. Configure your GTM container ID (optional)
4. Customize the banner text and colors
5. Done! The banner appears automatically

## 🛠 Tech Stack

- **PHP 7.4+** with OOP architecture
- **Vanilla JavaScript** (ES6+), no framework dependencies
- **WordPress Settings API** for admin configuration
- **Google Consent Mode v2** via `gtag.js` and dataLayer
- **GPL v2** licensed

## 📁 Structure

```
cookiewoo/
├── cookiewoo.php              # Plugin bootstrap
├── includes/
│   ├── class-cookiewoo.php    # Core consent logic
│   ├── class-cookiewoo-admin.php  # Settings page
│   └── class-cookiewoo-logger.php # Audit logging
├── admin/                     # Admin panel CSS/JS
├── public/                    # Frontend banner CSS/JS
└── languages/                 # i18n .po/.mo files
```

## 👤 Author

**Gonzalo Bellido** — Fullstack Developer & WordPress Specialist

- [GitHub](https://github.com/gonbellido)
- [LinkedIn](https://linkedin.com/in/gonbellido)
