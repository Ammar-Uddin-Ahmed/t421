<?php

namespace App\Support;

use DOMDocument;
use DOMElement;

/**
 * Cleans a drawing written by the AI before it is stored. Only plain shapes and gradients survive: no scripts, styles,
 * links, text, images or anything loaded from elsewhere. Returns null when what is left is not a usable drawing.
 */
class SafeSvg
{
    public const WIDTH = 800;

    public const HEIGHT = 450;

    private const MAX_BYTES = 60_000;

    private const MIN_SHAPES = 6;

    private const SHAPES = ['path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon'];

    private const OTHER_ELEMENTS = ['svg', 'g', 'defs', 'linearGradient', 'radialGradient', 'stop'];

    private const ATTRIBUTES = [
        'id', 'd', 'x', 'y', 'width', 'height', 'rx', 'ry', 'cx', 'cy', 'r', 'x1', 'y1', 'x2', 'y2', 'fx', 'fy', 'points', 'transform',
        'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-opacity', 'stroke-linecap', 'stroke-linejoin',
        'stroke-dasharray', 'opacity', 'offset', 'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform',
    ];

    public static function clean(string $reply): ?string
    {
        if (! preg_match('/<svg\b.*<\/svg>/su', $reply, $match) || strlen($match[0]) > self::MAX_BYTES || str_contains($match[0], '<!')) {
            return null;
        }

        $document = new DOMDocument;
        $before = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($match[0], LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($before);
        $root = $document->documentElement;
        if (! $loaded || $root === null || $root->nodeName !== 'svg') {
            return null;
        }

        $shapes = 0;
        $drawing = self::element($root, $shapes);

        return $shapes >= self::MIN_SHAPES ? $drawing : null;
    }

    /** For an <img>: the browser runs nothing inside it, and gradient names cannot clash between pictures. */
    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** Writes the element again from the allowed parts only, so nothing unknown is copied through. */
    private static function element(DOMElement $element, int &$shapes): string
    {
        $name = $element->nodeName;
        $isShape = in_array($name, self::SHAPES, true);
        if (! $isShape && ! in_array($name, self::OTHER_ELEMENTS, true)) {
            return '';
        }
        $shapes += $isShape ? 1 : 0;

        $root = $element->parentNode instanceof DOMDocument;
        $attributes = $root ? sprintf(' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d"', self::WIDTH, self::HEIGHT) : '';
        foreach ($root ? [] : $element->attributes as $attribute) {
            $value = trim($attribute->value);
            if (in_array($attribute->nodeName, self::ATTRIBUTES, true) && self::isSafeValue($value)) {
                $attributes .= ' '.$attribute->nodeName.'="'.htmlspecialchars($value, ENT_QUOTES | ENT_XML1).'"';
            }
        }

        $children = '';
        foreach ($element->childNodes as $child) {
            $children .= $child instanceof DOMElement ? self::element($child, $shapes) : '';
        }

        return $children === '' ? "<{$name}{$attributes}/>" : "<{$name}{$attributes}>{$children}</{$name}>";
    }

    /** Numbers, colours, path commands and names. The only url() is a gradient of the same drawing. */
    private static function isSafeValue(string $value): bool
    {
        return preg_match('/^url\(#[\w-]+\)$/', $value) === 1
            || (preg_match('/^[\w\s.,#%()+-]*$/', $value) === 1 && stripos($value, 'url') === false);
    }
}
