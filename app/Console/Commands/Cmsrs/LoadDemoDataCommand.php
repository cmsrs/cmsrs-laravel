<?php

declare(strict_types=1);

namespace App\Console\Commands\Cmsrs;

use App\Data\Cmsrs\Demo\Realistic\DemoRealistic;
use App\Data\Cmsrs\Demo\Simple\Demo;
use App\Enums\Cmsrs\Tag\TagCategoryType;
use App\Models\Cmsrs\Cms\Comment;
use App\Models\Cmsrs\Shop\Product;
use App\Models\User;
use App\Services\Cmsrs\Cms\ContactService;
use App\Services\Cmsrs\Shop\DeliverService;
use App\Services\Cmsrs\Shop\PaymentService;
use App\Services\Cmsrs\Shop\Product\ProductService;
use Illuminate\Console\Command;

class LoadDemoDataCommand extends Command
{
    /**
     * @var list<array{name: string, email: string}>
     */
    private const DEMO_CLIENTS = [
        ['name' => 'Anna Nowak', 'email' => 'anna.nowak@example.com'],
        ['name' => 'Piotr Kowalski', 'email' => 'piotr.kowalski@example.com'],
        ['name' => 'Katarzyna Wisniewska', 'email' => 'katarzyna.wisniewska@example.com'],
        ['name' => 'Michal Wojcik', 'email' => 'michal.wojcik@example.com'],
        ['name' => 'Agnieszka Kaminska', 'email' => 'agnieszka.kaminska@example.com'],
        ['name' => 'Tomasz Lewandowski', 'email' => 'tomasz.lewandowski@example.com'],
        ['name' => 'Malgorzata Zielinska', 'email' => 'malgorzata.zielinska@example.com'],
        ['name' => 'Pawel Szymanski', 'email' => 'pawel.szymanski@example.com'],
        ['name' => 'Joanna Woźniak', 'email' => 'joanna.wozniak@example.com'],
        ['name' => 'Marcin Dabrowski', 'email' => 'marcin.dabrowski@example.com'],
        ['name' => 'Aleksandra Kozlowska', 'email' => 'aleksandra.kozlowska@example.com'],
        ['name' => 'Jakub Jankowski', 'email' => 'jakub.jankowski@example.com'],
        ['name' => 'Natalia Mazur', 'email' => 'natalia.mazur@example.com'],
        ['name' => 'Lukasz Krawczyk', 'email' => 'lukasz.krawczyk@example.com'],
        ['name' => 'Ewa Piotrowska', 'email' => 'ewa.piotrowska@example.com'],
        ['name' => 'Krzysztof Grabowski', 'email' => 'krzysztof.grabowski@example.com'],
        ['name' => 'Magdalena Pawlowska', 'email' => 'magdalena.pawlowska@example.com'],
        ['name' => 'Adam Michalski', 'email' => 'adam.michalski@example.com'],
        ['name' => 'Monika Król', 'email' => 'monika.krol@example.com'],
        ['name' => 'Paweł Wieczorek', 'email' => 'pawel.wieczorek@example.com'],
        ['name' => 'Karolina Jablonska', 'email' => 'karolina.jablonska@example.com'],
        ['name' => 'Dawid Wrobel', 'email' => 'dawid.wrobel@example.com'],
        ['name' => 'Barbara Nowicka', 'email' => 'barbara.nowicka@example.com'],
        ['name' => 'Mateusz Majewski', 'email' => 'mateusz.majewski@example.com'],
        ['name' => 'Julia Olszewska', 'email' => 'julia.olszewska@example.com'],
        ['name' => 'Rafal Stepien', 'email' => 'rafal.stepien@example.com'],
        ['name' => 'Marta Malinowska', 'email' => 'marta.malinowska@example.com'],
        ['name' => 'Szymon Adamczyk', 'email' => 'szymon.adamczyk@example.com'],
        ['name' => 'Weronika Dudek', 'email' => 'weronika.dudek@example.com'],
        ['name' => 'Grzegorz Zajac', 'email' => 'grzegorz.zajac@example.com'],
        ['name' => 'Iwona Wieczorek', 'email' => 'iwona.wieczorek@example.com'],
        ['name' => 'Filip Pawlak', 'email' => 'filip.pawlak@example.com'],
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cmsrs:load-demo-data {type?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Load Demo Data';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    private function wrapSaveUser(int $i): int
    {
        $client = self::DEMO_CLIENTS[$i - 1];
        $user = new User([
            'name' => $client['name'],
            'email' => $client['email'],
            'role' => User::$role_dict['client'],
        ]);
        $user->password = 'cmsrs456';
        $user->save();
        if (empty($user->id)) {
            exit('Sth wrong with save user');
        }

        return $user->id;
    }

    /**
     * @param  array<int, Product>  $products
     * @return array<string, mixed>
     */
    private function getDataSaveCheckout(array $products, int $i): array
    {
        $prod0 = empty($products[0]) ? exit("can't find product0 to checkout") : $products[0];
        $prod1 = empty($products[1]) ? exit("can't find product1 to checkout") : $products[1];
        $prod2 = empty($products[2]) ? exit("can't find product2 to checkout") : $products[2];
        $prod3 = empty($products[3]) ? exit("can't find product3 to checkout") : $products[3];

        if (empty($prod0->id) || empty($prod1->id) || empty($prod2->id) || empty($prod3->id)) {
            exit('product id not occur');
        }

        $client = self::DEMO_CLIENTS[$i - 1];
        [$firstName, $lastName] = explode(' ', $client['name'], 2);

        $data =

        [
            'products' => [
                0 => [
                    'id' => $prod0->id,
                    'qty' => (($i + 1) % 4) + 1, // we don't  want 0, therefore we add 1 at the end
                ],

                1 => [
                    'id' => $prod1->id,
                    'qty' => (($i + 2) % 4) + 1,
                ],
                2 => [
                    'id' => $prod2->id,
                    'qty' => (($i + 3) % 4) + 1,
                ],
                3 => [
                    'id' => $prod3->id,
                    'qty' => (($i + 4) % 4) + 1,
                ],

            ],
            'lang' => 'en',
            'email' => $client['email'],
            'first_name' => $firstName,
            'last_name' => $lastName,
            'address' => "ul. Kolejowa $i m 2",
            'country' => 'Polska',
            'city' => 'Warszawa',
            'telephone' => 123456788 + $i,
            'postcode' => '03-456',
            'deliver' => DeliverService::KEY_DPD_COURIER,
            'payment' => PaymentService::KEY_CASH,
        ];

        return $data;
    }

    /**
     * @return list<Product>
     */
    private function MenusPagesProducts(): array
    {
        $type = $this->argument('type');
        $objDemoData = $type == 'simple' ? (new Demo) : (new DemoRealistic);

        /* --------------------- */
        /* --- tags ------------ */
        /* --------------------- */
        $tags = $objDemoData->createTags();

        /* --------------------- */
        /* --- pages an menu --- */
        /* --------------------- */
        $tagsPage = $tags[TagCategoryType::PAGE->value] ?? [];
        $p = $objDemoData->pagesAndMenu($tagsPage);

        /* --------------------- */
        /* --- products -------- */
        /* --------------------- */
        $tagsProduct = $tags[TagCategoryType::PRODUCT->value] ?? [];
        $products = $objDemoData->product($tagsProduct, $p);

        /* --------------------- */
        /* --- comments -------- */
        /* --------------------- */
        if (! empty($p['p2'])) { // use in simple mode only
            Comment::create(['page_id' => $p['p2']->id,  'content' => 'First test comment - test1']);
            Comment::create(['page_id' => $p['p2']->id,  'content' => 'Second test comment - test2']);
        }

        return $products;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        ini_set('memory_limit', '1028M');

        /* ----------------------- */
        /* --- tags  - optional -- */
        /* --- menu -------------- */
        /* --- products----------- */
        /* - comments - optional -- */
        /* ----------------------- */
        $products = $this->MenusPagesProducts();

        /* --------------------- */
        /* --- contacts -------- */
        /* --------------------- */
        for ($ii = 1; $ii <= 32; $ii++) {
            (new ContactService)->wrapCreate(['email' => "tt$ii@cmsrs.pl", 'message' => "test contact message$ii"]);
        }

        /* --------------------- */
        /* ---users ----------- */
        /* --------------------- */

        /** and */

        /* --------------------- */
        /* ---checkout--------- */
        /* --------------------- */

        $numberOfFakeUsers = count(self::DEMO_CLIENTS);
        for ($i = 1; $i <= $numberOfFakeUsers; $i++) {
            $userId = $this->wrapSaveUser($i);
            if (empty($userId)) {
                exit('not found user');
            }

            $d = $this->getDataSaveCheckout($products, $i);

            $sessionId = 'demo123';
            [
                // 'productsDataAndTotalAmount' => $productsDataAndTotalAmount,
                // 'checkout' => $checkout,
                'objCheckout' => $objCheckout
            ] = app(ProductService::class)->saveCheckout($d, $userId, $sessionId); // TODO DI
            if (empty($objCheckout->id)) {
                exit('sth wrong with create checkout');
            }
        }

        /* --------------------- */
        /* ---orders----------- */
        /* --------------------- */
        /*
        $uu =  User::where('email', '=', $emailClient)->first();
        $order1 = [
            'qty' => 2,
            'user_id' => $uu->id,
            'product_id' =>  $products[0]->id
        ];

        $order2 = [
            'qty' => 7,
            'user_id' => $uu->id,
            'product_id' =>  $products[2]->id
        ];

        Order::create($order1);
        Order::create($order2);
        */
        return 0;
    }
}
