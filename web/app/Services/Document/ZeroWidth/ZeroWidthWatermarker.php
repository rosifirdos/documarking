<?php

namespace App\Services\Document\ZeroWidth;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;
use RuntimeException;

/**
 * Menyisipkan penanda teks zero-width ke seluruh teks DOCX.
 *
 * Satu kata menerima satu atau beberapa karakter tak terlihat; jumlah bit per
 * kata menyesuaikan panjang frame agar dokumen pendek tetap membawa satu frame
 * utuh. Karakter zero-width tidak memengaruhi tampilan maupun penyuntingan.
 */
final class ZeroWidthWatermarker
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const XML_NS = 'http://www.w3.org/XML/1998/namespace';

    /** Batas jumlah kata yang diberi penanda agar ukuran berkas tetap wajar. */
    public const MAX_WORDS = 20000;

    /**
     * Bit minimum per kata. Dengan frame 220 bit, sepuluh bit per kata membuat
     * potongan sekitar 44 kata tetap memuat satu frame utuh di posisi mana pun.
     */
    private const MIN_BITS_PER_WORD = 10;

    /** Batas total bit yang disisipkan agar dokumen panjang tidak membengkak. */
    private const MAX_INSERTED_BITS = 120000;

    /** Batas bit yang dipindai saat ekstraksi untuk mencegah konsumsi memori. */
    private const MAX_SCAN_BITS = 2000000;

    /**
     * @return array{xml: string, words: int, inserted: int, bits_per_word: int}
     */
    public function apply(string $documentXml, string $frame): array
    {
        if ($frame === '' || preg_match('/^[01]+$/', $frame) !== 1) {
            throw new InvalidArgumentException('Frame penanda teks harus berupa rangkaian bit.');
        }

        $dom = $this->dom($documentXml);
        $nodes = $this->textNodes($dom);

        /** @var list<array{0: DOMElement, 1: string}> $cleaned */
        $cleaned = [];
        $words = 0;

        foreach ($nodes as $node) {
            $text = ZeroWidthCodec::strip($node->textContent);
            $cleaned[] = [$node, $text];

            if ($words < self::MAX_WORDS) {
                $words += preg_match_all('/\S+/u', $text) ?: 0;
            }
        }

        $words = min($words, self::MAX_WORDS);

        if ($words === 0) {
            return [
                'xml' => $this->xml($dom),
                'words' => 0,
                'inserted' => 0,
                'bits_per_word' => 0,
            ];
        }

        $frameLength = strlen($frame);
        $bitsPerWord = max(
            self::MIN_BITS_PER_WORD,
            (int) ceil($frameLength / $words),
        );
        $bitsPerWord = min(
            $bitsPerWord,
            max(1, intdiv(self::MAX_INSERTED_BITS, $words)),
        );
        $remainingWords = $words;
        $cursor = 0;
        $inserted = 0;

        foreach ($cleaned as [$node, $text]) {
            if ($remainingWords <= 0) {
                $this->setText($node, $text);

                continue;
            }

            $rebuilt = preg_replace_callback(
                '/\S+/u',
                function (array $match) use ($frame, $frameLength, $bitsPerWord, &$remainingWords, &$cursor, &$inserted): string {
                    if ($remainingWords <= 0) {
                        return $match[0];
                    }

                    $markers = '';

                    for ($bit = 0; $bit < $bitsPerWord; $bit++) {
                        $markers .= ZeroWidthCodec::charFor($frame[$cursor % $frameLength]);
                        $cursor++;
                    }

                    $remainingWords--;
                    $inserted += $bitsPerWord;

                    return $match[0].$markers;
                },
                $text,
            );

            if ($rebuilt === null) {
                throw new InvalidArgumentException('Teks dokumen tidak dapat diproses sebagai UTF-8.');
            }

            $this->setText($node, $rebuilt);
        }

        return [
            'xml' => $this->xml($dom),
            'words' => $words,
            'inserted' => $inserted,
            'bits_per_word' => $bitsPerWord,
        ];
    }

    /**
     * Baca kembali penanda teks dari bagian document.xml.
     */
    public function extract(string $documentXml): ?ZeroWidthPayload
    {
        $dom = $this->dom($documentXml);
        $bits = '';

        foreach ($this->textNodes($dom) as $node) {
            $bits .= ZeroWidthCodec::extractBits($node->textContent);

            if (strlen($bits) >= self::MAX_SCAN_BITS) {
                break;
            }
        }

        if ($bits === '') {
            return null;
        }

        return ZeroWidthCodec::decodeBits($bits);
    }

    /**
     * @return list<DOMElement>
     */
    private function textNodes(DOMDocument $dom): array
    {
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $nodes = $xpath->query('//w:t[not(ancestor::w:del)]');

        if ($nodes === false) {
            throw new RuntimeException('Bagian teks dokumen tidak dapat dipindai.');
        }

        $elements = [];

        foreach ($nodes as $node) {
            if ($node instanceof DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    private function setText(DOMElement $node, string $text): void
    {
        if ($node->textContent === $text) {
            return;
        }

        $node->textContent = $text;

        if ($text !== trim($text)) {
            $node->setAttributeNS(self::XML_NS, 'xml:space', 'preserve');
        }
    }

    private function dom(string $xml): DOMDocument
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        if (! @$dom->loadXML($xml, LIBXML_NONET)) {
            throw new InvalidArgumentException('Bagian XML dokumen tidak valid.');
        }

        return $dom;
    }

    private function xml(DOMDocument $dom): string
    {
        $xml = $dom->saveXML();

        if ($xml === false) {
            throw new RuntimeException('Gagal menyusun ulang XML dokumen.');
        }

        return $xml;
    }
}
