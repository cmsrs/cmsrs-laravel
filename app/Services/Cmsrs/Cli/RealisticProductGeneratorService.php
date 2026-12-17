<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Cli;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

class RealisticProductGeneratorService
{
    private const CATEGORIES = [
        'books' => ['it_books', 'education'],
        'digital_products' => ['e_books', 'pdf_materials'],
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

    private const PRODUCT_TEMPLATES = [
        'it_books' => [
            'topics' => [
                ['en' => 'PHP', 'pl' => 'PHP'], ['en' => 'Python', 'pl' => 'Python'],
                ['en' => 'JavaScript', 'pl' => 'JavaScript'], ['en' => 'Java', 'pl' => 'Java'],
                ['en' => 'C++', 'pl' => 'C++'], ['en' => 'Databases', 'pl' => 'Bazy danych'],
                ['en' => 'Web Development', 'pl' => 'Tworzenie stron internetowych'],
                ['en' => 'Software Design', 'pl' => 'Projektowanie oprogramowania'],
            ],
            'formats' => [
                ['en' => 'Programming Handbook', 'pl' => 'Podręcznik programowania'],
                ['en' => 'Practical Guide', 'pl' => 'Praktyczny przewodnik'],
                ['en' => 'Developer Workbook', 'pl' => 'Zeszyt ćwiczeń programisty'],
                ['en' => 'Complete Course', 'pl' => 'Kompletny kurs'],
            ],
            'description' => [
                'en' => '{title} introduces {topic} through practical examples, clear explanations and guided exercises. Readers can build useful skills step by step, apply each idea in realistic projects and return to concise references while learning.',
                'pl' => '{title} przedstawia zagadnienia związane z tematem {topic} za pomocą praktycznych przykładów, jasnych wyjaśnień i ćwiczeń. Czytelnicy rozwijają przydatne umiejętności krok po kroku, wykorzystują wiedzę w realistycznych projektach i mogą wracać do zwięzłych podsumowań.',
            ],
            'tags' => ['Programming', 'PHP'],
        ],
        'education' => [
            'topics' => [
                ['en' => 'Mathematics', 'pl' => 'matematyki'], ['en' => 'Science', 'pl' => 'nauk przyrodniczych'],
                ['en' => 'English', 'pl' => 'języka angielskiego'], ['en' => 'Reading', 'pl' => 'czytania'],
                ['en' => 'Creative Writing', 'pl' => 'kreatywnego pisania'], ['en' => 'History', 'pl' => 'historii'],
                ['en' => 'Geography', 'pl' => 'geografii'], ['en' => 'Study Skills', 'pl' => 'technik uczenia się'],
            ],
            'formats' => [
                ['en' => 'Learning Adventures', 'pl' => 'Edukacyjne przygody'],
                ['en' => 'Activity Workbook', 'pl' => 'Zeszyt ćwiczeń'],
                ['en' => 'Young Learner Guide', 'pl' => 'Przewodnik młodego ucznia'],
                ['en' => 'Skills Builder', 'pl' => 'Trening umiejętności'],
            ],
            'description' => [
                'en' => '{title} helps learners explore {topic} with age-appropriate activities, focused examples and friendly explanations. Its clear structure supports classroom learning and independent practice while helping students build confidence step by step.',
                'pl' => '{title} pomaga poznawać {topic} dzięki ćwiczeniom dopasowanym do wieku, konkretnym przykładom i przystępnym wyjaśnieniom. Przejrzysty układ wspiera naukę w szkole i samodzielne ćwiczenia, pomagając rozwijać pewność siebie krok po kroku.',
            ],
            'tags' => ['Primary School', 'English Learning'],
        ],
        'e_books' => [
            'topics' => [
                ['en' => 'Programming', 'pl' => 'programowania'], ['en' => 'Language Learning', 'pl' => 'nauki języków'],
                ['en' => 'Personal Development', 'pl' => 'rozwoju osobistego'], ['en' => 'Design', 'pl' => 'projektowania'],
                ['en' => 'Data Skills', 'pl' => 'pracy z danymi'], ['en' => 'Project Management', 'pl' => 'zarządzania projektami'],
                ['en' => 'Digital Creativity', 'pl' => 'cyfrowej kreatywności'], ['en' => 'Self-study', 'pl' => 'samodzielnej nauki'],
            ],
            'formats' => [
                ['en' => 'Digital Learning Guide', 'pl' => 'Cyfrowy przewodnik edukacyjny'],
                ['en' => 'Interactive Study Edition', 'pl' => 'Interaktywne wydanie do nauki'],
                ['en' => 'Practical eBook', 'pl' => 'Praktyczny e-book'],
                ['en' => 'Skills Course', 'pl' => 'Kurs rozwijający umiejętności'],
            ],
            'description' => [
                'en' => '{title} is a flexible digital resource for readers developing their knowledge of {topic}. It combines concise lessons, practical examples and review activities, making it easy to study at your own pace and revisit key ideas whenever needed.',
                'pl' => '{title} to elastyczny materiał cyfrowy dla osób rozwijających wiedzę z zakresu {topic}. Łączy zwięzłe lekcje, praktyczne przykłady i ćwiczenia utrwalające, dzięki czemu można uczyć się we własnym tempie i wracać do ważnych zagadnień.',
            ],
            'tags' => ['Self-study', 'University'],
        ],
        'pdf_materials' => [
            'topics' => [
                ['en' => 'English Vocabulary', 'pl' => 'słownictwa angielskiego'], ['en' => 'Programming Basics', 'pl' => 'podstaw programowania'],
                ['en' => 'Mathematics', 'pl' => 'matematyki'], ['en' => 'Graphic Design', 'pl' => 'grafiki komputerowej'],
                ['en' => 'Exam Preparation', 'pl' => 'przygotowania do egzaminów'], ['en' => 'Database Design', 'pl' => 'projektowania baz danych'],
                ['en' => 'Project Planning', 'pl' => 'planowania projektów'], ['en' => 'Language Practice', 'pl' => 'ćwiczeń językowych'],
            ],
            'formats' => [
                ['en' => 'Printable Practice Pack', 'pl' => 'Pakiet ćwiczeń do druku'],
                ['en' => 'Focused Study Notes', 'pl' => 'Notatki do nauki'],
                ['en' => 'Essential Worksheets', 'pl' => 'Niezbędne karty pracy'],
                ['en' => 'Revision Workbook', 'pl' => 'Zeszyt powtórkowy'],
            ],
            'description' => [
                'en' => '{title} offers a convenient collection of printable material about {topic}. Short explanations, structured worksheets and review prompts help learners practise independently, track their progress and focus on the skills they want to improve.',
                'pl' => '{title} to wygodny zestaw materiałów do druku poświęconych tematowi {topic}. Krótkie wyjaśnienia, uporządkowane karty pracy i zadania powtórkowe pomagają ćwiczyć samodzielnie, śledzić postępy i rozwijać wybrane umiejętności.',
            ],
            'tags' => ['Self-study', 'University'],
        ],
    ];

    public function defaultOutputDirectory(): string
    {
        return storage_path('app/demo/realistic/products');
    }

    /**
     * Generate product metadata and cover images deterministically.
     *
     * @return array{products: int, categories: array<string, int>, output: string}
     */
    public function generate(int $count = 64): array
    {
        if ($count < 1) {
            throw new RuntimeException('Product count must be greater than zero.');
        }

        $categoryPageNames = $this->categoryPageNames();
        $rows = $this->makeProducts($count, $categoryPageNames);
        $outputRoot = $this->defaultOutputDirectory();
        foreach (array_keys(self::CATEGORIES) as $topCategory) {
            File::deleteDirectory($outputRoot.'/'.$topCategory);
        }
        File::delete($outputRoot.'/products.json');
        File::ensureDirectoryExists($outputRoot);

        
        $categoryCounts = array_fill_keys($categoryPageNames, 0);

        foreach ($rows as $index => &$row) {
            $number = $index + 1;
            $tags = $row['tags_name'] ?? [];
            $pageName = $row['page_name'] ?? null;

            if (! in_array($pageName, $categoryPageNames, true)) {
                throw new RuntimeException("Invalid product metadata at row {$number}.");
            }

            [$topCategory, $leafCategory] = $this->categoryLocation($pageName);
            $filename = sprintf('photo_%05d', $number);
            $folder = $outputRoot.'/'.$topCategory.'/'.$leafCategory;
            File::ensureDirectoryExists($folder);

            $title = $row['product_name']['en'];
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
            try {
                $this->convertSvgToJpeg($svgPath, $jpgPath);
            } finally {
                File::delete($svgPath);
            }

            $row['images'] = [[
                'name' => basename($jpgPath),
                'file' => $this->relativeToProject($jpgPath),
                'alt' => $row['product_name'],
            ]];
            $categoryCounts[$pageName]++;
        }
        unset($row);

        $jsonPath = $outputRoot.'/products.json';
        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (file_put_contents($jsonPath, $json.PHP_EOL) === false) {
            throw new RuntimeException("Unable to write generated product JSON: {$jsonPath}");
        }

        return [
            'products' => count($rows),
            'categories' => $categoryCounts,
            'output' => $outputRoot,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function makeProducts(int $count, array $categoryNames ): array
    {
        $products = [];
        $categoryCount = count($categoryNames);

        for ($index = 0; $index < $count; $index++) {
            $number = $index + 1;
            $pageName = $categoryNames[$index % $categoryCount];
            $template = self::PRODUCT_TEMPLATES[$pageName];
            $sequence = intdiv($index, $categoryCount);
            $topic = $template['topics'][$sequence % count($template['topics'])];
            $format = $template['formats'][intdiv($sequence, count($template['topics'])) % count($template['formats'])];
            $edition = sprintf('%05d', $number);
            $name = [
                'en' => $topic['en'].' '.$format['en'].' '.$edition,
                'pl' => $format['pl'].': '.$topic['pl'].' '.$edition,
            ];
            $description = [
                'en' => str_replace(['{title}', '{topic}'], [$name['en'], $topic['en']], $template['description']['en']),
                'pl' => str_replace(['{title}', '{topic}'], [$name['pl'], $topic['pl']], $template['description']['pl']),
            ];
            $tags = $template['tags'];
            $tagId = self::TAG_IDS[$tags[0]];
            $tagNamesById = array_flip(self::TAG_IDS);
            $relatedTagNames = array_map(static fn (int $id): string => $tagNamesById[$id], self::RELATED_TAGS[$tagId] ?? []);
            $tagNames = array_values(array_unique(array_merge($tags, $relatedTagNames)));

            $products[] = [
                'product_name' => $name,
                'sku' => sprintf('1/%05d/%02d', $number, ($index % $categoryCount) + 1),
                'price' => 499 + (($index * 137) % 20000),
                'product_description' => $description,
                'page_name' => $pageName,
                'images' => [],
                'tags_name' => $tagNames,
            ];
        }

        return $products;
    }

    /** @return list<string> */
    private function categoryPageNames(): array
    {
        return array_merge(...array_values(self::CATEGORIES));
    }

    /** @return array{0: string, 1: string} */
    private function categoryLocation(string $pageName): array
    {
        foreach (self::CATEGORIES as $topCategory => $pageNames) {
            if (in_array($pageName, $pageNames, true)) {
                return [$topCategory, $pageName];
            }
        }

        throw new RuntimeException("Unknown product page name: {$pageName}");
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

    /**
     * @param  list<string>  $tagNames
     * @param  array{0: string, 1: string, 2: string}  $palette
     */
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
