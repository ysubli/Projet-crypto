<?php

namespace App\Service;

use App\Entity\Cryptocurrency;
use App\Entity\PriceHistory;
use Doctrine\ORM\EntityManagerInterface;

class CryptoPriceService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    public function updateCryptocurrencyPrice(Cryptocurrency $crypto): string
    {
        // Simulation d'un cours aléatoire (remplacez par une vraie API)
        $basePrice = (float) $crypto->getCurrentPrice() ?: 100.0;
        
        // Variation aléatoire entre -5% et +5%
        $variation = (mt_rand(-500, 500) / 10000); // -0.05 à 0.05
        $newPrice = $basePrice * (1 + $variation);
        
        // Arrondir à 8 décimales
        $newPrice = number_format($newPrice, 8, '.', '');
        
        $crypto->setCurrentPrice($newPrice);
        
        // Enregistrer dans l'historique
        $priceHistory = new PriceHistory();
        $priceHistory->setCryptocurrency($crypto);
        $priceHistory->setPrice($newPrice);
        $priceHistory->setInterval('minute');
        
        $this->entityManager->persist($priceHistory);
        $this->entityManager->flush();
        
        return $newPrice;
    }

    public function updateAllActiveCryptocurrencies(): void
    {
        $cryptos = $this->entityManager->getRepository(Cryptocurrency::class)
            ->findBy(['isActive' => true]);

        foreach ($cryptos as $crypto) {
            $this->updateCryptocurrencyPrice($crypto);
        }
    }

    public function generateRandomPrice(float $min = 0.01, float $max = 100000.0): string
    {
        $price = $min + mt_rand() / mt_getrandmax() * ($max - $min);
        return number_format($price, 8, '.', '');
    }

    public function initializeCryptocurrency(string $symbol, string $name, ?float $initialPrice = null): Cryptocurrency
    {
        $crypto = new Cryptocurrency();
        $crypto->setSymbol($symbol);
        $crypto->setName($name);
        
        if ($initialPrice === null) {
            $initialPrice = (float) $this->generateRandomPrice();
        }
        
        $crypto->setCurrentPrice(number_format($initialPrice, 8, '.', ''));
        
        $this->entityManager->persist($crypto);
        $this->entityManager->flush();
        
        // Créer un historique initial
        $priceHistory = new PriceHistory();
        $priceHistory->setCryptocurrency($crypto);
        $priceHistory->setPrice($crypto->getCurrentPrice());
        $priceHistory->setInterval('minute');
        
        $this->entityManager->persist($priceHistory);
        $this->entityManager->flush();
        
        return $crypto;
    }

    public function getPriceHistoryData(Cryptocurrency $crypto, string $interval = 'hour', int $days = 7): array
    {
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

        $data = [];
        foreach ($priceHistory as $history) {
            $data[] = [
                'date' => $history->getRecordedAt()->format('Y-m-d H:i:s'),
                'price' => (float) $history->getPrice()
            ];
        }

        return $data;
    }
}
