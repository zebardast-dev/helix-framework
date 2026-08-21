<?php

namespace Helix\Media;

class FileUploader
{
    protected array $handlers = [];

    public function allow(FileHandler ...$handlers): static
    {
        foreach ($handlers as $handler) {
            $this->handlers[] = $handler;
        }
        return $this;
    }

    public function register(): void
    {
        if (empty($this->handlers)) {
            return;
        }

        add_filter('upload_mimes', function (array $mimes): array {
            foreach ($this->handlers as $handler) {
                $mimes = array_merge($mimes, $handler->mimes());
            }
            return $mimes;
        });

        // WordPress 4.7.1+ verifies mime types against file content — we
        // short-circuit for our registered extensions so WP doesn't reject
        // them, but only for users actually allowed to upload.
        add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename, $mimes) {
            if (!current_user_can('upload_files')) {
                return $data;
            }

            $handler = $this->handlerFor($filename);

            if (!$handler) {
                return $data;
            }

            $data['ext']  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $data['type'] = $handler->mimes()[$data['ext']] ?? array_values($handler->mimes())[0];

            return $data;
        }, 10, 4);

        // Both hooks are needed: sideloads (media import, upload from URL)
        // never pass through wp_handle_upload_prefilter.
        $sanitize = function (array $file): array {
            $handler = $this->handlerFor($file['name'] ?? '');

            return $handler ? $handler->sanitize($file) : $file;
        };

        add_filter('wp_handle_upload_prefilter', $sanitize);
        add_filter('wp_handle_sideload_prefilter', $sanitize);

        add_action('admin_head', function (): void {
            foreach ($this->handlers as $handler) {
                $handler->adminHead();
            }
        });
    }

    protected function handlerFor(string $filename): ?FileHandler
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($ext === '') {
            return null;
        }

        foreach ($this->handlers as $handler) {
            if (in_array($ext, $handler->extensions(), true)) {
                return $handler;
            }
        }

        return null;
    }
}
