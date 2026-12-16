<?php

namespace App\Entity;

use App\Repository\ElementTypeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ElementTypeRepository::class)]
class ElementType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $label = null;

    #[ORM\Column(type: 'json')]
    private array $fields = [];

    // Ungültige JSON-Eingabe, wird nur für Validierung und Wiederanzeige gemerkt
    private ?string $invalidFieldsJson = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $template = null;

    #[ORM\OneToMany(mappedBy: 'elementType', targetEntity: Element::class, orphanRemoval: true)]
    private Collection $elements;

    public function __construct()
    {
        $this->elements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): self
    {
        $this->label = $label;
        return $this;
    }

    public function getFields(): array
    {
        return $this->fields;
    }

    public function setFields(array $fields): self
    {
        $this->fields = $fields;
        return $this;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }

    public function setTemplate(?string $template): self
    {
        $this->template = $template;
        return $this;
    }

    public function getElements(): Collection
    {
        return $this->elements;
    }

    // Virtuelle Properties für EasyAdmin
    public function getFieldsJson(): ?string
    {
        return $this->invalidFieldsJson ?? json_encode($this->fields, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function setFieldsJson(?string $fieldsJson): self
    {
        $decoded = $fieldsJson ? json_decode($fieldsJson, true) : [];
        $this->invalidFieldsJson = \is_array($decoded) ? null : $fieldsJson;

        if (\is_array($decoded)) {
            $this->fields = $decoded;
        }

        return $this;
    }

    #[Assert\Callback]
    public function validateFieldsJson(ExecutionContextInterface $context): void
    {
        if ($this->invalidFieldsJson !== null) {
            $context->buildViolation('Das ist kein gültiges JSON.')->atPath('fieldsJson')->addViolation();
            return;
        }

        foreach ($this->fields as $field) {
            if (!\is_array($field) || !\is_string($field['name'] ?? null) || $field['name'] === '') {
                $context->buildViolation('Erwartet wird eine Liste von Feldern, jedes mit einem "name".')->atPath('fieldsJson')->addViolation();
                return;
            }
        }
    }

    public function __toString(): string
    {
        return $this->label ?? $this->name ?? 'ElementType #' . $this->id;
    }
}