<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ResearchWorkspaceController extends Controller
{
    public function hapenTree(string $page = 'documents', string $entryPage = 'note'): View
    {
        abort_unless(in_array($entryPage, ['note', 'entry1', 'entry2', 'compare', 'position', 'species'], true), 404);

        return $this->workspace('hapen', 'tree', '福山哈盆溪', '每木', 'pages.hapen.tree.workspace', $page)
            ->with('entryPage', $entryPage);
    }

    public function nanjenshanMortality(string $page = 'documents', string $processPage = 'modify'): View
    {
        return $this->workspace('nanjenshan', 'mortality', '南仁山', '樹木健康', 'pages.nanjenshan.mortality.workspace', $page)
            ->with('processPage', $processPage);
    }

    public function peitungyenTree(string $page = 'documents'): View
    {
        return $this->workspace('peitungyen', 'tree', '北東眼山', '每木', 'pages.peitungyen.tree.workspace', $page);
    }

    private function workspace(
        string $site,
        string $module,
        string $siteName,
        string $project,
        string $view,
        string $page,
    ): View
    {
        abort_unless(in_array($page, [
            'documents',
            'upload',
            'entry',
            'process',
            'viewer',
            'download',
        ], true), 404);

        return view($view, compact(
            'site',
            'module',
            'siteName',
            'project',
            'page',
        ) + [
            'sitec' => $siteName,
            'user' => auth()->user()?->name ?? '',
        ]);
    }
}
