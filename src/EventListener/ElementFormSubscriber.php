<?php

namespace App\EventListener;

use App\Entity\Element;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityPersistedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityUpdatedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class ElementFormSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private RequestStack $requestStack
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            BeforeEntityPersistedEvent::class => 'beforePersist',
            BeforeEntityUpdatedEvent::class => 'beforeUpdate',
        ];
    }

    public function beforePersist(BeforeEntityPersistedEvent $event): void
    {
        $entity = $event->getEntityInstance();
        if (!$entity instanceof Element) {
            return;
        }

        $this->processElementData($entity);
    }

    public function beforeUpdate(BeforeEntityUpdatedEvent $event): void
    {
        $entity = $event->getEntityInstance();
        if (!$entity instanceof Element) {
            return;
        }

        $this->processElementData($entity);
    }

    private function processElementData(Element $element): void
    {
        $elementType = $element->getElementType();
        if (!$elementType) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        if (!$request) {
            return;
        }

        $form = $request->request->all()['Element'] ?? [];

        // Nur übernehmen, wenn wirklich das Formular mit den dynamischen Feldern abgeschickt wurde.
        // Der Veröffentlicht-Schalter in der Liste sendet kein Formular, beim Anlegen kommt das JSON-Feld.
        if (!$form || \array_key_exists('dataJson', $form)) {
            return;
        }

        $currentData = $element->getData();
        $data = [];
        foreach ($elementType->getFields() as $field) {
            $name = $field['name'];
            $type = $field['type'] ?? 'text';
            $fieldName = 'data_' . $name;

            if ($type === 'checkbox' || $type === 'boolean') {
                // Nicht angehakte Checkboxen überträgt der Browser gar nicht
                $data[$name] = (bool) ($form[$fieldName] ?? false);
            } elseif (!\array_key_exists($fieldName, $form)) {
                if (\array_key_exists($name, $currentData)) {
                    $data[$name] = $currentData[$name];
                }
            } elseif ($type === 'image' || $type === 'media') {
                $data[$name] = $form[$fieldName] ? (int) $form[$fieldName] : null;
            } else {
                $data[$name] = $form[$fieldName];
            }
        }

        $element->setData($data);
    }
}
