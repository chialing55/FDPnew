<?php

namespace App\Support;

use Illuminate\Support\Str;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;

/** 將 docs/ 的 Markdown 文件轉為頁面內容：開頭說明一段，其後每個二級標題一節。 */
class MarkdownDocument
{
    /** @return array{intro: string, sections: list<array{id: string, title: string, html: string}>} */
    public static function read(string $path): array
    {
        $markdown = file_get_contents(base_path($path));
        $parts = preg_split('/^## +(.+)$/mu', $markdown, -1, PREG_SPLIT_DELIM_CAPTURE);
        // 文件標題與維護日期由頁面標題取代，不重複顯示。
        $intro = preg_replace('/^(# .*|> 文件維護日期.*)$/mu', '', $parts[0]);

        $sections = [];
        for ($i = 1; $i < count($parts); $i += 2) {
            $title = trim($parts[$i]);
            $sections[] = ['id' => self::anchor($title), 'title' => $title, 'html' => self::html($parts[$i + 1])];
        }

        return ['intro' => self::html($intro), 'sections' => $sections];
    }

    /** 與 Markdown 文件內 [文字](#標題) 相同的錨點：去除標點、空白改為連字號。 */
    private static function anchor(string $title): string
    {
        return preg_replace('/\s+/u', '-', trim(preg_replace('/[^\p{L}\p{N}\s_-]+/u', '', mb_strtolower($title))));
    }

    private static function html(string $markdown): string
    {
        $html = Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'heading_permalink' => ['insert' => 'none', 'apply_id_to_heading' => true, 'id_prefix' => '', 'fragment_prefix' => ''],
        ], [new HeadingPermalinkExtension]);

        return str_replace(['<table>', '</table>'], ['<div class="data-table-wrap"><table class="tablesorter">', '</table></div>'], $html);
    }
}
