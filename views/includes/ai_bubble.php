<?php
$aiLoggedIn = !empty($_SESSION['user_id']);
$aiBasePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$aiCsrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$aiRole = htmlspecialchars((string) ($_SESSION['role'] ?? 'guest'), ENT_QUOTES, 'UTF-8');
?>
<div id="rdv-ai-widget"
     class="rdv-ai-widget"
     data-logged-in="<?= $aiLoggedIn ? '1' : '0' ?>"
     data-csrf="<?= $aiCsrf ?>"
     data-role="<?= $aiRole ?>"
     data-endpoint="http://127.0.0.1:8088">
    <button type="button"
            id="rdv-ai-fab"
            class="rdv-ai-fab"
            aria-label="Ouvrir Rendezvouya AI"
            aria-expanded="false"
            aria-controls="rdv-ai-panel">
        <img src="<?= htmlspecialchars($aiBasePath, ENT_QUOTES, 'UTF-8') ?>/assets/img/brand-icon.png" alt="" class="rdv-ai-fab-logo">
        <span class="rdv-ai-fab-label">Rendezvouya AI</span>
        <span id="rdv-ai-dot" class="rdv-ai-dot" title="Vérification du modèle local..."></span>
    </button>

    <section id="rdv-ai-panel" class="rdv-ai-panel" aria-label="Chat Rendezvouya AI" hidden>
        <header class="rdv-ai-header">
            <div class="rdv-ai-title-wrap">
                <img src="<?= htmlspecialchars($aiBasePath, ENT_QUOTES, 'UTF-8') ?>/assets/img/brand-icon.png" alt="" class="rdv-ai-header-logo">
                <div>
                    <strong>Rendezvouya AI</strong>
                    <small id="rdv-ai-status">Modèle local Qwen 3.5</small>
                </div>
            </div>
            <button type="button" id="rdv-ai-close" class="rdv-ai-close" aria-label="Fermer">&times;</button>
        </header>

        <div id="rdv-ai-messages" class="rdv-ai-messages" aria-live="polite"></div>

        <form id="rdv-ai-form" class="rdv-ai-form" autocomplete="off">
            <input type="text"
                   id="rdv-ai-input"
                   placeholder="Décrivez vos symptômes ou posez une question..."
                   maxlength="500"
                   required>
            <button type="submit" id="rdv-ai-send" class="btn btn-primary btn-sm">Envoyer</button>
        </form>
    </section>
</div>
<style>
.rdv-ai-widget{position:fixed;right:20px;bottom:76px;z-index:1035;font-family:inherit}
.rdv-ai-fab{display:inline-flex;align-items:center;gap:.5rem;padding:.55rem .95rem;border:none;border-radius:999px;background:#0f172a;color:#fff;font-weight:600;font-size:.88rem;cursor:pointer;box-shadow:0 10px 28px rgba(15,23,42,.28)}
.rdv-ai-fab:hover{background:#1e293b}
.rdv-ai-fab-logo,.rdv-ai-header-logo{width:24px;height:24px;border-radius:6px;object-fit:cover}
.rdv-ai-dot{width:9px;height:9px;border-radius:50%;background:#94a3b8;display:inline-block}
.rdv-ai-dot.is-online{background:#22c55e;box-shadow:0 0 8px #22c55e}
.rdv-ai-panel{position:fixed;right:20px;bottom:130px;z-index:1050;width:min(380px,calc(100vw - 2rem));height:min(500px,calc(100vh - 9.5rem));background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 18px 48px rgba(15,23,42,.22);display:flex;flex-direction:column;overflow:hidden}
.rdv-ai-panel[hidden]{display:none!important}
.rdv-ai-header{display:flex;justify-content:space-between;align-items:center;padding:.75rem 1rem;background:#0f172a;color:#fff}
.rdv-ai-title-wrap{display:flex;align-items:center;gap:.6rem}
.rdv-ai-title-wrap small{display:block;font-size:.72rem;color:#cbd5e1}
.rdv-ai-close{background:none;border:none;color:#cbd5e1;font-size:1.4rem;line-height:1;cursor:pointer;padding:0 .2rem}
.rdv-ai-messages{flex:1;overflow-y:auto;padding:.85rem;display:flex;flex-direction:column;gap:.65rem;background:#f8fafc}
.rdv-ai-msg{max-width:88%;padding:.6rem .8rem;border-radius:12px;font-size:.86rem;line-height:1.45;white-space:pre-wrap;word-break:break-word}
.rdv-ai-msg--user{align-self:flex-end;background:#b91c1c;color:#fff;border-bottom-right-radius:4px}
.rdv-ai-msg--bot{align-self:flex-start;background:#fff;color:#0f172a;border:1px solid #e2e8f0;border-bottom-left-radius:4px}
.rdv-ai-card{align-self:stretch;background:#fff;border:1.5px solid #b91c1c;border-radius:12px;padding:.75rem;font-size:.83rem;display:flex;flex-direction:column;gap:.45rem}
.rdv-ai-card-title{font-weight:700;color:#991b1b;font-size:.86rem}
.rdv-ai-card-actions{display:flex;gap:.5rem;margin-top:.25rem;flex-wrap:wrap}
.rdv-ai-form{display:flex;gap:.45rem;padding:.65rem;border-top:1px solid #e2e8f0;background:#fff}
.rdv-ai-form input{flex:1;padding:.5rem .7rem;border:1px solid #cbd5e1;border-radius:8px;font-size:.86rem}
body.a11y-high-contrast .rdv-ai-panel,body.a11y-high-contrast .rdv-ai-messages{background:#000;color:#fff;border-color:#ff0}
body.a11y-high-contrast .rdv-ai-msg--bot{background:#111;color:#fff;border-color:#ff0}
@media print{.rdv-ai-widget,.a11y-fab,.a11y-drawer{display:none!important}}
</style>
<script src="<?= htmlspecialchars($aiBasePath, ENT_QUOTES, 'UTF-8') ?>/assets/js/ai-chat.js?v=4"></script>
