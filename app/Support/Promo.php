<?php

namespace App\Support;

/**
 * The two Tayon promo slots (sidebar + home) and their image breakpoints.
 * Content is edited at /admin/promos and stored in `promo_slots`.
 */
class Promo
{
    /** slot => [label, breakpoints: key => [label, media query, recommended w, h]] (most specific first) */
    public const SLOTS = [
        'sidebar' => [
            'label' => 'Sidebar (above “A free tool by Tayon”)',
            'breakpoints' => [
                'desktop' => ['label' => 'Desktop sidebar (≥ 900px)', 'media' => null, 'w' => 360, 'h' => 240],
            ],
        ],
        'home' => [
            'label' => 'Home page (below “No account needed”)',
            'breakpoints' => [
                'lg' => ['label' => 'Large desktop (≥ 1200px), right column', 'media' => '(min-width: 1200px)', 'w' => 720, 'h' => 360],
                'md' => ['label' => 'Tablet / small desktop (576–1199px), full width', 'media' => '(min-width: 576px)', 'w' => 1600, 'h' => 400],
                'sm' => ['label' => 'Phone (< 576px)', 'media' => null, 'w' => 1080, 'h' => 540],
            ],
        ],
    ];

    public const LOCALES = ['en', 'pt_BR', 'es'];

    public static function link(string $slot, string $locale): string
    {
        return Seo::tayonUrl('', $locale).'?utm_source=simplesign&utm_medium='.$slot.'&utm_campaign=promo';
    }

    /** Default HTML per locale for a slot. Uses the .ss-promo-* classes in simplesign.css. */
    public static function defaultHtml(string $slot): array
    {
        $copy = [
            'en' => ['kicker' => 'From the makers of this tool', 'title' => 'CRM and AI Automation for your small business',
                'text' => 'Your website, an AI assistant that answers on WhatsApp at 9pm on a Sunday, and every lead in one list. Live in an afternoon.',
                'short' => 'Website, AI assistant on WhatsApp and all your leads in one place.', 'cta' => 'Discover Tayon'],
            'pt_BR' => ['kicker' => 'Dos criadores desta ferramenta', 'title' => 'CRM e automação com IA para o seu pequeno negócio',
                'text' => 'Seu site, um assistente de IA que responde no WhatsApp às 21h de um domingo e todos os seus contatos em uma só lista. No ar em uma tarde.',
                'short' => 'Site, assistente de IA no WhatsApp e todos os seus contatos em um só lugar.', 'cta' => 'Conheça a Tayon'],
            'es' => ['kicker' => 'De los creadores de esta herramienta', 'title' => 'CRM y automatización con IA para tu pequeño negocio',
                'text' => 'Tu sitio web, un asistente de IA que responde en WhatsApp un domingo a las 9 de la noche y todos tus contactos en una sola lista. En línea en una tarde.',
                'short' => 'Sitio web, asistente de IA en WhatsApp y todos tus contactos en un solo lugar.', 'cta' => 'Conoce Tayon'],
        ];

        $out = [];
        foreach ($copy as $locale => $c) {
            $href = e(self::link($slot, $locale));
            $out[$locale] = $slot === 'sidebar'
                ? "<a class=\"ss-promo-box\" href=\"$href\" target=\"_blank\" rel=\"noopener\">\n"
                    ."  <span class=\"ss-promo-kicker\"><i class=\"mdi mdi-robot\"></i> Tayon</span>\n"
                    ."  <strong class=\"ss-promo-title\">{$c['title']}</strong>\n"
                    ."  <span class=\"ss-promo-text\">{$c['short']}</span>\n"
                    ."  <span class=\"ss-promo-cta\">{$c['cta']} <i class=\"mdi mdi-arrow-right\"></i></span>\n"
                    .'</a>'
                : "<div class=\"ss-promo-kicker\"><i class=\"mdi mdi-robot\"></i> {$c['kicker']}</div>\n"
                    ."<h5 class=\"ss-card-title\">{$c['title']}</h5>\n"
                    ."<p class=\"ss-muted\">{$c['text']}</p>\n"
                    ."<a class=\"btn btn-sm btn-outline-primary\" href=\"$href\" target=\"_blank\" rel=\"noopener\">{$c['cta']} <i class=\"mdi mdi-open-in-new\"></i></a>";
        }

        return $out;
    }
}
