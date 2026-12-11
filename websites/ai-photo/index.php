<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self'; script-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'none'");

$effects = [
    'time-machine' => ['name' => 'AI Time Machine', 'short' => 'Time Machine', 'image' => 'time-machine.webp', 'line' => 'A glimpse of another lifetime.', 'description' => 'Turn back the years. Look ahead. Discover a different chapter of the same you.', 'number' => '01'],
    'outfit-swap' => ['name' => 'Outfit Swap', 'short' => 'Outfit Swap', 'image' => 'outfit-swap.webp', 'line' => 'Same you. A whole new look.', 'description' => 'From everyday comfort to a golden-hour entrance. Find the look that feels like your next chapter.', 'number' => '02'],
];

function icon(string $name): void {
    $allowed = ['sparkles', 'arrow-up-right', 'arrow-left', 'arrow-right', 'expand', 'x', 'arrow-up'];
    if (in_array($name, $allowed, true)) {
        readfile(__DIR__ . '/assets/icons/' . $name . '.svg');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#11120f">
    <meta name="description" content="Explore another version of you with Viber AI. Discover AI Time Machine and Outfit Swap photo experiences.">
    <meta property="og:title" content="Viber AI — Every version. Still you.">
    <meta property="og:description" content="A different time. A new look. Explore the possibilities of AI portraits.">
    <meta property="og:type" content="website">
    <title>Viber AI — Every version. Still you.</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="assets/time-machine.webp" as="image">
    <link rel="stylesheet" href="assets/site.css">
    <script src="assets/site.js" defer></script>
</head>
<body id="top">
<a class="skip-link" href="#effects">Skip to effects</a>
<header class="site-header">
    <a class="brand" href="#top" aria-label="Viber AI home"><span class="brand-symbol" aria-hidden="true"><?php icon('sparkles'); ?></span><h1>viber<span>ai</span></h1></a>
    <nav aria-label="Main navigation"><a href="#effects" class="nav-active">Discover</a><a href="#collection">The collection</a></nav>
    <span class="header-note"><span></span> A little more possibility</span>
</header>
<main>
    <section class="experience" id="effects" aria-labelledby="experience-title">
        <div class="intro"><p class="eyebrow">THE PORTRAIT COLLECTION</p><h2 id="experience-title">Every version. <span>Still you.</span></h2><p>A different time. A new look. A little imagination.</p></div>
        <div class="experience-toolbar">
            <div class="effect-tabs" role="tablist" aria-label="Photo effects">
                <?php foreach ($effects as $id => $effect): ?>
                <button type="button" id="tab-<?= $id ?>" role="tab" aria-selected="<?= $id === 'time-machine' ? 'true' : 'false' ?>" aria-controls="panel-<?= $id ?>" data-effect="<?= $id ?>" tabindex="<?= $id === 'time-machine' ? '0' : '-1' ?>"><?php icon('sparkles'); ?><span><?= $effect['short'] ?></span></button>
                <?php endforeach; ?>
            </div>
            <p class="collection-count"><span id="effect-number">01</span><span class="count-rule"></span>02</p>
        </div>
        <div class="stage-wrap">
            <button class="stage-arrow previous icon-button" type="button" data-step="-1" aria-label="Previous effect" title="Previous effect"><?php icon('arrow-left'); ?></button>
            <div class="stage" aria-label="Effect preview">
                <?php foreach ($effects as $id => $effect): ?>
                <figure class="effect-panel" id="panel-<?= $id ?>" role="tabpanel" aria-labelledby="tab-<?= $id ?>" tabindex="0" <?= $id === 'time-machine' ? '' : 'hidden' ?>>
                    <img src="assets/<?= $effect['image'] ?>" width="1152" height="2048" alt="<?= $id === 'time-machine' ? 'The same woman imagined younger and older, facing each other above a sunlit riverside city.' : 'A portrait transforming from casual grey clothes to a shimmering gold evening dress.' ?>" <?= $id === 'time-machine' ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                    <button class="expand-button icon-button" type="button" data-open="<?= $id ?>" aria-label="View <?= $effect['name'] ?> full size" title="View full size"><?php icon('expand'); ?></button>
                </figure>
                <?php endforeach; ?>
            </div>
            <button class="stage-arrow next icon-button" type="button" data-step="1" aria-label="Next effect" title="Next effect"><?php icon('arrow-right'); ?></button>
            <span class="stage-note">IMAGINE / REINVENT / DISCOVER</span>
        </div>
        <div class="effect-caption"><div><p class="eyebrow" id="caption-label">AI TIME MACHINE</p><h3 id="caption-line">A glimpse of another lifetime.</h3></div><button class="text-button" type="button" id="view-artwork">View the artwork <?php icon('arrow-up-right'); ?></button></div>
    </section>
    <section class="collection" id="collection" aria-labelledby="collection-title">
        <div class="collection-heading"><p class="eyebrow">TWO WAYS TO REIMAGINE</p><h2 id="collection-title">Your photo.<br>A different story.</h2><p>Some days, you wonder what comes next.<br>Others, you just want to try something new.</p></div>
        <div class="collection-grid">
            <?php foreach ($effects as $id => $effect): ?>
            <article class="collection-item"><button class="collection-image" type="button" data-select="<?= $id ?>" aria-label="Explore <?= $effect['name'] ?>"><img src="assets/<?= $effect['image'] ?>" alt="<?= $effect['name'] ?> artwork" width="1152" height="2048" loading="lazy"><span class="image-action" aria-hidden="true"><?php icon('arrow-up-right'); ?></span></button><div class="item-heading"><span><?= $effect['number'] ?></span><h3><?= $effect['name'] ?></h3></div><p><?= $effect['description'] ?></p><button class="collection-link text-button" type="button" data-select="<?= $id ?>">Explore effect <?php icon('arrow-up-right'); ?></button></article>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="closing"><span aria-hidden="true"><?php icon('sparkles'); ?></span><p>Keep your identity.<br><strong>Explore your possibilities.</strong></p><a class="closing-link" href="#effects">Back to the collection <?php icon('arrow-up'); ?></a></section>
</main>
<footer><a class="footer-brand" href="#top">viber<span>ai</span></a><p>&copy; <?= gmdate('Y') ?> Viber AI</p><span>Every version. Still you.</span></footer>
<dialog class="image-dialog" id="image-dialog" aria-labelledby="dialog-title"><div class="dialog-toolbar"><h2 id="dialog-title">AI Time Machine</h2><button class="icon-button" type="button" id="close-dialog" aria-label="Close full-size artwork" title="Close"><?php icon('x'); ?></button></div><div class="dialog-image-wrap"><img id="dialog-image" alt="" width="1152" height="2048"></div></dialog>
</body>
</html>
