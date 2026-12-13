<?php $brandStory = homepage_section('story'); ?>
<article class="brand-story">
    <header class="container story-heading">
        <p class="eyebrow">THE WORLD OF HIFIVE</p>
        <h1>Our story<span>.</span></h1>
        <p>A little more you. Every day.</p>
    </header>
    <div class="container story-photo"><?php homepage_picture($brandStory); ?></div>
    <section class="story-copy">
        <p class="eyebrow">EVERYDAY, CONSIDERED</p>
        <h2>Made for the moments<br>that make a day.</h2>
        <p>Getting dressed is part of everyday life. We believe it can also be a small moment of self-expression —
            finding a colour, a shape or a piece that feels like you.</p>
        <p>HIFIVE brings together clothing for women, men and little ones, with a focus on easy silhouettes and everyday
            possibilities. A place to explore, find your favourites and make them your own.</p>
    </section>
    <section class="container story-principles" aria-label="Our approach">
        <div>
            <p class="eyebrow">A LITTLE SIMPLICITY</p>
            <h2>Room to be yourself.</h2>
            <p>Considered combinations, easy shapes and pieces that fit into the way you dress.</p>
        </div>
        <div>
            <p class="eyebrow">AN EVERYDAY CONNECTION</p>
            <h2>Something for your world.</h2>
            <p>Explore collections for women, men and kids, and find your own way to bring them together.</p>
        </div>
    </section>
    <section class="story-outro">
        <p class="eyebrow">FIND YOUR EVERYDAY</p>
        <h2>Your next chapter,<br><em>in the making.</em></h2><a class="btn" href="<?= e(url('catalog')) ?>">Explore the
            collection <span aria-hidden="true">↗</span></a>
        <p class="story-project-note">HIFIVE is an academic boutique project. Checkout uses demonstration or Stripe test
            payments; no real purchases or deliveries are processed.</p>
    </section>
</article>