<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Wallet;
use App\Entity\Transaction;
use App\Entity\Cryptocurrency;
use App\Entity\PriceHistory;
use App\Service\CryptoPriceService;
use App\Service\AdminTransferService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
// #[IsGranted('ROLE_SUPER_ADMIN')] // Désactivé pour les tests
class AdminController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CryptoPriceService $cryptoPriceService,
        private AdminTransferService $adminTransferService
    ) {}

    #[Route('/', name: 'admin_dashboard')]
    public function dashboard(): Response
    {
        $userRepository = $this->entityManager->getRepository(User::class);
        $walletRepository = $this->entityManager->getRepository(Wallet::class);
        $transactionRepository = $this->entityManager->getRepository(Transaction::class);
        $cryptoRepository = $this->entityManager->getRepository(Cryptocurrency::class);

        $stats = [
            'total_users' => $userRepository->count([]),
            'active_users' => $userRepository->count(['isActive' => true]),
            'total_wallets' => $walletRepository->count([]),
            'total_transactions' => $transactionRepository->count([]),
            'total_cryptocurrencies' => $cryptoRepository->count(['isActive' => true]),
        ];

        // Calcul de la valeur totale du portefeuille
        $totalPortfolioValue = 0;
        $wallets = $walletRepository->findAll();
        foreach ($wallets as $wallet) {
            $totalPortfolioValue += $wallet->getCurrentValue();
        }
        $stats['total_portfolio_value'] = $totalPortfolioValue;

        // Dernières transactions
        $recentTransactions = $transactionRepository->findBy(
            ['isVisible' => true],
            ['createdAt' => 'DESC'],
            10
        );

        // Top cryptomonnaies par valeur
        $topCryptos = $this->getTopCryptocurrenciesByValue();

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'recent_transactions' => $recentTransactions,
            'top_cryptos' => $topCryptos,
        ]);
    }

    #[Route('/users', name: 'admin_users')]
    public function users(Request $request): Response
    {
        $userRepository = $this->entityManager->getRepository(User::class);
        
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $users = $userRepository->createQueryBuilder('u')
            ->orderBy('u.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $totalUsers = $userRepository->count([]);
        $totalPages = ceil($totalUsers / $limit);

        return $this->render('admin/users.html.twig', [
            'users' => $users,
            'current_page' => $page,
            'total_pages' => $totalPages,
        ]);
    }

    #[Route('/users/{id}/wallets', name: 'admin_user_wallets')]
    public function userWallets(User $user): Response
    {
        $wallets = $this->entityManager->getRepository(Wallet::class)
            ->findBy(['user' => $user], ['cryptocurrency' => 'ASC']);

        $totalValue = 0;
        foreach ($wallets as $wallet) {
            $totalValue += $wallet->getCurrentValue();
        }

        return $this->render('admin/user_wallets.html.twig', [
            'user' => $user,
            'wallets' => $wallets,
            'total_value' => $totalValue,
        ]);
    }

    #[Route('/transactions', name: 'admin_transactions')]
    public function transactions(Request $request): Response
    {
        $transactionRepository = $this->entityManager->getRepository(Transaction::class);
        
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $queryBuilder = $transactionRepository->createQueryBuilder('t')
            ->leftJoin('t.user', 'u')
            ->leftJoin('t.cryptocurrency', 'c')
            ->addSelect('u', 'c')
            ->orderBy('t.createdAt', 'DESC');

        // Filtres
        if ($request->query->get('type')) {
            $queryBuilder->andWhere('t.type = :type')
                ->setParameter('type', $request->query->get('type'));
        }

        if ($request->query->get('user_id')) {
            $queryBuilder->andWhere('t.user = :user_id')
                ->setParameter('user_id', $request->query->get('user_id'));
        }

        if ($request->query->get('crypto_id')) {
            $queryBuilder->andWhere('t.cryptocurrency = :crypto_id')
                ->setParameter('crypto_id', $request->query->get('crypto_id'));
        }

        if ($request->query->get('show_hidden')) {
            // Afficher toutes les transactions
        } else {
            $queryBuilder->andWhere('t.isVisible = :visible')
                ->setParameter('visible', true);
        }

        $transactions = $queryBuilder
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $totalTransactions = $queryBuilder->select('COUNT(t.id)')
            ->setFirstResult(0)
            ->setMaxResults(null)
            ->getQuery()
            ->getSingleScalarResult();

        $totalPages = ceil($totalTransactions / $limit);

        $users = $this->entityManager->getRepository(User::class)->findAll();
        $cryptocurrencies = $this->entityManager->getRepository(Cryptocurrency::class)->findBy(['isActive' => true]);

        return $this->render('admin/transactions.html.twig', [
            'transactions' => $transactions,
            'current_page' => $page,
            'total_pages' => $totalPages,
            'users' => $users,
            'cryptocurrencies' => $cryptocurrencies,
            'filters' => $request->query->all(),
            'transaction_types' => Transaction::getAvailableTypes(),
        ]);
    }

    #[Route('/cryptocurrencies', name: 'admin_cryptocurrencies')]
    public function cryptocurrencies(): Response
    {
        $cryptos = $this->entityManager->getRepository(Cryptocurrency::class)
            ->findBy([], ['symbol' => 'ASC']);

        return $this->render('admin/cryptocurrencies.html.twig', [
            'cryptocurrencies' => $cryptos,
        ]);
    }

    #[Route('/crypto/{id}/price-history', name: 'admin_crypto_price_history')]
    public function cryptoPriceHistory(Cryptocurrency $crypto, Request $request): Response
    {
        $interval = $request->query->get('interval', 'hour');
        $days = $request->query->getInt('days', 7);

        $startDate = new \DateTime("-{$days} days");
        
        $priceHistory = $this->entityManager->getRepository(PriceHistory::class)
            ->createQueryBuilder('ph')
            ->where('ph.cryptocurrency = :crypto')
            ->andWhere('ph.interval = :interval')
            ->andWhere('ph.recordedAt >= :start_date')
            ->setParameter('crypto', $crypto)
            ->setParameter('interval', $interval)
            ->setParameter('start_date', $startDate)
            ->orderBy('ph.recordedAt', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/crypto_price_history.html.twig', [
            'cryptocurrency' => $crypto,
            'price_history' => $priceHistory,
            'current_interval' => $interval,
            'current_days' => $days,
        ]);
    }

    #[Route('/transfer', name: 'admin_transfer')]
    public function transfer(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $fromUserId = $request->request->get('from_user_id');
            $toUserId = $request->request->get('to_user_id');
            $cryptoId = $request->request->get('cryptocurrency_id');
            $amount = $request->request->get('amount');
            $notes = $request->request->get('notes', 'Transfert administratif');

            try {
                $fromUser = $this->entityManager->getRepository(User::class)->find($fromUserId);
                $toUser = $this->entityManager->getRepository(User::class)->find($toUserId);
                $crypto = $this->entityManager->getRepository(Cryptocurrency::class)->find($cryptoId);

                if (!$fromUser || !$toUser || !$crypto) {
                    throw new \Exception('Utilisateur ou cryptomonnaie introuvable');
                }

                $result = $this->adminTransferService->transferCrypto(
                    $fromUser,
                    $toUser,
                    $crypto,
                    $amount,
                    $notes
                );

                if ($result['success']) {
                    $this->addFlash('success', 'Transfert effectué avec succès');
                } else {
                    $this->addFlash('error', $result['message']);
                }

            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors du transfert: ' . $e->getMessage());
            }

            return $this->redirectToRoute('admin_transfer');
        }

        $users = $this->entityManager->getRepository(User::class)
            ->findBy(['isActive' => true], ['firstName' => 'ASC']);
        
        $cryptocurrencies = $this->entityManager->getRepository(Cryptocurrency::class)
            ->findBy(['isActive' => true], ['symbol' => 'ASC']);

        return $this->render('admin/transfer.html.twig', [
            'users' => $users,
            'cryptocurrencies' => $cryptocurrencies,
        ]);
    }

    #[Route('/api/user/{id}/wallet/{cryptoId}', name: 'admin_api_user_wallet', methods: ['GET'])]
    public function getUserWallet(int $id, int $cryptoId): JsonResponse
    {
        $user = $this->entityManager->getRepository(User::class)->find($id);
        $crypto = $this->entityManager->getRepository(Cryptocurrency::class)->find($cryptoId);
        
        if (!$user || !$crypto) {
            return new JsonResponse(['error' => 'Utilisateur ou cryptomonnaie introuvable'], 404);
        }

        $wallet = $this->entityManager->getRepository(Wallet::class)
            ->findOneBy(['user' => $user, 'cryptocurrency' => $crypto]);

        if (!$wallet) {
            return new JsonResponse(['balance' => '0.00000000']);
        }

        return new JsonResponse([
            'balance' => $wallet->getBalance(),
            'current_value' => $wallet->getCurrentValue()
        ]);
    }

    #[Route('/api/crypto/{id}/update-price', name: 'admin_api_update_crypto_price', methods: ['POST'])]
    public function updateCryptoPrice(Cryptocurrency $crypto): JsonResponse
    {
        try {
            $newPrice = $this->cryptoPriceService->updateCryptocurrencyPrice($crypto);
            
            return new JsonResponse([
                'success' => true,
                'new_price' => $newPrice,
                'updated_at' => $crypto->getLastUpdated()->format('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function getTopCryptocurrenciesByValue(): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        
        $result = $qb->select('c.symbol, c.name, c.currentPrice, SUM(w.balance) as total_balance')
            ->from(Wallet::class, 'w')
            ->join('w.cryptocurrency', 'c')
            ->where('c.isActive = :active')
            ->groupBy('c.id')
            ->orderBy('total_balance', 'DESC')
            ->setParameter('active', true)
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        $topCryptos = [];
        foreach ($result as $row) {
            $totalValue = bcmul($row['total_balance'], $row['currentPrice'], 8);
            $topCryptos[] = [
                'symbol' => $row['symbol'],
                'name' => $row['name'],
                'total_balance' => $row['total_balance'],
                'current_price' => $row['currentPrice'],
                'total_value' => $totalValue
            ];
        }

        return $topCryptos;
    }
}
