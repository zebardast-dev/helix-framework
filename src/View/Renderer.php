<?php

namespace Helix\View;

use Throwable;

class Renderer
{
    public function render(string $view, array $data = []): string
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return '';
        }

        $output = '';
        $post   = get_post();

        try {
            if ($post) setup_postdata($post);

            $data = array_merge([
                'post'     => $post,
                'wp_query' => $GLOBALS['wp_query'] ?? null,
            ], $data);

            $data   = ComposerManager::run($view, $data);
            $output = view($view, $data)->render();

        } catch (Throwable) {
            // Exception text can contain private values or host paths.
            // Keep the event generic even when WordPress logging is enabled.
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                error_log('[Helix Renderer] View rendering failed.');
            }

            return esc_html__('This content is temporarily unavailable.', 'helix');
        } finally {
            if ($post) wp_reset_postdata();
        }

        return $output;
    }
}
