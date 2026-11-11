<?php

namespace App\Services;

use Illuminate\Translation\Translator as BaseTranslator;

class FrnklnTranslator extends BaseTranslator
{
    protected BaseTranslator $parentTranslator;

    public function __construct(BaseTranslator $parent)
    {
        parent::__construct($parent->getLoader(), $parent->getLocale());
        $this->parentTranslator = $parent;
        $this->setFallback($parent->getFallback());
    }

    /**
     * Get the translation for the given key, automatically resolving
     * plugin dot notation (e.g. 'blog.posts.fields.title' -> 'blog::posts.fields.title').
     */
    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        $line = parent::get($key, $replace, $locale, $fallback);

        if ($line === $key && ! str_contains($key, '::') && str_contains($key, '.')) {
            $parts = explode('.', $key, 2);
            $pluginId = $parts[0];
            $subKey = $parts[1];

            // 1. Try plugin::subKey (e.g. 'blog::posts.fields.status')
            $namespaced = $pluginId.'::'.$subKey;
            $namespacedLine = parent::get($namespaced, $replace, $locale, $fallback);
            if ($namespacedLine !== $namespaced) {
                return $namespacedLine;
            }

            // 2. Try plugin::plugin.subKey (e.g. 'slider::slider.title' for 'slider.title')
            $sameNameGroup = $pluginId.'::'.$pluginId.'.'.$subKey;
            $sameNameLine = parent::get($sameNameGroup, $replace, $locale, $fallback);
            if ($sameNameLine !== $sameNameGroup) {
                return $sameNameLine;
            }
        }

        return $line;
    }

    /**
     * Determine if a translation exists for a key, supporting dot-notation plugin keys.
     */
    public function has($key, $locale = null, $fallback = true): bool
    {
        if (parent::has($key, $locale, $fallback)) {
            return true;
        }

        if (! str_contains($key, '::') && str_contains($key, '.')) {
            $parts = explode('.', $key, 2);
            $pluginId = $parts[0];
            $subKey = $parts[1];

            if (parent::has($pluginId.'::'.$subKey, $locale, $fallback)) {
                return true;
            }

            if (parent::has($pluginId.'::'.$pluginId.'.'.$subKey, $locale, $fallback)) {
                return true;
            }
        }

        return false;
    }
}
