<?php

namespace Helix\Template;

class Hierarchy
{
    protected Cache $cache;

    public function __construct()
    {
        $this->cache = new Cache();
    }

    public function resolve(): string
    {
        $key = $this->cacheKey();

        if ($cached = $this->cache->get($key)) {
            return $cached;
        }

        $templates = apply_filters('helix/template/hierarchy', $this->templates());

        foreach ($templates as $tpl) {
            $view = str_replace('/', '.', $tpl);

            if (view()->exists($view)) {
                $this->cache->put($key, $view);
                return trim($view);
            }
        }

        $this->cache->put($key, 'index');
        return 'index';
    }

    protected function templates(): array
    {
        $templates = [];

        if (is_embed()) return ['embed'];

        if (is_404())          $templates[] = '404';
        if (is_search())       $templates[] = 'search';
        if (is_front_page())   $templates[] = 'front-page';
        if (is_home())         $templates[] = 'home';
        if (is_privacy_policy()) $templates[] = 'privacy-policy';

        if (is_page()) {
            $post = get_queried_object();

            $slug = get_page_template_slug();
            if ($slug) {
                $templates[] = str_replace(['.blade.php', '.php'], '', $slug);
            }

            $templates[] = "page-{$post->post_name}";
            $templates[] = "page/{$post->post_name}";
            $templates[] = "page-{$post->ID}";
            $templates[] = "page/{$post->ID}";
            $templates[] = 'page';
        }

        if (is_singular()) {
            $post = get_queried_object();

            $slug = get_page_template_slug();
            if ($slug) {
                $templates[] = str_replace(['.blade.php', '.php'], '', $slug);
            }

            $templates[] = "single-{$post->post_type}-{$post->post_name}";
            $templates[] = "single-{$post->post_type}";
            $templates[] = "single/{$post->post_type}";
            $templates[] = 'single';
        }

        if (is_archive()) {

            if (is_post_type_archive()) {
                $type = get_query_var('post_type');
                if (is_array($type)) $type = reset($type);
                $templates[] = "archive-{$type}";
                $templates[] = "archive/{$type}";
            }

            if (is_category() || is_tag() || is_tax()) {
                $term        = get_queried_object();
                $templates[] = "taxonomy-{$term->taxonomy}-{$term->slug}";
                $templates[] = "taxonomy-{$term->taxonomy}";
                $templates[] = "archive/{$term->taxonomy}";
            }

            if (is_author()) {
                $author      = get_queried_object();
                $templates[] = "author-{$author->user_nicename}";
                $templates[] = "author";
            }

            $templates[] = 'archive';
        }

        if (is_category()) {
            $term        = get_queried_object();
            $templates[] = "category-{$term->slug}";
            $templates[] = 'category';
        }

        if (is_tag()) {
            $term        = get_queried_object();
            $templates[] = "tag-{$term->slug}";
            $templates[] = 'tag';
        }

        if (is_date())  $templates[] = 'date';
        if (is_paged()) $templates[] = 'paged';

        $templates[] = 'index';

        return array_unique($templates);
    }

    /**
     * Keyed on the resolved query context rather than the request URI, so the
     * number of cache entries stays bound to the content and arbitrary query
     * strings cannot flood the options table.
     */
    protected function cacheKey(): string
    {
        $parts  = [$this->context(), is_paged() ? 'paged' : ''];
        $object = get_queried_object();

        if ($object instanceof \WP_Post) {
            $parts[] = $object->post_type;
            $parts[] = $object->post_name;
            $parts[] = (string) get_page_template_slug($object->ID);
        } elseif ($object instanceof \WP_Term) {
            $parts[] = $object->taxonomy;
            $parts[] = $object->slug;
        } elseif ($object instanceof \WP_User) {
            $parts[] = $object->user_nicename;
        } elseif ($object instanceof \WP_Post_Type) {
            $parts[] = $object->name;
        }

        return md5(implode('|', $parts));
    }

    protected function context(): string
    {
        return implode(',', array_keys(array_filter([
            'embed'      => is_embed(),
            '404'        => is_404(),
            'search'     => is_search(),
            'front'      => is_front_page(),
            'home'       => is_home(),
            'privacy'    => is_privacy_policy(),
            'page'       => is_page(),
            'singular'   => is_singular(),
            'pt_archive' => is_post_type_archive(),
            'category'   => is_category(),
            'tag'        => is_tag(),
            'tax'        => is_tax(),
            'author'     => is_author(),
            'date'       => is_date(),
            'archive'    => is_archive(),
        ])));
    }
}
