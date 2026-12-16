<?php

namespace App\Twig;

use App\Entity\Form;
use App\Entity\Media;
use App\Entity\News;
use App\Entity\Page;
use App\Entity\Person;
use App\Repository\MediaRepository;
use App\Repository\NewsRepository;
use App\Repository\PageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class RepositoryExtension extends AbstractExtension
{
    /** Nur diese Entities sind in Templates erreichbar (bewusst ohne User und FormSubmission) */
    private const REPOSITORIES = [
        'Form' => Form::class,
        'Media' => Media::class,
        'News' => News::class,
        'Page' => Page::class,
        'Person' => Person::class,
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private NewsRepository $newsRepository,
        private MediaRepository $mediaRepository,
        private PageRepository $pageRepository
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('repository', [$this, 'getRepository']),
            new TwigFunction('navigation_pages', [$this, 'getNavigationPages']),
            new TwigFunction('get_published_news', [$this, 'getPublishedNews']),
            new TwigFunction('get_featured_news', [$this, 'getFeaturedNews']),
            new TwigFunction('get_media', [$this, 'getMedia']),
            new TwigFunction('media_url', [$this, 'getMediaUrl']),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('rich_text', [$this, 'formatRichText'], ['is_safe' => ['html']]),
        ];
    }

    public function getRepository(string $name): EntityRepository
    {
        if (!isset(self::REPOSITORIES[$name])) {
            throw new \InvalidArgumentException(sprintf('repository("%s") ist nicht erlaubt. Verfügbar: %s', $name, implode(', ', array_keys(self::REPOSITORIES))));
        }

        return $this->entityManager->getRepository(self::REPOSITORIES[$name]);
    }

    /**
     * @return Page[]
     */
    public function getNavigationPages(): array
    {
        return $this->pageRepository->findBy(
            ['published' => true, 'showInNavigation' => true],
            ['sorting' => 'ASC', 'title' => 'ASC']
        );
    }

    public function getPublishedNews(int|string|null $limit = null): array
    {
        return $this->newsRepository->findPublished((int) $limit ?: null);
    }

    public function getFeaturedNews(?int $limit = 3): array
    {
        return $this->newsRepository->findFeatured($limit);
    }

    public function getMedia(int|string|null $id): ?Media
    {
        return $id ? $this->mediaRepository->find((int) $id) : null;
    }

    /**
     * Macht aus einer Media-ID die Bild-URL. Pfade und URLs bleiben unverändert.
     */
    public function getMediaUrl(int|string|null $value): ?string
    {
        return is_numeric($value) ? $this->getMedia($value)?->getUrl() : ($value ?: null);
    }

    /**
     * HTML aus dem Rich-Text-Editor unverändert ausgeben, reinen Text escapen und umbrechen.
     */
    public function formatRichText(?string $text): string
    {
        $text = trim($text ?? '');

        return preg_match('~^<(div|p|ul|ol|h[1-6]|blockquote|pre)\b~i', $text)
            ? $text
            : nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE));
    }
}
