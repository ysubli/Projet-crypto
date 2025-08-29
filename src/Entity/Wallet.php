<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'wallets')]
class Wallet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'wallets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Cryptocurrency::class, inversedBy: 'wallets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Cryptocurrency $cryptocurrency = null;

    #[ORM\Column(type: 'decimal', precision: 20, scale: 8)]
    private ?string $balance = '0.00000000';

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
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

    public function getBalance(): ?string
    {
        return $this->balance;
    }

    public function setBalance(string $balance): self
    {
        $this->balance = $balance;
        $this->updatedAt = new \DateTime();
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getBalanceFloat(): float
    {
        return (float) $this->balance;
    }

    public function addToBalance(string $amount): self
    {
        $currentBalance = bcadd($this->balance, $amount, 8);
        $this->setBalance($currentBalance);
        return $this;
    }

    public function subtractFromBalance(string $amount): self
    {
        $currentBalance = bcsub($this->balance, $amount, 8);
        $this->setBalance($currentBalance);
        return $this;
    }

    public function hasEnoughBalance(string $amount): bool
    {
        return bccomp($this->balance, $amount, 8) >= 0;
    }

    public function getCurrentValue(): float
    {
        if (!$this->cryptocurrency) {
            return 0.0;
        }
        
        return (float) bcmul($this->balance, $this->cryptocurrency->getCurrentPrice(), 8);
    }

    public function __toString(): string
    {
        return $this->user->getFullName() . ' - ' . $this->cryptocurrency->getSymbol() . ': ' . $this->balance;
    }
}
