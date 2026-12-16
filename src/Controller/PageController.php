<?php

namespace App\Controller;

use App\Entity\Element;
use App\Repository\ElementRepository;
use App\Repository\PageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

class PageController extends AbstractController
{
    #[Route('/', name: 'homepage')]
    public function index(ElementRepository $elementRepository, Environment $twig): Response
    {
        $elements = $elementRepository->findBy(
            ['published' => true, 'page' => null],
            ['sorting' => 'ASC', 'id' => 'ASC']
        );

        $response = $this->render('page/index.html.twig', [
            'elements' => $this->renderElements($elements, $twig),
        ]);
        
        // Cache for 1 hour
        $response->setSharedMaxAge(3600);
        $response->headers->addCacheControlDirective('must-revalidate', true);
        
        return $response;
    }

    #[Route('/{slug}', name: 'page_show', requirements: ['slug' => '[a-z0-9\-]+'])]
    public function show(string $slug, PageRepository $pageRepository, Environment $twig): Response
    {
        $page = $pageRepository->findOneBy(['slug' => $slug, 'published' => true]);

        if (!$page) {
            throw $this->createNotFoundException('Seite nicht gefunden');
        }

        $response = $this->render('page/show.html.twig', [
            'page' => $page,
            'elements' => $this->renderElements($page->getElements(), $twig),
        ]);
        
        // Cache for 1 hour
        $response->setSharedMaxAge(3600);
        $response->headers->addCacheControlDirective('must-revalidate', true);
        
        return $response;
    }

    /**
     * Rendert die veröffentlichten Elemente mit dem Template ihres Element-Typs
     *
     * @param iterable<Element> $elements
     */
    private function renderElements(iterable $elements, Environment $twig): array
    {
        $rendered = [];
        foreach ($elements as $element) {
            $template = $element->getElementType()->getTemplate();
            if (!$element->isPublished() || !$template) {
                continue;
            }

            $rendered[] = [
                'type' => $element->getElementType()->getName(),
                'html' => $twig->render('element_types/' . $template, ['data' => $element->getData()]),
            ];
        }

        return $rendered;
    }
}
