<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * What a support request searches knowledge for.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\knowledge;

use core_text;

/**
 * What a support request searches knowledge for: its text, split into the words that are worth looking for,
 * and the type of the page the request is filed from.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class query {
    /** @var int words shorter than this are not searched for. */
    const MIN_WORD_LENGTH = 3;

    /** @var int the most words searched for, the first ones of the text. */
    const MAX_WORDS = 8;

    /** @var int the longest text searched for, in characters. */
    const MAX_LENGTH = 200;

    /** @var string[] frequent English and German words that say nothing about a problem. */
    const STOPWORDS = [
        'about', 'after', 'all', 'and', 'any', 'are', 'but', 'can', 'cannot', 'could', 'does', 'doesn', 'don',
        'for', 'from', 'get', 'has', 'have', 'help', 'how', 'into', 'its', 'not', 'one', 'our', 'please', 'problem',
        'should', 'that', 'the', 'there', 'this', 'what', 'when', 'where', 'which', 'who', 'why', 'will', 'with',
        'would', 'you', 'your',
        'aber', 'alle', 'als', 'auch', 'auf', 'aus', 'bei', 'bin', 'bis', 'bitte', 'das', 'dass', 'dem', 'den', 'der',
        'des', 'die', 'ein', 'eine', 'einen', 'einem', 'einer', 'geht', 'habe', 'hat', 'hier', 'ich', 'ist', 'kann',
        'keine', 'man', 'mein', 'meine', 'mich', 'mir', 'mit', 'nach', 'nicht', 'noch', 'nur', 'oder',
        'sich', 'sie', 'sind', 'und', 'uns', 'von', 'was', 'wenn', 'wie', 'wir', 'wird', 'zum', 'zur',
    ];

    /** @var string the text, trimmed and cut to the longest length searched for. */
    public readonly string $text;

    /** @var string[] the words of the text worth searching for, lower case, each once. */
    public readonly array $words;

    /** @var string the page type of the page the request is filed from (for example mod-forum-view), or empty. */
    public readonly string $pagetype;

    /**
     * Prepare a search.
     *
     * @param string $text what the person typed.
     * @param string $pagetype the page type of the page the request is filed from, or empty.
     */
    public function __construct(string $text, string $pagetype = '') {
        $this->text = core_text::substr(trim($text), 0, self::MAX_LENGTH);
        $this->pagetype = preg_match('/^[a-z0-9_-]+$/', $pagetype) ? $pagetype : '';

        $words = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', core_text::strtolower($this->text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (core_text::strlen($word) < self::MIN_WORD_LENGTH || in_array($word, self::STOPWORDS, true)) {
                continue;
            }
            $words[$word] = $word;
            if (count($words) >= self::MAX_WORDS) {
                break;
            }
        }
        $this->words = array_values($words);
    }

    /**
     * Whether there is anything worth searching for.
     *
     * @return bool
     */
    public function is_empty(): bool {
        return empty($this->words);
    }

    /**
     * How well a text matches: the share of the words searched for that it contains, from 0 to 1.
     *
     * @param string $text plain text.
     * @return float
     */
    public function match_ratio(string $text): float {
        if ($this->is_empty()) {
            return 0.0;
        }
        $text = core_text::strtolower($text);
        $found = 0;
        foreach ($this->words as $word) {
            if (str_contains($text, $word)) {
                $found++;
            }
        }
        return $found / count($this->words);
    }

    /**
     * A short piece of a text around the first word searched for, as plain text.
     *
     * @param string $text plain text.
     * @param int $length the longest snippet, in characters.
     * @return string
     */
    public function snippet(string $text, int $length = 160): string {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (core_text::strlen($text) <= $length) {
            return $text;
        }
        $lower = core_text::strtolower($text);
        $start = 0;
        foreach ($this->words as $word) {
            $position = core_text::strpos($lower, $word);
            if ($position !== false) {
                $start = max(0, $position - (int) ($length / 4));
                break;
            }
        }
        $snippet = core_text::substr($text, $start, $length);
        return ($start > 0 ? '…' : '') . $snippet . ($start + $length < core_text::strlen($text) ? '…' : '');
    }
}
