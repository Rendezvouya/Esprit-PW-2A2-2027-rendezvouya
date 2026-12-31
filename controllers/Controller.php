<?php

declare(strict_types=1);

/**
 * Controller — Contrôleur de base MVC (Workshop 2 : Template Integration)
 * Gère le rendu modulaire des vues via ob_start() / ob_get_clean() et les layouts Front/Back Office.
 */
abstract class Controller
{
    /**
     * Capture le rendu HTML d'un fichier PHP avec des variables isolées.
     */
    protected function capture(string $filePath, array $data = []): string
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('Vue introuvable : ' . $filePath);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $filePath;
        return (string) ob_get_clean();
    }

    /**
     * Assemble la vue demandée dans son layout Front Office (layout.php) ou Back Office (layout_admin.php).
     */
    public function render(string $view, array $data = [], string $layout = 'layout'): void
    {
        $viewsRoot = __DIR__ . '/../views/';
        $viewFile = $viewsRoot . $view . '.php';
        $layoutFile = $viewsRoot . $layout . '.php';

        $data['currentPage'] = $data['currentPage'] ?? $view;
        $data['pageTitle'] = $data['pageTitle'] ?? 'Rendezvouya — Santé Tunisie';

        $content = $this->capture($viewFile, $data);
        $data['content'] = $content;

        echo $this->capture($layoutFile, $data);
    }

    /**
     * Contrôle de saisie commun, identique à validateFormat() de validation.js. Une valeur vide est ignorée.
     * - name  : personne (lettres, espaces, point, tiret, apostrophe ; 2 lettres au moins)
     * - label : intitulé, établissement, adresse (pas de caractères spéciaux ; 2 lettres au moins)
     * - chars : comme label, mais les chiffres seuls sont acceptés (rémunération, dosage)
     * - text  : texte libre (3 lettres au moins)
     *
     * @param array<string, array{0: string, 1: string, 2?: int}> $fields libellé => [type, valeur, longueur maximale]
     * @return string[] messages d'erreur
     */
    public static function checkFormat(array $fields): array
    {
        $errors = [];
        foreach ($fields as $label => [$type, $value]) {
            $max = $fields[$label][2] ?? 0;
            $letters = preg_match_all('/\p{L}/u', $value);
            if ($value === '') {
                continue;
            }
            if ($type === 'name' && preg_match("/\A[\p{L}\p{M} .'’-]+\z/u", $value) !== 1) {
                $errors[] = "{$label} : lettres, espaces, points, tirets et apostrophes uniquement (aucun chiffre ni caractère spécial).";
            } elseif ($type === 'contact_name' && preg_match("/\A[\p{L}\p{M} .'’()-]+\z/u", $value) !== 1) {
                $errors[] = "{$label} : lettres, espaces, parenthèses, tirets et apostrophes uniquement (aucun chiffre ni caractère spécial).";
            } elseif (in_array($type, ['label', 'chars'], true) && preg_match('/[<>{}\[\]\\\\|^~$`=*_@!?#;"%]/', $value) === 1) {
                $errors[] = "{$label} : caractères spéciaux non autorisés (< > @ # $ * ! ? ...).";
            } elseif ($type !== 'chars' && $letters < ($type === 'text' ? 3 : 2)) {
                $errors[] = "{$label} : écrivez au moins " . ($type === 'text' ? 3 : 2) . ' lettres.';
            } elseif (preg_match('/(\p{L})\1{4,}/iu', $value) === 1) {
                $errors[] = "{$label} : une même lettre est répétée trop de fois.";
            } elseif ($max > 0 && mb_strlen($value) > $max) {
                $errors[] = "{$label} : {$max} caractères maximum.";
            }
        }
        return $errors;
    }

    /** 8 à 128 caractères, dont une majuscule, une minuscule et un chiffre. */
    public static function isStrongPassword(string $password): bool
    {
        return strlen($password) >= 8 && strlen($password) <= 128 && preg_match('/(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9])/us', $password) === 1;
    }

    /**
     * Raccourci d'échappement XSS (htmlspecialchars UTF-8).
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
