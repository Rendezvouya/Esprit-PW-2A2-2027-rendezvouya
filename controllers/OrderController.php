<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/flouci.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/OrderLineModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/FrontController.php';

/**
 * OrderController — Vie d'une commande après sa création (Module 5) :
 * changement de statut, annulation, expiration, code de retrait en pharmacie et paiement Flouci.
 * La création reste dans FrontController::checkoutOrder() (client) et AdminController::createOrder() (admin).
 */
class OrderController extends Controller
{
    /** Un retrait non récupéré après ce délai est annulé, et ses articles sont remis en stock. */
    public const PICKUP_HOLD_HOURS = 48;
    /** Retraits en attente au même moment pour un client. */
    public const MAX_WAITING_PICKUPS = 2;
    /** La page Flouci reste ouverte 20 minutes : on attend un peu plus avant de vérifier et d'annuler. */
    public const FLOUCI_HOLD_MINUTES = 25;
    public const ORDERS_PER_PAGE = 20;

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
        if ($status === 'cancelled' && ($error = $this->paymentBlocksCancel($id)) !== null) {
            return ['success' => false, 'errors' => [$error]];
        }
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
        $order = $this->findOrder($id);
        if ($order?->getUserId() === $userId && ($error = $this->paymentBlocksCancel($id)) !== null) {
            return ['success' => false, 'errors' => [$error]];
        }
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
            "SELECT id, payment_id, created_at < NOW() - INTERVAL 1 DAY AS is_old
             FROM orders WHERE status = 'pending' AND expires_at <= NOW() ORDER BY payment_id, id LIMIT 50"
        )->fetchAll();
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            if ($row['payment_id'] === '') {
                $this->expireOrder($id);
                continue;
            }
            // Le client a pu payer sans revenir sur le site : on demande à Flouci avant d'annuler.
            // Le délai repoussé réserve la vérification à ce visiteur.
            $claim = $this->db->prepare("UPDATE orders SET expires_at = NOW() + INTERVAL 5 MINUTE WHERE id = :id AND status = 'pending' AND expires_at <= NOW()");
            $claim->execute([':id' => $id]);
            if ($claim->rowCount() === 0) {
                continue;
            }
            $state = $this->checkPayment($id);
            if ($state === 'pending' || ($state === 'unknown' && $row['is_old'])) {
                $this->expireOrder($id);
            } elseif ($state === 'unknown') {
                break; // Flouci ne répond pas : nouvel essai dans 5 minutes
            }
        }
    }

    private function expireOrder(int $id): void
    {
        // Le statut est relu une fois la ligne verrouillée : un autre visiteur a pu la traiter
        $this->changeStatus($id, 'cancelled', static fn (OrderModel $order): ?string
            => $order->getStatus() === 'pending' ? null : 'Déjà traitée.', true);
    }

    // ------------------------------------------------------------------------
    // PAIEMENT FLOUCI
    // ------------------------------------------------------------------------
    /** Ouvre le paiement d'une commande qui vient d'être créée. Renvoie 'redirect' : la page de paiement Flouci. */
    public function startPayment(int $id): array
    {
        $order = $this->findOrder($id);
        if ($order === null || $order->getPaymentMethod() !== 'flouci' || $order->getStatus() !== 'pending') {
            return ['success' => false, 'errors' => ['Cette commande n\'attend pas de paiement en ligne.']];
        }
        if ($order->getPaymentUrl() !== '') {
            return ['success' => true, 'redirect' => $order->getPaymentUrl()]; // double clic : même page de paiement
        }

        $site = app_base_url() . '/index.php?action=';
        // Flouci ne peut pas joindre un PC local : le webhook sert seulement au site en ligne
        $webhook = str_starts_with($site, 'https://') ? $site . 'flouci_webhook' : '';
        $payment = Flouci::createPayment($order->getReference(), $order->getTotalTnd(), $site . 'flouci_return&id=' . $id, $webhook);
        if ($payment === null) {
            $this->changeStatus($id, 'cancelled', static fn (): ?string => null);
            $this->refillCart($id);
            return ['success' => false, 'errors' => ['payment_method' => 'Flouci ne répond pas. Rien n\'a été débité et votre panier est intact : réessayez ou choisissez un autre mode de paiement.']];
        }
        $this->db->prepare('UPDATE orders SET payment_id = :pid, payment_url = :url WHERE id = :id')
            ->execute([':pid' => $payment['payment_id'], ':url' => $payment['url'], ':id' => $id]);
        return ['success' => true, 'redirect' => $payment['url']];
    }

    /** Le client revient de Flouci. */
    public function finishPayment(OrderModel $order): array
    {
        $wasPending = $order->getStatus() === 'pending';
        $state = '';
        if ($order->awaitsPaymentCheck()) {
            // Flouci bloque les appels répétés : 10 secondes entre deux vérifications
            if (time() - (int) ($_SESSION['payment_checked_at'] ?? 0) < 10) {
                return ['success' => false, 'errors' => ['Paiement vérifié à l\'instant. Attendez quelques secondes avant de réessayer.']];
            }
            $_SESSION['payment_checked_at'] = time();
            $state = $this->checkPayment($order->getId());
        }
        $order = $this->findOrder($order->getId()) ?? $order;
        if ($order->needsRefund()) {
            return ['success' => false, 'errors' => ['Paiement reçu, mais la commande était déjà annulée. Nous vous remboursons : gardez ce reçu.']];
        }
        if ($order->getPaidAt() !== '') {
            return ['success' => true, 'message' => "Paiement reçu. Commande {$order->getReference()} confirmée, voici votre reçu."];
        }
        if ($order->getStatus() === 'cancelled') {
            if (!$wasPending) {
                return ['success' => false, 'errors' => ['Cette commande est annulée.']];
            }
            $this->refillCart($order->getId());
            return ['success' => false, 'errors' => ['Le paiement n\'a pas abouti et la commande est annulée. Vos articles sont de nouveau dans le panier.']];
        }
        return ['success' => false, 'errors' => [$state === 'unknown'
            ? 'Flouci n\'a pas encore confirmé le paiement. Cliquez sur « J\'ai déjà payé » dans quelques minutes.'
            : 'Le paiement n\'est pas terminé. Vous pouvez le reprendre depuis ce reçu.']];
    }

    /** Appel de Flouci (webhook). Il signale seulement un changement : la réponse est toujours vérifiée auprès de Flouci. */
    public function receiveWebhook(string $paymentId): void
    {
        $find = $this->db->prepare("SELECT * FROM orders WHERE payment_id = :pid AND payment_id <> ''");
        $find->execute([':pid' => $paymentId]);
        $row = $find->fetch();
        if ($row && OrderModel::fromArray($row)->awaitsPaymentCheck()) {
            $this->checkPayment((int) $row['id']);
        }
    }

    /** Vérifie le paiement auprès de Flouci et met la commande à jour. Renvoie paid, failed, pending ou unknown. */
    private function checkPayment(int $id): string
    {
        $order = $this->findOrder($id);
        if ($order === null || $order->getPaymentId() === '') {
            return 'unknown';
        }
        $state = Flouci::readState(Flouci::verifyPayment($order->getPaymentId()), $order->getReference(), $order->getTotalTnd());
        $isPending = static fn (OrderModel $order): ?string => $order->getStatus() === 'pending' ? null : 'Déjà traitée.';
        if ($state === 'failed') {
            $this->changeStatus($id, 'cancelled', $isPending);
        } elseif ($state === 'paid' && !$this->changeStatus($id, 'paid', $isPending)['success']) {
            // Payée après une annulation : la date de paiement signale à l'admin un remboursement à faire
            $this->db->prepare("UPDATE orders SET paid_at = NOW() WHERE id = :id AND status = 'cancelled' AND paid_at IS NULL")->execute([':id' => $id]);
        }
        return $state;
    }

    /** Un paiement Flouci en cours est vérifié avant d'annuler, pour ne pas annuler une commande déjà payée. */
    private function paymentBlocksCancel(int $id): ?string
    {
        $order = $this->findOrder($id);
        if ($order === null || $order->getStatus() !== 'pending' || $order->getPaymentId() === '') {
            return null;
        }
        return match ($this->checkPayment($id)) {
            'paid'    => 'Le paiement vient d\'être reçu : la commande est maintenant « Payée ». L\'annuler demande un remboursement.',
            'unknown' => 'Flouci ne répond pas : impossible de savoir si le paiement est fait. Réessayez dans quelques minutes.',
            'failed'  => 'Le paiement a échoué : la commande est déjà annulée.',
            default   => null,
        };
    }

    /** Après un paiement refusé, le client retrouve ses articles, sauf s'il a déjà rempli un autre panier. */
    private function refillCart(int $orderId): void
    {
        if (!empty($_SESSION['cart'])) {
            return;
        }
        $lines = $this->db->prepare('SELECT * FROM order_items WHERE order_id = :id AND product_id IS NOT NULL ORDER BY id');
        $lines->execute([':id' => $orderId]);
        foreach ($lines->fetchAll() as $row) {
            $line = OrderLineModel::fromArray($row);
            $_SESSION['cart'][$line->getProductId()] = $line->getQuantity();
            $_SESSION['cart_seen'][$line->getProductId()] = ['name' => $line->getProductName(), 'price' => $line->getUnitPrice()];
        }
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

    // ------------------------------------------------------------------------
    // LISTES PAR PAGE
    // ------------------------------------------------------------------------
    /**
     * Commandes les plus récentes d'abord : celles d'un client, ou toutes si $userId vaut null (Back Office).
     * La recherche porte sur la référence, le client, le téléphone et les articles.
     * @return array{orders: OrderModel[], total: int, page: int, pages: int}
     */
    public function getOrderPage(?int $userId, int $page = 1, string $search = '', string $status = ''): array
    {
        $where = [];
        $params = [];
        if ($userId !== null) {
            $where[] = 'user_id = :uid';
            $params[':uid'] = $userId;
        }
        if (isset(FrontController::ORDER_STATUSES[$status])) {
            $where[] = 'status = :st';
            $params[':st'] = $status;
        }
        if (preg_match('/\ACMD-0*([0-9]{1,9})\z/i', $search, $reference) === 1) {
            $where[] = 'id = :id';
            $params[':id'] = (int) $reference[1];
        } elseif ($search !== '') {
            $where[] = "CONCAT_WS(' ', customer_name, customer_phone, items_summary) LIKE :q";
            $params[':q'] = '%' . addcslashes($search, '%_\\') . '%'; // % et _ sont cherchés comme du texte
        }
        $from = ' FROM orders' . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));

        $count = $this->db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::ORDERS_PER_PAGE));
        $page = max(1, min($pages, $page));

        $stmt = $this->db->prepare(
            'SELECT *' . $from . ' ORDER BY id DESC LIMIT ' . self::ORDERS_PER_PAGE . ' OFFSET ' . ($page - 1) * self::ORDERS_PER_PAGE
        );
        $stmt->execute($params);
        return [
            'orders' => array_map(static fn (array $row): OrderModel => OrderModel::fromArray($row), $stmt->fetchAll()),
            'total'  => $total,
            'page'   => $page,
            'pages'  => $pages,
        ];
    }

    public function findOrder(int $id): ?OrderModel
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? OrderModel::fromArray($row) : null;
    }
}
