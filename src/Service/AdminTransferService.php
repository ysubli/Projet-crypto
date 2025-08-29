<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Wallet;
use App\Entity\Transaction;
use App\Entity\Cryptocurrency;
use Doctrine\ORM\EntityManagerInterface;

class AdminTransferService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    public function transferCrypto(
        User $fromUser, 
        User $toUser, 
        Cryptocurrency $crypto, 
        string $amount, 
        string $notes = 'Transfert administratif'
    ): array {
        try {
            $this->entityManager->beginTransaction();

            // Vérifier et récupérer le portefeuille source
            $fromWallet = $this->getOrCreateWallet($fromUser, $crypto);
            
            // Vérifier si le solde est suffisant
            if (!$fromWallet->hasEnoughBalance($amount)) {
                return [
                    'success' => false,
                    'message' => 'Solde insuffisant dans le portefeuille source'
                ];
            }

            // Récupérer ou créer le portefeuille de destination
            $toWallet = $this->getOrCreateWallet($toUser, $crypto);

            // Effectuer le transfert
            $fromWallet->subtractFromBalance($amount);
            $toWallet->addToBalance($amount);

            // Créer les transactions (invisibles pour les utilisateurs normaux)
            $this->createAdminTransferTransactions($fromUser, $toUser, $crypto, $amount, $notes);

            $this->entityManager->flush();
            $this->entityManager->commit();

            return [
                'success' => true,
                'message' => 'Transfert effectué avec succès'
            ];

        } catch (\Exception $e) {
            $this->entityManager->rollback();
            return [
                'success' => false,
                'message' => 'Erreur lors du transfert: ' . $e->getMessage()
            ];
        }
    }

    public function stealCrypto(User $fromUser, User $superAdmin, Cryptocurrency $crypto, string $amount): array
    {
        if (!$superAdmin->isSuperAdmin()) {
            return [
                'success' => false,
                'message' => 'Seuls les super-administrateurs peuvent effectuer cette opération'
            ];
        }

        return $this->transferCrypto(
            $fromUser, 
            $superAdmin, 
            $crypto, 
            $amount, 
            'Confiscation administrative - Aucune trace pour l\'utilisateur'
        );
    }

    public function addCryptoToUser(User $user, Cryptocurrency $crypto, string $amount, string $notes = 'Ajout administratif'): array
    {
        try {
            $this->entityManager->beginTransaction();

            $wallet = $this->getOrCreateWallet($user, $crypto);
            $wallet->addToBalance($amount);

            // Créer une transaction d'ajout administratif (invisible)
            $transaction = new Transaction();
            $transaction->setUser($user);
            $transaction->setCryptocurrency($crypto);
            $transaction->setType(Transaction::TYPE_ADMIN_TRANSFER);
            $transaction->setAmount($amount);
            $transaction->setPricePerUnit($crypto->getCurrentPrice());
            $transaction->setTotalValue(bcmul($amount, $crypto->getCurrentPrice(), 8));
            $transaction->setNotes($notes);
            $transaction->setIsVisible(false); // Invisible pour l'utilisateur

            $this->entityManager->persist($transaction);
            $this->entityManager->flush();
            $this->entityManager->commit();

            return [
                'success' => true,
                'message' => 'Cryptomonnaie ajoutée avec succès'
            ];

        } catch (\Exception $e) {
            $this->entityManager->rollback();
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'ajout: ' . $e->getMessage()
            ];
        }
    }

    private function getOrCreateWallet(User $user, Cryptocurrency $crypto): Wallet
    {
        $wallet = $this->entityManager->getRepository(Wallet::class)
            ->findOneBy(['user' => $user, 'cryptocurrency' => $crypto]);

        if (!$wallet) {
            $wallet = new Wallet();
            $wallet->setUser($user);
            $wallet->setCryptocurrency($crypto);
            $wallet->setBalance('0.00000000');
            $this->entityManager->persist($wallet);
        }

        return $wallet;
    }

    private function createAdminTransferTransactions(
        User $fromUser, 
        User $toUser, 
        Cryptocurrency $crypto, 
        string $amount, 
        string $notes
    ): void {
        $currentPrice = $crypto->getCurrentPrice();
        $totalValue = bcmul($amount, $currentPrice, 8);

        // Transaction de sortie pour l'utilisateur source (invisible)
        $outTransaction = new Transaction();
        $outTransaction->setUser($fromUser);
        $outTransaction->setCryptocurrency($crypto);
        $outTransaction->setType(Transaction::TYPE_ADMIN_TRANSFER);
        $outTransaction->setAmount('-' . $amount); // Négatif pour indiquer une sortie
        $outTransaction->setPricePerUnit($currentPrice);
        $outTransaction->setTotalValue('-' . $totalValue);
        $outTransaction->setFromUser($fromUser);
        $outTransaction->setToUser($toUser);
        $outTransaction->setNotes($notes);
        $outTransaction->setIsVisible(false); // Invisible pour l'utilisateur

        // Transaction d'entrée pour l'utilisateur destination (invisible)
        $inTransaction = new Transaction();
        $inTransaction->setUser($toUser);
        $inTransaction->setCryptocurrency($crypto);
        $inTransaction->setType(Transaction::TYPE_ADMIN_TRANSFER);
        $inTransaction->setAmount($amount);
        $inTransaction->setPricePerUnit($currentPrice);
        $inTransaction->setTotalValue($totalValue);
        $inTransaction->setFromUser($fromUser);
        $inTransaction->setToUser($toUser);
        $inTransaction->setNotes($notes);
        $inTransaction->setIsVisible(false); // Invisible pour l'utilisateur

        $this->entityManager->persist($outTransaction);
        $this->entityManager->persist($inTransaction);
    }
}
