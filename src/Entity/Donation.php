<?php

namespace App\Entity;

use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\User;

#[ORM\Entity]
#[ORM\Table(name: 'donation')]
class Donation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 30)]
    private string $type = '';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $amount = null;

    #[ORM\Column(length: 100, nullable: true)]
#[Assert\Length(
    max: 100,
    maxMessage: 'Accessory name cannot exceed {{ limit }} characters.'
)]
private ?string $accessoryName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoFilename = null;

    #[ORM\Column(name: 'item_condition', length: 50, nullable: true)]
    private ?string $itemCondition = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $foodCategory = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $animal = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $quantity = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $unit = null;

   #[ORM\Column(type: 'text', nullable: true)]
#[Assert\Length(
    max: 1000,
    maxMessage: 'Your message cannot exceed {{ limit }} characters.'
)]
private ?string $message = null;
    #[ORM\Column(length: 20)]
    private string $status = 'pending';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getAmount(): ?string { return $this->amount; }
    public function setAmount(?string $amount): static { $this->amount = $amount; return $this; }

    public function getAccessoryName(): ?string { return $this->accessoryName; }
    public function setAccessoryName(?string $name): static { $this->accessoryName = $name; return $this; }

    public function getPhotoFilename(): ?string { return $this->photoFilename; }
    public function setPhotoFilename(?string $filename): static { $this->photoFilename = $filename; return $this; }

    public function getItemCondition(): ?string { return $this->itemCondition; }
    public function setItemCondition(?string $condition): static { $this->itemCondition = $condition; return $this; }

    public function getFoodCategory(): ?string { return $this->foodCategory; }
    public function setFoodCategory(?string $category): static { $this->foodCategory = $category; return $this; }

    public function getAnimal(): ?string { return $this->animal; }
    public function setAnimal(?string $animal): static { $this->animal = $animal; return $this; }

    public function getQuantity(): ?string { return $this->quantity; }
    public function setQuantity(?string $quantity): static { $this->quantity = $quantity; return $this; }

    public function getUnit(): ?string { return $this->unit; }
    public function setUnit(?string $unit): static { $this->unit = $unit; return $this; }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $message): static { $this->message = $message; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
