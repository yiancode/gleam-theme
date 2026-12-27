<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\View;

get_header();

$homeStream = get_query_var('post_type') === 'post' ? 'post' : Options::get('appearance.home_post_type', 'moment');
$template   = $homeStream === 'post' ? 'home/post-stream' : 'home/moment-stream';
View::part($template);

get_footer();
