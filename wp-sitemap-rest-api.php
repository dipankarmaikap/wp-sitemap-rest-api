<?php

/**
 * Plugin Name:       Headless Sitemap REST API
 * Plugin URI:        https://github.com/dipankarmaikap/wp-sitemap-rest-api
 * Description:       REST API endpoints that list your post, page, taxonomy and author URLs, for building the sitemap of a headless WordPress site.
 * Version:           0.2.0
 * Requires at least: 5.5
 * Requires PHP:      7.4
 * Author:            Dipankar Maikap
 * Author URI:        https://dipankarmaikap.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       headless-sitemap-rest-api
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Post types the API may expose. Everything else is rejected, so internal
 * types (form definitions, field groups, orders...) can't be listed.
 *
 * @return string[]
 */
function wsra_get_post_types()
{
    // Either flag is enough: headless sites often turn off publicly_queryable.
    $post_types = array_merge(
        get_post_types(array('exclude_from_search' => false)),
        get_post_types(array('publicly_queryable' => true))
    );
    unset($post_types['attachment']);

    return array_values(apply_filters('wsra_post_types', $post_types));
}

/**
 * Taxonomies the API may expose.
 *
 * @return string[]
 */
function wsra_get_taxonomies()
{
    $taxonomies = array_merge(
        get_taxonomies(array('public' => true)),
        get_taxonomies(array('publicly_queryable' => true))
    );
    unset($taxonomies['post_format']);

    return array_values(apply_filters('wsra_taxonomies', $taxonomies));
}

/**
 * Query args shared by the posts endpoint and its total, so they always agree.
 */
function wsra_get_posts_args($post_type)
{
    return array(
        'post_type' => $post_type,
        'post_status' => 'publish',
        'has_password' => false,
        // Otherwise sticky posts are added on top of page 1 and repeated later.
        'ignore_sticky_posts' => true,
        // The ID makes paging stable when posts share the same date.
        'orderby' => array('date' => 'DESC', 'ID' => 'DESC'),
    );
}

/**
 * Query args shared by the author endpoint and its total. Like the WordPress
 * core sitemap, only users with published content are listed.
 */
function wsra_get_author_args()
{
    return array(
        'has_published_posts' => array_values(array_diff(wsra_get_post_types(), array('page'))),
    );
}

function wsra_get_relative_url($url)
{
    $home = home_url();

    return strpos($url, $home) === 0 ? substr($url, strlen($home)) : $url;
}

function wsra_generate_author_api(WP_REST_Request $request)
{
    $authors = get_users(wsra_get_author_args() + array(
        'number' => $request['perPage'],
        'paged' => $request['pageNo'],
    ));

    return array_map(function ($author) {
        return array('url' => wsra_get_relative_url(get_author_posts_url($author->ID)));
    }, $authors);
}

function wsra_generate_taxonomy_api(WP_REST_Request $request)
{
    $taxonomy = $request['taxonomyType'] === 'tag' ? 'post_tag' : $request['taxonomyType'];
    $terms = get_terms(array(
        'taxonomy' => $taxonomy,
        'number' => $request['perPage'],
        'offset' => ($request['pageNo'] - 1) * $request['perPage'],
    ));
    if (is_wp_error($terms)) {
        return $terms;
    }

    return array_map(function ($term) {
        return array('url' => wsra_get_relative_url(get_term_link($term)));
    }, $terms);
}

function wsra_generate_posts_api(WP_REST_Request $request)
{
    $query = new WP_Query(wsra_get_posts_args($request['postType']) + array(
        'posts_per_page' => $request['perPage'],
        'paged' => $request['pageNo'],
        'no_found_rows' => true,
    ));

    return array_map(function ($post) {
        return array(
            'url' => wsra_get_relative_url(get_permalink($post)),
            'post_modified_date' => get_the_modified_date('', $post),
            'lastmod' => get_post_modified_time('c', true, $post),
        );
    }, $query->posts);
}

function wsra_count_terms($taxonomy)
{
    // Not wp_count_terms(): it skips empty parents that have non-empty
    // children, while the taxonomy endpoint lists them.
    $terms = get_terms(array('taxonomy' => $taxonomy, 'fields' => 'ids'));

    return is_wp_error($terms) ? 0 : count($terms);
}

function wsra_generate_totalpages_api()
{
    $taxonomies = wsra_get_taxonomies();
    $authors = new WP_User_Query(wsra_get_author_args() + array('number' => 1, 'fields' => 'ID'));

    $totals = array(
        'category' => in_array('category', $taxonomies, true) ? wsra_count_terms('category') : 0,
        'tag' => in_array('post_tag', $taxonomies, true) ? wsra_count_terms('post_tag') : 0,
        'user' => (int) $authors->get_total(),
    );
    foreach (wsra_get_post_types() as $post_type) {
        $query = new WP_Query(wsra_get_posts_args($post_type) + array(
            'posts_per_page' => 1,
            'fields' => 'ids',
        ));
        $totals[$post_type] = (int) $query->found_posts;
    }
    foreach (array_diff($taxonomies, array('category', 'post_tag')) as $taxonomy) {
        // A post type and a taxonomy can share a name; the post type keeps the key.
        if (!isset($totals[$taxonomy])) {
            $totals[$taxonomy] = wsra_count_terms($taxonomy);
        }
    }

    return $totals;
}

/**
 * An empty parameter (?pageNo=&taxonomyType=) means "use the default".
 */
function wsra_validate_arg($value, $request, $param)
{
    return $value === '' ? true : rest_validate_request_arg($value, $request, $param);
}

function wsra_sanitize_arg($value, $request, $param)
{
    if ($value === '') {
        return $request->get_attributes()['args'][$param]['default'];
    }

    return rest_sanitize_request_arg($value, $request, $param);
}

function wsra_register_routes()
{
    $paging = array(
        'pageNo' => array(
            'type' => 'integer',
            'default' => 1,
            'minimum' => 1,
        ),
        'perPage' => array(
            'type' => 'integer',
            'default' => 10,
            'minimum' => 1,
            // Same limit as the WordPress core sitemap.
            'maximum' => (int) apply_filters('wsra_max_per_page', 2000),
        ),
    );
    $taxonomies = wsra_get_taxonomies();
    if (in_array('post_tag', $taxonomies, true)) {
        $taxonomies[] = 'tag';
    }

    $routes = array(
        '/posts' => array(
            'callback' => 'wsra_generate_posts_api',
            'args' => $paging + array(
                'postType' => array(
                    'type' => 'string',
                    'default' => 'post',
                    'enum' => wsra_get_post_types(),
                ),
            ),
        ),
        '/taxonomy' => array(
            'callback' => 'wsra_generate_taxonomy_api',
            'args' => $paging + array(
                'taxonomyType' => array(
                    'type' => 'string',
                    'default' => 'category',
                    'enum' => $taxonomies,
                ),
            ),
        ),
        '/author' => array(
            'callback' => 'wsra_generate_author_api',
            'args' => $paging,
        ),
        '/totalpages' => array(
            'callback' => 'wsra_generate_totalpages_api',
            'args' => array(),
        ),
    );
    foreach ($routes as $route => $options) {
        foreach (array_keys($options['args']) as $arg) {
            $options['args'][$arg]['validate_callback'] = 'wsra_validate_arg';
            $options['args'][$arg]['sanitize_callback'] = 'wsra_sanitize_arg';
        }
        register_rest_route('sitemap/v1', $route, $options + array(
            'methods' => 'GET',
            // Intentionally public: only already-public URLs are returned.
            'permission_callback' => '__return_true',
        ));
    }
}
add_action('rest_api_init', 'wsra_register_routes');
