# EWEB Geo Routing Pro

[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-8892bf.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPLv2%2B-orange.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

Advanced Country Routing and Geolocation System for WordPress. Includes a high-performance custom database for states and cities, ISO-2 taxonomy, flag management, and REST API integration. Part of the **EWEB Plugin Suite**.

## 🚀 Key Features

*   **ISO-2 Country Taxonomy:** Standardized content classification by country.
*   **Custom Location DB:** Dedicated high-speed database for States and Cities, avoiding overhead on `wp_posts`.
*   **Intelligent Router:** Automatically redirect users to country-specific pages based on their location.
*   **REST API Integration:** Expose location data for dynamic forms (CF7, Gravity Forms, etc.).
*   **Flags Engine:** Optimized flag serving for international site UI.
*   **CSV Importers:** Bulk upload states and cities with WP-CLI support.

## 🏗️ ACF Integration

This plugin integrates with **Advanced Custom Fields** to provide autocomplete features for "Host Cities".
Create an ACF field group with two text fields assigned to the "Country" taxonomy:
*   **Host City Name:** `host_city_name`
*   **Host City ID:** `host_city_id`

## ⚙️ Configuration

1.  Go to **Tools > EWEB Geo – Settings**.
2.  Select the **Post Types** where you want to enable the "Country" taxonomy.
3.  Save changes to make the taxonomy visible.

## 🔗 Customizing Country Links

Override default taxonomy links in two ways:
1.  **Country Pages:** Link a custom "Country Page" post type to a country ISO-2 code.
2.  **Custom Link Field:** Use the **"Enlace Personalizado"** field in the taxonomy edit screen for manual URLs.

## 📥 Importers (CSV Formats)

The importer expects CSV files in `wp-content/uploads/mc-geo/data/filtered/`.
- **Countries:** `iso2, name, lang_group, continent, enabled`
- **States:** `country_iso2, state_code, state_name`
- **Cities:** `country_iso2, city_name, state_code, state_name, is_country_capital...`

## 🔣 Shortcode: `[mcgeo_paises_carrusel]`

Display a list of countries in a grid or carousel.
*   **`status`**: Filter by status (`staging`, `initialized`, `local`, `seeding`). Default: `initialized`.
*   **`slides`**: Number of slides to display. Default: `5`.
*   **`space`**: Space between slides (px). Default: `16`.
*   **`orderby`**: Order by `rank` or `name`. Default: `rank`.
*   **`link`**: Link behavior (`auto`, `1`, `0`). Default: `auto`.

Example: `[mcgeo_paises_carrusel status="seeding" orderby="name"]`

---
Developed by **Yisus Develop**
[enlaweb.co](https://enlaweb.co/)
