<?php

namespace App\Support;

use App\Models\About;
use App\Models\Blog;
use App\Models\Project;
use Illuminate\Support\Str;

class PortfolioAnswer
{
    public function answer(string $question): string
    {
        $words = fn ($s) => preg_split('/[^\pL\pM\pN]+/u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY);
        $terms = array_diff(array_unique($words($question)), explode(' ', 'a an and are about can do does for how i in is it me my of on please the tell that what which with you your'));
        $best = 0;
        $answer = "I couldn't find a matching published portfolio entry.";
        $consider = function ($title, $body, $path) use (&$answer, &$best, $terms, $words) {
            $body = Str::squish(html_entity_decode(strip_tags($body ?? '')));
            $score = 3 * count(array_intersect($terms, $words($title))) + count(array_intersect($terms, $words($body)));
            if ($score > $best) {
                $best = $score;
                $answer = trim($title.': '.Str::limit($body, 240)).' — '.rtrim(config('chat.portfolio_url'), '/').$path;
            }
        };
        foreach (Project::where('is_published', true)->cursor() as $p) {
            $consider($p->project_name, $p->short_description ?: $p->description, '/projects/'.rawurlencode($p->slug));
        }
        foreach (Blog::where('status', 'published')->where('published_at', '<=', now())->cursor() as $b) {
            $consider($b->title, $b->summary ?: $b->content, '/blogs/'.rawurlencode($b->slug));
        }
        foreach (About::cursor() as $a) {
            $consider('Bio (about the author)',$a->who_we_are,'/about');
        }

        return $answer;
    }
}
