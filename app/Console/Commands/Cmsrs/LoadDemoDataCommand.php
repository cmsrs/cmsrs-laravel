<?php

declare(strict_types=1);

namespace App\Console\Commands\Cmsrs;

use App\Data\Cmsrs\Demo\Realistic\DemoRealistic;
use App\Data\Cmsrs\Demo\Simple\Demo;
use App\Enums\Cmsrs\Tag\TagCategoryType;
use App\Models\Cmsrs\Cms\Comment;
use App\Models\Cmsrs\Shop\Product;
use App\Models\User;
use App\Services\Cmsrs\Cli\RealisticProductGeneratorService;
use App\Services\Cmsrs\Cms\ContactService;
use App\Services\Cmsrs\Shop\DeliverService;
use App\Services\Cmsrs\Shop\PaymentService;
use App\Services\Cmsrs\Shop\Product\ProductService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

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
        ['name' => 'Joanna Wozniak', 'email' => 'joanna.wozniak@example.com'],
        ['name' => 'Marcin Dabrowski', 'email' => 'marcin.dabrowski@example.com'],
        ['name' => 'Aleksandra Kozlowska', 'email' => 'aleksandra.kozlowska@example.com'],
        ['name' => 'Jakub Jankowski', 'email' => 'jakub.jankowski@example.com'],
        ['name' => 'Natalia Mazur', 'email' => 'natalia.mazur@example.com'],
        ['name' => 'Lukasz Krawczyk', 'email' => 'lukasz.krawczyk@example.com'],
        ['name' => 'Ewa Piotrowska', 'email' => 'ewa.piotrowska@example.com'],
        ['name' => 'Krzysztof Grabowski', 'email' => 'krzysztof.grabowski@example.com'],
        ['name' => 'Magdalena Pawlowska', 'email' => 'magdalena.pawlowska@example.com'],
        ['name' => 'Adam Michalski', 'email' => 'adam.michalski@example.com'],
        ['name' => 'Monika Gut', 'email' => 'monika.gut@example.com'],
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
     * @var list<array{email: string, message: string}>
     */
    private const DEMO_CONTACTS = [
        ['email' => 'oliver.bennett@example.com', 'message' => 'Could you tell me when the blue wool sweater will be back in stock?'],
        ['email' => 'sophie.turner@example.com', 'message' => 'I placed an order yesterday but have not received a confirmation email. Could you check it for me?'],
        ['email' => 'jack.morris@example.com', 'message' => 'Do you offer gift wrapping for online orders?'],
        ['email' => 'emily.parker@example.com', 'message' => 'I would like to know how long delivery usually takes to Bristol.'],
        ['email' => 'harry.collins@example.com', 'message' => 'Can I change the delivery address after placing an order?'],
        ['email' => 'amelia.reed@example.com', 'message' => 'The size guide is not loading on the product page. Is there another way to view it?'],
        ['email' => 'george.bailey@example.com', 'message' => 'I received the wrong color. Please let me know how to arrange an exchange.'],
        ['email' => 'isla.cook@example.com', 'message' => 'Do you have more photos of the oak desk from the side?'],
        ['email' => 'charlie.hughes@example.com', 'message' => 'Is the ceramic mug safe to use in a dishwasher?'],
        ['email' => 'grace.ward@example.com', 'message' => 'I cannot apply my discount code at checkout. Could you help?'],
        ['email' => 'thomas.brooks@example.com', 'message' => 'Please send me a VAT invoice for my recent purchase.'],
        ['email' => 'lily.gray@example.com', 'message' => 'Can I return an item that was bought as a gift?'],
        ['email' => 'oscar.wood@example.com', 'message' => 'The tracking link says my parcel was delivered, but I cannot find it.'],
        ['email' => 'ella.hill@example.com', 'message' => 'Are the cotton towels available in a larger bath sheet size?'],
        ['email' => 'noah.green@example.com', 'message' => 'I would like to cancel my order if it has not shipped yet.'],
        ['email' => 'freya.adams@example.com', 'message' => 'Could you confirm whether this lamp includes a light bulb?'],
        ['email' => 'archie.nelson@example.com', 'message' => 'The package arrived with damaged corners. What is the best way to report this?'],
        ['email' => 'ivy.carter@example.com', 'message' => 'Do you ship to Ireland, and are there any extra delivery charges?'],
        ['email' => 'theo.mitchell@example.com', 'message' => 'I forgot my account password and the reset email has not arrived.'],
        ['email' => 'poppy.roberts@example.com', 'message' => 'Could you recommend a cleaning product for the leather bag?'],
        ['email' => 'alfie.phillips@example.com', 'message' => 'Will the current sale prices be available through the weekend?'],
        ['email' => 'ruby.evans@example.com', 'message' => 'I entered the wrong email address on my order. Can it be updated?'],
        ['email' => 'freddie.edwards@example.com', 'message' => 'The checkout page keeps refreshing when I select card payment.'],
        ['email' => 'daisy.bell@example.com', 'message' => 'Are replacement lids available for the glass storage jars?'],
        ['email' => 'arthur.cooper@example.com', 'message' => 'Can two orders placed today be shipped together?'],
        ['email' => 'florence.richardson@example.com', 'message' => 'Please let me know the dimensions of the small wall mirror.'],
        ['email' => 'henry.cox@example.com', 'message' => 'My refund has not appeared on my card yet. Could you check its status?'],
        ['email' => 'evie.howard@example.com', 'message' => 'Is the linen tablecloth available in a darker shade of green?'],
        ['email' => 'archie.ward@example.com', 'message' => 'I am having trouble creating an account on your website.'],
        ['email' => 'mila.taylor@example.com', 'message' => 'Could you tell me if the backpack has a padded laptop compartment?'],
        ['email' => 'sebastian.lee@example.com', 'message' => 'The parcel arrived a day later than expected. Can the delivery fee be refunded?'],
        ['email' => 'chloe.walker@example.com', 'message' => 'I would like to update my newsletter preferences.'],
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cmsrs:load-demo-data {type?} {countProducts?}';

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

    /**
     * @return array{created_at: Carbon, updated_at: Carbon}
     */
    private function demoTimestamps(string $startDate, int $index): array
    {
        $createdAt = Carbon::parse($startDate)
            ->addDays($index * 20)
            ->addHours($index % 8);

        return [
            'created_at' => $createdAt,
            'updated_at' => $createdAt->copy()->addDays(($index % 10) + 1),
        ];
    }

    private function wrapSaveUser(int $i): int
    {
        $client = self::DEMO_CLIENTS[$i - 1];
        $user = new User([
            'name' => $client['name'],
            'email' => $client['email'],
            'role' => User::$role_dict['client'],
        ]);
        $timestamps = $this->demoTimestamps('2021-01-01 09:00:00', $i - 1);
        $user->created_at = $timestamps['created_at'];
        $user->updated_at = $timestamps['updated_at'];
        $user->password = bin2hex(random_bytes(32));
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
        $productsCount = RealisticProductGeneratorService::MIN_PRODUCTS; // we take only first 8 products for checkout (see: simle demo)
        $prods = [];
        for ($j = 0; $j < $productsCount; $j++) {
            if (empty($products[$j])) {
                exit("can't find product{$j} to checkout");
            }
            if (empty($products[$j]->id)) {
                exit("product{$j} id not occur");
            }

            $prods[$j] = $products[$j];
        }

        $client = self::DEMO_CLIENTS[$i - 1];
        [$firstName, $lastName] = explode(' ', $client['name'], 2);

        // Number of products: 1-4, deterministic
        $numberOfProducts = ($i % 4) + 1;

        // Select products deterministically
        $products = [];

        for ($j = 0; $j < $numberOfProducts; $j++) {
            // Product index depends on $i and $j
            $productIndex = ($i * 3 + $j * 2) % $productsCount;

            $products[] = [
                'id' => $prods[$productIndex]->id,
                'qty' => (($i + $j) % 4) + 1,
            ];
        }

        $data =
        [
            'products' => $products,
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
        $countProducts = $this->argument('countProducts') ? (int) $this->argument('countProducts') : null;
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
        $products = $objDemoData->product($tagsProduct, $p, false, $countProducts);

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
        // if ($products === []) {
        //     $this->error('At least one product is required to create demo checkouts.');

        //     return self::FAILURE;
        // }

        /* --------------------- */
        /* --- contacts -------- */
        /* --------------------- */
        foreach (self::DEMO_CONTACTS as $i => $contact) {
            $contact = array_merge(
                $contact,
                $this->demoTimestamps('2021-02-01 10:00:00', $i),
            );
            (new ContactService)->wrapCreate($contact);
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
