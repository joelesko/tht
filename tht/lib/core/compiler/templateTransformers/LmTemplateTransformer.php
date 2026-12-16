<?php

namespace o;

class LmTemplateTransformer extends TemplateTransformer {

    private $html = null;

    function __construct($reader) {
        parent::__construct($reader);
        $this->html = new HtmlTemplateTransformer($reader);
    }

    // preserve code within code fences, so there is no need to escape anything
    function transformNext() {
        $r = $this->reader;
        $c = $r->char1;

        // HTML tags, class shortcuts, indent, and end-of-line tag closing.
        $htmlResult = $this->html->transformNext();
        if ($htmlResult !== false) {
            return $htmlResult;
        }

        $c = $r->char1;

        if ($r->atStartOfLine() && $r->isGlyph("```")) {
            $s = $r->getLine() . "\n";
            while (true) {
                $line = $r->slurpLine();
                if (!$line) {
                    // TODO: find actual line number
                    Tht::error('Missing closing code fence in Litemark template.');
                }
                $s .= $line['fullText'] . "\n";
                if (substr($line['text'], 0,3) == "```" || $line['text'] === null) {
                    break;
                }
            }
            return $s;
        }
        else if ($c === "`") {
            // Copy the inline span only. The reader is already on the opener,
            // so slurpUntil would treat that as the closer. Leave the next
            // character for the HTML reader (`app`</td> must stay a tag).
            $r->next();
            $inner = $r->slurpUntil('`');
            if ($inner === null) {
                $r->error('Missing closing backtick in Litemark template.');
            }
            return '`' . $inner . '`';
        }

        $r->next();
        return $c;
    }

    function onEndChunk($s) {
        $str = Tht::module('Litemark')->parseWithFullPerms($s)->u_render_string();

        // This messes up leading whitespace in <pre> tags.
       // $str = HtmlTemplateTransformer::cleanHtmlSpaces($str);

        return $str;
    }

    function onEndBody() {
        $this->html->onEndBody();
    }
}
