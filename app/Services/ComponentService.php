<?php

namespace JustSite\Services;

use JustSite\Exceptions\HttpException;

class ComponentService
{
    /** @var array<string, array> */
    private array $components;

    public function __construct()
    {
        $this->components = $this->loadDefinitions();
    }

    /**
     * @return array<int, array>
     */
    public function list(?string $category = null): array
    {
        $items = array_values($this->components);
        if ($category) {
            $items = array_values(array_filter($items, fn($item) => $item['category'] === $category));
        }
        return $items;
    }

    public function get(string $id): array
    {
        if (!isset($this->components[$id])) {
            throw HttpException::notFound('Component not found: ' . $id);
        }
        return $this->components[$id];
    }

    private function loadDefinitions(): array
    {
        $base = dirname(__DIR__, 2) . '/storage/templates';
        $map = [
            'button' => [
                'id' => 'button',
                'name' => 'Неоновая кнопка',
                'category' => 'forms',
                'description' => 'CTA‑кнопка с неоновым свечением и состояниями hover/pressed.',
                'schema' => [
                    ['name' => 'label', 'type' => 'text', 'label' => 'Текст кнопки', 'required' => true],
                    ['name' => 'href', 'type' => 'url', 'label' => 'Ссылка (href)', 'placeholder' => '#request'],
                    ['name' => 'variant', 'type' => 'select', 'label' => 'Вариант', 'options' => ['primary', 'secondary', 'outline']],
                    ['name' => 'size', 'type' => 'select', 'label' => 'Размер', 'options' => ['sm', 'md', 'lg']],
                    ['name' => 'icon', 'type' => 'text', 'label' => 'Иконка (emoji)', 'placeholder' => '⚡'],
                    ['name' => 'disabled', 'type' => 'checkbox', 'label' => 'Отключена'],
                ],
                'json' => [
                    'label' => 'Запросить демо',
                    'href' => '#request',
                    'variant' => 'primary',
                    'size' => 'md',
                    'icon' => '⚡',
                    'disabled' => false,
                ],
                'hbs' => file_get_contents($base . '/button.hbs'),
            ],
            'card' => [
                'id' => 'card',
                'name' => 'Информационная карточка',
                'category' => 'content',
                'description' => 'Карточка с изображением, заголовком и списком преимуществ.',
                'schema' => [
                    ['name' => 'eyebrow', 'type' => 'text', 'label' => 'Eyebrow', 'placeholder' => 'Release'],
                    ['name' => 'title', 'type' => 'text', 'label' => 'Заголовок', 'required' => true],
                    ['name' => 'text', 'type' => 'textarea', 'label' => 'Текст'],
                    ['name' => 'image.src', 'type' => 'url', 'label' => 'Изображение (src)', 'placeholder' => 'https://...'],
                    ['name' => 'image.alt', 'type' => 'text', 'label' => 'Alt текст'],
                    ['name' => 'items', 'type' => 'list', 'label' => 'Пункты', 'itemLabel' => 'Пункт', 'fields' => [
                        ['name' => 'title', 'type' => 'text', 'label' => 'Название'],
                        ['name' => 'description', 'type' => 'textarea', 'label' => 'Описание'],
                    ]],
                ],
                'json' => [
                    'eyebrow' => 'Платформа',
                    'title' => 'Готовая библиотека разделов',
                    'text' => '30+ стеклянных блоков с адаптивной сеткой, авто тёмной темой и поддержкой 3D.',
                    'image' => [
                        'src' => 'https://images.justsite.dev/library-card.png',
                        'alt' => 'Превью библиотеки компонентов JustSite',
                    ],
                    'items' => [
                        ['title' => 'Glass UI', 'description' => 'Настраиваемые параметры прозрачности и бликов.'],
                        ['title' => 'Bootstrap‑совместимость', 'description' => 'Компоненты готовы к Bootstrap 5.3.'],
                    ],
                ],
                'hbs' => file_get_contents($base . '/card.hbs'),
            ],
            'modal' => [
                'id' => 'modal',
                'name' => 'Модальное окно',
                'category' => 'layout',
                'description' => 'Модалка с фокус‑ловушкой и CTA.',
                'schema' => [
                    ['name' => 'title', 'type' => 'text', 'label' => 'Заголовок', 'required' => true],
                    ['name' => 'body', 'type' => 'textarea', 'label' => 'Содержимое', 'required' => true],
                    ['name' => 'primary.label', 'type' => 'text', 'label' => 'Primary CTA label'],
                    ['name' => 'primary.href', 'type' => 'url', 'label' => 'Primary CTA href'],
                    ['name' => 'secondary.label', 'type' => 'text', 'label' => 'Secondary CTA label'],
                    ['name' => 'secondary.href', 'type' => 'url', 'label' => 'Secondary CTA href'],
                ],
                'json' => [
                    'title' => 'Запросите ранний доступ',
                    'body' => 'Получите доступ к JustSite Canvas и библиотеке компонентов первыми.',
                    'primary' => ['label' => 'Оставить заявку', 'href' => '#cta'],
                    'secondary' => ['label' => 'Смотреть демо', 'href' => '#demo'],
                ],
                'hbs' => file_get_contents($base . '/modal.hbs'),
            ],
        ];

        return $map;
    }
}
