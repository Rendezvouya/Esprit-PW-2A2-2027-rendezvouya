<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/OrderLineModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/FrontController.php';

/**
 * OrderController — Vie d'une commande après sa création (Module 5) :
 * changement de statut, annulation, expiration et code de retrait en pharmacie.
 * La création reste dans FrontController::checkoutOrder() (client) et AdminController::createOrder() (admin).
 */
class OrderController extends Controller
{
    /** Un retrait non récupéré après ce délai est annulé, et ses articles sont remis en stock. */
    public const PICKUP_HOLD_HOURS = 48;
    /** Retraits en attente au même moment pour un client. */
    public const MAX_WAITING_PICKUPS = 2;

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    /**
     * Exécute $work dans une transaction, annulée si le résultat contient 'success' => false.
     * Deux commandes simultanées peuvent se bloquer (deadlock, MySQL 1213) : MySQL en annule une, on la relance.
     */
    public static function inTransaction(PDO $db, callable $work): array
    {
        for ($attempt = 1; ; $attempt++) {
            $db->beginTransaction();
            try {
                $result = $work();
                empty($result['success']) ? $db->rollBack() : $db->commit();
                return $result;
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if (!$e instanceof PDOException || (int) ($e->errorInfo[1] ?? 0) !== 1213 || $attempt === 4) {
                    throw $e;
                }
                usleep(random_int(20, 100) * 1000);
            }
        }
    }

    public static function newPickupCode(): string
    {
        return sprintf('%06d', random_int(0, 999999));
    }

    // ------------------------------------------------------------------------
    // CHANGEMENTS DE STATUT
    // ------------------------------------------------------------------------
    /** Admin : seuls les statuts de OrderModel::nextStatuses() sont acceptés. */
    public function updateOrderStatus(int $id, string $status): array
    {
        $this->auth->requireRole('admin');
        return $this->changeStatus($id, $status, static function (OrderModel $order) use ($status): ?string {
            if (in_array($status, $order->nextStatuses(), true)) {
                return null;
            }
            $label = static fn (string $value): string => FrontController::ORDER_STATUSES[$value][0] ?? 'inconnu';
            return "Changement impossible : la commande est « {$label($order->getStatus())} » et ne peut pas passer à « {$label($status)} ».";
        });
    }

    /** Client : annule sa propre commande avant l'expédition. */
    public function cancelOwnOrder(int $id, int $userId): array
    {
        return $this->changeStatus($id, 'cancelled', static fn (OrderModel $order): ?string => match (true) {
            $order->getUserId() !== $userId => 'Commande introuvable.',
            !$order->canCustomerCancel()    => 'Cette commande ne peut plus être annulée en ligne.',
            default                         => null,
        });
    }

    /** Admin : le client donne son code à la pharmacie et règle. Le bon code termine la commande. */
    public function confirmPickup(int $id, string $code): array
    {
        $this->auth->requireRole('admin');
        $code = (string) preg_replace('/\s+/', '', $code);
        return $this->changeStatus($id, 'completed', static fn (OrderModel $order): ?string => match (true) {
            $order->getPaymentMethod() !== 'pickup' || $order->getStatus() !== 'pending'
                => 'Cette commande n\'attend pas de retrait (délai dépassé, annulée ou déjà récupérée).',
            $order->getPickupCode() === '' || !hash_equals($order->getPickupCode(), $code)
                => 'Code de retrait incorrect. Demandez au client le code à 6 chiffres affiché sur son reçu.',
            default => null,
        });
    }

