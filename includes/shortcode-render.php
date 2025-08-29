<?php
function render_publication_browser() {
    ob_start();
    ?>
   <div id="publication-browser" style="width: 70%; max-width: 1400px; margin: auto;">
    <div class="column" id="topic-column">
        <h3>Topics</h3>
    </div>
    <div class="column" id="year-column">
        <h3>Years</h3>
    </div>
    <div class="column" id="pub-column">
        <h3>Publications</h3>
    </div>
</div>

    <?php
    return ob_get_clean();
}
add_shortcode('publication_browser', 'render_publication_browser');
?>
