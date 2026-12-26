<?php

declare(strict_types=1);

if (! is_active_sidebar('doip-sidebar-right')) {
    return;
}
?>
<aside class="doip-sidebar doip-sidebar--right">
    <?php dynamic_sidebar('doip-sidebar-right'); ?>
</aside>
