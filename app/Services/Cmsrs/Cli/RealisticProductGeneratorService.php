<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Cli;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * @phpstan-type ProductTopic array{en: string, pl: string, tags: list<string>, education_level?: string}
 * @phpstan-type ProductFormat array{en: string, pl: string}
 * @phpstan-type ProductDescription array{en: string, pl: string, tags: list<string>}
 * @phpstan-type ProductTemplate array{
 *     topics: list<ProductTopic>,
 *     formats: list<ProductFormat>,
 *     description: array<int, ProductDescription>,
 *     category_tags: list<string>
 * }
 */
class RealisticProductGeneratorService
{
    public const MIN_PRODUCTS = 8; // see simple demo -- we have only 10 products

    private const MIN_PRODUCTS_PER_TAG = 2;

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

    /** @var array<string, ProductTemplate> */
    private const PRODUCT_TEMPLATES = [
        'it_books' => [
            'topics' => [
                ['en' => 'PHP', 'pl' => 'PHP', 'tags' => ['PHP'], 'education_level' => 'University'],
                ['en' => 'Python', 'pl' => 'Python', 'tags' => ['Python'], 'education_level' => 'University'],
                ['en' => 'JavaScript', 'pl' => 'JavaScript', 'tags' => ['JavaScript'], 'education_level' => 'University'],
                ['en' => 'Rust', 'pl' => 'Rust', 'tags' => ['Rust'], 'education_level' => 'Advanced'],
                ['en' => 'Go', 'pl' => 'Go', 'tags' => ['Go'], 'education_level' => 'Advanced'],
                ['en' => 'TypeScript', 'pl' => 'TypeScript', 'tags' => ['TypeScript'], 'education_level' => 'Advanced'],
                ['en' => 'Java', 'pl' => 'Java', 'tags' => ['Java'], 'education_level' => 'University'],
                ['en' => 'C++', 'pl' => 'C++', 'tags' => ['C++'], 'education_level' => 'University'],
                ['en' => 'Databases', 'pl' => 'Bazy danych', 'tags' => ['Databases'], 'education_level' => 'University'],
                ['en' => 'Web Development', 'pl' => 'Tworzenie stron internetowych', 'tags' => ['Web Development'], 'education_level' => 'Advanced'],
                ['en' => 'Software Design', 'pl' => 'Projektowanie oprogramowania', 'tags' => ['Software Design'], 'education_level' => 'Advanced'],
            ],
            'formats' => [
                ['en' => 'Programming Handbook', 'pl' => 'Podręcznik programowania'],
                ['en' => 'Practical Guide', 'pl' => 'Praktyczny przewodnik'],
                ['en' => 'Developer Workbook', 'pl' => 'Zeszyt ćwiczeń programisty'],
                ['en' => 'Complete Course', 'pl' => 'Kompletny kurs'],
            ],
            'description' => [
                0 => [
                    'en' => '{title} introduces {topic} through practical examples and guided exercises. Readers can apply each idea in realistic programming tasks.',
                    'pl' => '{title} wprowadza w temat {topic} za pomocą praktycznych przykładów i ćwiczeń. Czytelnicy mogą wykorzystać każdą wskazówkę w realistycznych zadaniach programistycznych.',
                    'tags' => ['Practical Learning'],
                ],
                1 => [
                    'en' => '{title} explains {topic} in clear stages, helping readers build useful skills step by step and understand how each concept fits together.',
                    'pl' => '{title} wyjaśnia zagadnienia związane z {topic} w kolejnych etapach, pomagając rozwijać umiejętności krok po kroku i zrozumieć powiązania między pojęciami.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                2 => [
                    'en' => '{title} helps readers learn {topic} by planning and building realistic projects, then reviewing the decisions behind each solution.',
                    'pl' => '{title} pomaga poznawać {topic} przez planowanie i tworzenie realistycznych projektów oraz analizę decyzji stojących za rozwiązaniami.',
                    'tags' => ['Project-Based Learning'],
                ],
                3 => [
                    'en' => '{title} is a concise reference to {topic}, with focused explanations and examples readers can revisit while working.',
                    'pl' => '{title} to zwięzłe kompendium wiedzy o {topic}, zawierające konkretne wyjaśnienia i przykłady, do których można wracać podczas pracy.',
                    'tags' => ['Quick Reference'],
                ],
                4 => [
                    'en' => '{title} shows how to solve common problems with {topic} using well-explained examples and repeatable techniques.',
                    'pl' => '{title} pokazuje, jak rozwiązywać typowe problemy z zakresu {topic}, wykorzystując dobrze opisane przykłady i sprawdzone techniki.',
                    'tags' => ['Practical Learning'],
                ],
                5 => [
                    'en' => '{title} combines concise theory with exercises that help readers test their understanding of {topic} and develop working confidence.',
                    'pl' => '{title} łączy zwięzłą teorię z ćwiczeniami, które pomagają sprawdzić wiedzę o {topic} i nabrać pewności w praktyce.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                6 => [
                    'en' => '{title} is organised around practical {topic} projects, from the first design decision to a complete, reviewable result.',
                    'pl' => '{title} skupia się na praktycznych projektach związanych z {topic}, od pierwszej decyzji projektowej aż po gotowe i możliwe do przeanalizowania rozwiązanie.',
                    'tags' => ['Project-Based Learning'],
                ],
                7 => [
                    'en' => '{title} provides a compact guide to essential {topic} concepts, useful when readers need accurate answers quickly.',
                    'pl' => '{title} stanowi zwięzły przewodnik po najważniejszych zagadnieniach związanych z {topic}, przydatny, gdy potrzebna jest szybka i dokładna odpowiedź.',
                    'tags' => ['Quick Reference'],
                ],
                8 => [
                    'en' => '{title} connects {topic} fundamentals with hands-on tasks and notes that explain what to do, why it matters and how to improve.',
                    'pl' => '{title} łączy podstawy {topic} z praktycznymi zadaniami i komentarzami wyjaśniającymi, co robić, dlaczego to ważne i jak poprawiać wyniki.',
                    'tags' => ['Practical Learning'],
                ],
                9 => [
                    'en' => '{title} progresses from core {topic} principles to increasingly independent exercises, making each stage easier to follow.',
                    'pl' => '{title} prowadzi od podstawowych zasad {topic} do coraz bardziej samodzielnych ćwiczeń, dzięki czemu każdy etap jest prostszy do opanowania.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                10 => [
                    'en' => '{title} encourages readers to build, test and refine {topic} projects while recognising common mistakes and better alternatives.',
                    'pl' => '{title} zachęca do tworzenia, testowania i ulepszania projektów związanych z {topic}, jednocześnie wskazując typowe błędy i lepsze rozwiązania.',
                    'tags' => ['Project-Based Learning'],
                ],
                11 => [
                    'en' => '{title} offers quick summaries of {topic}, selected examples and practical pointers for frequent use during development.',
                    'pl' => '{title} oferuje krótkie podsumowania zagadnień związanych z {topic}, wybrane przykłady i praktyczne wskazówki przydatne podczas pracy.',
                    'tags' => ['Quick Reference'],
                ],
            ],
            'category_tags' => ['Programming'],
        ],
        'education' => [
            'topics' => [
                ['en' => 'Mathematics', 'pl' => 'matematyki', 'tags' => ['Mathematics'], 'education_level' => 'Primary School'],
                ['en' => 'Science', 'pl' => 'nauk przyrodniczych', 'tags' => ['Science'], 'education_level' => 'High School'],
                ['en' => 'English', 'pl' => 'języka angielskiego', 'tags' => ['English Learning'], 'education_level' => 'High School'],
                ['en' => 'Reading', 'pl' => 'czytania', 'tags' => ['Reading'], 'education_level' => 'Primary School'],
                ['en' => 'Creative Writing', 'pl' => 'kreatywnego pisania', 'tags' => ['Creative Writing'], 'education_level' => 'University'],
                ['en' => 'History', 'pl' => 'historii', 'tags' => ['History'], 'education_level' => 'University'],
                ['en' => 'Geography', 'pl' => 'geografii', 'tags' => ['Geography'], 'education_level' => 'High School'],
                ['en' => 'Study Skills', 'pl' => 'technik uczenia się', 'tags' => ['Study Skills'], 'education_level' => 'Advanced'],
            ],
            'formats' => [
                ['en' => 'Learning Adventures', 'pl' => 'Edukacyjne przygody'],
                ['en' => 'Activity Workbook', 'pl' => 'Zeszyt ćwiczeń'],
                ['en' => 'Young Learner Guide', 'pl' => 'Przewodnik młodego ucznia'],
                ['en' => 'Skills Builder', 'pl' => 'Trening umiejętności'],
            ],
            'description' => [
                0 => [
                    'en' => '{title} introduces {topic} with practical examples and friendly activities that help learners connect new ideas with everyday situations.',
                    'pl' => '{title} przedstawia zagadnienia związane z {topic} za pomocą praktycznych przykładów i przystępnych ćwiczeń, które łączą nowe pojęcia z codziennymi sytuacjami.',
                    'tags' => ['Practical Learning'],
                ],
                1 => [
                    'en' => '{title} guides learners through {topic} in small, clear steps, with explanations and activities that build confidence as they progress.',
                    'pl' => '{title} prowadzi przez zagadnienia związane z {topic} małymi, zrozumiałymi krokami. Wyjaśnienia i ćwiczenia pomagają nabierać pewności w miarę postępów.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                2 => [
                    'en' => '{title} turns {topic} into engaging activities and small projects that let learners practise ideas and share what they discover.',
                    'pl' => '{title} zamienia naukę {topic} w ciekawe ćwiczenia i małe projekty, które pozwalają wykorzystać wiedzę i podzielić się odkryciami.',
                    'tags' => ['Project-Based Learning'],
                ],
                3 => [
                    'en' => '{title} offers a clear recap of {topic}, with key facts and examples learners can revisit during lessons or revision.',
                    'pl' => '{title} zawiera przejrzyste podsumowanie zagadnień związanych z {topic}, najważniejsze informacje i przykłady przydatne podczas lekcji oraz powtórek.',
                    'tags' => ['Quick Reference'],
                ],
                4 => [
                    'en' => '{title} presents {topic} through everyday examples and guided questions that help learners explore and apply new ideas.',
                    'pl' => '{title} przedstawia {topic} na podstawie codziennych przykładów i pytań naprowadzających, które pomagają odkrywać i stosować nowe informacje.',
                    'tags' => ['Practical Learning'],
                ],
                5 => [
                    'en' => '{title} develops {topic} through gradual explanations, regular practice and checkpoints that make progress easy to notice.',
                    'pl' => '{title} rozwija umiejętności związane z {topic} poprzez stopniowe wyjaśnienia, regularne ćwiczenia i punkty sprawdzające postępy.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                6 => [
                    'en' => '{title} invites learners to investigate {topic} through mini-projects, creative challenges and opportunities to explain their thinking.',
                    'pl' => '{title} zachęca do poznawania {topic} poprzez małe projekty, kreatywne wyzwania i możliwość opisania własnego toku myślenia.',
                    'tags' => ['Project-Based Learning'],
                ],
                7 => [
                    'en' => '{title} brings together the essential facts about {topic} in a clear format that supports lessons and revision.',
                    'pl' => '{title} zestawia najważniejsze informacje o {topic} w przejrzystym układzie wspierającym lekcje i powtórki.',
                    'tags' => ['Quick Reference'],
                ],
                8 => [
                    'en' => '{title} uses realistic practice situations to build understanding of {topic} and encourage confident, independent learning.',
                    'pl' => '{title} wykorzystuje realistyczne sytuacje ćwiczeniowe do rozwijania wiedzy o {topic} i zachęcania do pewnej, samodzielnej nauki.',
                    'tags' => ['Practical Learning'],
                ],
                9 => [
                    'en' => '{title} explains {topic} from foundational ideas to final practice, giving learners clear evidence of what they have mastered.',
                    'pl' => '{title} wyjaśnia {topic} od podstawowych pojęć aż po końcowe ćwiczenia, pozwalając zauważyć, co zostało już opanowane.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                10 => [
                    'en' => '{title} turns {topic} into collaborative tasks and achievable projects that develop knowledge while keeping learning engaging.',
                    'pl' => '{title} zamienia naukę {topic} w zadania zespołowe i osiągalne projekty, które rozwijają wiedzę i utrzymują zaangażowanie.',
                    'tags' => ['Project-Based Learning'],
                ],
                11 => [
                    'en' => '{title} is a handy overview of {topic} with key terms, examples and prompts to make revision more efficient.',
                    'pl' => '{title} to praktyczny przegląd {topic} z kluczowymi pojęciami, przykładami i pytaniami usprawniającymi powtórkę.',
                    'tags' => ['Quick Reference'],
                ],
            ],
            'category_tags' => ['Educational Resources'],
        ],
        'e_books' => [
            'topics' => [
                ['en' => 'Programming', 'pl' => 'programowania', 'tags' => ['Programming']],
                ['en' => 'Language Learning', 'pl' => 'nauki języków', 'tags' => ['English Learning']],
                ['en' => 'Personal Development', 'pl' => 'rozwoju osobistego', 'tags' => ['Self-study']],
                ['en' => 'Design', 'pl' => 'projektowania', 'tags' => ['Graphic Design']],
                ['en' => 'Data Skills', 'pl' => 'pracy z danymi', 'tags' => ['Databases']],
                ['en' => 'Project Management', 'pl' => 'zarządzania projektami', 'tags' => ['Project Management'], 'education_level' => 'Business'],
                ['en' => 'Digital Creativity', 'pl' => 'cyfrowej kreatywności', 'tags' => ['Graphic Design']],
                ['en' => 'Self-study', 'pl' => 'samodzielnej nauki', 'tags' => ['Self-study']],
            ],
            'formats' => [
                ['en' => 'Digital Learning Guide', 'pl' => 'Cyfrowy przewodnik edukacyjny'],
                ['en' => 'Interactive Study Edition', 'pl' => 'Interaktywne wydanie do nauki'],
                ['en' => 'Practical eBook', 'pl' => 'Praktyczny e-book'],
                ['en' => 'Skills Course', 'pl' => 'Kurs rozwijający umiejętności'],
            ],
            'description' => [
                0 => [
                    'en' => '{title} develops knowledge of {topic} with practical examples and short activities readers can use in their own learning routine.',
                    'pl' => '{title} rozwija wiedzę z zakresu {topic} za pomocą praktycznych przykładów i krótkich ćwiczeń, które można włączyć do własnego planu nauki.',
                    'tags' => ['Practical Learning'],
                ],
                1 => [
                    'en' => '{title} breaks {topic} into focused lessons, helping readers study at their own pace and build understanding one step at a time.',
                    'pl' => '{title} dzieli zagadnienia związane z {topic} na krótkie lekcje, dzięki którym można uczyć się we własnym tempie i rozwijać wiedzę krok po kroku.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                2 => [
                    'en' => '{title} uses practical challenges to help readers apply {topic}, review their progress and turn new ideas into useful skills.',
                    'pl' => '{title} wykorzystuje praktyczne zadania, aby pomóc zastosować wiedzę z zakresu {topic}, ocenić postępy i zamienić nowe pomysły w przydatne umiejętności.',
                    'tags' => ['Project-Based Learning'],
                ],
                3 => [
                    'en' => '{title} gathers the key ideas about {topic} in a concise digital reference that readers can return to whenever they need a reminder.',
                    'pl' => '{title} zbiera najważniejsze informacje o {topic} w zwięzłym cyfrowym kompendium, do którego można wrócić w razie potrzeby.',
                    'tags' => ['Quick Reference'],
                ],
                4 => [
                    'en' => '{title} helps readers turn {topic} concepts into practical results through examples, reflection prompts and short exercises.',
                    'pl' => '{title} pomaga zamienić wiedzę o {topic} w praktyczne rezultaty dzięki przykładom, pytaniom refleksyjnym i krótkim ćwiczeniom.',
                    'tags' => ['Practical Learning'],
                ],
                5 => [
                    'en' => '{title} moves through {topic} in manageable sections, combining explanations with checkpoints for steady progress.',
                    'pl' => '{title} prowadzi przez {topic} w krótkich sekcjach, łącząc wyjaśnienia z punktami kontrolnymi umożliwiającymi stały postęp.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                6 => [
                    'en' => '{title} gives readers practical {topic} challenges, encouraging them to plan, test and improve each solution.',
                    'pl' => '{title} proponuje praktyczne wyzwania związane z {topic}, zachęcając do planowania, testowania i ulepszania każdego rozwiązania.',
                    'tags' => ['Project-Based Learning'],
                ],
                7 => [
                    'en' => '{title} provides a compact digital overview of {topic}, with essential definitions and examples for rapid review.',
                    'pl' => '{title} oferuje zwięzły cyfrowy przegląd {topic} z najważniejszymi definicjami i przykładami do szybkiej powtórki.',
                    'tags' => ['Quick Reference'],
                ],
                8 => [
                    'en' => '{title} applies {topic} to realistic situations and shows readers how to adapt proven methods to their own goals.',
                    'pl' => '{title} stosuje wiedzę o {topic} w realistycznych sytuacjach i pokazuje, jak dostosować sprawdzające się metody do własnych celów.',
                    'tags' => ['Practical Learning'],
                ],
                9 => [
                    'en' => '{title} builds {topic} skills through a carefully sequenced series of lessons, examples and short reviews.',
                    'pl' => '{title} rozwija umiejętności związane z {topic} poprzez przemyślaną serię lekcji, przykładów i krótkich powtórek.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                10 => [
                    'en' => '{title} focuses on completing useful {topic} projects, helping readers assess decisions and improve the final outcome.',
                    'pl' => '{title} skupia się na realizacji użytecznych projektów związanych z {topic}, pomagając oceniać decyzje i poprawiać końcowy rezultat.',
                    'tags' => ['Project-Based Learning'],
                ],
                11 => [
                    'en' => '{title} keeps the most useful {topic} ideas close at hand, from key principles to concise examples and reminders.',
                    'pl' => '{title} udostępnia najważniejsze informacje o {topic}, od kluczowych zasad po zwięzłe przykłady i przypomnienia.',
                    'tags' => ['Quick Reference'],
                ],
            ],
            'category_tags' => ['Digital Learning'],
        ],
        'pdf_materials' => [
            'topics' => [
                ['en' => 'English Vocabulary', 'pl' => 'słownictwa angielskiego', 'tags' => ['English Learning']],
                ['en' => 'Programming Basics', 'pl' => 'podstaw programowania', 'tags' => ['Programming']],
                ['en' => 'Mathematics', 'pl' => 'matematyki', 'tags' => ['Mathematics']],
                ['en' => 'Graphic Design', 'pl' => 'grafiki komputerowej', 'tags' => ['Graphic Design']],
                ['en' => 'Exam Preparation', 'pl' => 'przygotowania do egzaminów', 'tags' => ['Exam Preparation']],
                ['en' => 'Database Design', 'pl' => 'projektowania baz danych', 'tags' => ['Databases']],
                ['en' => 'Project Planning', 'pl' => 'planowania projektów', 'tags' => ['Project Management'], 'education_level' => 'Business'],
                ['en' => 'Language Practice', 'pl' => 'ćwiczeń językowych', 'tags' => ['English Learning']],
            ],
            'formats' => [
                ['en' => 'Printable Practice Pack', 'pl' => 'Pakiet ćwiczeń do druku'],
                ['en' => 'Focused Study Notes', 'pl' => 'Notatki do nauki'],
                ['en' => 'Essential Worksheets', 'pl' => 'Niezbędne karty pracy'],
                ['en' => 'Revision Workbook', 'pl' => 'Zeszyt powtórkowy'],
            ],
            'description' => [
                0 => [
                    'en' => '{title} provides printable activities about {topic}, with practical tasks that help learners practise a new skill straight away.',
                    'pl' => '{title} zawiera materiały do druku o {topic} oraz praktyczne zadania, które pozwalają od razu ćwiczyć nową umiejętność.',
                    'tags' => ['Practical Learning'],
                ],
                1 => [
                    'en' => '{title} organises {topic} into clear exercises that guide learners from the basics to more confident independent practice.',
                    'pl' => '{title} porządkuje zagadnienia związane z {topic} w przejrzyste ćwiczenia, które prowadzą od podstaw do coraz bardziej samodzielnej pracy.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                2 => [
                    'en' => '{title} helps learners practise {topic} through structured worksheets, short challenges and activities they can complete at their own pace.',
                    'pl' => '{title} pomaga ćwiczyć {topic} za pomocą uporządkowanych kart pracy, krótkich zadań i aktywności, które można wykonywać we własnym tempie.',
                    'tags' => ['Project-Based Learning'],
                ],
                3 => [
                    'en' => '{title} collects useful notes and review prompts about {topic}, making it easy to revisit important points before the next task or exam.',
                    'pl' => '{title} zawiera przydatne notatki i zadania powtórkowe dotyczące {topic}, które ułatwiają przypomnienie najważniejszych zagadnień przed kolejnym zadaniem lub egzaminem.',
                    'tags' => ['Quick Reference'],
                ],
                4 => [
                    'en' => '{title} offers printable {topic} activities based on real tasks, with spaces for answers and opportunities to check progress.',
                    'pl' => '{title} oferuje do druku ćwiczenia z zakresu {topic} oparte na praktycznych zadaniach, z miejscem na odpowiedzi i możliwość sprawdzenia postępów.',
                    'tags' => ['Practical Learning'],
                ],
                5 => [
                    'en' => '{title} sequences {topic} exercises from easy warm-ups to more demanding practice in a clear and approachable way.',
                    'pl' => '{title} układa ćwiczenia dotyczące {topic} od prostych przygotowań do bardziej wymagających zadań w przejrzysty i przystępny sposób.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                6 => [
                    'en' => '{title} combines {topic} worksheets into mini-projects that let learners apply several skills within one meaningful task.',
                    'pl' => '{title} łączy karty pracy dotyczące {topic} w małe projekty, dzięki którym można wykorzystać wiele umiejętności w jednym zadaniu.',
                    'tags' => ['Project-Based Learning'],
                ],
                7 => [
                    'en' => '{title} provides concise {topic} summaries, formulas or facts and review prompts for quick use before a test.',
                    'pl' => '{title} zawiera zwięzłe podsumowania, wzory lub fakty dotyczące {topic} oraz pytania powtórkowe do szybkiego użycia przed testem.',
                    'tags' => ['Quick Reference'],
                ],
                8 => [
                    'en' => '{title} gives learners practical {topic} practice sheets that can be used independently, in groups or during tutoring.',
                    'pl' => '{title} udostępnia praktyczne arkusze ćwiczeń z zakresu {topic} do pracy samodzielnej, grupowej lub podczas zajęć.',
                    'tags' => ['Practical Learning'],
                ],
                9 => [
                    'en' => '{title} guides learners through {topic} with a predictable pattern of explanation, practice and brief review.',
                    'pl' => '{title} prowadzi przez zagadnienia związane z {topic} według jasnego schematu: wyjaśnienie, ćwiczenie i krótka powtórka.',
                    'tags' => ['Step-by-Step Learning'],
                ],
                10 => [
                    'en' => '{title} turns {topic} practice into focused challenges that finish with a clear task, reflection or result.',
                    'pl' => '{title} zamienia ćwiczenia z zakresu {topic} w skoncentrowane zadania kończące się konkretnym rezultatem, refleksją lub odpowiedzią.',
                    'tags' => ['Project-Based Learning'],
                ],
                11 => [
                    'en' => '{title} keeps essential {topic} notes and reminders together, making repeated review quick and easy to organise.',
                    'pl' => '{title} zestawia najważniejsze notatki i przypomnienia dotyczące {topic}, dzięki czemu powtórki można szybko i łatwo uporządkować.',
                    'tags' => ['Quick Reference'],
                ],
            ],
            'category_tags' => ['Study Materials'],
        ],
    ];

