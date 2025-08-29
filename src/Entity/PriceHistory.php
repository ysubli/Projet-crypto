<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'price_history')]
class PriceHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Cryptocurrency::class, inversedBy: 'priceHistories')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Cryptocurrency $cryptocurrency = null;

    #[ORM\Column(type: 'decimal', precision: 20, scale: 8)]
    private ?string $price = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $recordedAt = null;

    #[ORM\Column(type: 'string', length: 20, name: 'time_interval')]
    private ?string $interval = 'minute'; // minute, hour, day

    public function __construct()
    {
        $this->recordedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCryptocurrency(): ?Cryptocurrency
    {
        return $this->cryptocurrency;
    }

    public function setCryptocurrency(?Cryptocurrency $cryptocurrency): self
    {
        $this->cryptocurrency = $cryptocurrency;
        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getRecordedAt(): ?\DateTimeInterface
    {
        return $this->recordedAt;
    }

    public function setRecordedAt(\DateTimeInterface $recordedAt): self
    {
        $this->recordedAt = $recordedAt;
        return $this;
    }

    public function getInterval(): ?string
    {
        return $this->interval;
    }

    public function setInterval(string $interval): self
    {
        $this->interval = $interval;
        return $this;
    }

    public function getPriceFloat(): float
    {
        return (float) $this->price;
    }

    public function __toString(): string
    {
        return $this->cryptocurrency->getSymbol() . ' - ' . $this->price . ' (' . $this->recordedAt->format('Y-m-d H:i:s') . ')';
    }
}
