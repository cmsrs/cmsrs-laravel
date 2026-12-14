<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Cli;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use RuntimeException;

class RealisticProductGeneratorService
{
    private const CATEGORIES = [
        'it_books' => ['books', 'it_books'],
        'education' => ['books', 'education'],
        'e_books' => ['digital_products', 'e_books'],
        'pdf_materials' => ['digital_products', 'pdf_materials'],
    ];

    private const PALETTES = [
        ['#14213D', '#FCA311', '#FFFFFF'],
        ['#153B50', '#35C6B0', '#F4F7F8'],
        ['#392F5A', '#E0AFA0', '#FFFFFF'],
        ['#283618', '#DDA15E', '#FEFAE0'],
        ['#3D405B', '#F2CC8F', '#FFFFFF'],
        ['#5B2333', '#F7B267', '#FFF8F0'],
        ['#174A5B', '#A8DADC', '#FFFFFF'],
        ['#343A40', '#9BDEAC', '#FFFFFF'],
    ];

    private const TAG_IDS = [
        'Primary School' => 1,
        'High School' => 2,
        'University' => 3,
        'Self-study' => 4,
        'Programming' => 5,
        'Databases' => 6,
        'Graphic Design' => 7,
        'Project Management' => 8,
        'English Learning' => 9,
        'PHP' => 10,
        'Java' => 11,
        'C++' => 12,
        'Python' => 13,
        'JavaScript' => 14,
        'A1 - Beginner' => 15,
        'A2 - Elementary' => 16,
        'B1 - Intermediate' => 17,
        'B2 - Upper Intermediate' => 18,
        'C1 - Advanced' => 19,
    ];

    private const RELATED_TAGS = [
        1 => [9, 15], 2 => [9, 16], 3 => [9, 17], 4 => [9, 15],
        5 => [13, 14], 6 => [13, 3], 7 => [3, 4], 8 => [3, 4],
        9 => [15, 16],
        10 => [5, 3], 11 => [5, 3], 12 => [5, 3], 13 => [5, 3], 14 => [5, 3],
        15 => [9, 1], 16 => [9, 2], 17 => [9, 3], 18 => [9, 3], 19 => [9, 3],
    ];

    private const TAG_NAMES = [
        1 => 'Primary School', 2 => 'High School', 3 => 'University', 4 => 'Self-study',
        5 => 'Programming', 6 => 'Databases', 7 => 'Graphic Design', 8 => 'Project Management',
        9 => 'English Learning', 10 => 'PHP', 11 => 'Java', 12 => 'C++', 13 => 'Python',
        14 => 'JavaScript', 15 => 'A1 - Beginner', 16 => 'A2 - Elementary',
        17 => 'B1 - Intermediate', 18 => 'B2 - Upper Intermediate', 19 => 'C1 - Advanced',
    ];

    public function defaultOutputDirectory(): string
    {
        return storage_path('app/demo/realistic/products');
    }    

    public function directoryProductJson(): string
    {
        return app_path('Data/Cmsrs/Demo/Realistic/products');
    }

    /**
     * Regenerate the catalog assets using the existing product metadata as the source catalog.
     * The catalog is loaded before writing so the default output directory may also be used.
     *
     * @return array{products: int, categories: array<string, int>, output: string}
     */
    public function generate(?string $outputDirectory = null): array
    {
        $catalogPath = $this->directoryProductJson().'/products.json';
        if (! is_file($catalogPath)) {
            throw new RuntimeException("Product metadata catalog was not found: {$catalogPath}");
        }

        $rows = json_decode((string) file_get_contents($catalogPath), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($rows)) {
            throw new RuntimeException('Product metadata catalog must contain a JSON array.');
        }

        $outputRoot = $outputDirectory === null || trim($outputDirectory) === ''
            ? $this->defaultOutputDirectory()
            : $this->absolutePath($outputDirectory);
        File::ensureDirectoryExists($outputRoot);

        $categoryCounts = array_fill_keys(array_keys(self::CATEGORIES), 0);

        foreach ($rows as $index => &$row) {
            $number = $index + 1;
            $tags = $row['tags_name'] ?? [];
            $primaryTag = $tags[0] ?? null;
            $tagId = self::TAG_IDS[$primaryTag] ?? null;
            $pageName = $row['page_name'] ?? null;

            if ($tagId === null || ! isset(self::CATEGORIES[$pageName])) {
                throw new RuntimeException("Invalid product metadata at row {$number}.");
            }

            [$topCategory, $leafCategory] = self::CATEGORIES[$pageName];
            $assignedIds = array_merge([$tagId], self::RELATED_TAGS[$tagId] ?? []);
            $tagSuffix = implode('_', array_map(static fn (int $id): string => sprintf('%02d', $id), $assignedIds));
            $filename = sprintf('photo_%03d_%s', $number, $tagSuffix);
            $folder = $outputRoot.'/'.$topCategory.'/'.$leafCategory;
            File::ensureDirectoryExists($folder);

            $title = $row['product_name']['en'] ?? '';
            $categoryLabel = $topCategory.' / '.$leafCategory;
            $svgPath = $folder.'/'.$filename.'.svg';
            $jpgPath = $folder.'/'.$filename.'.jpg';

            file_put_contents($svgPath, $this->makeSvg(
                $title,
                $categoryLabel,
                $tags,
                $number,
                self::PALETTES[($number - 1) % count(self::PALETTES)],
            ));
            $this->convertSvgToJpeg($svgPath, $jpgPath);

            $row['images'] = [[
                'name' => basename($jpgPath),
                'file' => $this->relativeToProject($jpgPath),
                'alt' => $row['product_name'],
            ]];
            $categoryCounts[$pageName]++;
        }
        unset($row);

        file_put_contents(
            $outputRoot.'/products.json',
            json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n",
        );

        return [
            'products' => count($rows),
            'categories' => $categoryCounts,
            'output' => $outputRoot,
        ];
    }

