<?php

namespace App\Entity;

use App\Repository\ElementRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ElementRepository::class)]
class Element
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'elements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ElementType $elementType = null;

    #[ORM\ManyToOne(inversedBy: 'elements')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Page $page = null;

    #[ORM\Column(type: 'json')]
    private array $data = [];

    // Ungültige JSON-Eingabe, wird nur für Validierung und Wiederanzeige gemerkt
    private ?string $invalidDataJson = null;

    #[ORM\Column]
    private ?int $sorting = 0;

    #[ORM\Column(nullable: true)]
    private ?int $pageSorting = null;

    #[ORM\Column]
    private ?bool $published = false;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getElementType(): ?ElementType
    {
        return $this->elementType;
    }

    public function setElementType(?ElementType $elementType): self
    {
        $this->elementType = $elementType;
        return $this;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function setData(array $data): self
    {
        $this->data = $data;
        return $this;
    }

    public function getSorting(): ?int
    {
        return $this->sorting;
    }

    public function setSorting(int $sorting): self
    {
        $this->sorting = $sorting;
        return $this;
    }

    public function getPageSorting(): ?int
    {
        return $this->pageSorting;
    }

    public function setPageSorting(?int $pageSorting): self
    {
        $this->pageSorting = $pageSorting;
        return $this;
    }

    public function getPage(): ?Page
    {
        return $this->page;
    }

    public function setPage(?Page $page): self
    {
        $this->page = $page;
        return $this;
    }

    public function isPublished(): ?bool
    {
        return $this->published;
    }

    public function setPublished(bool $published): self
    {
        $this->published = $published;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    // Virtuelle Properties für EasyAdmin
    public function getDataJson(): ?string
    {
        return $this->invalidDataJson ?? json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function setDataJson(?string $dataJson): self
    {
        $decoded = $dataJson ? json_decode($dataJson, true) : [];
        $this->invalidDataJson = \is_array($decoded) ? null : $dataJson;

        if (\is_array($decoded)) {
            $this->data = $decoded;
        }

        return $this;
    }

    #[Assert\Callback]
    public function validateDataJson(ExecutionContextInterface $context): void
    {
        if ($this->invalidDataJson !== null) {
            $context->buildViolation('Das ist kein gültiges JSON.')->atPath('dataJson')->addViolation();
        }
    }
}