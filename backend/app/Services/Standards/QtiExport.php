<?php

namespace App\Services\Standards;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * F-075: a quiz as an IMS QTI 2.1 content package: one choice item per question (correct answer and the
 * match-correct scoring template), an assessment test that lists them, and the IMS manifest. One language per package.
 */
class QtiExport
{
    public const NS = 'http://www.imsglobal.org/xsd/imsqti_v2p1';

    private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /** @return array<string, string> file name => XML */
    public function files(Quiz $quiz, string $locale = 'en'): array
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $files = [];
        $items = [];
        foreach ($quiz->questions()->orderBy('sort')->orderBy('id')->get() as $question) {
            $id = 'item-'.$question->id;
            $items[] = $id;
            $files["items/{$id}.xml"] = $this->item($question, $id, $locale);
        }

        $test = 'test-'.$quiz->id;
        $files["{$test}.xml"] = $this->test($quiz, $test, $items, $locale);
        $files['imsmanifest.xml'] = $this->manifest($quiz, $test, $items);

        return $files;
    }

    public function zip(Quiz $quiz, string $locale = 'en'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'qti').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the QTI package.');
        }
        foreach ($this->files($quiz, $locale) as $name => $xml) {
            $zip->addFromString($name, $xml);
        }
        $zip->close();

        return $path;
    }

    public function filename(Quiz $quiz, string $locale = 'en'): string
    {
        return 'qti-'.Str::slug($quiz->title_en ?: 'quiz-'.$quiz->id).'-'.$locale.'.zip';
    }

    private function item(QuizQuestion $question, string $id, string $locale): string
    {
        [$doc, $root] = $this->document('assessmentItem', self::NS, 'http://www.imsglobal.org/xsd/imsqti_v2p1 http://www.imsglobal.org/xsd/qti/qtiv2p1/imsqti_v2p1.xsd');
        $this->attrs($root, ['identifier' => $id, 'title' => Str::limit($this->text($question->{'prompt_'.$locale} ?: $question->prompt_en), 80, ''), 'adaptive' => 'false', 'timeDependent' => 'false', 'xml:lang' => $locale]);

        $response = $this->child($doc, $root, 'responseDeclaration', ['identifier' => 'RESPONSE', 'cardinality' => 'single', 'baseType' => 'identifier']);
        $correct = $this->child($doc, $response, 'correctResponse');
        $this->child($doc, $correct, 'value', [], self::LETTERS[$question->correct_index] ?? 'A');
        $outcome = $this->child($doc, $root, 'outcomeDeclaration', ['identifier' => 'SCORE', 'cardinality' => 'single', 'baseType' => 'float']);
        $this->child($doc, $this->child($doc, $outcome, 'defaultValue'), 'value', [], '0');

        $body = $this->child($doc, $root, 'itemBody', $locale === 'ar' ? ['dir' => 'rtl'] : []);
        $interaction = $this->child($doc, $body, 'choiceInteraction', ['responseIdentifier' => 'RESPONSE', 'shuffle' => 'false', 'maxChoices' => '1']);
        $this->child($doc, $interaction, 'prompt', [], $this->text($question->{'prompt_'.$locale} ?: $question->prompt_en));
        foreach (array_values($question->options ?? []) as $i => $option) {
            $this->child($doc, $interaction, 'simpleChoice', ['identifier' => self::LETTERS[$i]], $this->text(($option[$locale] ?? null) ?: ($option['en'] ?? '')));
        }

        $this->child($doc, $root, 'responseProcessing', ['template' => 'http://www.imsglobal.org/question/qti_v2p1/rptemplates/match_correct']);

        return (string) $doc->saveXML();
    }

    /** @param  list<string>  $items */
    private function test(Quiz $quiz, string $id, array $items, string $locale): string
    {
        [$doc, $root] = $this->document('assessmentTest', self::NS, 'http://www.imsglobal.org/xsd/imsqti_v2p1 http://www.imsglobal.org/xsd/qti/qtiv2p1/imsqti_v2p1.xsd');
        $this->attrs($root, ['identifier' => $id, 'title' => $quiz->{'title_'.$locale} ?: $quiz->title_en]);
        $part = $this->child($doc, $root, 'testPart', ['identifier' => 'part-1', 'navigationMode' => 'linear', 'submissionMode' => 'simultaneous']);
        $section = $this->child($doc, $part, 'assessmentSection', ['identifier' => 'section-1', 'title' => $quiz->{'title_'.$locale} ?: $quiz->title_en, 'visible' => 'true']);
        foreach ($items as $item) {
            $this->child($doc, $section, 'assessmentItemRef', ['identifier' => $item, 'href' => "items/{$item}.xml"]);
        }

        return (string) $doc->saveXML();
    }

    /** @param  list<string>  $items */
    private function manifest(Quiz $quiz, string $test, array $items): string
    {
        [$doc, $root] = $this->document('manifest', 'http://www.imsglobal.org/xsd/imscp_v1p1', 'http://www.imsglobal.org/xsd/imscp_v1p1 http://www.imsglobal.org/xsd/qti/qtiv2p1/qtiv2p1_imscpv1p2_v1p0.xsd');
        $root->setAttribute('identifier', 'manifest-quiz-'.$quiz->id);
        $metadata = $this->child($doc, $root, 'metadata');
        $this->child($doc, $metadata, 'schema', [], 'QTIv2.1 Package');
        $this->child($doc, $metadata, 'schemaversion', [], '1.0.0');
        $this->child($doc, $root, 'organizations');
        $resources = $this->child($doc, $root, 'resources');

        $testResource = $this->child($doc, $resources, 'resource', ['identifier' => $test, 'type' => 'imsqti_test_xmlv2p1', 'href' => "{$test}.xml"]);
        $this->child($doc, $testResource, 'file', ['href' => "{$test}.xml"]);
        foreach ($items as $item) {
            $this->child($doc, $testResource, 'dependency', ['identifierref' => $item]);
        }
        foreach ($items as $item) {
            $resource = $this->child($doc, $resources, 'resource', ['identifier' => $item, 'type' => 'imsqti_item_xmlv2p1', 'href' => "items/{$item}.xml"]);
            $this->child($doc, $resource, 'file', ['href' => "items/{$item}.xml"]);
        }

        return (string) $doc->saveXML();
    }

    /** @return array{0: DOMDocument, 1: DOMElement} */
    private function document(string $root, string $namespace, string $schemaLocation): array
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $element = $doc->createElementNS($namespace, $root);
        $element->setAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'xsi:schemaLocation', $schemaLocation);
        $doc->appendChild($element);

        return [$doc, $element];
    }

    /** @param  array<string, string>  $attributes */
    private function child(DOMDocument $doc, DOMElement $parent, string $name, array $attributes = [], ?string $text = null): DOMElement
    {
        $element = $doc->createElementNS($parent->namespaceURI, $name);
        if ($text !== null) {
            $element->appendChild($doc->createTextNode($text));
        }
        $this->attrs($element, $attributes);
        $parent->appendChild($element);

        return $element;
    }

    /** @param  array<string, string>  $attributes */
    private function attrs(DOMElement $element, array $attributes): void
    {
        foreach ($attributes as $name => $value) {
            $name === 'xml:lang'
                ? $element->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:lang', $value)
                : $element->setAttribute($name, $value);
        }
    }

    private function text(?string $value): string
    {
        return trim(strip_tags((string) $value));
    }
}
