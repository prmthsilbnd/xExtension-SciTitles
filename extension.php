<?php

declare(strict_types=1);

/**
 * Feeds like ScienceDirect put markup in titles; FreshRSS stores it escaped
 * (&lt;sub&gt;2&lt;/sub&gt;). At display time this un-escapes:
 * - bare inline tags (no attributes) from INLINE_TAGS,
 * - MathML (<math>...</math>), rebuilt through an element/attribute whitelist,
 * - ScienceDirect bond glyph images (entities/sbnd etc.), as text characters.
 * Everything else stays escaped. The stored title is untouched, so disabling
 * the extension reverts it.
 */
final class SciTitlesExtension extends Minz_Extension {
	private const INLINE_TAGS = 'sub|sup|em|i|b|strong';

	private const MATHML_ELEMENTS = [
		'math', 'mrow', 'mi', 'mn', 'mo', 'mtext', 'ms', 'mspace',
		'msub', 'msup', 'msubsup', 'munder', 'mover', 'munderover', 'mmultiscripts', 'mprescripts', 'none',
		'mfrac', 'msqrt', 'mroot', 'mstyle', 'mpadded', 'mphantom', 'menclose',
		'mtable', 'mtr', 'mtd', 'semantics',
	];
	private const MATHML_ATTRIBUTES = ['mathvariant', 'display', 'stretchy', 'fence', 'separator', 'linethickness'];

	/** ScienceDirect glyph image names -> text */
	private const GLYPHS = [
		'sbnd' => '–', 'dbnd' => '=', 'tbnd' => '≡',
		'rarr' => '→', 'larr' => '←', 'harr' => '↔', 'rlarr' => '⇄', 'lrarr' => '⇆',
		'square' => '□', 'bull' => '•', 'sdot' => '·',
	];

	#[\Override]
	public function init(): void {
		$this->registerHook(Minz_HookType::EntryBeforeDisplay, [$this, 'fixTitle']);
		Minz_View::appendStyle($this->getFileUrl('sci_titles.css'));
	}

	public function fixTitle(FreshRSS_Entry $entry): FreshRSS_Entry {
		$title = $entry->title();
		if (str_contains($title, '&lt;')) {
			$entry->_title(self::fix($title));
		}
		return $entry;
	}

	public static function fix(string $title): string {
		$title = preg_replace_callback('#&lt;math\b.*?&lt;/math&gt;#s',
			fn(array $m): string => self::mathml($m[0]), $title) ?? $title;
		$title = preg_replace_callback(
			'#&lt;img class=(?:"|&quot;)glyph(?:"|&quot;) src=(?:"|&quot;)[^"&]*/entities/(\w+)(?:"|&quot;) ?/?&gt;#',
			fn(array $m): string => self::GLYPHS[$m[1]] ?? '', $title) ?? $title;
		return preg_replace('#&lt;(/?)(' . self::INLINE_TAGS . ')&gt;#i', '<$1$2>', $title) ?? $title;
	}

	/** Escaped MathML -> whitelisted MathML, or its plain text if it does not parse */
	private static function mathml(string $escaped): string {
		$xml = html_entity_decode($escaped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		// The mml prefix is declared but unused; drop it so the default namespace is plain
		$xml = preg_replace('#\sxmlns(:\w+)?="[^"]*"#', '', $xml) ?? $xml;
		$doc = new DOMDocument();
		if (!@$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $doc->documentElement === null) {
			return htmlspecialchars(trim(strip_tags($xml)), ENT_NOQUOTES, 'UTF-8');
		}
		return self::rebuild($doc->documentElement);
	}

	private static function rebuild(DOMNode $node): string {
		if ($node instanceof DOMText) {
			return htmlspecialchars($node->data, ENT_NOQUOTES, 'UTF-8');
		}
		if (!$node instanceof DOMElement) {
			return '';
		}
		$name = $node->localName;
		if ($name === 'annotation' || $name === 'annotation-xml') {
			return '';
		}
		$inner = '';
		foreach ($node->childNodes as $child) {
			$inner .= self::rebuild($child);
		}
		if (!in_array($name, self::MATHML_ELEMENTS, true)) {
			return $inner;	// unknown element: keep its content only
		}
		$attrs = '';
		foreach (self::MATHML_ATTRIBUTES as $a) {
			if ($node->hasAttribute($a) && preg_match('/^[\w.-]+$/', $node->getAttribute($a))) {
				$attrs .= " {$a}=\"" . $node->getAttribute($a) . '"';
			}
		}
		return "<{$name}{$attrs}>{$inner}</{$name}>";
	}
}
