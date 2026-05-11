/** @type {import('next').NextConfig} */
const path = require("path");
const nextConfig = {
  i18n: {
    locales: ["fr", "en"],
    defaultLocale: "fr"
  },
  reactStrictMode: true,
  output: "standalone",
  env: {
    NEXT_API_URL: process.env.NEXT_API_URL,
    NEXT_API_URL_PUBLIC: process.env.NEXT_API_URL_PUBLIC,
    NEXT_APP_ASSETS: process.env.NEXT_APP_ASSETS,
    NEXT_APP_URL: process.env.NEXT_APP_URL,
    NEXT_PUBLIC_MATOMO_URL: process.env.NEXT_PUBLIC_MATOMO_URL,
    NEXT_PUBLIC_MATOMO_SITE_ID: process.env.NEXT_PUBLIC_MATOMO_SITE_ID,
    NEXT_PUBLIC_TURNSTILE_KEY: process.env.NEXT_PUBLIC_TURNSTILE_KEY,
    NEXT_FRONT_URL: process.env.NEXT_FRONT_URL
  },
  webpack(config) {
    config.module.rules.push({
      test: /\.svg$/,
      use: [
        {
          loader: "@svgr/webpack",
          options: {
            icon: true
          }
        }
      ]
    });

    return config;
  },

  sassOptions: {
    includePaths: [path.join(__dirname, "styles")]
  }
};

module.exports = nextConfig;
