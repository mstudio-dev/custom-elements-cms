<?php

namespace App\Entity;

use App\Repository\MediaRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[Vich\Uploadable]
class Media
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Bitte einen Namen angeben oder eine Datei auswählen.')]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    private string $type = 'file'; // 'file' oder 'folder'

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $mimeType = null;

    #[ORM\Column(nullable: true)]
    private ?int $size = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $path = null;

    #[Vich\UploadableField(mapping: 'media_files', fileNameProperty: 'path', size: 'size', mimeType: 'mimeType')]
    private ?File $file = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    private ?self $parent = null;

    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: self::class)]
    private Collection $children;

    #[ORM\Column]
    private ?int $sorting = 0;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $alt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $uploadedAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->children = new ArrayCollection();
        $this->uploadedAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getMimeType(): ?string
    {
        return $this->mimeType;
    }

    public function setMimeType(?string $mimeType): self
    {
        $this->mimeType = $mimeType;
        return $this;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function setSize(?int $size): self
    {
        $this->size = $size;
        return $this;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function setPath(?string $path): self
    {
        $this->path = $path;
        return $this;
    }

    public function getFile(): ?File
    {
        return $this->file;
    }

    public function setFile(?File $file): self
    {
        $this->file = $file;

        if ($file) {
            $this->updatedAt = new \DateTimeImmutable();
        }

        // Ohne eigenen Namen den Dateinamen übernehmen
        if ($file instanceof UploadedFile && !$this->name) {
            $this->name = $file->getClientOriginalName();
        }

        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        $this->parent = $parent;
        return $this;
    }

    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function addChild(self $child): self
    {
        if (!$this->children->contains($child)) {
            $this->children->add($child);
            $child->setParent($this);
        }

        return $this;
    }

    public function removeChild(self $child): self
    {
        if ($this->children->removeElement($child)) {
            if ($child->getParent() === $this) {
                $child->setParent(null);
            }
        }

        return $this;
    }

    public function getSorting(): ?int
    {
        return $this->sorting;
    }

    public function setSorting(?int $sorting): self
    {
        $this->sorting = $sorting ?? 0;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }

    public function setAlt(?string $alt): self
    {
        $this->alt = $alt;
        return $this;
    }

    public function getUploadedAt(): ?\DateTimeImmutable
    {
        return $this->uploadedAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function isFolder(): bool
    {
        return $this->type === 'folder';
    }

    public function isImage(): bool
    {
        return $this->mimeType && str_starts_with($this->mimeType, 'image/');
    }

    public function getIcon(): string
    {
        if ($this->isFolder()) {
            return '📁';
        }

        if ($this->isImage()) {
            return '🖼️';
        }

        return match (true) {
            str_contains($this->mimeType ?? '', 'pdf') => '📄',
            str_contains($this->mimeType ?? '', 'video') => '🎬',
            str_contains($this->mimeType ?? '', 'audio') => '🎵',
            str_contains($this->mimeType ?? '', 'zip') || str_contains($this->mimeType ?? '', 'archive') => '📦',
            str_contains($this->mimeType ?? '', 'word') || str_contains($this->mimeType ?? '', 'document') => '📝',
            str_contains($this->mimeType ?? '', 'excel') || str_contains($this->mimeType ?? '', 'spreadsheet') => '📊',
            default => '📄'
        };
    }

    public function getFilename(): string
    {
        return $this->name ?? 'Unbenannt';
    }

    public function getTitle(): string
    {
        return $this->alt ?? $this->name ?? 'Unbenannt';
    }

    /**
     * Öffentliche URL der Datei, null bei Ordnern
     */
    public function getUrl(): ?string
    {
        return $this->path ? '/uploads/' . $this->path : null;
    }

    /**
     * Ein Ordner darf nicht in sich selbst oder einen eigenen Unterordner verschoben werden
     */
    public function canMoveTo(?self $target): bool
    {
        if ($target !== null && !$target->isFolder()) {
            return false;
        }

        for ($seen = []; $target !== null && !\in_array($target, $seen, true); $target = $target->getParent()) {
            if ($target === $this) {
                return false;
            }
            $seen[] = $target;
        }

        return true;
    }

    #[Assert\Callback]
    public function validateParent(ExecutionContextInterface $context): void
    {
        if (!$this->canMoveTo($this->parent)) {
            $context->buildViolation('Ein Ordner kann nicht in sich selbst liegen.')->atPath('parent')->addViolation();
        }
    }

    public function getFullPath(): string
    {
        $parts = [];
        $seen = [];
        $current = $this;

        while ($current && !\in_array($current, $seen, true)) {
            $seen[] = $current;
            array_unshift($parts, $current->getName());
            $current = $current->getParent();
        }
        
        return implode(' / ', $parts);
    }

    public function __toString(): string
    {
        return $this->getFullPath();
    }
}
