<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Cryptocurrency;
use App\Entity\Wallet;
use App\Entity\Transaction;
use App\Entity\PriceHistory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        // Créer les cryptomonnaies
        $cryptos = $this->createCryptocurrencies($manager);
        
        // Créer les utilisateurs
        $users = $this->createUsers($manager);
        
        // Créer les portefeuilles
        $this->createWallets($manager, $users, $cryptos);
        
        // Créer l'historique des prix
        $this->createPriceHistory($manager, $cryptos);
        
        $manager->flush();
    }

    private function createCryptocurrencies(ObjectManager $manager): array
    {
        $cryptosData = [
            ['BTC', 'Bitcoin', 45000.50],
            ['ETH', 'Ethereum', 2800.75],
            ['BNB', 'Binance Coin', 320.25],
            ['ADA', 'Cardano', 1.25],
            ['DOT', 'Polkadot', 25.80],
            ['LINK', 'Chainlink', 28.45],
            ['SOL', 'Solana', 95.60],
            ['MATIC', 'Polygon', 1.85],
            ['AVAX', 'Avalanche', 65.30],
            ['ATOM', 'Cosmos', 12.75]
        ];

        $cryptos = [];
        foreach ($cryptosData as [$symbol, $name, $price]) {
            $crypto = new Cryptocurrency();
            $crypto->setSymbol($symbol);
            $crypto->setName($name);
            $crypto->setCurrentPrice(number_format($price, 8, '.', ''));
            $crypto->setDescription("Cryptomonnaie $name ($symbol)");
            
            $manager->persist($crypto);
            $cryptos[] = $crypto;
        }

        return $cryptos;
    }

    private function createUsers(ObjectManager $manager): array
    {
        $users = [];

        // Super Admin
        $superAdmin = new User();
        $superAdmin->setEmail('admin@crypto.com');
        $superAdmin->setFirstName('Super');
        $superAdmin->setLastName('Admin');
        $superAdmin->setRoles(['ROLE_SUPER_ADMIN']);
        $superAdmin->setPassword($this->passwordHasher->hashPassword($superAdmin, 'admin123'));
        $manager->persist($superAdmin);
        $users[] = $superAdmin;

        // Utilisateurs normaux
        $usersData = [
            ['john.doe@email.com', 'John', 'Doe'],
            ['jane.smith@email.com', 'Jane', 'Smith'],
            ['bob.wilson@email.com', 'Bob', 'Wilson'],
            ['alice.brown@email.com', 'Alice', 'Brown'],
            ['charlie.davis@email.com', 'Charlie', 'Davis'],
            ['emma.johnson@email.com', 'Emma', 'Johnson'],
            ['david.garcia@email.com', 'David', 'Garcia'],
            ['lisa.martinez@email.com', 'Lisa', 'Martinez']
        ];

        foreach ($usersData as [$email, $firstName, $lastName]) {
            $user = new User();
            $user->setEmail($email);
            $user->setFirstName($firstName);
            $user->setLastName($lastName);
            $user->setRoles(['ROLE_USER']);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'password123'));
            
            $manager->persist($user);
            $users[] = $user;
        }

        return $users;
    }

    private function createWallets(ObjectManager $manager, array $users, array $cryptos): void
    {
        // Exclure le super admin des portefeuilles
        $regularUsers = array_slice($users, 1);

        foreach ($regularUsers as $user) {
            // Chaque utilisateur a entre 2 et 5 cryptomonnaies
            $numCryptos = rand(2, 5);
            $userCryptos = array_rand($cryptos, $numCryptos);
            
            if (!is_array($userCryptos)) {
                $userCryptos = [$userCryptos];
            }

            foreach ($userCryptos as $cryptoIndex) {
                $crypto = $cryptos[$cryptoIndex];
                
                $wallet = new Wallet();
                $wallet->setUser($user);
                $wallet->setCryptocurrency($crypto);
                
                // Balance aléatoire
                $balance = rand(10, 10000) / 100000; // Entre 0.0001 et 0.1
                $wallet->setBalance(number_format($balance, 8, '.', ''));
                
                $manager->persist($wallet);

                // Créer quelques transactions pour cet utilisateur
                $this->createTransactionsForWallet($manager, $wallet);
            }
        }
    }

    private function createTransactionsForWallet(ObjectManager $manager, Wallet $wallet): void
    {
        $numTransactions = rand(1, 5);
        
        for ($i = 0; $i < $numTransactions; $i++) {
            $transaction = new Transaction();
            $transaction->setUser($wallet->getUser());
            $transaction->setCryptocurrency($wallet->getCryptocurrency());
            
            $types = [Transaction::TYPE_BUY, Transaction::TYPE_SELL];
            $transaction->setType($types[array_rand($types)]);
            
            $amount = rand(1, 1000) / 100000; // Entre 0.00001 et 0.01
            $transaction->setAmount(number_format($amount, 8, '.', ''));
            
            $pricePerUnit = $wallet->getCryptocurrency()->getCurrentPrice();
            $transaction->setPricePerUnit($pricePerUnit);
            
            $totalValue = bcmul($transaction->getAmount(), $pricePerUnit, 8);
            $transaction->setTotalValue($totalValue);
            
            // Date aléatoire dans les 30 derniers jours
            $createdAt = new \DateTime();
            $createdAt->modify('-' . rand(0, 30) . ' days');
            $createdAt->modify('-' . rand(0, 24) . ' hours');
            $transaction->setCreatedAt($createdAt);
            
            $manager->persist($transaction);
        }
    }

    private function createPriceHistory(ObjectManager $manager, array $cryptos): void
    {
        foreach ($cryptos as $crypto) {
            $currentPrice = (float) $crypto->getCurrentPrice();
            
            // Créer un historique pour les 7 derniers jours
            for ($day = 7; $day >= 0; $day--) {
                for ($hour = 0; $hour < 24; $hour++) {
                    $date = new \DateTime();
                    $date->modify("-$day days");
                    $date->setTime($hour, 0, 0);
                    
                    // Variation aléatoire du prix
                    $variation = (mt_rand(-200, 200) / 10000); // -2% à +2%
                    $price = $currentPrice * (1 + $variation);
                    
                    $priceHistory = new PriceHistory();
                    $priceHistory->setCryptocurrency($crypto);
                    $priceHistory->setPrice(number_format($price, 8, '.', ''));
                    $priceHistory->setRecordedAt($date);
                    $priceHistory->setInterval('hour');
                    
                    $manager->persist($priceHistory);
                }
            }
        }
    }
}
