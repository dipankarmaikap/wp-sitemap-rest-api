# WP Sitemap Rest API Plugin

This plugin adds REST API end points for generating sitemap for your headless wordpress site.

> Using this plugin? I would love to see what you make with it. 😃 [@maikap_dipankar](https://twitter.com/maikap_dipankar)

## Quick Install

- Clone or download the zip of this repository into your WordPress plugin directory & activate the **WP Sitemap Rest Api** plugin

## Find this useful?

<a href="https://www.buymeacoffee.com/dipankarmaikap" target="_blank"><img src="https://www.buymeacoffee.com/assets/img/custom_images/orange_img.png" alt="Buy Me A Coffee" style="height: 40px !important;width: auto !important;" ></a>

## Usage

This plugin adds 4 end points to wp rest api

[Check out my blog post](https://dipankarmaikap.com/generating-sitemap-for-a-headless-wp-next-js-site/) on how you can use this plugin and nextjs to create dynamic sitemap.

All endpoints are public and read-only. `pageNo` starts at 1 and `perPage` can be 1 to 2000 (default 10). Empty parameters use their default. Invalid values, including unknown or non-public post types and taxonomies, return a `400` error.

### Get total number of posts, pages, authors, tags and categories.

Public custom post types and custom taxonomies are included too. If a post type and a taxonomy share a name, the number is for the post type.

```javascript

import axios from "axios";

export default async function getTotalCounts() {
  const res = await axios.get(
    `${process.env.NEXT_PUBLIC_WORDPRESS_URL}/wp-json/sitemap/v1/totalpages`
  );
  return (await res?.data) ?? {};
}

```

This will then give you a result as such:

```json
{
    "category": 1,
    "tag": 0,
    "post": 15,
    "page": 1,
    "user": 1,
    "any_custom_post_type_you_have": 0,
    "any_custom_taxonomy_you_have": 0
}
```
### Get author urls
Only authors with published content are listed, the same as the WordPress core sitemap.

This gives you two option to add page no and how many items you want in one request.

```javascript

import axios from "axios";

export default async function getAuthorUrls() {
    const res = await axios.get(
      `${process.env.NEXT_PUBLIC_WORDPRESS_URL}/wp-json/sitemap/v1/author?pageNo=${page}&perPage=${sitemapPerPage}`
    );
    return (await res?.data) ?? [];
}


```

This will give you a result like below:

```javascript
[
  {
    "url": '/author/dipankarmaikap',
  },
  {
    "url": '/author/willsmith',
  }
]
```
### Get taxonomy urls
This gives you two option to add page no and how many items you want in one request like the above + it gives you the option to add the taxonomy type (eg: category, tag or the name of any public custom taxonomy)

```javascript

import axios from "axios";

export default async function getTaxonomyUrls() {
    const res = await axios.get(
      `${process.env.NEXT_PUBLIC_WORDPRESS_URL}/wp-json/sitemap/v1/taxonomy?pageNo=${page}&taxonomyType=${type}&perPage=${sitemapPerPage}`
    );
    return (await res?.data) ?? [];
}


```

This will give you a result like below:

```javascript
[
  {
    "url": '/category/news',
  },
  {
    "url": '/category/australia',
  }
]
```

### Get post or page urls
This gives you two option to add page no and how many items you want in one request like the above + it gives you the option to add the post type (eg: page, post or the name of any public custom post type)

```javascript

import axios from "axios";

export default async function getPostsUrls() {
  const res = await axios.get(
    `${process.env.NEXT_PUBLIC_WORDPRESS_URL}/wp-json/sitemap/v1/posts?pageNo=${page}&postType=${type}&perPage=${sitemapPerPage}`
  );
    return (await res?.data) ?? [];
}


```

This will give you a result like below:

```javascript
[
  {
    "url": '/blog/hello-world',
    "post_modified_date": "14 April 2022",
    "lastmod": "2022-04-14T09:30:00+00:00"
  },
  {
    "url": '/blog/how-to-create-a-wp-plugin',
    "post_modified_date": "14 April 2022",
    "lastmod": "2022-04-14T09:30:00+00:00"
  }
]
```

`post_modified_date` uses the date format from your WordPress settings. Use `lastmod` in the sitemap XML. Password protected posts are not listed.

## Filters

```php
// Hide a post type or taxonomy from the API (or add one).
add_filter('wsra_post_types', fn ($types) => array_diff($types, ['landing_page']));
add_filter('wsra_taxonomies', fn ($taxonomies) => array_diff($taxonomies, ['recipe_type']));

// Change the highest perPage allowed.
add_filter('wsra_max_per_page', fn () => 5000);
```

## Contributions

Contributions are welcome :). This was a very quick build.
Feel free to make a PR against this repo!

Thanks to [@eoanodea](https://github.com/eoanodea) for custom taxonomy support and [@ianowira](https://github.com/ianowira) for fixing the missing parameter warnings.

[Open an issue](https://github.com/dipankarmaikap/wp-sitemap-rest-api/issues)

[@maikap_dipankar](https://twitter.com/maikap_dipankar)
