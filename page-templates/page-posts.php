<?php

/**
 * Template Name: 拾光 · 文章列表
 */

declare(strict_types=1);

use Doip\Theme\Support\View;

get_header();
View::part('home/post-stream');
get_footer();