    public function __construct(
        private readonly RealisticProductOutputService $output
    ) {}

    /**
     * Generate product metadata and cover images deterministically.
     *
     * @return array{products: int, categories: array<string, int>, output: string}
     */
    public function generate(int $count = 88): array //88 - during 'php artisan cmsrs:install' we generate 88 products for demo purposes  
    {
        if ($count < 1) {
            throw new RuntimeException('Product count must be greater than zero.');
        }

        $categoryPageNames = $this->categoryPageNames();
        $rows = $this->makeProducts($count, $categoryPageNames);
        $this->assertProductTagCoverage($rows, $count);
        $outputRoot = $this->output->clear();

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

    /**
     * @param  list<string>  $categoryNames
     * @return list<array<string, mixed>>
     */
    private function makeProducts(int $count, array $categoryNames): array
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
            $name = [
                'en' => $topic['en'].' '.$format['en'],
                'pl' => $format['pl'].': '.$topic['pl'],
            ];
            $descriptionIndex = $sequence % count($template['description']);
            $descriptionTemplate = $template['description'][$descriptionIndex];
            $description = [
                'en' => str_replace(['{title}', '{topic}'], [$name['en'], $topic['en']], $descriptionTemplate['en']),
                'pl' => str_replace(['{title}', '{topic}'], [$name['pl'], $topic['pl']], $descriptionTemplate['pl']),
            ];
            $educationLevel = $this->topicEducationLevel($topic);
            $tagNames = [];
            foreach ($template['category_tags'] as $tagName) {
                if (is_string($tagName)) {
                    $tagNames[] = $tagName;
                }
            }
            if ($educationLevel !== null) {
                $tagNames[] = $educationLevel;
            }
            foreach ($topic['tags'] as $tagName) {
                $tagNames[] = $tagName;
            }
            foreach ($descriptionTemplate['tags'] as $tagName) {
                $tagNames[] = $tagName;
            }
            $tagNames = array_values(array_unique($tagNames));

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

    /**
     * @param  list<array<string, mixed>>  $products
     */
    private function assertProductTagCoverage(array $products, int $requestedCount): void
    {
        $maximumTopicCount = 0;
        foreach (self::PRODUCT_TEMPLATES as $template) {
            $maximumTopicCount = max($maximumTopicCount, count($template['topics']));
        }
        $minimumCompleteCatalogSize = $maximumTopicCount
            * count($this->categoryPageNames())
            * self::MIN_PRODUCTS_PER_TAG;

        // Small generated samples intentionally use only a subset of the full tag catalog.
        if ($requestedCount < $minimumCompleteCatalogSize) {
            return;
        }

        $tagCounts = [];
        foreach ($products as $product) {
            foreach ($product['tags_name'] as $tagName) {
                $tagCounts[$tagName] = ($tagCounts[$tagName] ?? 0) + 1;
            }
        }

        foreach ($tagCounts as $tagName => $productCount) {
            if ($productCount < self::MIN_PRODUCTS_PER_TAG) {
                throw new RuntimeException(
                    "Product tag '{$tagName}' is assigned to fewer than ".self::MIN_PRODUCTS_PER_TAG.' products.',
                );
            }
        }
    }

    /** @param ProductTopic $topic */
    private function topicEducationLevel(array $topic): ?string
    {
        $educationLevel = $topic['education_level'] ?? null;

        return is_string($educationLevel) ? $educationLevel : null;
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
