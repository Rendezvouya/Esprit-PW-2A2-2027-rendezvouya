<?php
/**
 * Bouton cœur : ajoute ou retire un médecin des favoris.
 * Variables attendues : int $favoriteDoctorId, bool $isFavorite,
 * string $favoriteBack ('directory', 'profile' ou 'user_space'), string $csrfToken
 */
?>
<form method="POST" action="index.php?action=favorite_toggle" class="js-favorite" data-validate="true" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="doctor_id" value="<?= (int) $favoriteDoctorId ?>">
    <input type="hidden" name="back" value="<?= htmlspecialchars((string) $favoriteBack, ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" class="favorite-btn" aria-label="Médecin favori" aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>">
        <i class="<?= $isFavorite ? 'fa-solid' : 'fa-regular' ?> fa-heart" aria-hidden="true"></i>
    </button>
</form>
