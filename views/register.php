<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$errors = $errors ?? [];
$old = $old ?? [];
$govs = $governorates ?? ['Tunis', 'Ariana', 'Sousse', 'Sfax'];
?>
<section class="auth-wrapper auth-wrapper--wide">
    <div class="card">
        <div class="auth-header">
            <h1>Créer un compte patient</h1>
            <p>Médecin ou clinique ? Votre compte est créé par l'administrateur après vérification.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $err): ?>
                    <div><?= $e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?action=register" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-row-2">
                <div class="form-group">
                    <label for="reg_username">Nom d'utilisateur *</label>
                    <input
                        type="text"
                        id="reg_username"
                        name="username"
                        value="<?= $e($old['username'] ?? '') ?>"
                        placeholder="ex: youssef_benali"
                        autocomplete="username"
                        maxlength="50"
                        required
                        data-validate-type="username"
                        data-validate-maxlen="50"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="reg_fullname">Nom complet *</label>
                    <input
                        type="text"
                        id="reg_fullname"
                        name="full_name"
                        value="<?= $e($old['full_name'] ?? '') ?>"
                        placeholder="ex: Youssef Ben Ali"
                        autocomplete="name"
                        maxlength="120"
                        required
                        data-validate-type="name"
                        data-validate-minlen="3"
                        data-validate-maxlen="120"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="reg_email">Adresse Email *</label>
                    <input
                        type="email"
                        id="reg_email"
                        name="email"
                        value="<?= $e($old['email'] ?? '') ?>"
                        placeholder="youssef@email.tn"
                        autocomplete="email"
                        maxlength="120"
                        required
                        data-validate-type="email"
                        data-validate-maxlen="120"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="reg_phone">Téléphone (8 chiffres)</label>
                    <input
                        type="tel"
                        id="reg_phone"
                        name="phone"
                        value="<?= $e($old['phone'] ?? '') ?>"
                        placeholder="22345678"
                        autocomplete="tel"
                        inputmode="numeric"
                        maxlength="12"
                        data-validate-type="phone_optional"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>

            <div class="form-group">
                <label for="reg_gov">Gouvernorat *</label>
                <select id="reg_gov" name="governorate" required>
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>" <?= ($old['governorate'] ?? 'Tunis') === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"></small>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="reg_password">Mot de passe * (min. 8 caractères, une majuscule, un chiffre)</label>
                    <input
                        type="password"
                        id="reg_password"
                        name="password"
                        autocomplete="new-password"
                        maxlength="128"
                        required
                        data-validate-type="password"
                        data-validate-maxlen="128"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="reg_confirm">Confirmer le mot de passe *</label>
                    <input
                        type="password"
                        id="reg_confirm"
                        name="password_confirm"
                        autocomplete="new-password"
                        maxlength="128"
                        required
                        data-validate-match="reg_password"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>

            <?php if (!empty($turnstileSiteKey)): ?>
                <div class="cf-turnstile" data-sitekey="<?= $e($turnstileSiteKey) ?>" data-action="register"></div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
        </form>

        <div class="auth-footer">
            Déjà inscrit ? <a href="index.php?action=login">Se connecter</a>
        </div>
    </div>
</section>
