=== Headless Sitemap REST API ===
Contributors: dipankarmaikap
Tags: headless, sitemap, rest-api, nextjs, xml sitemap
Donate link: https://www.buymeacoffee.com/dipankarmaikap
Requires at least: 5.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build a sitemap for your headless WordPress site. Get every post, page, taxonomy and author URL from simple REST API endpoints.

== Description ==

When WordPress runs headless, its built-in sitemap points to the wrong domain. This plugin gives your frontend the data to build its own sitemap, whether you use Next.js, Nuxt, Astro, SvelteKit or anything else that can call a REST API.

* Lists the URLs of posts, pages and public custom post types, with the last modified date.
* Lists the URLs of categories, tags and public custom taxonomies.
* Lists the URLs of authors who have published content.
* Returns the total of each type, so you can split a large sitemap into pages.
* Returns relative URLs, ready for your frontend domain.
* Has no settings. Activate it and start fetching.

= Endpoints =

All endpoints are public, read-only `GET` requests under `/wp-json/sitemap/v1`.

* `/totalpages` returns the number of items of each type.
* `/posts?postType=post&pageNo=1&perPage=100` returns post URLs.
* `/taxonomy?taxonomyType=category&pageNo=1&perPage=100` returns category, tag or custom taxonomy URLs.
* `/author?pageNo=1&perPage=100` returns author URLs.

= Example =

`
const res = await fetch(
  "https://your-site.com/wp-json/sitemap/v1/posts?postType=post&pageNo=1&perPage=100"
);
const posts = await res.json();
// [{ "url": "/hello-world/", "post_modified_date": "April 14, 2022", "lastmod": "2022-04-14T09:30:00+00:00" }]
`

= Next.js guide =

Read the step-by-step guide to [building a dynamic sitemap for a headless WordPress and Next.js site](https://dipankarmaikap.com/generating-sitemap-for-a-headless-wp-next-js-site/).

= Support and contributing =

This plugin is open source, and the full documentation is on [GitHub](https://github.com/dipankarmaikap/wp-sitemap-rest-api). If you find a bug or have an idea, please [open an issue](https://github.com/dipankarmaikap/wp-sitemap-rest-api/issues). Pull requests are welcome.

== Installation ==

1. Install and activate the plugin.
2. Open `https://your-site.com/wp-json/sitemap/v1/totalpages` to check that it works.
3. Fetch the endpoints from your frontend and build your sitemap.

== Frequently Asked Questions ==

= Does this plugin create a sitemap.xml file? =

No. It gives your frontend the URLs, and your frontend creates the sitemap. If your site is not headless, use the sitemap that WordPress already includes.

= Does it support custom post types and custom taxonomies? =

Yes, all public ones. Pass the name as `postType` or `taxonomyType`.

= Can I hide a post type or taxonomy? =

Yes, with the `wsra_post_types` and `wsra_taxonomies` filters. There are examples on [GitHub](https://github.com/dipankarmaikap/wp-sitemap-rest-api#filters).

= Does it follow the noindex setting of my SEO plugin? =

No. Published posts are listed even if an SEO plugin marks them as noindex.

= How many URLs can I get in one request? =

Up to 2000. The default is 10. You can change the limit with the `wsra_max_per_page` filter.

= Is any private content exposed? =

No. Drafts, private posts, password-protected posts and non-public post types are not listed. Author URLs are listed, and they usually contain the author's username, the same as in the WordPress sitemap.

== Changelog ==

= 0.2.0 =
* First release on WordPress.org. The plugin was called WP Sitemap Rest Api before.
* Security: only public post types and taxonomies are listed, and only authors with published content.
* Security: password-protected posts are no longer listed, and `perPage` is limited to 2000.
* New: custom taxonomy support. Thanks to Eoan O'Dea.
* New: `lastmod` date in `/posts`.
* New: `wsra_post_types`, `wsra_taxonomies` and `wsra_max_per_page` filters.
* Fixed: sticky posts no longer appear twice.
* Changed: invalid parameters return a 400 error.
* Changed: requires WordPress 5.5 and PHP 7.4.