    private function convertSvgToJpeg(string $svgPath, string $jpgPath): void
    {
        $process = new Process([
            'convert', '-background', 'white', '-density', '96', $svgPath,
            '-resize', '400x400', '-quality', '92', '-define', 'jpeg:optimize-coding=true', $jpgPath,
        ]);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($jpgPath)) {
            throw new RuntimeException(
                "SVG to JPG conversion failed. Install ImageMagick with SVG support.\n".$process->getErrorOutput().$process->getOutput(),
            );
        }
    }

    /** @param list<string> $tagNames @param array{0: string, 1: string, 2: string} $palette */
    private function makeSvg(string $title, string $category, array $tagNames, int $number, array $palette): string
    {
        [$dark, $accent, $light] = $palette;
        $words = preg_split('/\s+/', $title, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $titleLines = [];
        $line = '';
        foreach ($words as $word) {
            if ($line !== '' && mb_strlen($line.' '.$word) > 19) {
                $titleLines[] = $line;
                $line = $word;
            } else {
                $line = trim($line.' '.$word);
            }
        }
        if ($line !== '') {
            $titleLines[] = $line;
        }
        $titleSvg = '';
        foreach (array_slice($titleLines, 0, 3) as $index => $titleLine) {
            $titleSvg .= '<text x="34" y="'.(205 + $index * 39).'" class="title">'.$this->escape($titleLine)."</text>\n";
        }
        $tagsText = mb_substr(implode(' • ', array_slice($tagNames, 0, 2)), 0, 42);
        $escapedCategory = $this->escape(mb_strtoupper($category));
        $escapedNumber = $this->escape(sprintf('%03d', $number));
        $escapedTags = $this->escape($tagsText);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="{$dark}"/><stop offset="100%" stop-color="#101820"/></linearGradient>
    <pattern id="dots" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="3" cy="3" r="1.5" fill="{$light}" opacity=".16"/></pattern>
  </defs>
  <rect width="400" height="400" fill="url(#bg)"/><rect width="400" height="400" fill="url(#dots)"/>
  <circle cx="350" cy="70" r="92" fill="{$accent}" opacity=".18"/>
  <path d="M0 315 Q145 260 260 330 T440 300 L440 420 L0 420Z" fill="{$accent}" opacity=".16"/>
  <rect x="28" y="28" width="344" height="344" rx="16" fill="none" stroke="{$light}" stroke-opacity=".25"/>
  <rect x="34" y="42" width="9" height="48" rx="4" fill="{$accent}"/>
  <text x="58" y="61" class="eyebrow">{$escapedCategory}</text>
  <text x="58" y="82" class="small">DEMO COLLECTION / {$escapedNumber}</text>
  <g><path d="M285 112 l28 -18 28 18 v42 l-28 18 -28 -18z" fill="{$accent}"/><path d="M313 94 v78 M285 112 l28 18 28 -18" stroke="{$dark}" stroke-width="3" fill="none"/></g>
  {$titleSvg}
  <rect x="34" y="292" width="332" height="1" fill="{$light}" opacity=".35"/>
  <text x="34" y="321" class="tag">{$escapedTags}</text>
  <text x="34" y="350" class="footer">LEARN • CREATE • GROW</text>
  <text x="366" y="350" text-anchor="end" class="footer">#{$escapedNumber}</text>
  <style>text{font-family:'DejaVu Sans',Arial,sans-serif}.eyebrow{fill:{$accent};font-size:12px;font-weight:700;letter-spacing:1.7px}.small{fill:{$light};opacity:.62;font-size:9px;letter-spacing:1.2px}.title{fill:{$light};font-size:27px;font-weight:700}.tag{fill:{$light};opacity:.82;font-size:11px}.footer{fill:{$light};opacity:.58;font-size:9px;letter-spacing:1.2px}</style>
</svg>
SVG;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function absolutePath(string $path): string
    {
        if (str_starts_with($path, DIRECTORY_SEPARATOR)) {
            return rtrim($path, DIRECTORY_SEPARATOR);
        }

        return base_path($path);
    }

    private function relativeToProject(string $path): string
    {
        $projectRoot = realpath(base_path()) ?: base_path();
        $absolutePath = realpath($path) ?: $path;
        $from = explode(DIRECTORY_SEPARATOR, trim($projectRoot, DIRECTORY_SEPARATOR));
        $to = explode(DIRECTORY_SEPARATOR, trim($absolutePath, DIRECTORY_SEPARATOR));
        while ($from !== [] && $to !== [] && $from[0] === $to[0]) {
            array_shift($from);
            array_shift($to);
        }

        return implode('/', array_merge(array_fill(0, count($from), '..'), $to));
    }
}
