<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Nama aplikasi di daftar yang tidak disembunyikan saat halaman pertama tampil. */
    protected function visibleRows(string $html): array
    {
        preg_match_all('/<li class="row"[^>]*>/', $html, $tags);

        return array_values(array_filter(array_map(function ($tag) {
            preg_match('/data-site="([^"]*)"/', $tag, $site);

            return preg_match('/\shidden\s*>$/', $tag) ? null : html_entity_decode($site[1], ENT_QUOTES);
        }, $tags[0])));
    }
}
