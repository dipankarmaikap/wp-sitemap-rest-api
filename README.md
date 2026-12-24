# Headless Sitemap REST API

A WordPress plugin that adds REST API endpoints for building the sitemap of a headless WordPress site. It returns the URLs of your posts, pages, custom post types, categories, tags, custom taxonomies and authors, along with how many there are of each.

New to this? [Read the step-by-step guide for Next.js](https://dipankarmaikap.com/generating-sitemap-for-a-headless-wp-next-js-site/).

## Installation

Requires WordPress 5.5 and PHP 7.4 or newer.

1. [Download the plugin as a zip](https://github.com/dipankarmaikap/wp-sitemap-rest-api/archive/refs/heads/main.zip).
2. In WordPress, go to **Plugins → Add New → Upload Plugin** and upload the zip.
3. Activate **Headless Sitemap REST API**.

To check that it works, open `https://your-site.com/wp-json/sitemap/v1/totalpages` in your browser.

## Endpoints

All endpoints are public, read-only `GET` requests under `/wp-json/sitemap/v1`.

| Endpoint | Returns | Parameters |
| --- | --- | --- |
| [`/totalpages`](#totalpages) | Number of items of each type | None |
| [`/posts`](#posts) | URLs of posts, pages or a custom post type | `postType`, `pageNo`, `perPage` |
| [`/taxonomy`](#taxonomy) | URLs of categories, tags or a custom taxonomy | `taxonomyType`, `pageNo`, `perPage` |
| [`/author`](#author) | URLs of authors | `pageNo`, `perPage` |

| Parameter | Default | Accepted values |
| --- | --- | --- |
| `postType` | `post` | `post`, `page` or any public custom post type |
| `taxonomyType` | `category` | `category`, `tag` or any public custom taxonomy |
| `pageNo` | `1` | 1 or higher |
| `perPage` | `10` | 1 to 2000 |

Invalid values return a `400` error. URLs are relative, so you can put your frontend domain in front of them.

### `/totalpages`

```json
{
  "category": 4,
  "tag": 12,
  "user": 2,
  "post": 150,
  "page": 6,
  "recipe": 30,
  "recipe_type": 5
}
```

`recipe` and `recipe_type` are examples of a custom post type and a custom taxonomy. If the two share a name, the number is for the post type.

### `/posts`

`/posts?postType=post&pageNo=1&perPage=100`

```json
[
  {
    "url": "/hello-world/",
    "post_modified_date": "April 14, 2022",
    "lastmod": "2022-04-14T09:30:00+00:00"
  }
]
```

Use `lastmod` in your sitemap. `post_modified_date` is for display and follows the date format in your WordPress settings. Password-protected posts are left out.

### `/taxonomy`

`/taxonomy?taxonomyType=category&pageNo=1&perPage=100`

```json
[
  { "url": "/category/news/" },
  { "url": "/category/travel/" }
]
```

Terms with no posts are left out.

### `/author`

`/author?pageNo=1&perPage=100`

```json
[
  { "url": "/author/jane/" }
]
```

Only authors with published content are listed.

## Example

This gets every URL of one type, page by page:

```javascript
const API_URL = "https://your-site.com/wp-json/sitemap/v1";

async function getSitemapData(endpoint, params = {}) {
  const query = new URLSearchParams(params);
  const res = await fetch(`${API_URL}/${endpoint}?${query}`);
  if (!res.ok) {
    throw new Error(`Sitemap request failed with status ${res.status}`);
  }
  return res.json();
}

async function getAllUrls(endpoint, params = {}) {
  const perPage = 100;
  const items = [];
  for (let pageNo = 1; ; pageNo++) {
    const page = await getSitemapData(endpoint, { ...params, pageNo, perPage });
    items.push(...page);
    if (page.length < perPage) return items;
  }
}

const totals = await getSitemapData("totalpages");
const posts = await getAllUrls("posts", { postType: "post" });
const categories = await getAllUrls("taxonomy", { taxonomyType: "category" });
const authors = await getAllUrls("author");
```

## Filters

Use these in your theme or another plugin to change what the API returns:

```php
// Hide a post type.
add_filter('wsra_post_types', fn ($types) => array_diff($types, ['landing_page']));

// Hide a taxonomy.
add_filter('wsra_taxonomies', fn ($taxonomies) => array_diff($taxonomies, ['recipe_type']));

// Change the highest perPage allowed.
add_filter('wsra_max_per_page', fn () => 5000);
```

## Contributing

Found a bug or have an idea? [Open an issue](https://github.com/dipankarmaikap/wp-sitemap-rest-api/issues) or send a pull request.

Thanks to [@eoanodea](https://github.com/eoanodea) for custom taxonomy support and [@ianowira](https://github.com/ianowira) for fixing the missing parameter warnings.

## Support

Using this plugin? I'd love to see what you build with it: [@maikap_dipankar](https://twitter.com/maikap_dipankar). If it saved you some time, you can buy me a coffee:

<a href="https://www.buymeacoffee.com/dipankarmaikap"><img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" alt="Buy Me a Coffee" height="40"></a>

## License

See [LICENSE](LICENSE).
