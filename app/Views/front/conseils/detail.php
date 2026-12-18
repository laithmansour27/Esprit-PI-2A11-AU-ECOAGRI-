<?php require_once __DIR__ . '/_publication.php'; ?>

<section class="container section">
    <div class="fb-feed">

        <a class="text-link" href="<?= e(url('/conseils')) ?>">← Tous les conseils et alertes</a>

        <div style="margin-top:20px">

            <?php afficherPublication($p, $reponses, $user, $ac, true); ?>
        </div>

    </div>
</section>

<?php require __DIR__ . '/_chatbot.php'; ?>