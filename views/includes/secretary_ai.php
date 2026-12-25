<?php
/**
 * Secrétaire IA : briefing du jour, copilote et fenêtre « Rappel IA ». Inclus dans secretary_space.php.
 * Variables attendues : AppointmentModel[] $appointments, string $csrfToken, Closure $e, Closure $reminderButton
 */
$briefing = FrontController::buildSecretaryBriefing($appointments);
$alerts = array_slice($briefing['alerts'], 0, 5);
$prompts = [
    'Résumé du jour'             => 'fa-sun',
    'RDV en attente'             => 'fa-hourglass-half',
    'Besoins d\'accessibilité'   => 'fa-universal-access',
    'Préparer rappels de demain' => 'fa-paper-plane',
];
?>
<section class="card sai mb-24" aria-labelledby="sai-title">
    <header class="sai-head">
        <span class="sai-mark" aria-hidden="true"><i class="fa-solid fa-headset"></i></span>
        <div>
            <h2 id="sai-title">Secrétaire IA — Assistant du Cabinet</h2>
            <p><?= $e($briefing['summary']) ?></p>
        </div>
    </header>

    <div class="sai-body">
        <div>
            <h3>À traiter en priorité</h3>
            <?php if (empty($alerts)): ?>
                <p class="sai-clear"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Aucune alerte dans les rendez-vous à venir.</p>
            <?php else: ?>
                <ul class="sai-list">
                    <?php foreach ($alerts as $rdv): ?>
                        <?php $alert = FrontController::describeForSecretary($rdv); ?>
                        <li class="sai-item <?= $alert['priority'] === 0 ? 'sai-item--urgent' : '' ?>">
                            <div class="sai-item-top">
                                <strong><bdi><?= $e($alert['patient']) ?></bdi></strong>
                                <span><?= $e($alert['when']) ?></span>
                            </div>
                            <div class="sai-tags">
                                <?php foreach ($alert['tags'] as $tag): ?>
                                    <span class="sai-tag <?= $tag === 'Urgent' ? 'sai-tag--urgent' : '' ?>"><?= $e($tag) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <p dir="auto"><?= $e($alert['reason']) ?></p>
                            <p class="sai-advice"><?= $e($alert['advice']) ?></p>
                            <?= $reminderButton($rdv) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($briefing['alerts']) > count($alerts)): ?>
                    <p class="sai-more">Et <?= count($briefing['alerts']) - count($alerts) ?> de plus dans la file des rendez-vous.</p>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($briefing['actions'])): ?>
                <h3>Prochaines actions</h3>
                <ol class="sai-actions">
                    <?php foreach ($briefing['actions'] as $action): ?>
                        <li><?= $e($action) ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>

        <div class="sai-chat">
            <h3 id="sai-chat-title">Demander au copilote</h3>
            <div id="sai-log" class="sai-log" role="log" aria-labelledby="sai-chat-title" tabindex="0">
                <p class="sai-msg">Bonjour. Je lis l'agenda du cabinet et je prépare vos messages. Vous les relisez, puis vous les envoyez.</p>
            </div>
            <div class="sai-prompts" role="group" aria-label="Questions rapides">
                <?php foreach ($prompts as $prompt => $icon): ?>
                    <button type="button" class="chip" data-sai-prompt="<?= $e($prompt) ?>"><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i> <?= $e($prompt) ?></button>
                <?php endforeach; ?>
            </div>
            <form method="POST" action="index.php?action=api_secretary_ai" id="sai-form" class="sai-form" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-group">
                    <label for="sai-question" class="visually-hidden">Votre question</label>
                    <input type="text" id="sai-question" name="question" maxlength="300" autocomplete="off" required
                           data-validate-minlen="3" data-validate-maxlen="300" placeholder="Ex : quand vient Youssef ?">
                    <small class="field-error" aria-live="polite"></small>
                </div>
                <button type="submit" class="btn btn-primary">Demander</button>
            </form>
        </div>
    </div>
</section>

<dialog id="sai-reminder" class="sai-dialog" aria-labelledby="sai-reminder-title">
    <div class="sai-dialog-head">
        <h2 id="sai-reminder-title">Message pour <bdi id="sai-reminder-patient"></bdi></h2>
        <button type="button" class="btn btn-outline btn-sm" id="sai-reminder-close">Fermer</button>
    </div>
    <fieldset class="sai-channels">
        <legend class="visually-hidden">Canal d'envoi</legend>
        <?php foreach (['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'email' => 'Email'] as $channel => $label): ?>
            <label><input type="radio" name="sai_channel" value="<?= $channel ?>" <?= $channel === 'sms' ? 'checked' : '' ?>> <?= $label ?></label>
        <?php endforeach; ?>
    </fieldset>
    <label for="sai-reminder-text">Relisez et modifiez si besoin</label>
    <textarea id="sai-reminder-text" rows="11" dir="auto"></textarea>
    <div class="sai-dialog-foot">
        <button type="button" class="btn btn-primary" id="sai-reminder-copy"><i class="fa-regular fa-copy" aria-hidden="true"></i> Copier le message</button>
        <span id="sai-reminder-status" role="status"></span>
    </div>
</dialog>
<script src="assets/js/secretary-ai.js?v=1" defer></script>
