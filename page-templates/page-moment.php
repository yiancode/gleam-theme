<?php

/**
 * Template Name: 拾光 · 动态流
 */

declare(strict_types=1);

use Doip\Theme\Support\View;

get_header();
View::part('home/moment-stream');
get_footer();