    /**
     * Annule les commandes en attente dont le délai est dépassé et remet leurs articles en stock.
     * Appelé à l'ouverture des pages de commande : pas besoin de tâche planifiée.
     */
    public function expireOrders(): void
    {
        $rows = $this->db->query(
            "SELECT id FROM orders WHERE status = 'pending' AND expires_at <= NOW() ORDER BY id LIMIT 50"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($rows as $id) {
            $this->expireOrder((int) $id);
        }
    }

    private function expireOrder(int $id): void
    {
        // Le statut est relu une fois la ligne verrouillée : un autre visiteur a pu la traiter
        $this->changeStatus($id, 'cancelled', static fn (OrderModel $order): ?string
            => $order->getStatus() === 'pending' ? null : 'Déjà traitée.', true);
    }

    /**
     * Seul endroit où un statut change. $refuse reçoit la commande verrouillée et renvoie un message d'erreur, ou null.
     */
    private function changeStatus(int $id, string $status, callable $refuse, bool $expired = false): array
    {
        $order = null;
        $result = self::inTransaction($this->db, function () use ($id, $status, $refuse, $expired, &$order): array {
            // Ligne verrouillée : deux clics simultanés ne rendent pas le stock deux fois
            $find = $this->db->prepare('SELECT * FROM orders WHERE id = :id FOR UPDATE');
            $find->execute([':id' => $id]);
            $row = $find->fetch();
            if (!$row) {
                return ['success' => false, 'errors' => ['Commande introuvable.']];
            }
            $order = OrderModel::fromArray($row);
            $error = $refuse($order);
            if ($error !== null) {
                return ['success' => false, 'errors' => [$error]];
            }

            if ($status === 'cancelled') {
                $this->restock($id);
            }
            // L'argent d'une livraison ou d'un retrait est reçu à la remise ; paid_at garde cette date.
            // expires_at reste rempli seulement si le délai est la cause de l'annulation.
            $this->db->prepare(
                "UPDATE orders SET status = :st, expires_at = IF(:expired = 1, expires_at, NULL),
                        paid_at = IF(:st2 IN ('completed', 'paid'), COALESCE(paid_at, NOW()), paid_at)
                 WHERE id = :id"
            )->execute([':st' => $status, ':expired' => (int) $expired, ':st2' => $status, ':id' => $id]);
            return ['success' => true];
        });
        if (!$result['success']) {
            return $result;
        }

        $label = FrontController::ORDER_STATUSES[$status][0];
        $message = "Commande {$order->getReference()} : {$label}" . ($expired ? ' (délai dépassé)' : '') . '.';
        $this->auth->logHistory($order->getUserId(), 'ORDER_STATUS', $message);
        if ($status === 'cancelled') {
            $message .= ' Les articles sont remis en stock.';
        }
        return ['success' => true, 'message' => $message];
    }

    /** Remet en stock les articles d'une commande, produits verrouillés toujours dans le même ordre. */
    private function restock(int $orderId): void
    {
        $lines = $this->db->prepare(
            'SELECT product_id, SUM(quantity) AS qty FROM order_items
             WHERE order_id = :id AND product_id IS NOT NULL GROUP BY product_id ORDER BY product_id'
        );
        $lines->execute([':id' => $orderId]);
        $move = $this->db->prepare('UPDATE products SET stock = stock + :qty WHERE id = :pid');
        foreach ($lines->fetchAll() as $line) {
            $move->execute([':qty' => (int) $line['qty'], ':pid' => (int) $line['product_id']]);
        }
    }

    // ------------------------------------------------------------------------
    // SUPPRESSION (BACK OFFICE)
    // ------------------------------------------------------------------------
    /** Seule une commande annulée se supprime : les autres servent de preuve au client. */
    public function deleteOrder(int $id): array
    {
        $this->auth->requireRole('admin');
        $order = $this->findOrder($id);
        if ($order === null) {
            return ['success' => false, 'errors' => ['Commande introuvable.']];
        }
        if ($order->needsRefund()) {
            return ['success' => false, 'errors' => ["{$order->getReference()} a été payée puis annulée : gardez-la comme preuve pour le remboursement."]];
        }
        $delete = $this->db->prepare("DELETE FROM orders WHERE id = :id AND status = 'cancelled'");
        $delete->execute([':id' => $id]);
        return $delete->rowCount() === 1
            ? ['success' => true, 'message' => "Commande {$order->getReference()} supprimée."]
            : ['success' => false, 'errors' => ['Seule une commande annulée peut être supprimée : le client perdrait son reçu.']];
    }

    public function findOrder(int $id): ?OrderModel
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? OrderModel::fromArray($row) : null;
    }
}
